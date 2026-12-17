<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class Install extends BaseCommand
{
    protected $group       = 'Perpus';
    protected $name        = 'app:install';
    protected $description = 'Membuat encryption key, tabel, data awal, dan akun superadmin.';
    protected $usage       = 'app:install [--demo] [--password <kata sandi superadmin>]';

    public function run(array $params)
    {
        $env = ROOTPATH . '.env';
        if (! is_file($env)) {
            CLI::error('Berkas .env belum ada. Salin .env.example menjadi .env lalu isi koneksi database.');

            return EXIT_ERROR;
        }
        $content = file_get_contents($env);
        if (! preg_match('/^encryption\.key\s*=\s*\S+/m', $content)) {
            $line    = 'encryption.key = hex2bin:' . bin2hex(random_bytes(32));
            $content = preg_match('/^encryption\.key\s*=.*$/m', $content)
                ? preg_replace('/^encryption\.key\s*=.*$/m', $line, $content)
                : $content . PHP_EOL . $line . PHP_EOL;
            file_put_contents($env, $content);
            CLI::write('Encryption key dibuat.', 'green');
        }

        $migrations = service('migrations');
        $migrations->setNamespace('App')->latest();
        $seeder = \Config\Database::seeder();
        $seeder->call('BaseSeeder');

        $db = db_connect();
        if (! $db->table('users')->countAllResults()) {
            $pass = $params['password'] ?? CLI::getOption('password');
            $pass = is_string($pass) && strlen($pass) >= 8 ? $pass : bin2hex(random_bytes(6));
            $role = $db->table('roles')->where('slug', 'superadmin')->get()->getRow();
            $db->table('users')->insert([
                'role_id' => $role->id, 'name' => 'Super Administrator', 'username' => 'superadmin',
                'email' => 'superadmin@example.com', 'password' => password_hash($pass, PASSWORD_DEFAULT),
                'must_change_password' => 1,
            ]);
            CLI::write("Akun awal  -> username: superadmin  |  kata sandi: {$pass}", 'yellow');
        }
        if (array_key_exists('demo', $params) || CLI::getOption('demo')) {
            $seeder->call('DemoSeeder');
            CLI::write('Data contoh ditambahkan.', 'green');
        }
        \App\Libraries\Installer::writeLock();
        CLI::write('Instalasi selesai.', 'green');

        return EXIT_SUCCESS;
    }
}
