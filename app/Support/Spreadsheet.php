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
    /** Batas ukuran satu bagian XML setelah diekstrak (penangkal zip bomb). */
    const MAKS_XML = 50 * 1024 * 1024;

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
            // Sel & baris kosong dibuang, sama seperti hasil baca .xlsx.
            if ($r = array_filter(array_map(fn ($v) => self::bersih($v), $r), fn ($v) => $v !== '')) {
                $rows[$i] = $r;
            }
            $i++;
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
        if ($xml = self::xml($zip, 'xl/sharedStrings.xml')) {
            foreach ($xml->si as $si) {
                $shared[] = self::teks($si);
            }
        }

        // Sheet pertama sesuai urutan di workbook (belum tentu sheet1.xml).
        $wb = self::xml($zip, 'xl/workbook.xml') ?? throw new RuntimeException('File bukan .xlsx yang valid.');
        $rid = (string) $wb->sheets->sheet[0]->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
        $target = 'worksheets/sheet1.xml';
        foreach (self::xml($zip, 'xl/_rels/workbook.xml.rels')?->Relationship ?? [] as $rel) {
            if ((string) $rel['Id'] === $rid) {
                $target = ltrim(str_replace('/xl/', '', (string) $rel['Target']), '/');
            }
        }
        $sheet = self::xml($zip, 'xl/'.$target);
        $zip->close();
        if (! $sheet) {
            throw new RuntimeException('Sheet pertama tidak ditemukan.');
        }

        $rows = [];
        foreach ($sheet->sheetData->row as $row) {
            $cells = [];
            foreach ($row->c as $c) {
                $t = (string) $c['t'];
                $v = match ($t) {
                    's' => $shared[(int) $c->v] ?? '',
                    'inlineStr' => self::teks($c->is),
                    'b' => (string) $c->v === '1' ? 'TRUE' : 'FALSE',
                    // Angka panjang (NIK, no HP) sering disimpan 8.1234567E+10.
                    default => preg_match('/^\d(\.\d+)?E\+?\d+$/i', (string) $c->v) ? sprintf('%.0f', (float) $c->v) : (string) $c->v,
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

    /** Satu bagian XML di dalam .xlsx; null bila tidak ada. DOCTYPE (celah entitas) tidak pernah ada di .xlsx asli. */
    private static function xml(ZipArchive $zip, string $nama): ?SimpleXMLElement
    {
        if (! $stat = $zip->statName($nama)) {
            return null;
        }
        if ($stat['size'] > self::MAKS_XML) {
            throw new RuntimeException('File terlalu besar setelah dibuka. Bagi menjadi beberapa file.');
        }
        $isi = $zip->getFromName($nama);
        if ($isi === false || stripos($isi, '<!DOCTYPE') !== false) {
            throw new RuntimeException('File bukan .xlsx yang valid.');
        }

        return simplexml_load_string($isi, SimpleXMLElement::class, LIBXML_PARSEHUGE | LIBXML_NONET) ?: throw new RuntimeException('File bukan .xlsx yang valid.');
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
        $v = (string) $v;
        // CSV dari Excel Windows sering berkode ANSI, bukan UTF-8 (nama seperti "René").
        $v = mb_check_encoding($v, 'UTF-8') ? $v : mb_convert_encoding($v, 'UTF-8', 'Windows-1252');

        return trim(preg_replace('/\s+/u', ' ', $v));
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
        return gmdate('Y-m-d', (int) round(($serial - 25569) * 86400)); // gmdate: jam di sel tidak menggeser tanggal
    }
}
