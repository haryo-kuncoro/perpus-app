<?php

namespace App\Libraries;

class VisitStats
{
    public const DAYS = [1 => 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
    private const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    public static function sessionOf(int $hour): string
    {
        [$m, $a, $n] = [(int) Settings::get('morning_start'), (int) Settings::get('afternoon_start'), (int) Settings::get('night_start')];

        return $hour >= $m && $hour < $a ? 'pagi' : ($hour >= $a && $hour < $n ? 'siang' : 'malam');
    }

    private function count(string $from, string $to): int
    {
        return db_connect()->table('visits')->where('deleted_at', null)
            ->where('visited_at >=', $from)->where('visited_at <=', $to)->countAllResults();
    }

    private function daily(string $from, string $to): array
    {
        $rows = db_connect()->table('visits')->select('DATE(visited_at) d, COUNT(*) c', false)->where('deleted_at', null)
            ->where('visited_at >=', $from . ' 00:00:00')->where('visited_at <=', $to . ' 23:59:59')
            ->groupBy('d')->get()->getResultArray();

        return array_map('intval', array_column($rows, 'c', 'd'));
    }

    private function series(string $from, string $to): array
    {
        $map = $this->daily($from, $to);
        $out = ['labels' => [], 'values' => []];
        for ($t = strtotime($from); $t <= strtotime($to); $t = strtotime('+1 day', $t)) {
            $d               = date('Y-m-d', $t);
            $out['labels'][] = date('j', $t) . ' ' . self::MONTHS[date('n', $t) - 1];
            $out['values'][] = $map[$d] ?? 0;
        }

        return $out;
    }

    public static function range(string $key, ?string $from = null, ?string $to = null): array
    {
        $today = date('Y-m-d');

        return match ($key) {
            'this_month' => [date('Y-m-01'), $today],
            'last_month' => [date('Y-m-d', strtotime('first day of last month')), date('Y-m-d', strtotime('last day of last month'))],
            'this_year'  => [date('Y-01-01'), $today],
            'custom'     => self::custom(valid_date($from) ?? date('Y-m-01'), valid_date($to) ?? $today),
            default      => [date('Y-m-d', strtotime('-29 days')), $today],
        };
    }

    private static function custom(string $from, string $to): array
    {
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }

        // Batasi 3 tahun
        return [max($from, date('Y-m-d', strtotime($to . ' -3 years'))), $to];
    }

