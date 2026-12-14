<?php

namespace App\Console\Commands;

use App\Services\BookingService;
use Illuminate\Console\Command;

class ExpireOverdueBookingsCommand extends Command
{
    protected $signature = 'bookings:expire';

    protected $description = 'Membatalkan otomatis booking awaiting_payment yang melewati batas waktu pembayaran';

    public function handle(BookingService $bookingService): int
    {
        $count = $bookingService->expireOverdueBookings();

        $this->info("Total booking kedaluwarsa yang dibatalkan: {$count}");

        return self::SUCCESS;
    }
}
