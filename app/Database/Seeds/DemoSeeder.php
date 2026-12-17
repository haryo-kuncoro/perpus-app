<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/** Data contoh: anggota dan kunjungan 14 bulan terakhir */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        mt_srand(7);
        $first = ['Andi', 'Budi', 'Citra', 'Dewi', 'Eka', 'Fajar', 'Gita', 'Hadi', 'Intan', 'Joko', 'Kartika', 'Lukman', 'Maya', 'Nanda', 'Oki', 'Putri', 'Rizky', 'Sari', 'Teguh', 'Wulan'];
        $last  = ['Pratama', 'Lestari', 'Wijaya', 'Saputra', 'Anggraini', 'Nugroho', 'Permata', 'Santoso', 'Utami', 'Hidayat'];
        $inst  = ['Teknik Informatika', 'Manajemen', 'Akuntansi', 'Hukum', 'Pendidikan', 'Kesehatan Masyarakat'];
        $members = [];
        for ($i = 1; $i <= 120; $i++) {
            $members[] = [
                'member_code' => sprintf('AGT%04d', $i), 'name' => $first[mt_rand(0, 19)] . ' ' . $last[mt_rand(0, 9)],
                'type' => ['Mahasiswa', 'Mahasiswa', 'Mahasiswa', 'Dosen', 'Staf', 'Umum'][mt_rand(0, 5)],
                'gender' => mt_rand(0, 1) ? 'L' : 'P', 'institution' => $inst[mt_rand(0, 5)],
            ];
            $m = &$members[$i - 1];
            $student = $m['type'] === 'Mahasiswa';
            $m += ['study_program' => $student ? $m['institution'] : null, 'semester' => $student ? [1, 3, 5, 7][mt_rand(0, 3)] : null];
            unset($m);
        }
        $this->db->table('members')->ignore(true)->insertBatch($members);
        $members = $this->db->table('members')->get()->getResultArray();

        $rows = [];
        $now  = time();
        for ($t = strtotime('-14 months', strtotime('today')); $t <= $now; $t = strtotime('+1 day', $t)) {
            $wd = (int) date('N', $t);
            if ($wd === 7) {
                continue;
            }
            $count = [1 => 34, 2 => 30, 3 => 28, 4 => 27, 5 => 20, 6 => 11][$wd] + mt_rand(-6, 8);
            for ($i = 0; $i < $count; $i++) {
                $r    = mt_rand(1, 100);
                $hour = $r <= 46 ? mt_rand(8, 11) : ($r <= 90 ? mt_rand(12, 17) : mt_rand(18, 20));
                $at   = $t + $hour * 3600 + mt_rand(0, 3599);
                if ($at > $now) {
                    continue;
                }
                $m = $members[mt_rand(0, count($members) - 1)];
                $rows[] = [
                    'member_id' => $m['id'], 'member_code' => $m['member_code'], 'name' => $m['name'], 'visitor_type' => $m['type'],
                    'gender' => $m['gender'], 'institution' => $m['institution'],
                    'study_program' => $m['study_program'], 'semester' => $m['semester'],
                    'purpose' => ['Membaca', 'Meminjam buku', 'Mengerjakan tugas', 'Diskusi', 'Penelitian'][mt_rand(0, 4)],
                    'visited_at' => date('Y-m-d H:i:s', $at), 'source' => 'manual',
                ];
            }
            if (count($rows) >= 500) {
                $this->db->table('visits')->insertBatch($rows);
                $rows = [];
            }
        }
        if ($rows) {
            $this->db->table('visits')->insertBatch($rows);
        }
    }
}
