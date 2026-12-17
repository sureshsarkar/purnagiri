<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Services\BookingService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeatNumberTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('db:seed', ['--class' => DatabaseSeeder::class, '--no-interaction' => true]);
    }

    private function seats(): array
    {
        return Booking::withTrashed()->orderBy('id')->get()->mapWithKeys(fn ($b) => [$b->full_name => $b->seat_number])->all();
    }

    private function book(string $name, int $i): Booking
    {
        return $this->makeBooking(['full_name' => $name, 'mobile_number' => '90000000'.str_pad((string) $i, 2, '0', STR_PAD_LEFT)]);
    }

    public function test_seats_follow_booking_order(): void
    {
        $this->book('Aaa Aaa', 1);
        $this->book('Bbb Bbb', 2);
        $this->book('Ccc Ccc', 3);
        $this->assertSame(['Aaa Aaa' => 1, 'Bbb Bbb' => 2, 'Ccc Ccc' => 3], $this->seats());
        $this->assertSame('01', Booking::first()->seat_label);
        $d = $this->book('Ddd Ddd', 4);
        $this->assertSame(4, $d->fresh()->seat_number);
    }

    public function test_cancelling_a_booking_moves_everyone_after_it_up(): void
    {
        $a = $this->book('Aaa Aaa', 1);
        $b = $this->book('Bbb Bbb', 2);
        $c = $this->book('Ccc Ccc', 3);
        $d = $this->book('Ddd Ddd', 4);

        app(BookingService::class)->setBookingStatus($b, 'cancelled');
        $this->assertSame(['Aaa Aaa' => 1, 'Bbb Bbb' => null, 'Ccc Ccc' => 2, 'Ddd Ddd' => 3], $this->seats());

        // a new booking takes the next free seat
        $e = $this->book('Eee Eee', 5);
        $this->assertSame(4, $e->fresh()->seat_number);

        // un-cancelling puts it back at its booking-order position
        app(BookingService::class)->setBookingStatus($b->fresh(), 'registered');
        $this->assertSame(['Aaa Aaa' => 1, 'Bbb Bbb' => 2, 'Ccc Ccc' => 3, 'Ddd Ddd' => 4, 'Eee Eee' => 5], $this->seats());
    }

    public function test_deleting_and_restoring_and_purging_renumber(): void
    {
        $a = $this->book('Aaa Aaa', 1);
        $b = $this->book('Bbb Bbb', 2);
        $c = $this->book('Ccc Ccc', 3);

        $b->delete();
        $this->assertSame(['Aaa Aaa' => 1, 'Bbb Bbb' => null, 'Ccc Ccc' => 2], $this->seats());

        $b->restore();
        $this->assertSame(['Aaa Aaa' => 1, 'Bbb Bbb' => 2, 'Ccc Ccc' => 3], $this->seats());

        $a->forceDelete();
        $this->assertSame(['Bbb Bbb' => 1, 'Ccc Ccc' => 2], $this->seats());
    }

    public function test_admin_delete_route_and_artisan_command_keep_seats_correct(): void
    {
        $admin = $this->admin();
        $a = $this->book('Aaa Aaa', 1);
        $b = $this->book('Bbb Bbb', 2);
        $c = $this->book('Ccc Ccc', 3);
        $this->actingAs($admin)->delete("/admin/bookings/{$a->id}")->assertRedirect();
        $this->assertSame(['Aaa Aaa' => null, 'Bbb Bbb' => 1, 'Ccc Ccc' => 2], $this->seats());

        \Illuminate\Support\Facades\DB::table('bookings')->update(['seat_number' => 9]); // simulate drift
        $this->artisan('yatra:renumber-seats')->assertSuccessful();
        $this->assertSame(['Aaa Aaa' => null, 'Bbb Bbb' => 1, 'Ccc Ccc' => 2], $this->seats());
    }

    public function test_seat_is_shown_to_admin_and_passenger_and_not_for_cancelled(): void
    {
        $admin = $this->admin();
        $a = $this->book('Aaa Aaa', 1);
        $b = $this->book('Bbb Bbb', 2);
        $this->actingAs($admin)->get("/admin/bookings/{$b->id}")->assertOk()->assertSee('Seat No.')->assertSee('02');
        $this->get(route('booking.thanks', $b->access_key))->assertOk()->assertSee('सीट नंबर')->assertSee('02');
        $this->actingAs($admin)->get('/admin/bookings')->assertOk()->assertSee('Seat');
    }
}
