<?php

use App\Services\SeatService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $t) {
            $t->unsignedInteger('seat_number')->nullable()->index()->after('booking_token');
        });
        SeatService::renumber(); // give existing bookings their seats
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $t) {
            $t->dropIndex(['seat_number']);
            $t->dropColumn('seat_number');
        });
    }
};
