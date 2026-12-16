<?php

namespace Tests;

use App\Models\Booking;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Cache;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Cache::flush();
    }

    protected function admin(): User
    {
        return User::makeSuperAdmin('Admin', 'admin@test.local', 'Secret12345');
    }

    protected function payload(array $over = []): array
    {
        $token = 'tok-'.uniqid();
        session()->put('form_tokens.'.$token, true);

        return array_merge([
            'form_token' => $token, 'full_name' => 'Ramesh Kumar', 'mobile_number' => '9876543210', 'age' => 45,
            'gender' => 'male', 'address' => '12 Temple Road, Tanakpur, Uttarakhand', 'consent' => '1',
        ], $over);
    }

    protected function makeBooking(array $over = [], bool $byAdmin = true): Booking
    {
        return app(BookingService::class)->create(array_merge([
            'full_name' => 'Sita Devi', 'mobile_number' => '9811111111', 'age' => 40, 'gender' => 'female',
            'address' => '5 Market Street, Champawat, Uttarakhand',
        ], $over), null, $byAdmin);
    }
}
