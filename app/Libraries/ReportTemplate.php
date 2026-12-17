<?php

namespace App\Libraries;

class ReportTemplate
{
    public const PAPERS = ['A4' => [210, 297], 'F4' => [215, 330], 'Letter' => [216, 279], 'Legal' => [216, 356]];
    public const MODES = ['none' => 'Tanpa', 'text' => 'Teks', 'logo' => 'Logo', 'logo_text' => 'Logo + Teks', 'image' => 'Gambar penuh'];

    public static function defaults(): array
    {
        $block = [
            'mode' => 'text', 'title' => '', 'subtitle' => '', 'note' => '', 'align' => 'center', 'gap' => 6,
            'logo' => '', 'logo_height' => 20, 'image' => '', 'borderless' => 0, 'line' => 1,
        ];

        return [
            'paper' => 'A4', 'orientation' => 'portrait',
            'margin_top' => 12, 'margin_right' => 15, 'margin_bottom' => 12, 'margin_left' => 15,
            'header' => ['title' => 'PERPUSTAKAAN', 'subtitle' => 'Laporan Kunjungan Perpustakaan', 'note' => 'Alamat lembaga Anda'] + $block,
            'footer' => ['mode' => 'text', 'title' => '', 'subtitle' => '', 'note' => 'Dicetak dari aplikasi monitoring perpustakaan', 'align' => 'left', 'gap' => 5, 'line' => 1] + $block,
            'page_number' => 1, 'sign_show' => 0, 'sign_place' => '', 'sign_title' => 'Kepala Perpustakaan', 'sign_name' => '', 'sign_id' => '',
        ];
    }

    /** Gabungkan isian dengan nilai bawaan dan batasi rentang angka */
    public static function clean(array $in): array
    {
        $d    = self::defaults();
        $num  = static fn ($v, $def, $min, $max) => is_numeric($v) ? max($min, min($max, round((float) $v, 1))) : $def;
        $text = static fn ($v, $len = 200) => mb_substr(trim(is_scalar($v) ? (string) $v : ''), 0, $len);
        $file = static fn ($v) => is_string($v) && preg_match('/^[a-f0-9]{32}\.(png|jpg|webp)$/', $v) ? $v : '';

        $out = [
            'paper'       => isset(self::PAPERS[$in['paper'] ?? '']) ? $in['paper'] : 'A4',
            'orientation' => ($in['orientation'] ?? '') === 'landscape' ? 'landscape' : 'portrait',
            'page_number' => empty($in['page_number']) ? 0 : 1,
            'sign_show'   => empty($in['sign_show']) ? 0 : 1,
        ];
        foreach (['margin_top', 'margin_right', 'margin_bottom', 'margin_left'] as $k) {
            $out[$k] = $num($in[$k] ?? null, $d[$k], 0, 50);
        }
        foreach (['sign_place', 'sign_title', 'sign_name', 'sign_id'] as $k) {
            $out[$k] = $text($in[$k] ?? '', 100);
        }
        foreach (['header', 'footer'] as $part) {
            $p = is_array($in[$part] ?? null) ? $in[$part] : [];
            $out[$part] = [
                'mode'        => isset(self::MODES[$p['mode'] ?? '']) ? $p['mode'] : 'text',
                'title'       => $text($p['title'] ?? ''),
                'subtitle'    => $text($p['subtitle'] ?? ''),
                'note'        => $text($p['note'] ?? '', 300),
                'align'       => in_array($p['align'] ?? '', ['left', 'center', 'right'], true) ? $p['align'] : 'center',
                'gap'         => $num($p['gap'] ?? null, 5, 0, 60),
                'logo'        => $file($p['logo'] ?? ''),
                'logo_height' => $num($p['logo_height'] ?? null, 20, 5, 60),
                'image'       => $file($p['image'] ?? ''),
                'borderless'  => empty($p['borderless']) ? 0 : 1,
                'line'        => empty($p['line']) ? 0 : 1,
            ];
        }

        return $out;
    }
}
