<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Services\PaymentService;
use App\Services\SmsSender;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicStatusAndTicketTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => DatabaseSeeder::class, '--no-interaction' => true]);
        Setting::set('ticket_price', '1000');
    }

    public function test_ticket_pdf_is_generated_and_hides_full_aadhaar(): void
    {
        $b = $this->makeBooking(['aadhaar_number' => '123456789012']);
        $res = $this->get(route('ticket.download', $b->access_key));
        $res->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $res->getContent());
        $this->assertStringNotContainsString('123456789012', $res->getContent());
        $this->get(route('ticket.print', $b->access_key))->assertOk();
        $this->get('/ticket/not-a-real-key/download')->assertNotFound();
    }

    public function test_receipt_only_exists_after_payment_and_is_scoped_to_booking(): void
    {
        $a = $this->makeBooking();
        $other = $this->makeBooking(['full_name' => 'Other Pax', 'mobile_number' => '9700000000']);
        $this->assertSame(0, $a->payments()->count());
        $p = app(PaymentService::class)->record($a, ['amount' => 500, 'payment_method' => 'cash', 'payment_date' => today()->toDateString()]);

        $this->get(route('receipt.download', [$a->access_key, $p->id]))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get(route('receipt.download', [$other->access_key, $p->id]))->assertNotFound(); // another passenger's key can't fetch it
    }

    public function test_status_lookup_requires_otp_and_does_not_leak(): void
    {
        $b = $this->makeBooking(['mobile_number' => '9811122233']);
        $sent = null;
        $this->mock(SmsSender::class, function ($m) use (&$sent) {
            $m->shouldReceive('send')->once()->andReturnUsing(function ($mobile, $msg) use (&$sent) {
                preg_match('/\d{6}/', $msg, $mm);
                $sent = $mm[0];
            });
        });

        // wrong mobile: same response, no OTP sent, never reaches result
        $this->post('/booking-status/otp', ['booking_token' => $b->booking_token, 'mobile_number' => '9000000000'])->assertRedirect('/booking-status');
        $this->post('/booking-status/verify', ['otp' => '123456'])->assertSessionHasErrors('otp');
        $this->get('/booking-status/result')->assertRedirect('/booking-status');

        $this->post('/booking-status/reset');
        $this->post('/booking-status/otp', ['booking_token' => $b->booking_token, 'mobile_number' => '9811122233'])->assertRedirect('/booking-status');
        $this->post('/booking-status/verify', ['otp' => '000000'])->assertSessionHasErrors('otp');
        $this->post('/booking-status/verify', ['otp' => $sent])->assertRedirect('/booking-status/result');
        $this->get('/booking-status/result')->assertOk()->assertSee($b->booking_token)->assertSee('शेष राशि');
    }

    public function test_result_never_shows_identity_data_and_private_link_works(): void
    {
        $b = $this->makeBooking(['aadhaar_number' => '123456789012']);
        $res = $this->get(route('booking.private', $b->access_key))->assertOk();
        $res->assertDontSee('123456789012')->assertDontSee('9012')->assertSee('भुगतान स्थिति');
        $this->get('/my-booking/'.str_repeat('x', 40))->assertNotFound();
    }

    public function test_status_lookup_is_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/booking-status/otp', ['booking_token' => 'PGY2027-0'.$i, 'mobile_number' => '9000000000']);
        }
        $this->post('/booking-status/otp', ['booking_token' => 'PGY2027-09', 'mobile_number' => '9000000000'])->assertStatus(429);
    }

    public function test_locale_switch_and_security_headers(): void
    {
        $this->get('/lang/en')->assertRedirect();
        $this->get('/')->assertSee('Book Yatra Ticket')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get('/lang/hi');
        $this->get('/')->assertSee('यात्रा टिकट बुक करें');
        $this->get('/thank-you/abc')->assertNotFound();
    }

    public function test_purge_command_removes_identity_data_after_retention(): void
    {
        $b = $this->makeBooking(['aadhaar_number' => '123456789012']);
        Setting::set('return_date', now()->subDays(400)->toDateString());
        $this->artisan('yatra:purge-personal-data')->assertSuccessful();
        $this->assertNull($b->fresh()->aadhaar_number_encrypted);
        $this->assertSame('9012', $b->fresh()->aadhaar_last_four);
    }

    public function test_create_admin_command(): void
    {
        $this->artisan('yatra:create-admin', ['--name' => 'Boss', '--email' => 'boss@test.local', '--password' => 'Strongpass123'])->assertSuccessful();
        $this->assertDatabaseHas('users', ['email' => 'boss@test.local', 'role' => 'super_admin']);
        $this->artisan('yatra:create-admin', ['--name' => 'Boss', '--email' => 'b2@test.local', '--password' => 'short'])->assertFailed();
    }
}
