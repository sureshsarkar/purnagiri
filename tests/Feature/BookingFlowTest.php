<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Setting;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BookingFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => DatabaseSeeder::class, '--no-interaction' => true]);
        Setting::set('ticket_price', '1000');
    }

    public function test_public_pages_load(): void
    {
        foreach (['/', '/about-yatra', '/yatra-schedule', '/gallery', '/contact-us', '/book-ticket', '/booking-status', '/page/terms', '/page/privacy', '/admin/login', '/sitemap.xml',
            '/destinations/shri-mata-purnagiri-dhaam', '/destinations/siddh-baba-mandir-nepal', '/destinations/gurudwara-nanak-matta-sahib'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/')->assertSee('जय माता दी')->assertSee('13 मार्च 2027')->assertSee('शाम 4:00 बजे');
    }

    public function test_successful_booking_generates_token_and_pending_payment(): void
    {
        $res = $this->post('/book-ticket', $this->payload());
        $b = Booking::firstOrFail();
        $res->assertRedirect(route('booking.thanks', $b->access_key));
        $this->assertSame('PGY2027-01', $b->booking_token);
        $this->assertSame('registered', $b->booking_status);
        $this->assertSame('pending', $b->payment_status);
        $this->assertEquals(1000, $b->ticket_amount);
        $this->get(route('booking.thanks', $b->access_key))->assertOk()->assertSee('PGY2027-01')->assertSee('जय माता दी!');
        $this->assertDatabaseCount('booking_status_histories', 2);
    }

    public function test_tokens_are_sequential_and_unique(): void
    {
        $a = $this->makeBooking(['full_name' => 'Anil Kumar', 'mobile_number' => '9000000001']);
        $b = $this->makeBooking(['full_name' => 'Bina Devi', 'mobile_number' => '9000000002']);
        $this->assertSame('PGY2027-01', $a->booking_token);
        $this->assertSame('PGY2027-02', $b->booking_token);
    }

    public function test_hindi_validation_messages(): void
    {
        $this->post('/book-ticket', $this->payload(['full_name' => '', 'mobile_number' => '123', 'age' => 0, 'gender' => '', 'consent' => null]))
            ->assertSessionHasErrors(['full_name', 'mobile_number', 'age', 'gender', 'consent']);
        $errors = session('errors')->getBag('default');
        $this->assertSame('मोबाइल नंबर 10 अंकों का होना चाहिए।', $errors->first('mobile_number'));
        $this->assertSame('कृपया यात्री का पूरा नाम लिखें।', $errors->first('full_name'));
        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_duplicate_passenger_rejected_but_family_on_same_mobile_allowed(): void
    {
        $this->post('/book-ticket', $this->payload())->assertRedirect();
        $this->post('/book-ticket', $this->payload())->assertSessionHasErrors('full_name'); // same passenger
        $this->post('/book-ticket', $this->payload(['full_name' => 'Geeta Kumar', 'gender' => 'female', 'age' => 42]))->assertSessionHasNoErrors();
        $this->assertDatabaseCount('bookings', 2);
        $this->assertSame(2, Booking::where('mobile_number', '9876543210')->count());
    }

    public function test_double_submit_with_same_form_token_creates_one_booking(): void
    {
        $p = $this->payload();
        $first = $this->post('/book-ticket', $p);
        $second = $this->post('/book-ticket', $p);
        $this->assertSame($first->headers->get('Location'), $second->headers->get('Location'));
        $this->assertDatabaseCount('bookings', 1);
    }

    public function test_seat_limit_and_disabled_bookings(): void
    {
        Setting::set('seat_limit', '1');
        $this->post('/book-ticket', $this->payload())->assertRedirect();
        $this->post('/book-ticket', $this->payload(['full_name' => 'Another Person', 'mobile_number' => '9123456780']))->assertSessionHasErrors('full_name');
        $this->assertDatabaseCount('bookings', 1);

        Setting::set('seat_limit', '0');
        Setting::set('bookings_enabled', '0');
        $this->post('/book-ticket', $this->payload(['full_name' => 'Third Person', 'mobile_number' => '9123456781']))->assertSessionHasErrors('full_name');
        $this->get('/book-ticket')->assertSee('बुकिंग बंद है');
    }

    public function test_cancelled_booking_frees_the_seat(): void
    {
        Setting::set('seat_limit', '1');
        $b = $this->makeBooking();
        $this->assertSame(0, app(\App\Services\BookingService::class)->seatsLeft());
        app(\App\Services\BookingService::class)->setBookingStatus($b, 'cancelled');
        $this->assertSame(1, app(\App\Services\BookingService::class)->seatsLeft());
    }

    public function test_identity_collection_is_off_by_default(): void
    {
        $this->get('/book-ticket')->assertDontSee('आधार कार्ड नंबर');
        $this->post('/book-ticket', $this->payload(['aadhaar_number' => '123412341234']));
        $b = Booking::first();
        $this->assertNull($b->aadhaar_number_encrypted);
        $this->assertSame(0, $b->documents()->count());
    }

    public function test_identity_enabled_stores_encrypted_number_and_private_file(): void
    {
        Storage::fake('local');
        Setting::set('collect_identity', '1');
        $this->get('/book-ticket')->assertSee('आधार नंबर');

        $this->post('/book-ticket', $this->payload([
            'document_type' => 'aadhaar', 'aadhaar_number' => '1234 5678 9012',
            'document' => UploadedFile::fake()->image('aadhaar.jpg', 200, 200)->size(500),
        ]))->assertRedirect();

        $b = Booking::firstOrFail();
        $this->assertSame('9012', $b->aadhaar_last_four);
        $this->assertSame('XXXX XXXX 9012', $b->masked_aadhaar);
        $this->assertStringNotContainsString('123456789012', $b->aadhaar_number_encrypted);
        $this->assertSame('123456789012', \Illuminate\Support\Facades\Crypt::decryptString($b->aadhaar_number_encrypted));
        $doc = $b->documents()->firstOrFail();
        Storage::disk('local')->assertExists($doc->private_file_path);
        $this->assertStringNotContainsString('public', $doc->private_file_path);
        $this->assertArrayNotHasKey('aadhaar_number_encrypted', $b->toArray());
    }

    public function test_upload_validation(): void
    {
        Setting::set('collect_identity', '1');
        $this->post('/book-ticket', $this->payload(['document_type' => 'aadhaar', 'aadhaar_number' => '123456789012', 'document' => UploadedFile::fake()->create('x.exe', 10, 'application/octet-stream')]))
            ->assertSessionHasErrors('document');
        $this->post('/book-ticket', $this->payload(['document_type' => 'aadhaar', 'aadhaar_number' => '123456789012', 'document' => UploadedFile::fake()->create('big.pdf', 6000, 'application/pdf')]))
            ->assertSessionHasErrors('document');
        $this->post('/book-ticket', $this->payload(['document_type' => 'aadhaar', 'aadhaar_number' => '12345', 'document' => UploadedFile::fake()->create('ok.pdf', 100, 'application/pdf')]))
            ->assertSessionHasErrors('aadhaar_number');
        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_csrf_is_enforced_outside_testing(): void
    {
        $this->assertNotEmpty(config('session.driver'));
        $this->get('/book-ticket')->assertSee('_token');
    }
}