    public function dashboard(string $key, ?string $cFrom, ?string $cTo): array
    {
        $today     = date('Y-m-d');
        $now       = date('H:i:s');
        $lmStart   = date('Y-m-d', strtotime('first day of last month'));
        $lmEnd     = date('Y-m-d', strtotime('last day of last month'));
        $lmSameDay = min($lmEnd, substr($lmStart, 0, 8) . date('d'));
        $lyToday   = date('Y-m-d', strtotime('-1 year'));
        [$from, $to] = self::range($key, $cFrom, $cTo);

        $cards = [
            'today'     => [$this->count("{$today} 00:00:00", "{$today} 23:59:59"),
                $this->count(date('Y-m-d 00:00:00', strtotime('-1 day')), date('Y-m-d', strtotime('-1 day')) . ' ' . $now)],
            'month'     => [$this->count(date('Y-m-01 00:00:00'), "{$today} 23:59:59"), $this->count("{$lmStart} 00:00:00", "{$lmSameDay} {$now}")],
            'lastMonth' => [$this->count("{$lmStart} 00:00:00", "{$lmEnd} 23:59:59"), null],
            'year'      => [$this->count(date('Y-01-01 00:00:00'), "{$today} 23:59:59"),
                $this->count(date('Y-01-01 00:00:00', strtotime('-1 year')), "{$lyToday} {$now}")],
            'last30'    => [$this->count(date('Y-m-d 00:00:00', strtotime('-29 days')), "{$today} 23:59:59"),
                $this->count(date('Y-m-d 00:00:00', strtotime('-59 days')), date('Y-m-d 23:59:59', strtotime('-30 days')))],
        ];

        // Bulan ini vs bulan lalu per tanggal
        $cur = $this->daily(date('Y-m-01'), date('Y-m-t'));
        $prv = $this->daily($lmStart, $lmEnd);
        $cmp = ['labels' => [], 'current' => [], 'previous' => []];
        for ($d = 1; $d <= max((int) date('t'), (int) date('t', strtotime($lmStart))); $d++) {
            $cmp['labels'][]   = $d;
            $cmp['current'][]  = $d <= (int) date('j') ? ($cur[date('Y-m-') . sprintf('%02d', $d)] ?? 0) : null;
            $cmp['previous'][] = $d <= (int) date('t', strtotime($lmStart)) ? ($prv[substr($lmStart, 0, 8) . sprintf('%02d', $d)] ?? 0) : null;
        }

        $months = db_connect()->table('visits')->select('MONTH(visited_at) m, COUNT(*) c', false)->where('deleted_at', null)
            ->where('visited_at >=', date('Y-01-01 00:00:00'))->where('visited_at <=', date('Y-12-31 23:59:59'))
            ->groupBy('m')->get()->getResultArray();
        $months = array_column($months, 'c', 'm');
        $year   = ['labels' => self::MONTHS, 'values' => array_map(static fn ($m) => (int) ($months[$m] ?? 0), range(1, 12))];

        return [
            'cards'   => $cards,
            'compare' => $cmp,
            'year'    => $year,
            'last30'  => $this->series(...self::range('30d')),
            'trend'   => $this->trend($from, $to) + ['from' => tgl($from, false), 'to' => tgl($to, false)],
            'updated' => date('H:i:s'),
        ];
    }

    /** Tren per hari dan per sesi. Rata-rata dibagi jumlah hari yang ada kunjungan. */
    private function trend(string $from, string $to): array
    {
        $rows = db_connect()->table('visits')->select('DATE(visited_at) d, HOUR(visited_at) h, COUNT(*) c', false)->where('deleted_at', null)
            ->where('visited_at >=', $from . ' 00:00:00')->where('visited_at <=', $to . ' 23:59:59')
            ->groupBy('d, h')->get()->getResultArray();
        $service = array_map('intval', array_filter(explode(',', Settings::get('service_days'))));
        $zero    = ['pagi' => 0, 'siang' => 0, 'malam' => 0];
        $wd      = array_fill(1, 7, ['total' => 0, 'days' => []] + $zero);
        $hours   = array_fill(0, 24, 0);
        $days    = [];
        foreach ($rows as $r) {
            $n = (int) date('N', strtotime($r['d']));
            $s = self::sessionOf((int) $r['h']);
            $wd[$n][$s]              += (int) $r['c'];
            $wd[$n]['total']         += (int) $r['c'];
            $wd[$n]['days'][$r['d']] = true;
            $days[$r['d']]           = true;
            $hours[(int) $r['h']]    += (int) $r['c'];
        }
        $table = [];
        $total = $zero;
        foreach ($wd as $n => $v) {
            if (! in_array($n, $service, true) && ! $v['total']) {
                continue;
            }
            $div     = max(1, count($v['days']));
            $table[] = [
                'day' => self::DAYS[$n], 'days' => count($v['days']), 'total' => $v['total'],
                // Semua rata-rata dibulatkan ke bawah (floor), langsung dari nilai asli
                'avg' => intdiv($v['total'], $div), 'pagi' => intdiv($v['pagi'], $div),
                'siang' => intdiv($v['siang'], $div), 'malam' => intdiv($v['malam'], $div),
            ];
            foreach ($zero as $s => $_) {
                $total[$s] += $v[$s];
            }
        }
        $div    = max(1, count($days));
        $groups = [];
        foreach (['visitor_type', 'gender'] as $col) {
            $groups[$col] = db_connect()->table('visits')->select("COALESCE({$col}, 'Lainnya') k, COUNT(*) c", false)->where('deleted_at', null)
                ->where('visited_at >=', $from . ' 00:00:00')->where('visited_at <=', $to . ' 23:59:59')
                ->groupBy('k')->orderBy('c', 'DESC')->get()->getResultArray();
        }

        return [
            'weekday'  => $table,
            // Kartu pagi/siang/malam dibulatkan ke bawah, langsung dari nilai asli
            'sessions' => array_map(static fn ($v) => intdiv($v, $div), $total),
            'openDays' => count($days),
            'hours'    => ['labels' => array_map(static fn ($h) => sprintf('%02d', $h), range(0, 23)), 'values' => $hours],
            'daily'    => $this->series($from, $to),
            'composition' => ['semester' => $this->bySemester($from, $to), 'prodi' => $this->byProgram($from, $to)],
            'types'    => ['labels' => array_column($groups['visitor_type'], 'k'), 'values' => array_map('intval', array_column($groups['visitor_type'], 'c'))],
            'genders'  => [
                'labels' => array_map(static fn ($k) => ['L' => 'Laki-laki', 'P' => 'Perempuan'][$k] ?? 'Tidak diisi', array_column($groups['gender'], 'k')),
                'values' => array_map('intval', array_column($groups['gender'], 'c')),
            ],
        ];
    }

