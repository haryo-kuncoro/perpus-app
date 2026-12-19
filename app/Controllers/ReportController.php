<?php

namespace App\Controllers;

use App\Libraries\Audit;
use App\Libraries\ReportTemplate;
use App\Libraries\VisitStats;
use App\Libraries\Xlsx;

class ReportController extends BaseController
{
    public const MODES = ['detail' => 'Detail kunjungan', 'daily' => 'Rekap harian', 'monthly' => 'Rekap bulanan'];
    private const MAX = 10000;

    /** Grafik yang bisa dicetak (urutannya = urutan di kertas). Sama dengan yang ada di dashboard. */
    public const CHARTS = [
        'ringkasan'    => 'Ringkasan periode',
        'kartu'        => 'Angka ringkas (per tanggal cetak)',
        'daily'        => 'Tren pengunjung harian',
        'last30'       => '30 hari terakhir',
        'compare'      => 'Bulan ini dan bulan lalu',
        'year'         => 'Tahun ini per bulan',
        'weekday'      => 'Rata-rata pengunjung per hari',
        'session'      => 'Rata-rata per sesi pada tiap hari',
        'weekdayTable' => 'Tabel detail rata-rata per hari',
        'hours'        => 'Pengunjung per jam',
        'types'        => 'Jenis pengunjung',
        'semester'     => 'Perbandingan semester',
        'prodi'        => 'Perbandingan program studi',
        'genders'      => 'Jenis kelamin',
    ];

    private function filters(): array
    {
        $g = fn (string $k) => is_string($v = $this->request->getGet($k)) ? trim($v) : '';
        $f = [
            'from' => valid_date($g('from')) ?? date('Y-m-01'), 'to' => valid_date($g('to')) ?? date('Y-m-d'),
            'mode' => isset(self::MODES[$g('mode')]) ? $g('mode') : 'detail',
            'type' => $g('type'), 'session' => in_array($g('session'), ['pagi', 'siang', 'malam'], true) ? $g('session') : '',
        ];
        if ($f['from'] > $f['to']) {
            [$f['from'], $f['to']] = [$f['to'], $f['from']];
        }

        return $f;
    }

    private function query(array $f)
    {
        $b = db_connect()->table('visits')->where('deleted_at', null)
            ->where('visited_at >=', $f['from'] . ' 00:00:00')->where('visited_at <=', $f['to'] . ' 23:59:59');
        if ($f['type'] !== '') {
            $b->where('visitor_type', $f['type']);
        }
        if ($f['session'] !== '') {
            [$m, $a, $n] = [(int) setting('morning_start'), (int) setting('afternoon_start'), (int) setting('night_start')];
            if ($f['session'] === 'malam') {
                $b->where("(HOUR(visited_at) >= {$n} OR HOUR(visited_at) < {$m})", null, false);
            } else {
                [$lo, $hi] = $f['session'] === 'pagi' ? [$m, $a] : [$a, $n];
                $b->where("(HOUR(visited_at) >= {$lo} AND HOUR(visited_at) < {$hi})", null, false);
            }
        }

        return $b;
    }

    private function detailRow(array $r, int $no): array
    {
        return [$no, tgl($r['visited_at']), $r['member_code'] ?? '-', $r['name'], $r['visitor_type'] ?? '-',
            $r['institution'] ?? '-', $r['purpose'] ?? '-'];
    }

    /** Kolom dan baris rekap */
    private function recap(array $f): array
    {
        $fmt  = $f['mode'] === 'daily' ? '%Y-%m-%d' : '%Y-%m';
        $rows = $this->query($f)->select("DATE_FORMAT(visited_at, '{$fmt}') k, HOUR(visited_at) h, COUNT(*) c", false)
            ->groupBy('k, h')->orderBy('k')->get()->getResultArray();
        $acc = [];
        foreach ($rows as $r) {
            $acc[$r['k']] ??= ['pagi' => 0, 'siang' => 0, 'malam' => 0];
            $acc[$r['k']][VisitStats::sessionOf((int) $r['h'])] += (int) $r['c'];
        }
        $out   = [];
        $total = [0, 0, 0];
        foreach ($acc as $k => $s) {
            $label = $f['mode'] === 'daily' ? hari($k) . ', ' . tgl($k, false) : substr(tgl($k . '-01', false), 2);
            $out[] = [count($out) + 1, $label, $s['pagi'], $s['siang'], $s['malam'], array_sum($s)];
            $total = [$total[0] + $s['pagi'], $total[1] + $s['siang'], $total[2] + $s['malam']];
        }
        if ($out) {
            $out[] = ['', 'TOTAL', $total[0], $total[1], $total[2], array_sum($total)];
        }

        return [['No', $f['mode'] === 'daily' ? 'Tanggal' : 'Bulan', 'Pagi', 'Siang', 'Malam', 'Total'], $out];
    }

    private function columns(): array
    {
        return ['No', 'Waktu', 'Kode', 'Nama', 'Jenis', 'Instansi', 'Keperluan'];
    }

    /** Seluruh baris (untuk cetak/ekspor) */
    private function all(array $f): array
    {
        if ($f['mode'] !== 'detail') {
            return $this->recap($f) + [2 => false];
        }
        $rows = $this->query($f)->orderBy('visited_at')->orderBy('id')->get(self::MAX + 1)->getResultArray();
        $cut  = count($rows) > self::MAX;
        $out  = [];
        foreach (array_slice($rows, 0, self::MAX) as $i => $r) {
            $out[] = $this->detailRow($r, $i + 1);
        }

        return [$this->columns(), $out, $cut];
    }

