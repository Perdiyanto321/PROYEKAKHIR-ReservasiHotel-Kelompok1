<?php

namespace App\Console\Commands;

use App\Models\Reservation;
use Illuminate\Console\Command;

class AutoCheckoutReservationsCommand extends Command
{
    protected $signature = 'reservations:auto-checkout';
    protected $description = 'Proses check-out otomatis untuk reservasi yang melewati batas waktu check-out';

    public function handle(): int
    {
        $count = Reservation::autoCheckoutExpired();
        $this->info("Selesai: {$count} reservasi diperbarui menjadi checked_out.");

        return self::SUCCESS;
    }
}