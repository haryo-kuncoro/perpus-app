<?php

namespace App\Commands;

use App\Libraries\SyncService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class SyncRun extends BaseCommand
{
    protected $group       = 'Perpus';
    protected $name        = 'sync:run';
    protected $description = 'Sinkronkan sumber data yang sudah jatuh tempo (untuk cron).';
    protected $usage       = 'sync:run [--force]';

    public function run(array $params)
    {
        $force   = array_key_exists('force', $params) || CLI::getOption('force');
        $results = (new SyncService())->runDue('cron', (bool) $force);
        foreach ($results as $r) {
            CLI::write("{$r['name']}: {$r['status']} — {$r['message']}", $r['status'] === 'ok' ? 'green' : 'red');
        }
        if (! $results) {
            CLI::write('Tidak ada sumber yang perlu disinkronkan.');
        }

        return EXIT_SUCCESS;
    }
}