    private function templates(): array
    {
        return db_connect()->table('report_templates')->orderBy('is_default', 'DESC')->orderBy('name')->get()->getResultArray();
    }

    public function index()
    {
        $f     = $this->filters();
        $total = $this->query($f)->countAllResults();
        if ($f['mode'] === 'detail') {
            $columns = $this->columns();
            $page    = paginate($this->query($f)->orderBy('visited_at')->orderBy('id'));
            $page['rows'] = array_map(fn ($r, $i) => $this->detailRow($r, $page['offset'] + $i + 1), $page['rows'], array_keys($page['rows']));
        } else {
            [$columns, $rows] = $this->recap($f);
            $page = paginate_array($rows);
        }
        $types = db_connect()->table('visits')->distinct()->select('visitor_type')->where('visitor_type IS NOT NULL')->orderBy('visitor_type')->get()->getResultArray();

        // Donat semester/prodi dicentang mengikuti pilihan di Pengaturan, seperti di dashboard
        $mode    = setting('composition_chart');
        $checked = array_keys(array_filter(self::CHARTS, static fn ($t, $k) => ! in_array($k, ['semester', 'prodi'], true)
            || $mode === 'both' || $mode === $k, ARRAY_FILTER_USE_BOTH));

        return view('reports/index', ['f' => $f, 'columns' => $columns, 'page' => $page, 'total' => $total,
            'types' => array_column($types, 'visitor_type'), 'templates' => $this->templates(),
            'charts' => self::CHARTS, 'checked' => $checked]);
    }

    /** Ringkasan parameter laporan untuk audit log */
    private function auditMeta(array $f, ?array $tpl): array
    {
        return array_filter([
            'mode' => $f['mode'], 'dari' => $f['from'], 'sampai' => $f['to'], 'jenis_pengunjung' => $f['type'] ?: null,
            'sesi' => $f['session'] ?: null, 'template' => $tpl['name'] ?? null,
        ], static fn ($v) => $v !== null);
    }

    public function print()
    {
        $f    = $this->filters();
        $list = $this->templates();
        $id   = (int) $this->request->getGet('template');
        $tpl  = array_values(array_filter($list, static fn ($t) => (int) $t['id'] === $id))[0] ?? $list[0] ?? null;
        if ($this->request->getGet('kind') === 'charts') {
            return $this->printCharts($f, $tpl);
        }
        [$columns, $rows, $cut] = $this->all($f);
        Audit::log('report.print', 'Mencetak laporan ' . self::MODES[$f['mode']] . ' ' . $f['from'] . ' s.d. ' . $f['to'], [
            'entity' => 'report', 'meta' => $this->auditMeta($f, $tpl) + ['jenis' => 'tabel', 'jumlah_baris' => count($rows), 'dipotong' => (bool) $cut],
        ]);
        $subtitle = 'Periode ' . tgl($f['from'], false) . ' s.d. ' . tgl($f['to'], false)
            . ($f['type'] !== '' ? ' · ' . $f['type'] : '') . ($f['session'] !== '' ? ' · Sesi ' . $f['session'] : '');

        return view('reports/print', [
            'config'  => ReportTemplate::clean($tpl ? json_decode($tpl['config'], true) : ReportTemplate::defaults()),
            'report'  => ['title' => strtoupper('Laporan Pengunjung — ' . self::MODES[$f['mode']]), 'subtitle' => $subtitle,
                'columns' => $columns, 'rows' => $rows],
            'cut'     => $cut,
            'charts'  => null,
        ]);
    }

    /** Cetak grafik dashboard untuk periode laporan, dengan header/footer/kertas dari template */
    private function printCharts(array $f, ?array $tpl)
    {
        $want = $this->request->getGet('charts');
        $ids  = array_values(array_filter(array_keys(self::CHARTS), static fn ($k) => is_array($want) && in_array($k, $want, true)));
        $ids  = $ids ?: array_keys(self::CHARTS);
        $data = (new VisitStats())->dashboard('custom', $f['from'], $f['to']);
        Audit::log('report.print_charts', 'Mencetak grafik laporan ' . $f['from'] . ' s.d. ' . $f['to'] . ' (' . count($ids) . ' grafik)', [
            'entity' => 'report', 'meta' => $this->auditMeta($f, $tpl) + ['jenis' => 'grafik', 'grafik' => $ids],
        ]);

        return view('reports/print', [
            'config' => ReportTemplate::clean($tpl ? json_decode($tpl['config'], true) : ReportTemplate::defaults()),
            'report' => ['title' => 'LAPORAN PENGUNJUNG — GRAFIK', 'subtitle' => 'Periode ' . $data['trend']['from'] . ' s.d. ' . $data['trend']['to'],
                'columns' => [], 'rows' => []],
            'cut'    => false,
            'charts' => ['ids' => $ids, 'titles' => self::CHARTS, 'data' => $data, 'asOf' => tgl(date('Y-m-d'), false)],
        ]);
    }

    public function export()
    {
        $f = $this->filters();
        [$columns, $rows] = $this->all($f);
        Audit::log('report.export', "Mengekspor laporan {$f['mode']} ke Excel {$f['from']} s.d. {$f['to']}", [
            'entity' => 'report', 'meta' => $this->auditMeta($f, null) + ['jenis' => 'xlsx', 'jumlah_baris' => count($rows)],
        ]);

        return $this->response->download("laporan_{$f['mode']}_{$f['from']}_{$f['to']}.xlsx", Xlsx::write(array_merge([$columns], $rows), 'Laporan'));
    }
}
