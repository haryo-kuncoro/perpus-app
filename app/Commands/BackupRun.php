<?php

namespace App\Commands;

use App\Libraries\AutoBackup;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class BackupRun extends BaseCommand
{
    protected $group       = 'Perpus';
    protected $name        = 'backup:run';
    protected $description = 'Backup database sesuai jadwal (untuk cron).';
    protected $usage       = 'backup:run [--force]';

    public function run(array $params)
    {
        $r = AutoBackup::run(array_key_exists('force', $params) || (bool) CLI::getOption('force'));
        if ($r === null) {
            CLI::write('Belum waktunya backup.');

            return EXIT_SUCCESS;
        }
        CLI::write($r['message'], $r['ok'] ? 'green' : 'red');

        return $r['ok'] ? EXIT_SUCCESS : EXIT_ERROR;
    }
}
