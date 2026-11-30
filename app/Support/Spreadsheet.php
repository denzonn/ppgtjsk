<?php

namespace App\Support;

use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

/**
 * Pembaca sheet pertama .xlsx / .csv menjadi [nomorBaris => [indeksKolom(0..) => nilai]].
 * ponytail: hanya nilai sel (tanpa gaya/rumus); tanggal Excel datang sebagai angka serial,
 * ubah dengan Spreadsheet::tanggal(). Pakai phpoffice/phpspreadsheet kalau butuh lebih.
 */
class Spreadsheet
{
    public static function baca(string $path, string $ekstensi): array
    {
        return strtolower($ekstensi) === 'csv' ? self::csv($path) : self::xlsx($path);
    }

    private static function csv(string $path): array
    {
        $f = fopen($path, 'r');
        $baris1 = (string) fgets($f);
        $pemisah = substr_count($baris1, ';') > substr_count($baris1, ',') ? ';' : ',';
        rewind($f);
        $rows = [];
        $i = 1;
        while (($r = fgetcsv($f, 0, $pemisah)) !== false) {
            $rows[$i++] = array_map(fn ($v) => self::bersih($v), $r);
        }
        fclose($f);

        return $rows;
    }

    private static function xlsx(string $path): array
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new RuntimeException('File bukan .xlsx yang valid.');
        }

        $shared = [];
        if (($xml = $zip->getFromName('xl/sharedStrings.xml')) !== false) {
            foreach (simplexml_load_string($xml)->si as $si) {
                $shared[] = self::teks($si);
            }
        }

        // Sheet pertama sesuai urutan di workbook (belum tentu sheet1.xml).
        $wb = simplexml_load_string($zip->getFromName('xl/workbook.xml'));
        $rid = (string) $wb->sheets->sheet[0]->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
        $target = 'worksheets/sheet1.xml';
        foreach (simplexml_load_string($zip->getFromName('xl/_rels/workbook.xml.rels'))->Relationship as $rel) {
            if ((string) $rel['Id'] === $rid) {
                $target = ltrim(str_replace('/xl/', '', (string) $rel['Target']), '/');
            }
        }
        $sheet = $zip->getFromName('xl/'.$target);
        $zip->close();
        if ($sheet === false) {
            throw new RuntimeException('Sheet pertama tidak ditemukan.');
        }

        $rows = [];
        foreach (simplexml_load_string($sheet, SimpleXMLElement::class, LIBXML_PARSEHUGE)->sheetData->row as $row) {
            $cells = [];
            foreach ($row->c as $c) {
                $t = (string) $c['t'];
                $v = match ($t) {
                    's' => $shared[(int) $c->v] ?? '',
                    'inlineStr' => self::teks($c->is),
                    'b' => (string) $c->v === '1' ? 'TRUE' : 'FALSE',
                    default => (string) $c->v,
                };
                if (($v = self::bersih($v)) !== '') {
                    $cells[self::kolom((string) $c['r'])] = $v;
                }
            }
            if ($cells) {
                $rows[(int) $row['r']] = $cells;
            }
        }

        return $rows;
    }

    /** Teks sel, termasuk rich text (<r><t>..</t></r>). */
    private static function teks(SimpleXMLElement $el): string
    {
        if (isset($el->t)) {
            return (string) $el->t;
        }
        $s = '';
        foreach ($el->r as $r) {
            $s .= (string) $r->t;
        }

        return $s;
    }

    private static function bersih(?string $v): string
    {
        return trim(preg_replace('/\s+/u', ' ', (string) $v));
    }

    /** "AB12" → 27 (A = 0). */
    private static function kolom(string $ref): int
    {
        $n = 0;
        foreach (str_split(preg_replace('/\d/', '', $ref)) as $ch) {
            $n = $n * 26 + ord($ch) - 64;
        }

        return $n - 1;
    }

    /** Angka serial Excel (mis. 36526) → 'Y-m-d'. */
    public static function tanggal(float $serial): string
    {
        return date('Y-m-d', (int) round(($serial - 25569) * 86400));
    }
}
