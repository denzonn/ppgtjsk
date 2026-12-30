<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DataAnggota extends Model
{
    use \App\Models\Concerns\TercatatDiLog;
    use HasFactory;

    /** Pilihan Keterangan Domisili. */
    const DOMISILI = ['Di Dalam Wilayah Pelayanan', 'Di Luar Wilayah Pelayanan'];

    /** Pilihan isian form anggota (panel admin & aplikasi mobile). */
    const OPSI = [
        'jenis_kelamin' => ['Laki-laki', 'Perempuan'],
        'golongan_darah' => ['A', 'B', 'AB', 'O', 'Tidak Tahu'],
        'rhesus' => ['+', '-', 'Tidak Tahu'],
        'bersedia' => ['Ya', 'Tidak'],
        'status' => ['Menikah', 'Belum Menikah'],
        'keanggotaan' => ['SIDI', 'BAPTIS', 'BAPTIS DEWASA', 'BELUM'],
        'pendidikan' => ['SD / Sederajat', 'SMP / Sederajat', 'SMA / Sederajat', 'D3 (Diploma)', 'S1 (Sarjana)', 'S2 (Magister)', 'S3 (Doktor)'],
        'pekerjaan' => ['Pelajar', 'Mahasiswa', 'PNS', 'Wiraswasta', 'Wirausaha', 'Lainnya'],
        'domisili' => self::DOMISILI,
        'keterangan_tinggal' => ['Bersama Orang Tua', 'Rumah Keluarga', 'Kos-kosan', 'Asrama'],
        'keterangan_anggota' => ['Aktif', 'Tidak Aktif'],
    ];

    protected $table = 'data_anggotas';

    protected $fillable = [
        'nik',
        'nama',
        'email',
        'no_hp',
        'tempat_lahir',
        'tanggal_lahir',
        'alamat',
        'jenis_kelamin',
        'golongan_darah',
        'rhesus',
        'bersedia',
        'status',
        'keanggotaan',
        'pendidikan',
        'pekerjaan',
        'domisili',
        'nama_ayah',
        'nama_ibu',
        'keterangan_tinggal',
        'wilayah',
        'status_active',
        'keterangan_anggota',
    ];

    /** "  Zet  SULO'" → "zet sulo": huruf kecil, tanpa tanda baca, spasi tunggal. */
    public static function namaNormal(?string $nama): string
    {
        return trim(preg_replace('/\s+/u', ' ', preg_replace('/[^\p{L}\s]/u', '', mb_strtolower((string) $nama))));
    }

    /**
     * Kelompok anggota yang kemungkinan orang yang sama: [[ 'anggota' => Collection, 'alasan' => [..] ], ...].
     * Pasangan cocok bila NIK sama, nama (dinormalkan) sama, atau nama sangat mirip (beda 1–2 huruf / salah satu
     * nama memuat nama lainnya) DAN tanggal lahirnya tidak bertentangan. Pasangan yang sudah ditandai
     * "bukan orang yang sama" diabaikan.
     * ponytail: perbandingan berpasangan O(n²) ≈ 0,1 dtk untuk ~1.000 anggota; beri cache kalau anggota puluhan ribu.
     */
    public static function kemungkinanGanda(): array
    {
        $semua = static::orderBy('nama')->get()->values();
        if ($semua->count() < 2) {
            return [];
        }
        $abaikan = \Illuminate\Support\Facades\DB::table('anggota_bukan_ganda')->get()
            ->mapWithKeys(fn ($r) => [min($r->anggota_a, $r->anggota_b).'-'.max($r->anggota_a, $r->anggota_b) => true]);
        // Array biasa (bukan Collection) supaya loop berpasangan tetap cepat.
        $id = $semua->pluck('id')->all();
        $nik = $semua->map(fn ($a) => $a->nik ?: null)->all();
        $n = $semua->map(fn ($a) => static::namaNormal($a->nama))->all();
        $len = array_map('strlen', $n);
        $tgl = $semua->map(fn ($a) => $a->tanggal_lahir ? substr($a->tanggal_lahir, 0, 10) : null)->all();
        $jumlah = count($id);

        $induk = range(0, $jumlah - 1);
        $cari = function ($i) use (&$induk, &$cari) {
            return $induk[$i] === $i ? $i : $induk[$i] = $cari($induk[$i]);
        };
        $alasan = [];

        for ($i = 0; $i < $jumlah; $i++) {
            for ($j = $i + 1; $j < $jumlah; $j++) {
                $tglBentrok = $tgl[$i] && $tgl[$j] && $tgl[$i] !== $tgl[$j];
                if ($nik[$i] && $nik[$i] === $nik[$j]) {
                    $why = 'NIK sama';
                } elseif ($n[$i] === $n[$j]) {
                    $why = $tglBentrok ? 'Nama sama, tanggal lahir beda' : 'Nama sama';
                } elseif ($tglBentrok) {
                    continue;
                } elseif ($len[$i] >= 6 && abs($len[$i] - $len[$j]) <= 2
                    && levenshtein($n[$i], $n[$j]) <= ($len[$i] >= 14 ? 2 : 1)) {
                    $why = 'Nama mirip';
                } elseif ($tgl[$i] && $tgl[$i] === $tgl[$j]
                    && (str_contains(" {$n[$i]} ", " {$n[$j]} ") || str_contains(" {$n[$j]} ", " {$n[$i]} "))) {
                    // "zet sulo" vs "zet sulo paramma": hanya kalau tanggal lahirnya juga sama
                    $why = 'Nama mirip, tanggal lahir sama';
                } else {
                    continue;
                }
                if (isset($abaikan[min($id[$i], $id[$j]).'-'.max($id[$i], $id[$j])])) {
                    continue;
                }
                $induk[$cari($j)] = $cari($i);
                $alasan[$id[$i]][] = $why;
            }
        }

        return collect(range(0, $semua->count() - 1))->groupBy(fn ($i) => $cari($i))
            ->filter(fn ($g) => $g->count() > 1)
            ->map(fn ($g) => [
                'anggota' => $g->map(fn ($i) => $semua[$i])->values(),
                'alasan' => $g->flatMap(fn ($i) => $alasan[$semua[$i]->id] ?? [])->unique()->values()->all(),
            ])->values()->all();
    }
}
