<?php

namespace App\Libraries;

use RuntimeException;
use ZipArchive;

/** Pembaca/penulis XLSX & CSV ringkas (hanya butuh ekstensi zip dan SimpleXML) */
class Xlsx
{
    private const MAX_ENTRY = 40_000_000;

    public static function read(string $path, string $ext, int $maxRows = 10001): array
    {
        return $ext === 'csv' ? self::readCsv($path, $maxRows) : self::readXlsx($path, $maxRows);
    }

    private static function readCsv(string $path, int $max): array
    {
        $h     = fopen($path, 'rb');
        $first = (string) fgets($h);
        $sep   = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
        rewind($h);
        $rows = [];
        while (($r = fgetcsv($h, null, $sep, '"', '')) !== false && count($rows) <= $max) {
            if (! $rows) {
                $r[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $r[0]);
            }
            $rows[] = array_map(static fn ($v) => mb_scrub(trim((string) $v)), $r);
        }
        fclose($h);

        return $rows;
    }

    private static function entry(ZipArchive $zip, string $name): ?\SimpleXMLElement
    {
        $stat = $zip->statName($name);
        if (! $stat) {
            return null;
        }
        if ($stat['size'] > self::MAX_ENTRY) {
            throw new RuntimeException('Berkas Excel terlalu besar.');
        }
        $xml = simplexml_load_string($zip->getFromName($name), \SimpleXMLElement::class, LIBXML_NONET);

        return $xml ?: null;
    }

    private static function readXlsx(string $path, int $max): array
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new RuntimeException('Berkas bukan XLSX yang valid.');
        }
        $shared = [];
        foreach (self::entry($zip, 'xl/sharedStrings.xml')?->si ?? [] as $si) {
            $text = (string) $si->t;
            foreach ($si->r as $run) {
                $text .= (string) $run->t;
            }
            $shared[] = $text;
        }
        $sheetName = 'xl/worksheets/sheet1.xml';
        $wb        = self::entry($zip, 'xl/workbook.xml');
        $rels      = self::entry($zip, 'xl/_rels/workbook.xml.rels');
        if ($wb && $rels && isset($wb->sheets->sheet[0])) {
            $rid = (string) $wb->sheets->sheet[0]->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')->id;
            foreach ($rels->Relationship as $rel) {
                if ((string) $rel['Id'] === $rid) {
                    $sheetName = 'xl/' . preg_replace('#^/?(xl/)?#', '', (string) $rel['Target']);
                }
            }
        }
        $sheet = self::entry($zip, $sheetName);
        $zip->close();
        if (! $sheet) {
            throw new RuntimeException('Lembar kerja tidak ditemukan.');
        }
        $rows = [];
        foreach ($sheet->sheetData->row as $row) {
            $cells = [];
            $next  = 0;
            foreach ($row->c as $c) {
                $col = $next;
                if (preg_match('/^([A-Z]+)/', (string) $c['r'], $m)) {
                    $col = 0;
                    foreach (str_split($m[1]) as $ch) {
                        $col = $col * 26 + ord($ch) - 64;
                    }
                    $col--;
                }
                if ($col > 50) {
                    break;
                }
                $type = (string) $c['t'];
                $val  = $type === 's' ? ($shared[(int) $c->v] ?? '') : ($type === 'inlineStr' ? (string) $c->is->t : (string) $c->v);
                $cells[$col] = trim($val);
                $next        = $col + 1;
            }
            if ($cells) {
                $full = array_replace(array_fill(0, max(array_keys($cells)) + 1, ''), $cells);
                $rows[] = $full;
            }
            if (count($rows) > $max) {
                break;
            }
        }

        return $rows;
    }

    public static function write(array $rows, string $sheetName = 'Data'): string
    {
        $esc = static fn ($v) => htmlspecialchars(preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}]/u', '', (string) $v) ?? '', ENT_XML1 | ENT_QUOTES);
        $data = '';
        $cols = 1;
        foreach (array_values($rows) as $i => $row) {
            $data .= '<row r="' . ($i + 1) . '">';
            $cols = max($cols, count($row));
            foreach (array_values($row) as $v) {
                $style = $i === 0 ? ' s="1"' : '';
                $data .= is_int($v) || is_float($v) ? "<c{$style}><v>{$v}</v></c>"
                    : "<c t=\"inlineStr\"{$style}><is><t xml:space=\"preserve\">" . $esc($v) . '</t></is></c>';
            }
            $data .= '</row>';
        }
        $ns    = 'http://schemas.openxmlformats.org';
        $files = [
            '[Content_Types].xml' => "<Types xmlns=\"{$ns}/package/2006/content-types\"><Default Extension=\"rels\" ContentType=\"application/vnd.openxmlformats-package.relationships+xml\"/><Default Extension=\"xml\" ContentType=\"application/xml\"/><Override PartName=\"/xl/workbook.xml\" ContentType=\"application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml\"/><Override PartName=\"/xl/worksheets/sheet1.xml\" ContentType=\"application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml\"/><Override PartName=\"/xl/styles.xml\" ContentType=\"application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml\"/></Types>",
            '_rels/.rels' => "<Relationships xmlns=\"{$ns}/package/2006/relationships\"><Relationship Id=\"rId1\" Type=\"{$ns}/officeDocument/2006/relationships/officeDocument\" Target=\"xl/workbook.xml\"/></Relationships>",
            'xl/workbook.xml' => "<workbook xmlns=\"{$ns}/spreadsheetml/2006/main\" xmlns:r=\"{$ns}/officeDocument/2006/relationships\"><sheets><sheet name=\"" . $esc($sheetName) . '" sheetId="1" r:id="rId1"/></sheets></workbook>',
            'xl/_rels/workbook.xml.rels' => "<Relationships xmlns=\"{$ns}/package/2006/relationships\"><Relationship Id=\"rId1\" Type=\"{$ns}/officeDocument/2006/relationships/worksheet\" Target=\"worksheets/sheet1.xml\"/><Relationship Id=\"rId2\" Type=\"{$ns}/officeDocument/2006/relationships/styles\" Target=\"styles.xml\"/></Relationships>",
            'xl/styles.xml' => "<styleSheet xmlns=\"{$ns}/spreadsheetml/2006/main\"><fonts count=\"2\"><font><sz val=\"11\"/><name val=\"Calibri\"/></font><font><b/><sz val=\"11\"/><name val=\"Calibri\"/></font></fonts><fills count=\"2\"><fill><patternFill patternType=\"none\"/></fill><fill><patternFill patternType=\"gray125\"/></fill></fills><borders count=\"1\"><border/></borders><cellStyleXfs count=\"1\"><xf/></cellStyleXfs><cellXfs count=\"2\"><xf/><xf fontId=\"1\" applyFont=\"1\"/></cellXfs></styleSheet>",
            'xl/worksheets/sheet1.xml' => "<worksheet xmlns=\"{$ns}/spreadsheetml/2006/main\"><cols><col min=\"1\" max=\"{$cols}\" width=\"20\" customWidth=\"1\"/></cols><sheetData>{$data}</sheetData></worksheet>",
        ];
        $tmp = tempnam(sys_get_temp_dir(), 'xlsx');
        $zip = new ZipArchive();
        $zip->open($tmp, ZipArchive::OVERWRITE);
        foreach ($files as $name => $xml) {
            $zip->addFromString($name, '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . $xml);
        }
        $zip->close();
        $bin = file_get_contents($tmp);
        unlink($tmp);

        return $bin;
    }
}
