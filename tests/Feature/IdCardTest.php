<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Setting;
use App\Models\User;
use App\Services\IdCardService;
use App\Services\PermissionCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class IdCardTest extends TestCase
{
    use RefreshDatabase;

    private const FULL_AADHAAR = '234567890124';

    protected function setUp(): void
    {
        parent::setUp();
        Setting::set('ticket_price', '1000');
        PermissionCatalog::sync();
    }

    private function staff(array $perms, string $scope = 'all'): User
    {
        static $n = 0;
        $n++;
        $u = new User;
        $u->forceFill(['name' => "IdStaff $n", 'full_name' => "IdStaff $n", 'email' => "idstaff$n@test.local", 'password' => 'Secret12345', 'role' => 'staff',
            'account_status' => 'active', 'data_access_scope' => $scope, 'must_change_password' => false])->save();
        $role = Role::create(['name' => "IdRole $n", 'guard_name' => 'web']);
        $role->syncPermissions($perms);
        $u->assignRole($role);

        return $u;
    }

    private function booking(array $over = [], bool $withAadhaar = true): Booking
    {
        $b = $this->makeBooking($over);
        if ($withAadhaar) {
            DB::table('bookings')->where('id', $b->id)->update([
                'aadhaar_number_encrypted' => Crypt::encryptString(self::FULL_AADHAAR), 'aadhaar_last_four' => substr(self::FULL_AADHAAR, -4),
            ]);
        }

        return $b->refresh();
    }

    public function test_admin_downloads_one_passengers_id_card_as_pdf(): void
    {
        $b = $this->booking();
        $res = $this->actingAs($this->admin())->get("/admin/bookings/{$b->id}/id-card")->assertOk();
        $this->assertStringContainsString('application/pdf', $res->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $res->getContent());
        $this->assertDatabaseHas('audit_logs', ['action' => 'idcard.downloaded', 'entity_id' => $b->id]);
    }

    public function test_card_shows_the_important_details_but_never_the_full_aadhaar(): void
    {
        $b = $this->booking(['full_name' => 'Ramesh Kumar']);
        $html = $this->actingAs($this->admin())->get("/admin/bookings/{$b->id}/id-card?format=html")->assertOk()->getContent();

        foreach ([$b->booking_token, 'Ramesh Kumar', '9811111111', 'XXXX XXXX 0124', 'SEAT NO.', 'YATRA SCHEDULE', 'ORGANISER', 'SCAN TO VERIFY', 'data:image/png;base64'] as $needle) {
            $this->assertStringContainsString($needle, $html, "card is missing: $needle");
        }
        $this->assertStringNotContainsString(self::FULL_AADHAAR, $html);
        $this->assertStringNotContainsString('2345 6789 0124', $html);
        $this->assertStringNotContainsString('aadhaar_number_encrypted', $html);
    }

    public function test_cancelled_booking_gets_no_id_card(): void
    {
        $b = $this->booking();
        $b->update(['booking_status' => 'cancelled']);
        $this->actingAs($this->admin())->get("/admin/bookings/{$b->id}/id-card")->assertRedirect()->assertSessionHas('error');
    }

    public function test_only_staff_with_ticket_download_permission_can_get_cards(): void
    {
        $b = $this->booking();
        $viewer = $this->staff(['bookings.view']);
        $this->actingAs($viewer)->get("/admin/bookings/{$b->id}/id-card")->assertForbidden();
        $this->actingAs($viewer)->get('/admin/bookings-id-cards')->assertForbidden();

        $printer = $this->staff(['bookings.view', 'tickets.download']);
        $this->actingAs($printer)->get("/admin/bookings/{$b->id}/id-card")->assertOk();
        $this->actingAs($printer)->get('/admin/bookings-id-cards')->assertOk();
    }

    public function test_record_scope_is_enforced_for_single_and_bulk_cards(): void
    {
        $mine = $this->booking(['full_name' => 'Own Booking', 'mobile_number' => '9822222222']);
        $other = $this->booking(['full_name' => 'Someone Else', 'mobile_number' => '9833333333']);
        $staff = $this->staff(['bookings.view', 'tickets.download'], 'own');
        DB::table('bookings')->where('id', $mine->id)->update(['created_by' => $staff->id]);

        $this->actingAs($staff)->get("/admin/bookings/{$mine->id}/id-card")->assertOk();
        $this->assertContains($this->actingAs($staff)->get("/admin/bookings/{$other->id}/id-card")->status(), [403, 404]);

        $html = $this->actingAs($staff)->get('/admin/bookings-id-cards?layout=sheet&format=html')->assertOk()->getContent();
        $this->assertStringContainsString($mine->booking_token, $html);
        $this->assertStringNotContainsString($other->booking_token, $html);
    }

    public function test_bulk_cards_follow_filters_and_skip_cancelled_bookings(): void
    {
        $a = $this->booking(['full_name' => 'Active One']);
        $b = $this->booking(['full_name' => 'Active Two', 'gender' => 'male']);
        $c = $this->booking(['full_name' => 'Gone Three']);
        $c->update(['booking_status' => 'cancelled']);
        $admin = $this->actingAs($this->admin());

        $html = $admin->get('/admin/bookings-id-cards?layout=sheet&format=html')->assertOk()->getContent();
        $this->assertStringContainsString($a->booking_token, $html);
        $this->assertStringContainsString($b->booking_token, $html);
        $this->assertStringNotContainsString($c->booking_token, $html);

        $male = $admin->get('/admin/bookings-id-cards?gender=male&layout=single&format=html')->assertOk()->getContent();
        $this->assertStringContainsString($b->booking_token, $male);
        $this->assertStringNotContainsString($a->booking_token, $male);

        $pdf = $admin->get('/admin/bookings-id-cards?layout=sheet')->assertOk();
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
        $this->assertDatabaseHas('audit_logs', ['action' => 'idcards.downloaded']);
    }

    public function test_bulk_pages_are_chunked_and_out_of_range_parts_404(): void
    {
        $this->booking();
        $admin = $this->actingAs($this->admin());
        $admin->get('/admin/bookings-id-cards?part=1')->assertOk();
        $admin->get('/admin/bookings-id-cards?part=2')->assertNotFound();
        $this->assertSame(100, IdCardService::CHUNK);
    }

    public function test_sheet_puts_each_passengers_front_and_back_side_by_side(): void
    {
        foreach (['A One', 'B Two', 'C Three', 'D Four', 'E Five'] as $i => $name) {
            $this->booking(['full_name' => $name, 'mobile_number' => '98'.str_pad((string) $i, 8, '4', STR_PAD_LEFT)]);
        }
        $html = $this->actingAs($this->admin())->get('/admin/bookings-id-cards?layout=sheet&format=html')->assertOk()->getContent();

        // 4 PVC-size passengers per A4 sheet: front at left:17, back at left:280 on the same row (same top)
        preg_match_all('/class="cell" style="left:(\d+)pt; top:(\d+)pt"/', $html, $m);
        $this->assertSame(['17', '280', '17', '280', '17', '280', '17', '280', '17', '280'], $m[1]);
        $this->assertSame([$m[2][0], $m[2][2]], [$m[2][1], $m[2][3]]);   // front and back share a row
        $this->assertNotSame($m[2][0], $m[2][2]);                        // second passenger sits on the next row
        $this->assertSame(2, substr_count($html, 'class="sheet'));         // 5 passengers -> 2 sheets (4 + 1)
        $this->assertSame(5, substr_count($html, 'YATRA SCHEDULE'));      // one back per passenger
        $this->assertSame(5, substr_count($html, 'SEAT NO.'));            // one front per passenger
        $this->assertSame(1, substr_count($html, '.card { position: relative; width: 243pt; height: 152pt;'));   // CR80 85.6 x 54 mm
    }

    public function test_booking_pages_show_id_card_buttons_only_with_permission(): void
    {
        $b = $this->booking();
        $admin = $this->actingAs($this->admin());
        $admin->get('/admin/bookings')->assertOk()->assertSee('ID Cards (1)')->assertSee("/admin/bookings/{$b->id}/id-card", false);
        $admin->get("/admin/bookings/{$b->id}")->assertOk()->assertSee('Download ID Card');

        $viewer = $this->staff(['bookings.view']);
        $this->actingAs($viewer)->get('/admin/bookings')->assertOk()->assertDontSee('ID Cards (')->assertDontSee('/id-card', false);
        $this->actingAs($viewer)->get("/admin/bookings/{$b->id}")->assertOk()->assertDontSee('Download ID Card');
    }
}
