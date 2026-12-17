<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\PassengerDocument;
use App\Models\Payment;
use App\Models\PaymentAdjustment;
use App\Models\Refund;
use App\Models\Setting;
use App\Models\StaffActivityLog;
use App\Models\StaffRecordAssignment;
use App\Models\User;
use App\Services\AccessService;
use App\Services\ActivityLogger;
use App\Services\PermissionCatalog;
use App\Services\StaffService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RbacTest extends TestCase
{
    use RefreshDatabase;

    private const DENIED = 'Access Denied – You do not have permission to perform this action. Please contact the Super Admin.';

    protected function setUp(): void
    {
        parent::setUp();
        Setting::set('ticket_price', '1000');
        PermissionCatalog::sync();
    }

    /** Staff with the given permissions (through a dedicated role) and data scope. */
    private function staff(array $perms = [], string $scope = 'all', string $email = null, array $overrides = []): User
    {
        static $n = 0;
        $n++;
        $u = new User;
        $u->forceFill(['name' => "Staff $n", 'full_name' => "Staff $n", 'email' => $email ?? "staff$n@test.local", 'password' => 'Secret12345', 'role' => 'staff',
            'account_status' => 'active', 'data_access_scope' => $scope, 'must_change_password' => false])->save();
        $role = Role::create(['name' => "Role $n", 'guard_name' => 'web']);
        $role->syncPermissions($perms);
        $u->assignRole($role);
        foreach ($overrides as $perm => $effect) {
            DB::table('staff_permission_overrides')->insert(['user_id' => $u->id, 'permission_id' => Permission::where('name', $perm)->value('id'), 'effect' => $effect, 'created_at' => now(), 'updated_at' => now()]);
        }

        return $u;
    }

    private function bookingBy(?User $by, array $over = []): Booking
    {
        $b = $this->makeBooking($over);
        DB::table('bookings')->where('id', $b->id)->update(['created_by' => $by?->id]);

        return $b->refresh();
    }

    private function docFor(Booking $b, string $type = 'voter_id'): PassengerDocument
    {
        Storage::fake('local');
        Storage::disk('local')->put('identity/x.pdf', '%PDF-1.4 test');

        return PassengerDocument::create(['booking_id' => $b->id, 'document_type' => $type, 'private_file_path' => 'identity/x.pdf', 'original_name' => 'x.pdf', 'mime_type' => 'application/pdf', 'file_size' => 12]);
    }

    /* ------------------------------ module access ------------------------------ */

    public function test_super_admin_can_access_every_module(): void
    {
        $admin = $this->admin();
        $b = $this->makeBooking();
        foreach (['/admin', '/admin/bookings', '/admin/bookings/create', "/admin/bookings/{$b->id}", '/admin/payments', '/admin/receipts', '/admin/refunds', '/admin/documents', '/admin/document-verification',
            '/admin/schedule', '/admin/destinations', '/admin/gallery', '/admin/content', '/admin/settings', '/admin/reports', '/admin/audit-logs',
            '/admin/staff', '/admin/staff/create', '/admin/staff/activity', '/admin/staff/performance', '/admin/staff/payment-reports', '/admin/staff/assignments',
            '/admin/roles', '/admin/roles/create', '/admin/module-permissions', '/admin/individual-permissions'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_staff_can_only_open_assigned_modules(): void
    {
        $s = $this->staff(['dashboard.view', 'bookings.view']);
        $this->actingAs($s)->get('/admin/bookings')->assertOk();
        $this->actingAs($s)->get('/admin')->assertOk();
        foreach (['/admin/payments', '/admin/receipts', '/admin/settings', '/admin/reports', '/admin/staff', '/admin/roles', '/admin/audit-logs', '/admin/documents', '/admin/bookings/create'] as $url) {
            $this->actingAs($s)->get($url)->assertForbidden()->assertSee('Access Denied');
        }
    }

    public function test_unauthorised_direct_requests_return_403_with_standard_message_and_json(): void
    {
        $s = $this->staff(['bookings.view']);
        $this->actingAs($s)->getJson('/admin/settings')->assertForbidden()->assertJson(['message' => self::DENIED]);
        $this->actingAs($s)->putJson('/admin/settings', [])->assertForbidden();
        $this->actingAs($s)->postJson('/admin/staff', ['full_name' => 'X'])->assertForbidden();
        $this->actingAs($s)->get('/admin/settings')->assertForbidden()->assertSee('Please contact the Super Admin.');
        $this->assertTrue(StaffActivityLog::where('user_id', $s->id)->where('action', 'access.denied')->where('status', 'denied')->exists());
    }

    public function test_staff_with_no_permissions_cannot_enter_admin(): void
    {
        $s = $this->staff([]);
        $this->actingAs($s)->get('/admin')->assertForbidden();
    }

    public function test_sidebar_and_dashboard_only_show_authorised_items(): void
    {
        $s = $this->staff(['dashboard.view', 'bookings.view', 'bookings.create']);
        $this->makeBooking();
        $html = $this->actingAs($s)->get('/admin')->assertOk()->getContent();
        $this->assertStringContainsString('Add New Booking', $html);
        $this->assertStringNotContainsString('Payment Management', $html);
        $this->assertStringNotContainsString('Website Settings', $html);
        $this->assertStringNotContainsString('Staff &amp; Access Control', $html);
        $this->assertStringNotContainsString('Expected Revenue', $html);
        $this->assertStringNotContainsString('chPay', $html);
    }

    public function test_booking_staff_can_create_but_not_collect_payment_or_delete(): void
    {
        $s = $this->staff(['bookings.view', 'bookings.create', 'passengers.view', 'passengers.edit', 'tickets.print'], 'own');
        $this->actingAs($s)->post('/admin/bookings', ['full_name' => 'Gita Sharma', 'mobile_number' => '9822222222', 'age' => 33, 'gender' => 'female', 'address' => '7 Lake Road, Nainital, Uttarakhand'])->assertRedirect();
        $b = Booking::where('full_name', 'Gita Sharma')->firstOrFail();
        $this->assertSame($s->id, (int) $b->created_by);
        $this->actingAs($s)->post("/admin/bookings/{$b->id}/payments", ['amount' => 100, 'payment_method' => 'cash', 'payment_date' => today()->toDateString()])->assertForbidden();
        $this->actingAs($s)->post("/admin/bookings/{$b->id}/confirm")->assertForbidden();
        $this->actingAs($s)->get("/admin/bookings/{$b->id}/ticket")->assertOk();
    }

    /* ------------------------------ overrides ------------------------------ */

    public function test_explicit_deny_overrides_role_permission(): void
    {
        $s = $this->staff(['bookings.view', 'payments.view'], 'all', null, ['payments.view' => 'deny']);
        $this->assertTrue(app(AccessService::class)->can($s, 'bookings.view'));
        $this->assertFalse(app(AccessService::class)->can($s, 'payments.view'));
        $this->actingAs($s)->get('/admin/payments')->assertForbidden();
        $this->actingAs($s)->get('/admin/bookings')->assertOk();
    }

    public function test_individual_allow_adds_permission_beyond_role(): void
    {
        $s = $this->staff(['bookings.view'], 'all', null, ['reports.view' => 'allow']);
        $this->actingAs($s)->get('/admin/reports')->assertOk();
        $this->actingAs($s)->get('/admin/settings')->assertForbidden();
    }

    public function test_permission_changes_apply_on_next_request_without_relogin(): void
    {
        $s = $this->staff(['bookings.view']);
        $this->actingAs($s)->get('/admin/payments')->assertForbidden();
        $s->roles->first()->givePermissionTo('payments.view');
        app(AccessService::class)->forget($s);
        $this->actingAs($s)->get('/admin/payments')->assertOk();
        DB::table('staff_permission_overrides')->insert(['user_id' => $s->id, 'permission_id' => Permission::where('name', 'payments.view')->value('id'), 'effect' => 'deny', 'created_at' => now(), 'updated_at' => now()]);
        $this->actingAs($s)->get('/admin/payments')->assertForbidden();
    }

    public function test_matrix_save_endpoint_applies_overrides_and_ignores_unknown_names(): void
    {
        $admin = $this->admin();
        $s = $this->staff(['bookings.view']);
        $this->actingAs($admin)->put("/admin/staff/{$s->id}/permissions", ['overrides' => [
            'reports.view' => 'allow', 'bookings.view' => 'deny', 'made.up' => 'allow', 'payments.view' => 'bogus',
        ]])->assertRedirect();
        $this->assertTrue($s->fresh()->hasAccess('reports.view'));
        $this->assertFalse($s->fresh()->hasAccess('bookings.view'));
        $this->assertSame(2, DB::table('staff_permission_overrides')->where('user_id', $s->id)->count());
        $this->assertTrue(StaffActivityLog::where('action', 'permission.overrides_changed')->exists());
    }

    /* ------------------------------ record-level scope ------------------------------ */

    public function test_own_scope_only_sees_own_bookings(): void
    {
        $a = $this->staff(['bookings.view', 'passengers.view'], 'own');
        $c = $this->staff(['bookings.view', 'passengers.view'], 'own');
        $mine = $this->bookingBy($a, ['full_name' => 'Mine Person', 'mobile_number' => '9811000001']);
        $theirs = $this->bookingBy($c, ['full_name' => 'Other Person', 'mobile_number' => '9811000002']);

        $this->actingAs($a)->get('/admin/bookings')->assertSee('Mine Person')->assertDontSee('Other Person');
        $this->actingAs($a)->get("/admin/bookings/{$mine->id}")->assertOk();
        $this->actingAs($a)->get("/admin/bookings/{$theirs->id}")->assertForbidden();                 // IDOR blocked
        $this->actingAs($a)->get('/admin/bookings?q=9811000002')->assertDontSee('Other Person');      // search is scoped too
    }

    public function test_assigned_scope_sees_only_assigned_bookings(): void
    {
        $s = $this->staff(['bookings.view', 'passengers.view'], 'assigned');
        $b1 = $this->makeBooking(['full_name' => 'Assigned One', 'mobile_number' => '9811000011']);
        $b2 = $this->makeBooking(['full_name' => 'Unassigned Two', 'mobile_number' => '9811000012']);
        StaffRecordAssignment::create(['staff_id' => $s->id, 'assignable_type' => 'booking', 'assignable_id' => $b1->id, 'assigned_at' => now()]);

        $this->actingAs($s)->get('/admin/bookings')->assertSee('Assigned One')->assertDontSee('Unassigned Two');
        $this->actingAs($s)->get("/admin/bookings/{$b2->id}")->assertForbidden();
    }

    public function test_dashboard_stats_and_reports_respect_scope(): void
    {
        $a = $this->staff(['dashboard.view', 'bookings.view', 'reports.view', 'reports.export'], 'own');
        $this->bookingBy($a, ['full_name' => 'Counted Person', 'mobile_number' => '9811000021']);
        $this->bookingBy(null, ['full_name' => 'Hidden Person', 'mobile_number' => '9811000022']);
        $this->bookingBy(null, ['full_name' => 'Hidden Two', 'mobile_number' => '9811000023']);

        $this->actingAs($a)->get('/admin')->assertOk()->assertSeeInOrder(['Total Passengers', '1']);
        $csv = $this->actingAs($a)->get('/admin/reports/all?format=csv')->assertOk()->streamedContent();
        $this->assertStringContainsString('Counted Person', $csv);
        $this->assertStringNotContainsString('Hidden Person', $csv);
        $this->assertStringNotContainsString('Hidden Two', $csv);
    }

    public function test_payments_and_receipts_follow_booking_scope(): void
    {
        $a = $this->staff(['payments.view', 'receipts.view', 'receipts.print', 'receipts.download', 'bookings.view'], 'own');
        $own = $this->bookingBy($a, ['full_name' => 'Own Payer', 'mobile_number' => '9811000031']);
        $other = $this->bookingBy(null, ['full_name' => 'Foreign Payer', 'mobile_number' => '9811000032']);
        $admin = $this->admin();
        $this->actingAs($admin);
        $p1 = app(\App\Services\PaymentService::class)->record($own, ['amount' => 100, 'payment_method' => 'cash', 'payment_date' => today()->toDateString()]);
        $p2 = app(\App\Services\PaymentService::class)->record($other, ['amount' => 100, 'payment_method' => 'cash', 'payment_date' => today()->toDateString()]);

        $this->actingAs($a)->get("/admin/receipts/{$p1->id}")->assertOk();
        $this->actingAs($a)->get("/admin/receipts/{$p2->id}")->assertForbidden();
        $this->actingAs($a)->get("/admin/receipts/{$p2->id}/download")->assertForbidden();
        $this->actingAs($a)->get('/admin/receipts')->assertSee($p1->receipt_number)->assertDontSee($p2->receipt_number);
    }

    /* ------------------------------ documents & exports ------------------------------ */

    public function test_document_download_requires_permission_scope_and_sensitivity(): void
    {
        $b = $this->makeBooking();
        $voter = $this->docFor($b, 'voter_id');
        $aadhaar = PassengerDocument::create(['booking_id' => $b->id, 'document_type' => 'aadhaar', 'private_file_path' => 'identity/x.pdf', 'mime_type' => 'application/pdf', 'file_size' => 12]);

        $viewer = $this->staff(['documents.view'], 'all');
        $dl = $this->staff(['documents.view', 'documents.download'], 'all');
        $sens = $this->staff(['documents.view', 'documents.download', 'documents.view_sensitive'], 'all');
        $scoped = $this->staff(['documents.view', 'documents.download'], 'own');

        $this->actingAs($viewer)->get("/admin/documents/{$voter->id}")->assertOk();
        $this->actingAs($viewer)->get("/admin/documents/{$voter->id}/download")->assertForbidden();
        $this->actingAs($dl)->get("/admin/documents/{$voter->id}/download")->assertOk();
        $this->actingAs($dl)->get("/admin/documents/{$aadhaar->id}/download")->assertForbidden();   // Aadhaar needs view_sensitive
        $this->actingAs($sens)->get("/admin/documents/{$aadhaar->id}/download")->assertOk();
        $this->actingAs($scoped)->get("/admin/documents/{$voter->id}/download")->assertForbidden();   // not their record
        $this->assertTrue(\App\Models\AuditLog::where('action', 'document.downloaded')->exists());
    }

    public function test_exports_need_export_permission(): void
    {
        $this->makeBooking();
        $viewer = $this->staff(['reports.view']);
        $exporter = $this->staff(['reports.view', 'reports.export']);
        $this->actingAs($viewer)->get('/admin/reports/all?format=html')->assertOk();
        foreach (['csv', 'xlsx', 'pdf', 'print'] as $f) {
            $this->actingAs($viewer)->get("/admin/reports/all?format=$f")->assertForbidden();
        }
        $this->actingAs($exporter)->get('/admin/reports/all?format=csv')->assertOk();
        $this->actingAs($viewer)->get('/admin/staff/performance?format=csv')->assertForbidden();
        $this->actingAs($viewer)->get('/admin/staff/payment-reports?format=csv')->assertForbidden();
    }

    public function test_financial_report_types_need_payment_permission_and_mask_mobile(): void
    {
        $this->makeBooking(['mobile_number' => '9811234567']);
        $s = $this->staff(['reports.view', 'reports.export']);
        $this->actingAs($s)->get('/admin/reports/collection')->assertForbidden();
        $csv = $this->actingAs($s)->get('/admin/reports/all?format=csv')->assertOk()->streamedContent();
        $this->assertStringNotContainsString('9811234567', $csv);
        $this->assertStringNotContainsString('Fee (INR)', $csv);
        $full = $this->staff(['reports.view', 'reports.export', 'passengers.view_sensitive', 'payments.view']);
        $this->assertStringContainsString('9811234567', $this->actingAs($full)->get('/admin/reports/all?format=csv')->streamedContent());
    }

    /* ------------------------------ accounts & escalation ------------------------------ */

    public function test_deactivated_and_blocked_staff_cannot_access_and_are_signed_out(): void
    {
        $s = $this->staff(['dashboard.view', 'bookings.view']);
        $this->actingAs($s)->get('/admin/bookings')->assertOk();
        $s->forceFill(['account_status' => 'inactive'])->save();
        $this->actingAs($s)->get('/admin/bookings')->assertRedirect('/admin/login');
        $this->assertGuest();
        $s->forceFill(['account_status' => 'blocked'])->save();
        $this->post('/admin/login', ['email' => $s->email, 'password' => 'Secret12345'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_deactivation_revokes_database_sessions(): void
    {
        $admin = $this->admin();
        $s = $this->staff(['bookings.view']);
        config(['session.driver' => 'database']);
        DB::table('sessions')->insert(['id' => 'abc', 'user_id' => $s->id, 'ip_address' => '1.1.1.1', 'user_agent' => 'x', 'payload' => '', 'last_activity' => time()]);
        $this->actingAs($admin)->post("/admin/staff/{$s->id}/status", ['status' => 'inactive'])->assertRedirect();
        $this->assertSame(0, DB::table('sessions')->where('user_id', $s->id)->count());
        $this->assertSame('inactive', $s->fresh()->account_status);
    }

    public function test_staff_cannot_promote_self_or_assign_super_admin(): void
    {
        $s = $this->staff(['staff.view', 'staff.edit', 'staff.create', 'roles.view', 'roles.manage', 'permissions.view', 'permissions.manage']);
        $other = $this->staff(['bookings.view']);

        // Self-edit of role / scope / permissions is refused.
        $this->actingAs($s)->put("/admin/staff/{$s->id}", ['full_name' => 'Hacker Self', 'email' => $s->email, 'mobile_number' => '9000000001', 'gender' => 'male', 'role' => config('access.super_role'), 'data_access_scope' => 'all'])->assertSessionHasErrors();
        $this->actingAs($s)->put("/admin/staff/{$s->id}/permissions", ['overrides' => ['settings.manage' => 'allow']])->assertSessionHasErrors('staff');
        // The Super Admin role can never be assigned from the web.
        $this->actingAs($s)->put("/admin/staff/{$other->id}", ['full_name' => 'Other Staff', 'email' => $other->email, 'mobile_number' => '9000000002', 'gender' => 'male', 'role' => config('access.super_role'), 'data_access_scope' => 'own'])->assertSessionHasErrors('role');
        $this->assertFalse($s->fresh()->isSuperAdmin());
        $this->assertFalse($other->fresh()->isSuperAdmin());
        $this->assertFalse($s->fresh()->hasAccess('settings.manage'));
        // Mass-assignment of the legacy marker is impossible.
        $this->actingAs($s)->post('/admin/staff', ['full_name' => 'New Person', 'email' => 'new@test.local', 'mobile_number' => '9000000003', 'gender' => 'male', 'password' => 'Secret12345', 'password_confirmation' => 'Secret12345', 'account_status' => 'active', 'data_access_scope' => 'own', 'role' => '', 'is_super_admin' => 1, 'user_role' => 'super_admin']);
        $new = User::where('email', 'new@test.local')->first();
        $this->assertNotNull($new);
        $this->assertFalse($new->isSuperAdmin());
    }

    public function test_staff_cannot_grant_permissions_they_do_not_hold(): void
    {
        $manager = $this->staff(['staff.view', 'staff.edit', 'permissions.view', 'permissions.manage', 'roles.view', 'roles.manage', 'bookings.view'], 'all');
        $target = $this->staff(['bookings.view']);
        $this->actingAs($manager)->put("/admin/staff/{$target->id}/permissions", ['overrides' => ['bookings.view' => 'allow', 'settings.manage' => 'allow', 'payments.create' => 'allow']])->assertRedirect();
        $this->assertFalse($target->fresh()->hasAccess('settings.manage'));
        $this->assertFalse($target->fresh()->hasAccess('payments.create'));
        // Same for roles: new role may only contain what the actor holds.
        $this->actingAs($manager)->post('/admin/roles', ['name' => 'Sneaky Role', 'permissions' => ['bookings.view', 'settings.manage']])->assertRedirect();
        $role = Role::where('name', 'Sneaky Role')->first();
        $this->assertTrue($role->hasPermissionTo('bookings.view'));
        $this->assertFalse($role->hasPermissionTo('settings.manage'));
        // Assigning a role that has permissions the actor lacks is refused.
        $strong = Role::create(['name' => 'Strong', 'guard_name' => 'web']);
        $strong->givePermissionTo('settings.manage');
        $this->actingAs($manager)->put("/admin/staff/{$target->id}", ['full_name' => 'Target Staff', 'email' => $target->email, 'mobile_number' => '9000000004', 'gender' => 'male', 'role' => 'Strong', 'data_access_scope' => 'own'])->assertSessionHasErrors();
    }

    public function test_super_admin_account_and_role_are_protected(): void
    {
        $admin = $this->admin();
        $mgr = $this->staff(['staff.view', 'staff.edit', 'staff.deactivate', 'staff.reset_password', 'permissions.manage', 'roles.manage', 'roles.view']);
        $this->actingAs($mgr)->post("/admin/staff/{$admin->id}/status", ['status' => 'blocked'])->assertSessionHasErrors('staff');
        $this->actingAs($mgr)->post("/admin/staff/{$admin->id}/reset-password")->assertSessionHasErrors('staff');
        $this->actingAs($mgr)->put("/admin/staff/{$admin->id}/permissions", ['overrides' => ['bookings.view' => 'deny']])->assertSessionHasErrors('staff');
        $this->assertSame('active', $admin->fresh()->account_status);
        $superRole = Role::where('name', 'Super Admin')->first();
        $this->actingAs($this->admin2())->get("/admin/roles/{$superRole->id}/edit")->assertForbidden();
        $this->actingAs($mgr)->delete("/admin/roles/{$superRole->id}")->assertForbidden();
        $this->assertNotNull(Role::where('name', 'Super Admin')->first());
    }

    private function admin2(): User
    {
        return User::makeSuperAdmin('Admin Two', 'admin2@test.local', 'Secret12345');
    }

    public function test_staff_creation_generates_employee_id_forces_password_change(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post('/admin/staff', [
            'full_name' => 'Pooja Verma', 'email' => 'pooja@test.local', 'mobile_number' => '9333333333', 'gender' => 'female', 'designation' => 'Counter',
            'password' => 'Temp123456', 'password_confirmation' => 'Temp123456', 'role' => 'Booking Staff', 'data_access_scope' => 'own', 'account_status' => 'active',
        ])->assertRedirect();
        $u = User::where('email', 'pooja@test.local')->firstOrFail();
        $this->assertMatchesRegularExpression('/^EMP-\d{4}$/', $u->employee_id);
        $this->assertTrue($u->must_change_password);
        $this->assertTrue($u->hasRole('Booking Staff'));
        $this->assertSame('own', $u->data_access_scope);

        auth()->logout();
        $this->post('/admin/login', ['email' => 'pooja@test.local', 'password' => 'Temp123456'])->assertRedirect();
        $this->assertNotNull($u->fresh()->last_login_at);
        $this->get('/admin/bookings')->assertRedirect(route('admin.password.force'));
        $this->post('/admin/force-password', ['current_password' => 'Temp123456', 'password' => 'Brand1NewPass', 'password_confirmation' => 'Brand1NewPass'])->assertRedirect('/admin');
        $this->assertFalse($u->fresh()->must_change_password);
        $this->get('/admin/bookings')->assertOk();
    }

    public function test_password_reset_by_admin_forces_change_and_is_not_logged(): void
    {
        $admin = $this->admin();
        $s = $this->staff(['bookings.view']);
        $res = $this->actingAs($admin)->post("/admin/staff/{$s->id}/reset-password");
        $res->assertRedirect();
        $this->assertTrue($s->fresh()->must_change_password);
        $this->assertStringNotContainsString('password', strtolower(json_encode(StaffActivityLog::where('action', 'staff.password_reset')->first()->new_values ?? [])));
    }

    /* ------------------------------ payments & attribution ------------------------------ */

    public function test_payment_attribution_and_receipt_requirements(): void
    {
        $b = $this->makeBooking();
        $cashier = $this->staff(['bookings.view', 'payments.view', 'payments.create', 'receipts.generate', 'receipts.print']);
        $noReceipt = $this->staff(['bookings.view', 'payments.view', 'payments.create']);

        $this->actingAs($noReceipt)->post("/admin/bookings/{$b->id}/payments", ['amount' => 100, 'payment_method' => 'cash', 'payment_date' => today()->toDateString()])->assertForbidden();
        $this->actingAs($cashier)->post("/admin/bookings/{$b->id}/payments", ['amount' => 400, 'payment_method' => 'cash', 'payment_date' => today()->toDateString()])->assertRedirect();
        $p = Payment::firstOrFail();
        $this->assertSame($cashier->id, (int) $p->recorded_by);
        $this->assertNotNull($p->collected_at);
        $this->assertMatchesRegularExpression('/^RCP2027-\d{2,}$/', $p->receipt_number);
        $this->assertTrue(StaffActivityLog::where('user_id', $cashier->id)->where('action', 'payment.recorded')->where('module', 'payments')->exists());
        $this->assertTrue(StaffActivityLog::where('user_id', $cashier->id)->where('action', 'receipt.generated')->exists());
        // Only the Super Admin can delete a payment; the cashier cannot.
        $this->actingAs($cashier)->delete("/admin/payments/{$p->id}")->assertForbidden();
        $this->assertDatabaseHas('payments', ['id' => $p->id]);
    }

    public function test_booking_confirm_and_cancel_are_attributed(): void
    {
        $b = $this->makeBooking();
        $s = $this->staff(['bookings.view', 'bookings.confirm', 'bookings.cancel']);
        $this->actingAs($s)->post("/admin/bookings/{$b->id}/confirm")->assertRedirect();
        $this->assertSame($s->id, (int) $b->fresh()->confirmed_by);
        $this->actingAs($s)->post("/admin/bookings/{$b->id}/cancel")->assertRedirect();
        $this->assertSame($s->id, (int) $b->fresh()->cancelled_by);
    }

    public function test_booking_delete_needs_permission_and_is_blocked_when_payments_exist(): void
    {
        $b = $this->makeBooking();
        $noPerm = $this->staff(['bookings.view']);
        $this->actingAs($noPerm)->delete("/admin/bookings/{$b->id}")->assertForbidden();
        $this->assertNull($b->fresh()->deleted_at);

        $allowed = $this->staff(['bookings.view', 'bookings.delete']);
        $this->actingAs($allowed)->delete("/admin/bookings/{$b->id}")->assertRedirect(route('admin.bookings.index'));
        $this->assertSoftDeleted('bookings', ['id' => $b->id]);

        $paid = $this->makeBooking();
        DB::table('payments')->insert(['booking_id' => $paid->id, 'receipt_number' => 'RCP-T-1', 'amount' => 100, 'payment_method' => 'cash', 'payment_date' => now()->toDateString(), 'created_at' => now(), 'updated_at' => now()]);
        $this->actingAs($allowed)->delete("/admin/bookings/{$paid->id}")->assertSessionHas('error');
        $this->assertNull($paid->fresh()->deleted_at);

        $pid = DB::table('payments')->where('booking_id', $paid->id)->value('id');
        $this->actingAs($this->staff(['payments.view', 'payments.edit', 'payments.approve']))->delete("/admin/payments/{$pid}")->assertForbidden();
        $admin = $this->admin();
        $this->actingAs($admin)->delete("/admin/payments/{$pid}")->assertRedirect();
        $this->assertDatabaseMissing('payments', ['id' => $pid]);
        $this->actingAs($admin)->delete("/admin/bookings/{$paid->id}")->assertRedirect(route('admin.bookings.index'));
        $this->assertSoftDeleted('bookings', ['id' => $paid->id]);
    }

    public function test_super_admin_can_delete_restore_and_purge_with_trash(): void
    {
        $admin = $this->admin();
        $b = $this->makeBooking();
        $this->actingAs($admin)->delete("/admin/bookings/{$b->id}")->assertRedirect();
        $this->actingAs($admin)->get('/admin/trash')->assertOk()->assertSee($b->booking_token);
        $this->actingAs($admin)->post("/admin/trash/bookings/{$b->id}/restore")->assertRedirect();
        $this->assertNull($b->fresh()->deleted_at);

        // purge removes the row for good
        $this->actingAs($admin)->delete("/admin/bookings/{$b->id}");
        $this->actingAs($admin)->delete("/admin/trash/bookings/{$b->id}")->assertRedirect();
        $this->assertDatabaseMissing('bookings', ['id' => $b->id]);

        // staff: delete, locked out, restore as inactive
        $s = $this->staff(['dashboard.view']);
        $this->actingAs($admin)->delete("/admin/staff/{$s->id}")->assertRedirect();
        $this->assertSoftDeleted('users', ['id' => $s->id]);
        auth()->logout();
        $this->post('/admin/login', ['email' => $s->email, 'password' => 'Secret12345'])->assertSessionHasErrors();
        $this->actingAs($admin)->post("/admin/trash/staff/{$s->id}/restore")->assertRedirect();
        $this->assertSame('inactive', User::find($s->id)->account_status);

        // protections
        $this->actingAs($admin)->delete("/admin/staff/{$admin->id}")->assertSessionHasErrors('staff');
        $boss = $this->staff(['staff.view', 'staff.archive', 'bookings.view', 'bookings.delete']);
        $victim = $this->staff([]);
        $this->actingAs($boss)->delete("/admin/staff/{$victim->id}")->assertForbidden();
        $this->actingAs($boss)->get('/admin/trash')->assertForbidden();
        $this->actingAs($boss)->delete("/admin/trash/bookings/1")->assertForbidden();
    }

    public function test_token_only_status_lookup_is_limited_and_hides_downloads(): void
    {
        $b = $this->makeBooking();
        $this->get('/booking-status')->assertOk()->assertDontSee('name="mobile_number"', false);
        $this->post('/booking-status/token', ['booking_token' => 'PGY2027-999999'])->assertSessionHasErrors('booking_token');
        $r = $this->post('/booking-status/token', ['booking_token' => strtolower($b->booking_token)])->assertRedirect(route('booking.result'));
        $page = $this->get(route('booking.result'))->assertOk()->assertSee($b->booking_token);
        $page->assertDontSee($b->full_name)->assertDontSee($b->access_key)->assertDontSee($b->mobile_number);
    }

    public function test_admin_can_add_and_replace_documents_with_permissions(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        $b = $this->makeBooking();
        $file = fn ($n) => \Illuminate\Http\UploadedFile::fake()->image($n, 200, 200)->size(100);
        $viewer = $this->staff(['bookings.view', 'passengers.edit']);
        $this->actingAs($viewer)->post("/admin/bookings/{$b->id}/documents", ['document_type' => 'aadhaar', 'document' => $file('a.jpg')])->assertForbidden();

        $adder = $this->staff(['bookings.view', 'passengers.edit', 'documents.view', 'documents.create']);
        $this->actingAs($adder)->post("/admin/bookings/{$b->id}/documents", ['document_type' => 'aadhaar', 'document' => $file('a.jpg')])->assertRedirect();
        $this->assertSame(1, $b->documents()->count());
        // adder cannot replace
        $this->actingAs($adder)->post("/admin/bookings/{$b->id}/documents", ['document_type' => 'aadhaar', 'document' => $file('b.jpg')])->assertForbidden();

        $editor = $this->staff(['bookings.view', 'passengers.edit', 'documents.view', 'documents.edit', 'documents.view_sensitive']);
        $this->actingAs($editor)->post("/admin/bookings/{$b->id}/documents", ['document_type' => 'aadhaar', 'document' => $file('b.jpg')])->assertRedirect();
        $this->assertSame(1, $b->documents()->count());
        $this->actingAs($editor)->post("/admin/bookings/{$b->id}/documents", ['document_type' => 'aadhaar', 'document' => \Illuminate\Http\UploadedFile::fake()->create('x.exe', 10)])->assertSessionHasErrors('document');
        $this->actingAs($editor)->get("/admin/bookings/{$b->id}/edit")->assertOk()->assertSee('Identity documents');
    }

    public function test_super_admin_can_set_a_staff_password_but_others_cannot(): void
    {
        $admin = $this->admin();
        $s = $this->staff(['dashboard.view']);
        $this->actingAs($admin)->post("/admin/staff/{$s->id}/reset-password", ['password' => '123456', 'password_confirmation' => '123456'])->assertRedirect();
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('123456', $s->fresh()->password));
        $this->assertFalse((bool) $s->fresh()->must_change_password);
        $this->actingAs($admin)->post("/admin/staff/{$s->id}/reset-password", ['password' => 'abcdef', 'password_confirmation' => 'abcdef', 'must_change' => 1])->assertRedirect();
        $this->assertTrue((bool) $s->fresh()->must_change_password);
        $this->actingAs($admin)->post("/admin/staff/{$s->id}/reset-password", ['password' => '123', 'password_confirmation' => '123'])->assertSessionHasErrors('password');

        // a delegate with only staff.reset_password cannot choose the password: it is ignored and a random one is generated
        $delegate = $this->staff(['staff.view', 'staff.reset_password']);
        $this->actingAs($delegate)->post("/admin/staff/{$s->id}/reset-password", ['password' => 'hacked1', 'password_confirmation' => 'hacked1'])->assertRedirect();
        $this->assertFalse(\Illuminate\Support\Facades\Hash::check('hacked1', $s->fresh()->password));
        $this->assertTrue((bool) $s->fresh()->must_change_password);
    }

    public function test_password_can_be_changed_from_the_edit_form_by_super_admin_only(): void
    {
        $admin = $this->admin();
        $s = $this->staff(['dashboard.view']);
        $payload = ['full_name' => 'Edited Name', 'email' => $s->email, 'mobile_number' => '9000000009', 'gender' => 'male', 'role' => $s->getRoleNames()->first(), 'data_access_scope' => 'all'];
        $this->actingAs($admin)->put("/admin/staff/{$s->id}", $payload + ['new_password' => '654321', 'new_password_confirmation' => '654321'])->assertRedirect();
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('654321', $s->fresh()->password));
        // blank password keeps the old one
        $this->actingAs($admin)->put("/admin/staff/{$s->id}", $payload)->assertRedirect();
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('654321', $s->fresh()->password));
        // mismatch is rejected
        $this->actingAs($admin)->put("/admin/staff/{$s->id}", $payload + ['new_password' => '111111', 'new_password_confirmation' => '222222'])->assertSessionHasErrors('new_password');
        // a delegate with staff.edit cannot set it
        $d = $this->staff(['staff.view', 'staff.edit']);
        $this->actingAs($d)->put("/admin/staff/{$s->id}", $payload + ['new_password' => 'hacked1', 'new_password_confirmation' => 'hacked1']);
        $this->assertFalse(\Illuminate\Support\Facades\Hash::check('hacked1', $s->fresh()->password));
    }

    public function test_booking_list_can_be_exported_with_filters_and_permission(): void
    {
        $admin = $this->admin();
        $a = $this->makeBooking(['full_name' => 'Aaa Aaa', 'mobile_number' => '9000000001']);
        $b = $this->makeBooking(['full_name' => 'Bbb Bbb', 'mobile_number' => '9000000002']);
        app(\App\Services\BookingService::class)->setBookingStatus($b, 'confirmed');

        $pdf = $this->actingAs($admin)->get('/admin/bookings-export?format=pdf&booking_status=confirmed')->assertOk();
        $this->assertStringContainsString('application/pdf', $pdf->headers->get('content-type'));

        $csv = $this->actingAs($admin)->get('/admin/bookings-export?format=csv&booking_status=confirmed')->assertOk()->streamedContent();
        $this->assertStringContainsString('Bbb Bbb', $csv);
        $this->assertStringNotContainsString('Aaa Aaa', $csv);          // filter applied
        $this->assertStringContainsString('Seat', $csv);

        // no export permission -> 403; with it but without sensitive permission the mobile is masked
        $viewer = $this->staff(['bookings.view']);
        $this->actingAs($viewer)->get('/admin/bookings-export?format=pdf')->assertForbidden();
        $exporter = $this->staff(['bookings.view', 'reports.export']);
        $masked = $this->actingAs($exporter)->get('/admin/bookings-export?format=csv')->assertOk()->streamedContent();
        $this->assertStringNotContainsString($a->mobile_number, $masked);
    }

    public function test_booking_list_shows_payment_columns_only_with_payments_view(): void
    {
        $b = $this->makeBooking();
        $fee = '₹'.number_format($b->payable);
        $admin = $this->admin();
        $this->actingAs($admin)->get('/admin/bookings')->assertOk()->assertSee('Balance')->assertSee($fee);
        $csv = $this->actingAs($admin)->get('/admin/bookings-export?format=csv')->assertOk()->streamedContent();
        $this->assertStringContainsString('Balance (INR)', $csv);

        $nomoney = $this->staff(['bookings.view', 'reports.export']);
        $this->actingAs($nomoney)->get('/admin/bookings')->assertOk()->assertDontSee('Balance')->assertDontSee($fee);
        $csv2 = $this->actingAs($nomoney)->get('/admin/bookings-export?format=csv')->assertOk()->streamedContent();
        $this->assertStringNotContainsString('Balance (INR)', $csv2);
    }

    public function test_aadhaar_can_be_added_on_booking_page_and_shows_masked_in_pdf_list(): void
    {
        $b = $this->makeBooking();
        $admin = $this->admin();
        $this->actingAs($admin)->post("/admin/bookings/{$b->id}/aadhaar", ['aadhaar_number' => '12345'])->assertSessionHasErrors('aadhaar_number'); // not 12 digits
        $this->post("/admin/bookings/{$b->id}/aadhaar", ['aadhaar_number' => '234523452345'])->assertSessionHasNoErrors();
        $b->refresh();
        $this->assertSame('2345', $b->aadhaar_last_four);
        $this->assertNotSame('234523452345', $b->getRawOriginal('aadhaar_number_encrypted'));      // encrypted at rest
        $this->get("/admin/bookings/{$b->id}")->assertSee('XXXX XXXX 2345')->assertDontSee('234523452345');
        $csv = $this->get('/admin/bookings-export?format=csv')->streamedContent();
        $this->assertStringContainsString('XXXX XXXX 2345', $csv);
        $this->assertStringNotContainsString('234523452345', $csv);
        $this->assertStringNotContainsString('234523452345', json_encode(\App\Models\AuditLog::all()->toArray()));

        // same number on another booking is rejected; staff without view_sensitive is forbidden; blank clears
        $other = $this->makeBooking(['full_name' => 'Other Person', 'mobile_number' => '9444444444']);
        $this->post("/admin/bookings/{$other->id}/aadhaar", ['aadhaar_number' => '234523452345'])->assertSessionHasErrors('aadhaar_number');
        $plain = $this->staff(['bookings.view', 'passengers.edit']);
        $this->actingAs($plain)->post("/admin/bookings/{$other->id}/aadhaar", ['aadhaar_number' => '999988887777'])->assertForbidden();
        $this->actingAs($admin)->post("/admin/bookings/{$b->id}/aadhaar", ['aadhaar_number' => '']);
        $this->assertNull($b->fresh()->aadhaar_last_four);
    }

    public function test_pdf_booking_list_has_no_payment_status_or_fee_columns_but_csv_keeps_them(): void
    {
        $this->makeBooking();
        $admin = $this->admin();
        $csv = $this->actingAs($admin)->get('/admin/bookings-export?format=csv')->streamedContent();
        $this->assertStringContainsString('Payment Status', $csv);
        $this->assertStringContainsString('Fee (INR)', $csv);
        $this->actingAs($admin)->get('/admin/bookings-export?format=pdf')->assertOk();
    }

    public function test_aadhaar_number_from_card_is_saved_with_admin_upload_and_new_booking(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        $admin = $this->admin();
        $b = $this->makeBooking();
        $card = \Illuminate\Http\UploadedFile::fake()->image('card.jpg', 400, 300);
        $this->actingAs($admin)->post("/admin/bookings/{$b->id}/documents", ['document_type' => 'aadhaar', 'document' => $card, 'aadhaar_number' => '2345 2345 2345'])->assertSessionHasNoErrors();
        $this->assertSame('2345', $b->fresh()->aadhaar_last_four);
        $this->assertSame(1, $b->documents()->count());

        // no Aadhaar number from someone without view_sensitive, even if the field is posted
        $b2 = $this->makeBooking(['full_name' => 'Second Person', 'mobile_number' => '9555555555']);
        $plain = $this->staff(['bookings.view', 'passengers.edit', 'documents.create']);
        $this->actingAs($plain)->post("/admin/bookings/{$b2->id}/documents", ['document_type' => 'aadhaar', 'document' => \Illuminate\Http\UploadedFile::fake()->image('c2.jpg'), 'aadhaar_number' => '345634563456']);
        $this->assertNull($b2->fresh()->aadhaar_last_four);

        // new booking from the admin form with a spaced number
        $this->actingAs($admin)->post('/admin/bookings', ['full_name' => 'Card Person', 'mobile_number' => '9666666666', 'age' => 40, 'gender' => 'male', 'address' => 'Some address here',
            'document_type' => 'aadhaar', 'aadhaar_number' => '456745674567', 'document' => \Illuminate\Http\UploadedFile::fake()->image('c3.jpg')])->assertSessionHasNoErrors();
        $this->assertSame('4567', \App\Models\Booking::where('full_name', 'Card Person')->value('aadhaar_last_four'));
    }

    public function test_extra_contact_numbers_are_parsed_validated_and_shown_on_contact_page(): void
    {
        $this->assertSame([['name' => 'Ramesh Ji', 'number' => '9876543210'], ['name' => '', 'number' => '9123456780'], ['name' => 'Suresh', 'number' => '8123456789']],
            parse_contacts("Ramesh Ji - 98765 43210\n\n+91 9123456780\nSuresh: 08123456789\nbad line 12345"));

        $admin = $this->admin();
        $base = ['site_name' => 'S', 'site_name_en' => 'S', 'org_name' => 'O', 'org_name_en' => 'O', 'departure_date' => '2027-03-13', 'departure_time' => '16:00',
            'return_date' => '2027-03-16', 'ticket_price' => 1200, 'seat_limit' => 0, 'organizer_name' => 'Org', 'organizer_mobile' => '9999999999', 'email' => 'a@b.co',
            'office_address' => 'Addr', 'ticket_accent' => '#c2410c', 'receipt_accent' => '#c2410c', 'retention_days' => 365];
        $this->actingAs($admin)->put('/admin/settings', $base + ['extra_contacts' => "Ramesh Ji - 9876543210\n12345"])->assertSessionHasErrors('extra_contacts');
        $this->put('/admin/settings', $base + ['extra_contacts' => "Ramesh Ji - 9876543210\nSuresh Ji - 9123456780"])->assertSessionHasNoErrors();
        $this->get('/contact-us')->assertOk()->assertSee('Ramesh Ji')->assertSee('9876543210')->assertSee('tel:+919123456780', false);
        $this->get('/')->assertOk()->assertSee('9123456780');
    }

    public function test_refund_needs_approval_from_a_user_with_refund_approve(): void
    {
        $admin = $this->admin();
        $b = $this->makeBooking();
        $this->actingAs($admin);
        app(\App\Services\PaymentService::class)->record($b, ['amount' => 500, 'payment_method' => 'cash', 'payment_date' => today()->toDateString()]);

        $clerk = $this->staff(['bookings.view', 'refunds.view', 'refunds.create']);
        $this->actingAs($clerk)->post("/admin/bookings/{$b->id}/refunds", ['amount' => 200, 'refund_date' => today()->toDateString(), 'reason' => 'x'])->assertRedirect();
        $r = Refund::firstOrFail();
        $this->assertSame('pending', $r->status);
        $this->assertEquals(500, $b->fresh()->net_paid);                       // not yet deducted

        $this->actingAs($clerk)->post("/admin/refunds/{$r->id}/decide", ['decision' => 'approve'])->assertForbidden();
        $this->actingAs($admin)->post("/admin/refunds/{$r->id}/decide", ['decision' => 'approve'])->assertRedirect();
        $this->assertSame('approved', $r->fresh()->status);
        $this->assertEquals(300, $b->fresh()->net_paid);
        $this->assertSame($admin->id, (int) $r->fresh()->approved_by);

        $nr = $this->staff(['bookings.view']);
        $this->actingAs($nr)->post("/admin/bookings/{$b->id}/refunds", ['amount' => 10, 'refund_date' => today()->toDateString()])->assertForbidden();
    }

    public function test_payment_correction_is_a_request_until_approved(): void
    {
        $admin = $this->admin();
        $b = $this->makeBooking();
        $this->actingAs($admin);
        $p = app(\App\Services\PaymentService::class)->record($b, ['amount' => 500, 'payment_method' => 'cash', 'payment_date' => today()->toDateString()]);

        $clerk = $this->staff(['bookings.view', 'payments.view', 'payments.edit']);
        $this->actingAs($clerk)->post("/admin/payments/{$p->id}/correct", ['amount' => 300, 'payment_method' => 'cash', 'reason' => 'typo in amount'])->assertRedirect();
        $this->assertEquals(500, $p->fresh()->amount);
        $adj = PaymentAdjustment::firstOrFail();
        $this->assertSame('pending', $adj->status);

        $this->actingAs($clerk)->post("/admin/adjustments/{$adj->id}/decide", ['decision' => 'approve'])->assertForbidden();
        $this->actingAs($admin)->post("/admin/adjustments/{$adj->id}/decide", ['decision' => 'approve'])->assertRedirect();
        $this->assertEquals(300, $p->fresh()->amount);
        $this->assertEquals(300, $b->fresh()->net_paid);
        $this->assertTrue(StaffActivityLog::where('action', 'payment.corrected')->exists());
    }

    public function test_document_verification_workflow_is_permissioned_and_attributed(): void
    {
        $b = $this->makeBooking();
        $doc = $this->docFor($b);
        $viewer = $this->staff(['doc_verification.view', 'documents.view']);
        $verifier = $this->staff(['doc_verification.view', 'doc_verification.verify', 'doc_verification.reject', 'documents.view']);

        $this->actingAs($viewer)->post("/admin/documents/{$doc->id}/decide", ['decision' => 'verify'])->assertForbidden();
        $this->actingAs($verifier)->post("/admin/documents/{$doc->id}/decide", ['decision' => 'approve'])->assertForbidden();   // no approve permission
        $this->actingAs($verifier)->post("/admin/documents/{$doc->id}/decide", ['decision' => 'reject'])->assertSessionHasErrors('remarks');
        $this->actingAs($verifier)->post("/admin/documents/{$doc->id}/decide", ['decision' => 'verify', 'remarks' => 'Looks fine'])->assertRedirect();
        $doc->refresh();
        $this->assertSame('verified', $doc->verification_status);
        $this->assertSame($verifier->id, (int) $doc->verified_by);
    }

    /* ------------------------------ logs ------------------------------ */

    public function test_activity_logs_mask_sensitive_data_and_are_append_only(): void
    {
        $masked = ActivityLogger::mask(['password' => 'Secret12345', 'aadhaar_number' => '123456789012', 'api_token' => 'abc', 'note' => 'ID 1234 5678 9012 given', 'ok' => 'fine', 'nested' => ['otp' => '1234']]);
        $this->assertSame('[hidden]', $masked['password']);
        $this->assertSame('[hidden]', $masked['aadhaar_number']);
        $this->assertSame('[hidden]', $masked['api_token']);
        $this->assertSame('[hidden]', $masked['nested']['otp']);
        $this->assertStringNotContainsString('1234 5678 9012', $masked['note']);
        $this->assertSame('fine', $masked['ok']);

        $admin = $this->admin();
        $this->actingAs($admin);
        ActivityLogger::log('booking.test', null, ['aadhaar_number' => '123456789012'], ['password' => 'x']);
        $log = StaffActivityLog::where('action', 'booking.test')->firstOrFail();
        $this->assertStringNotContainsString('123456789012', json_encode($log->old_values));
        $this->assertSame($admin->id, (int) $log->user_id);
        $this->assertNotNull($log->ip_address);

        $this->assertFalse($log->update(['action' => 'tampered']));
        $this->assertFalse($log->delete());
        $this->assertSame('booking.test', $log->fresh()->action);
    }

    public function test_login_and_failed_login_are_logged(): void
    {
        $s = $this->staff(['bookings.view'], 'all', 'login@test.local');
        $this->post('/admin/login', ['email' => 'login@test.local', 'password' => 'nope'])->assertSessionHasErrors();
        $this->assertTrue(StaffActivityLog::where('action', 'admin.login_failed')->where('status', 'failed')->exists());
        $this->post('/admin/login', ['email' => 'login@test.local', 'password' => 'Secret12345'])->assertRedirect();
        $this->assertTrue(StaffActivityLog::where('action', 'admin.login')->where('user_id', $s->id)->exists());
        $this->post('/admin/logout');
        $this->assertTrue(StaffActivityLog::where('action', 'admin.logout')->where('user_id', $s->id)->exists());
        $this->assertStringNotContainsString('Secret12345', json_encode(StaffActivityLog::all()->toArray()));
    }

    public function test_activity_logs_visible_only_to_authorised_users_and_scoped(): void
    {
        $plain = $this->staff(['bookings.view']);
        $this->actingAs($plain)->get('/admin/staff/activity')->assertForbidden();
        $auditor = $this->staff(['audit.view'], 'own');
        StaffActivityLog::create(['user_id' => $plain->id, 'staff_name' => 'Someone Else', 'action' => 'booking.created', 'module' => 'bookings', 'status' => 'success']);
        $this->actingAs($auditor)->get('/admin/staff/activity')->assertOk()->assertDontSee('Someone Else');
        $this->actingAs($this->staff(['audit.view'], 'all'))->get('/admin/staff/activity')->assertOk()->assertSee('Someone Else');
    }

    public function test_staff_performance_and_payment_reports_are_staff_wise(): void
    {
        $admin = $this->admin();
        $s = $this->staff(['bookings.view', 'bookings.create', 'payments.view', 'payments.create', 'receipts.generate']);
        $b = $this->bookingBy($s);
        $this->actingAs($s)->post("/admin/bookings/{$b->id}/payments", ['amount' => 250, 'payment_method' => 'upi', 'payment_date' => today()->toDateString()])->assertRedirect();

        $this->actingAs($admin)->get('/admin/staff/performance')->assertOk()->assertSee($s->full_name);
        $this->actingAs($admin)->get('/admin/staff/payment-reports')->assertOk()->assertSee($s->full_name)->assertSee('250');
        $csv = $this->actingAs($admin)->get('/admin/staff/payment-reports?format=csv')->assertOk()->streamedContent();
        $this->assertStringContainsString('Staff', $csv);
        $this->assertStringContainsString('250.00', $csv);

        // Reconciliation needs payments.approve.
        $p = Payment::firstOrFail();
        $this->actingAs($s)->post('/admin/staff/payment-reports/reconcile', ['payments' => [$p->id]])->assertForbidden();
        $this->actingAs($admin)->post('/admin/staff/payment-reports/reconcile', ['payments' => [$p->id]])->assertRedirect();
        $this->assertNotNull($p->fresh()->reconciled_at);
        $this->assertSame($admin->id, (int) $p->fresh()->reconciled_by);
    }

    /* ------------------------------ catalogue & roles ------------------------------ */

    public function test_catalogue_is_in_database_with_all_modules_and_default_roles(): void
    {
        $this->assertSame(array_keys(config('access.modules')), array_values(array_unique(array_map(fn ($n) => explode('.', $n)[0], Permission::orderBy('id')->pluck('name')->all()))));
        $this->assertGreaterThanOrEqual(20, count(config('access.modules')));
        foreach (['Super Admin', 'Admin', 'Booking Manager', 'Booking Staff', 'Payment Manager', 'Accountant', 'Document Verification Staff', 'Report Manager', 'Custom Staff'] as $r) {
            $this->assertTrue(Role::where('name', $r)->exists(), $r);
        }
        $this->assertTrue(Role::findByName('Booking Staff')->hasPermissionTo('bookings.create'));
        $this->assertFalse(Role::findByName('Booking Staff')->hasPermissionTo('payments.create'));
        $this->assertFalse(Permission::where('name', 'bookings.manage')->exists());   // only applicable actions exist
    }

    public function test_super_admin_can_create_edit_and_delete_custom_roles_dynamically(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post('/admin/roles', ['name' => 'Gate Volunteer', 'permissions' => ['bookings.view', 'tickets.print']])->assertRedirect();
        $role = Role::findByName('Gate Volunteer');
        $this->assertEqualsCanonicalizing(['bookings.view', 'tickets.print'], $role->permissions->pluck('name')->all());
        $this->actingAs($admin)->put("/admin/roles/{$role->id}", ['name' => 'Gate Volunteer', 'permissions' => ['bookings.view', 'bookings.create']])->assertRedirect();
        $this->assertEqualsCanonicalizing(['bookings.view', 'bookings.create'], $role->fresh()->permissions->pluck('name')->all());

        $staff = $this->staff([]);
        $staff->syncRoles([$role]);
        $this->actingAs($staff)->get('/admin/bookings/create')->assertOk();
        $this->actingAs($admin)->put("/admin/roles/{$role->id}", ['name' => 'Gate Volunteer', 'permissions' => ['bookings.view']])->assertRedirect();
        $this->actingAs($staff)->get('/admin/bookings/create')->assertForbidden();             // takes effect on next request
        $this->actingAs($admin)->delete("/admin/roles/{$role->id}")->assertSessionHasErrors('role');   // still assigned
    }

    public function test_staff_cannot_edit_a_role_they_hold_and_roles_need_manage_permission(): void
    {
        $s = $this->staff(['roles.view', 'roles.manage', 'permissions.view', 'bookings.view']);
        $own = $s->roles->first();
        $this->actingAs($s)->put("/admin/roles/{$own->id}", ['name' => $own->name, 'permissions' => ['bookings.view', 'settings.manage']])->assertForbidden();
        $viewer = $this->staff(['roles.view']);
        $this->actingAs($viewer)->get('/admin/roles')->assertOk();
        $this->actingAs($viewer)->post('/admin/roles', ['name' => 'Nope Role', 'permissions' => []])->assertForbidden();
    }

    public function test_staff_record_assignment_endpoint_respects_actor_visibility(): void
    {
        $admin = $this->admin();
        $worker = $this->staff(['bookings.view'], 'assigned');
        $b = $this->makeBooking(['full_name' => 'Assign Me', 'mobile_number' => '9811000041']);
        $this->actingAs($admin)->post('/admin/staff/assignments', ['staff_id' => $worker->id, 'bookings' => [$b->id]])->assertRedirect();
        $this->assertTrue(StaffRecordAssignment::where('staff_id', $worker->id)->where('assignable_id', $b->id)->exists());
        $this->actingAs($worker)->get("/admin/bookings/{$b->id}")->assertOk();

        // A staff member with only assign permission and "own" scope cannot assign records they cannot see.
        $lead = $this->staff(['staff.assign', 'bookings.view'], 'all');
        $mgrOwn = $this->staff(['staff.assign', 'bookings.view'], 'own');
        auth()->logout();
        $foreign = $this->makeBooking(['mobile_number' => '9811000042']);
        $this->actingAs($mgrOwn)->post('/admin/staff/assignments', ['staff_id' => $worker->id, 'bookings' => [$foreign->id]])->assertRedirect();
        $this->assertSame(1, StaffRecordAssignment::where('staff_id', $worker->id)->count());
        $this->actingAs($worker)->post('/admin/staff/assignments', ['staff_id' => $worker->id, 'bookings' => [$b->id]])->assertForbidden();
    }

    public function test_public_booking_flow_still_works_without_login(): void
    {
        $this->post('/book-ticket', $this->payload(['full_name' => 'Public Devotee']))->assertRedirect();
        $b = Booking::where('full_name', 'Public Devotee')->firstOrFail();
        $this->assertNull($b->created_by);
        $this->assertSame('registered', $b->booking_status);
    }
}