    private function grouped(string $column, string $from, string $to): array
    {
        $rows = db_connect()->table('visits')->select("{$column} k, COUNT(*) c", false)->where('deleted_at', null)
            ->where('visited_at >=', $from . ' 00:00:00')->where('visited_at <=', $to . ' 23:59:59')
            ->groupBy('k')->orderBy('k')->get()->getResultArray();

        return array_column($rows, 'c', 'k');
    }

    /** slot = warna tetap per kategori; -1 = lainnya */
    private function bySemester(string $from, string $to): array
    {
        $out   = [];
        $older = 0;
        $blank = 0;
        foreach ($this->grouped('semester', $from, $to) as $semester => $count) {
            if ($semester === '') {
                $blank += (int) $count;
            } elseif ($semester > 8) {
                $older += (int) $count;
            } else {
                $out[] = ['label' => "Semester {$semester}", 'value' => (int) $count, 'slot' => $semester - 1];
            }
        }

        return $this->withRest($out, $older, 'Semester 9 ke atas', $blank);
    }

    private function byProgram(string $from, string $to): array
    {
        // Warna mengikuti peringkat sepanjang waktu agar tidak berubah saat periode diganti
        $rank = array_column(db_connect()->table('visits')->select('study_program k, COUNT(*) c', false)->where('deleted_at', null)
            ->where('study_program IS NOT NULL')->groupBy('k')->orderBy('c', 'DESC')->orderBy('k')->limit(8)->get()->getResultArray(), 'k');
        $slots = array_flip(array_map('mb_strtolower', $rank));
        $out   = [];
        $other = 0;
        $blank = 0;
        foreach ($this->grouped('study_program', $from, $to) as $name => $count) {
            if ((string) $name === '') {
                $blank += (int) $count;
            } elseif (! isset($slots[mb_strtolower((string) $name)])) {
                $other += (int) $count;
            } else {
                $out[] = ['label' => (string) $name, 'value' => (int) $count, 'slot' => $slots[mb_strtolower((string) $name)]];
            }
        }
        usort($out, static fn ($a, $b) => $a['slot'] <=> $b['slot']);

        return $this->withRest($out, $other, 'Prodi lainnya', $blank);
    }

    private function withRest(array $out, int $other, string $label, int $blank): array
    {
        if ($other) {
            $out[] = ['label' => $label, 'value' => $other, 'slot' => -1];
        }
        // Yang tidak punya data (mis. dosen/umum) tidak masuk irisan, hanya dicatat jumlahnya
        return ['items' => $out, 'blank' => $blank];
    }
}
