<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Payment;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminPaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Setting::set('ticket_price', '1000');
    }

    public function test_admin_routes_require_login(): void
    {
        foreach (['/admin', '/admin/bookings', '/admin/payments', '/admin/reports', '/admin/settings', '/admin/audit-logs', '/admin/documents'] as $url) {
            $this->get($url)->assertRedirect('/admin/login');
        }
    }

    public function test_login_logout_and_wrong_password(): void
    {
        $this->admin();
        $this->post('/admin/login', ['email' => 'admin@test.local', 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->post('/admin/login', ['email' => 'admin@test.local', 'password' => 'Secret12345'])->assertRedirect('/admin');
        $this->get('/admin')->assertOk()->assertSee('Dashboard');
        $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_login_is_rate_limited(): void
    {
        $this->admin();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/login', ['email' => 'admin@test.local', 'password' => 'bad'.$i]);
        }
        $this->post('/admin/login', ['email' => 'admin@test.local', 'password' => 'Secret12345'])->assertSessionHasErrors('email');
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_partial_then_full_payment_with_receipts(): void
    {
        $admin = $this->admin();
        $b = $this->makeBooking();
        $this->actingAs($admin);

        $this->post(route('admin.payments.store', $b), ['amount' => 400, 'payment_method' => 'cash', 'payment_date' => today()->toDateString()])->assertRedirect();
        $b->refresh();
        $this->assertSame('partial', $b->payment_status);
        $this->assertEquals(600, $b->balance);
        $p1 = Payment::firstOrFail();
        $this->assertSame('RCP2027-01', $p1->receipt_number);

        $this->post(route('admin.payments.store', $b), ['amount' => 600, 'payment_method' => 'upi', 'transaction_reference' => 'UTR123', 'payment_date' => today()->toDateString()])->assertRedirect();
        $b->refresh();
        $this->assertSame('paid', $b->payment_status);
        $this->assertEquals(0, $b->balance);
        $this->assertSame(2, Payment::count());
        $this->assertSame('RCP2027-02', Payment::orderByDesc('id')->first()->receipt_number);
        // booking status is independent of payment status
        $this->assertSame('registered', $b->booking_status);

        $pdf = $this->get(route('admin.receipts.download', $p1));
        $pdf->assertOk();
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
        $this->assertDatabaseHas('audit_logs', ['action' => 'payment.recorded']);
    }

    public function test_overpayment_and_future_date_rejected(): void
    {
        $this->actingAs($this->admin());
        $b = $this->makeBooking();
        $this->post(route('admin.payments.store', $b), ['amount' => 1500, 'payment_method' => 'cash', 'payment_date' => today()->toDateString()])->assertSessionHasErrors('amount');
        $this->post(route('admin.payments.store', $b), ['amount' => 100, 'payment_method' => 'cash', 'payment_date' => today()->addDay()->toDateString()])->assertSessionHasErrors('payment_date');
        $this->post(route('admin.payments.store', $b), ['amount' => 100, 'payment_method' => 'bitcoin', 'payment_date' => today()->toDateString()])->assertSessionHasErrors('payment_method');
        $this->assertSame(0, Payment::count());
    }

    public function test_discount_refund_and_custom_fee(): void
    {
        $this->actingAs($this->admin());
        $b = $this->makeBooking();
        $this->post(route('admin.payments.fee', $b), ['ticket_amount' => 1200, 'discount_amount' => 200])->assertSessionHasNoErrors();
        $this->assertEquals(1000, $b->fresh()->payable);
        $this->post(route('admin.payments.store', $b), ['amount' => 1000, 'payment_method' => 'bank', 'payment_date' => today()->toDateString()]);
        $this->assertSame('paid', $b->fresh()->payment_status);
        $this->post(route('admin.payments.refund', $b), ['amount' => 1000, 'refund_date' => today()->toDateString(), 'reason' => 'Cancelled']);
        $this->assertSame('refunded', $b->fresh()->payment_status);
        $this->post(route('admin.payments.refund', $b), ['amount' => 1, 'refund_date' => today()->toDateString()])->assertSessionHasErrors('amount');
    }

    public function test_booking_status_changes_are_logged_and_independent(): void
    {
        $this->actingAs($this->admin());
        $b = $this->makeBooking();
        $this->post(route('admin.bookings.confirm', $b));
        $this->assertSame('confirmed', $b->fresh()->booking_status);
        $this->assertSame('pending', $b->fresh()->payment_status);
        $this->post(route('admin.bookings.cancel', $b));
        $this->assertSame('cancelled', $b->fresh()->booking_status);
        $this->assertSame(3, $b->histories()->where('type', 'booking')->count());
        $this->post(route('admin.payments.store', $b), ['amount' => 100, 'payment_method' => 'cash', 'payment_date' => today()->toDateString()])->assertSessionHasErrors('amount');
    }

    public function test_search_filter_and_listing(): void
    {
        $this->actingAs($this->admin());
        $this->makeBooking(['full_name' => 'Unique Person', 'mobile_number' => '9222222222']);
        $this->makeBooking(['full_name' => 'Other Person', 'mobile_number' => '9333333333', 'gender' => 'male']);
        $this->get('/admin/bookings?q=Unique')->assertSee('Unique Person')->assertDontSee('Other Person');
        $this->get('/admin/bookings?q=9333')->assertSee('Other Person')->assertDontSee('Unique Person');
        $this->get('/admin/bookings?q=PGY2027-01')->assertSee('Unique Person');
        $this->get('/admin/bookings?gender=male')->assertSee('Other Person')->assertDontSee('Unique Person');
        $this->get('/admin/bookings/list/confirmed')->assertOk();
        $this->get('/admin/payments')->assertOk();
        $this->get('/admin')->assertOk()->assertSee('Expected Revenue');
    }

    public function test_documents_are_private_and_access_is_logged(): void
    {
        Storage::fake('local');
        $admin = $this->admin();
        $b = app(\App\Services\BookingService::class)->create([
            'full_name' => 'Doc Holder', 'mobile_number' => '9444444444', 'age' => 30, 'gender' => 'male', 'address' => '1 Road Name, Town, State',
        ], UploadedFile::fake()->image('id.png'), true);
        $doc = $b->documents()->first();

        $this->get(route('admin.documents.show', $doc))->assertRedirect('/admin/login');
        $this->actingAs($admin)->get(route('admin.documents.show', $doc))->assertOk();
        $this->assertTrue(AuditLog::where('action', 'document.viewed')->exists());
        $this->get('/storage/'.$doc->private_file_path)->assertNotFound();
    }

    public function test_reports_export_without_full_aadhaar_and_prevent_csv_injection(): void
    {
        $this->actingAs($this->admin());
        $b = $this->makeBooking(['full_name' => '=HYPERLINK("http://evil")', 'aadhaar_number' => '123456789012', 'mobile_number' => '9555555555']);
        $csv = $this->get('/admin/reports/all?format=csv')->streamedContent();
        $this->assertStringContainsString($b->booking_token, $csv);
        $this->assertStringContainsString('XXXX XXXX 9012', $csv);
        $this->assertStringNotContainsString('123456789012', $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->get('/admin/reports/collection?format=html')->assertOk();
        $this->get('/admin/reports/paid?format=xlsx')->assertOk();
        $this->get('/admin/reports/all?format=pdf')->assertOk();
        $this->get('/admin/reports/passenger_list?format=print')->assertOk();
    }
}
