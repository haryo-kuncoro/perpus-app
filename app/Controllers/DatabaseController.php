<?php

namespace App\Controllers;

use App\Libraries\Auth;
use App\Libraries\Audit;
use App\Libraries\DatabaseBackup;
use App\Libraries\Migrator;
use App\Libraries\Settings;
use CodeIgniter\Exceptions\PageNotFoundException;

class DatabaseController extends BaseController
{
    public function backups()
    {
        return view('database/backups', ['page' => paginate_array(DatabaseBackup::all()), 's' => Settings::all()]);
    }

    public function createBackup()
    {
        try {
            $name = DatabaseBackup::create();
        } catch (\Throwable $e) {
            log_message('error', 'Backup gagal: {msg}', ['msg' => $e->getMessage()]);
            Audit::log('database.backup', 'Backup manual gagal: ' . Audit::scrub($e->getMessage()), ['status' => 'fail', 'entity' => 'backup']);

            return redirect()->to(site_url('backups'))->with('error', 'Backup gagal: ' . $e->getMessage());
        }

        return redirect()->to(site_url('backups'))->with('success', "Backup dibuat: {$name}");
    }

    private function path(string $name): string
    {
        return DatabaseBackup::path($name) ?? throw PageNotFoundException::forPageNotFound();
    }

    public function download(string $name)
    {
        $path = $this->path($name);
        Audit::log('database.download', "Mengunduh backup {$name}", ['entity' => 'backup', 'entity_id' => $name]);

        return $this->response->download($path, null);
    }

    public function deleteBackup(string $name)
    {
        unlink($this->path($name));
        Audit::log('database.backup_delete', "Menghapus berkas backup {$name}", ['entity' => 'backup', 'entity_id' => $name]);

        return redirect()->to(site_url('backups'))->with('success', 'Berkas backup dihapus.');
    }

    public function schedule()
    {
        $p   = fn (string $k) => trim((string) $this->request->getPost($k));
        $int = static fn (string $v, int $min, int $max, int $def) => (string) (is_numeric($v) ? max($min, min($max, (int) $v)) : $def);
        $keys   = ['backup_enabled', 'backup_every', 'backup_time', 'backup_weekday', 'backup_hours', 'backup_keep'];
        $before = array_combine($keys, array_map(static fn ($k) => (string) Settings::get($k), $keys));
        Settings::set([
            'backup_enabled' => $p('backup_enabled') ? '1' : '0',
            'backup_every'   => in_array($p('backup_every'), ['daily', 'weekly', 'hours'], true) ? $p('backup_every') : 'daily',
            'backup_time'    => preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $p('backup_time')) ? $p('backup_time') : '01:00',
            'backup_weekday' => $int($p('backup_weekday'), 1, 7, 1), 'backup_hours' => $int($p('backup_hours'), 1, 168, 6),
            'backup_keep'    => $int($p('backup_keep'), 1, 365, 14),
        ]);

        $ch = Audit::diff($before, array_combine($keys, array_map(static fn ($k) => (string) Settings::get($k), $keys)));
        Audit::log('database.schedule', 'Mengubah jadwal backup otomatis' . ($ch ? ' (' . implode(', ', array_keys($ch)) . ')' : ' (tanpa perubahan nilai)'), [
            'entity' => 'setting', 'changes' => $ch,
        ]);

        return redirect()->to(site_url('backups'))->with('success', 'Jadwal backup disimpan.');
    }

    /** Hanya superadmin: restore menimpa pengguna dan hak akses */
    public function restore(string $name)
    {
        $this->path($name);
        $back = static fn (string $msg) => redirect()->to(site_url('backups'))->with('error', $msg);
        if (! Auth::isSuper()) {
            return $back('Restore hanya boleh dilakukan superadmin.');
        }
        if (! service('throttler')->check('restore_' . Auth::user()['id'], 5, MINUTE)) {
            return $back('Terlalu banyak percobaan. Tunggu sebentar.');
        }
        $actor = ['id' => Auth::user()['id'], 'username' => Auth::user()['username']];
        if (! password_verify((string) $this->request->getPost('password'), Auth::user()['password'])) {
            Audit::log('database.restore', "Restore {$name} ditolak: kata sandi konfirmasi salah", ['status' => 'fail', 'entity' => 'backup', 'entity_id' => $name]);

            return $back('Kata sandi salah. Database tidak diubah.');
        }
        session_write_close();
        try {
            $safety = DatabaseBackup::restore($name);
            $flash  = ['success', "Database dipulihkan dari {$name}. Kondisi sebelumnya tersimpan di {$safety}."];
        } catch (\Throwable $e) {
            log_message('error', 'Restore gagal: {msg}', ['msg' => $e->getMessage()]);
            $flash = ['error', $e->getMessage()];
        }
        session()->start();
        // Dicatat setelah proses: tabel audit ikut kembali ke isi backup, jadi baris ini ditulis ke data yang baru
        Audit::log('database.restore', $flash[0] === 'success' ? "Memulihkan database dari {$name}" : "Restore dari {$name} gagal: " . Audit::scrub($flash[1]), [
            'status' => $flash[0] === 'success' ? 'ok' : 'fail', 'user' => $actor, 'entity' => 'backup', 'entity_id' => $name,
            'meta' => isset($safety) ? ['backup_pengaman' => $safety] : [],
        ]);

        return redirect()->to(site_url('backups'))->with(...$flash);
    }

    public function migrations()
    {
        $all = Migrator::status();

        return view('database/migrations', ['page' => paginate_array($all),
            'pending' => count(array_filter($all, static fn ($m) => $m['applied_at'] === null))]);
    }

    public function migrate()
    {
        try {
            $r = Migrator::run();
        } catch (\Throwable $e) {
            log_message('error', 'Migrasi gagal: {msg}', ['msg' => $e->getMessage()]);
            Audit::log('database.migrate', 'Migrasi database gagal: ' . Audit::scrub($e->getMessage()), ['status' => 'fail', 'entity' => 'database']);

            return redirect()->to(site_url('migrations'))->with('error', 'Migrasi gagal: ' . $e->getMessage());
        }

        if ($r['count']) {
            Audit::log('database.migrate', "Menjalankan {$r['count']} migrasi database", ['entity' => 'database', 'meta' => ['jumlah' => $r['count'], 'backup_sebelumnya' => $r['backup']]]);
        }

        return redirect()->to(site_url('migrations'))->with('success', $r['count']
            ? "{$r['count']} migrasi dijalankan. Backup sebelum migrasi: {$r['backup']}"
            : 'Database sudah versi terbaru.');
    }
}
