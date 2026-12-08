<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/** Jadwalkan tiap menit lewat cron/Task Scheduler. */
class ExpireBookings extends BaseCommand
{
    protected $group       = 'TIKETIN';
    protected $name        = 'bookings:expire';
    protected $description = 'Kedaluwarsakan booking yang lewat batas bayar dan kembalikan stok.';

    public function run(array $params)
    {
        CLI::write(service('booking')->expireOverdue() . ' booking dikedaluwarsakan.', 'green');
    }
}
