<?php

namespace App\Console\Commands;

use App\Services\SeatService;
use Illuminate\Console\Command;

class RenumberSeats extends Command
{
    protected $signature = 'yatra:renumber-seats';

    protected $description = 'Recalculate every seat number from booking order (cancelled/deleted bookings hold no seat)';

    public function handle(): int
    {
        SeatService::renumber();
        $this->info('Seat numbers recalculated.');

        return self::SUCCESS;
    }
}
