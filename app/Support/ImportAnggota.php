<?php

namespace App\Support;

use App\Models\DataAnggota;
use App\Models\Kaderisasi;
use App\Models\Pelatihan;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Import data anggota dari spreadsheet. Mengenali header berdasarkan nama kolom, jadi menerima
 * format template (public/templates/format-import-anggota.xlsx) maupun format pendataan jemaat
 * (Database Lampiran.xlsx: header 2 baris, kolom centang, tanggal lahir dipecah TGL/BLN/THN).
 */
class ImportAnggota
{
    /** Nama kolom (huruf besar, tanpa spasi/tanda baca) → field. Field berawalan _ diolah lebih lanjut. */
    const KOLOM = [
        'NAMALENGKAP' => 'nama', 'NAMA' => 'nama',
        'NIK' => 'nik',
        'JENISKELAMIN' => 'jenis_kelamin', 'JK' => 'jenis_kelamin',
        'TEMPAT' => 'tempat_lahir', 'TEMPATLAHIR' => 'tempat_lahir',
        'TANGGALLAHIR' => 'tanggal_lahir', 'TGLLAHIR' => 'tanggal_lahir',
        'TGL' => '_tgl', 'BLN' => '_bln', 'THN' => '_thn',
        'NOHP' => 'no_hp', 'NOMORHP' => 'no_hp', 'HP' => 'no_hp', 'NOTELP' => 'no_hp', 'NOWA' => 'no_hp', 'WHATSAPP' => 'no_hp',
        'EMAIL' => 'email',
        'ALAMAT' => 'alamat',
        'KELOMPOK' => 'wilayah', 'WILAYAHKELOMPOK' => 'wilayah', 'WILAYAH' => 'wilayah',
        'STATUSTINGGAL' => 'keterangan_tinggal', 'KETERANGANTINGGAL' => 'keterangan_tinggal', 'TEMPATTINGGAL' => 'keterangan_tinggal',
        'DOMISILI' => 'domisili', 'DALAMWILAYAHPELAYANAN' => '_dalam', 'LUARWILAYAHPELAYANAN' => '_luar',
        'PENDIDIKANTERAKHIR' => 'pendidikan', 'PENDIDIKAN' => 'pendidikan',
        'PEKERJAAN' => 'pekerjaan', 'POTENSI' => 'pekerjaan',
        'PELAJAR' => '_Pelajar', 'MAHASISWA' => '_Mahasiswa', 'BEKERJA' => '_Bekerja', 'MENCARIPEKERJAAN' => '_Mencari Pekerjaan',
        'STATUSPERNIKAHAN' => 'status', 'STATUS' => 'status',
        'KEANGGOTAAN' => 'keanggotaan', 'BAPTIS' => '_baptis', 'SIDI' => '_sidi', 'SIDIBAPTISDEWASA' => '_sidi',
        'GOLONGANDARAH' => 'golongan_darah', 'GOLDARAH' => 'golongan_darah',
        'RHESUS' => 'rhesus', 'RHESUSGOLDARAH' => 'rhesus',
        'BERSEDIADONOR' => 'bersedia', 'BERSEDIAMENDONOR' => 'bersedia', 'BERSEDIA' => 'bersedia',
        'NAMAAYAH' => 'nama_ayah', 'NAMAIBU' => 'nama_ibu',
        'LKPD' => '_LKPD', 'TAHUNLKPD' => '_LKPD_thn', 'LKPL' => '_LKPL', 'TAHUNLKPL' => '_LKPL_thn',
        'LKPA' => '_LKPA', 'TAHUNLKPA' => '_LKPA_thn', 'TOT' => '_TOT', 'TAHUNTOT' => '_TOT_thn',
    ];

    const FIELD = ['nama', 'nik', 'email', 'no_hp', 'tempat_lahir', 'tanggal_lahir', 'alamat', 'jenis_kelamin', 'golongan_darah',
        'rhesus', 'bersedia', 'status', 'keanggotaan', 'pendidikan', 'pekerjaan', 'domisili', 'nama_ayah', 'nama_ibu',
        'keterangan_tinggal', 'wilayah'];

    /**
     * Baris spreadsheet → ['baris' => [[no, data, pelatihan]], 'dikenali' => [label kolom], 'diabaikan' => [label kolom]].
     */
    public static function olah(array $rows): array
    {
        $kunci = fn ($s) => preg_replace('/[^A-Z0-9]/', '', mb_strtoupper((string) $s));

        // Header = baris pertama yang punya kolom NAMA / NAMA LENGKAP (dicari di 30 baris awal).
        $h = $namaCol = null;
        foreach (array_slice($rows, 0, 30, true) as $i => $r) {
            foreach ($r as $c => $v) {
                if (in_array($kunci($v), ['NAMALENGKAP', 'NAMA'], true)) {
                    [$h, $namaCol] = [$i, $c];
                    break 2;
                }
            }
        }
        if ($h === null) {
            throw new RuntimeException('Kolom "NAMA LENGKAP" tidak ditemukan. Gunakan format import yang disediakan.');
        }

        // Header 2 baris (sel NAMA digabung ke bawah): sub-judul di baris berikutnya menimpa judul grup.
        $sub = $rows[$h + 1] ?? [];
        $duaBaris = ! isset($sub[$namaCol]) && array_filter($sub, fn ($v) => isset(self::KOLOM[$kunci($v)]));
        $label = $rows[$h];
        if ($duaBaris) {
            $label = $sub + $label;
        }
        $peta = $dikenali = $diabaikan = [];
        foreach ($label as $c => $l) {
            if (isset(self::KOLOM[$k = $kunci($l)])) {
                $peta[$c] ??= self::KOLOM[$k];
                $dikenali[] = $l;
            } elseif (! in_array($k, ['NO', ''], true)) {
                $diabaikan[] = $l;
            }
        }

        $hasil = [];
        foreach ($rows as $i => $r) {
            $nama = $r[$namaCol] ?? '';
            // Lewati header, baris kode kolom (A, B, C…), baris kosong, dan baris contoh dari template.
            if ($i <= $h + ($duaBaris ? 1 : 0) || mb_strlen($nama) <= 2 || str_starts_with($nama, 'Contoh ')) {
                continue;
            }
            $mentah = [];
            foreach ($peta as $c => $f) {
                if (($r[$c] ?? '') !== '') {
                    $mentah[$f] = $r[$c];
                }
            }
            $hasil[] = [$i, ...self::normal($mentah)];
        }

        return ['baris' => $hasil, 'dikenali' => $dikenali, 'diabaikan' => array_values(array_unique($diabaikan))];
    }

    /** Nilai mentah satu baris → [data anggota, [[pelatihan, tahun]]], diseragamkan dengan pilihan di form anggota. */
    private static function normal(array $m): array
    {
        $ya = fn ($v) => $v !== null && ! preg_match('/^(|-|0|tidak.*|belum.*|n|no|x|false)$/u', mb_strtolower(trim($v)));
        $kecil = fn ($v) => mb_strtolower(trim((string) $v));
        $d = array_intersect_key($m, array_flip(self::FIELD));
        $d['nama'] = trim(preg_replace('/\s+/u', ' ', $d['nama']));

        // Tanggal lahir: kolom TGL/BLN/THN, angka serial Excel, atau teks (2000-01-31 / 31-01-2000 / 31/01/2000).
        if (isset($m['_tgl'], $m['_bln'], $m['_thn']) && checkdate((int) $m['_bln'], (int) $m['_tgl'], (int) $m['_thn'])) {
            $d['tanggal_lahir'] = sprintf('%04d-%02d-%02d', $m['_thn'], $m['_bln'], $m['_tgl']);
        } elseif (isset($d['tanggal_lahir'])) {
            $t = $d['tanggal_lahir'];
            $d['tanggal_lahir'] = match (true) {
                is_numeric($t) && $t > 2100 && $t < 100000 => Spreadsheet::tanggal((float) $t),
                (bool) preg_match('/^(\d{4})[-\/.](\d{1,2})[-\/.](\d{1,2})/', $t, $x) && checkdate($x[2], $x[3], $x[1]) => sprintf('%04d-%02d-%02d', $x[1], $x[2], $x[3]),
                (bool) preg_match('/^(\d{1,2})[-\/.](\d{1,2})[-\/.](\d{4})/', $t, $x) && checkdate($x[2], $x[1], $x[3]) => sprintf('%04d-%02d-%02d', $x[3], $x[2], $x[1]),
                default => null,
            };
        }
        // Tahun 2 digit (0085), tanggal mendatang, dsb. lebih baik kosong daripada salah.
        if (isset($d['tanggal_lahir']) && ($d['tanggal_lahir'] < '1900-01-01' || $d['tanggal_lahir'] >= date('Y-m-d'))) {
            $d['tanggal_lahir'] = null;
        }

        if (isset($d['jenis_kelamin'])) {
            $jk = $kecil($d['jenis_kelamin']);
            $d['jenis_kelamin'] = match (true) {
                str_starts_with($jk, 'l'), str_starts_with($jk, 'pria') => 'Laki-laki',
                str_starts_with($jk, 'p'), str_starts_with($jk, 'w') => 'Perempuan',
                default => $d['jenis_kelamin'],
            };
        }

        if (isset($d['pendidikan'])) {
            $p = preg_replace('/[^A-Z0-9]/', '', mb_strtoupper($d['pendidikan']));
            $d['pendidikan'] = match (true) {
                str_starts_with($p, 'SMA') || str_starts_with($p, 'SMK') || str_starts_with($p, 'SLTA') => 'SMA / Sederajat',
                str_starts_with($p, 'SMP') || str_starts_with($p, 'SLTP') => 'SMP / Sederajat',
                str_starts_with($p, 'SD') => 'SD / Sederajat',
                (bool) preg_match('/^D[1-4]|^DIPLOMA/', $p) => 'D3 (Diploma)',
                str_starts_with($p, 'S1') || str_starts_with($p, 'SARJANA') => 'S1 (Sarjana)',
                str_starts_with($p, 'S2') || str_starts_with($p, 'MAGISTER') => 'S2 (Magister)',
                str_starts_with($p, 'S3') || str_starts_with($p, 'DOKTOR') => 'S3 (Doktor)',
                default => $d['pendidikan'],
            };
        }

        if (isset($d['keterangan_tinggal'])) {
            $t = $kecil($d['keterangan_tinggal']);
            $d['keterangan_tinggal'] = match (true) {
                str_contains($t, 'orang tua') => 'Bersama Orang Tua',
                str_contains($t, 'kos') || str_contains($t, 'kontrak') => 'Kos-kosan',
                str_contains($t, 'asrama') => 'Asrama',
                str_contains($t, 'keluarga') => 'Rumah Keluarga',
                default => $d['keterangan_tinggal'],
            };
        }

        if (isset($d['wilayah'])) {
            $d['wilayah'] = self::kelompok(trim($d['wilayah']));
        }

        if (! isset($d['domisili']) && ($ya($m['_dalam'] ?? null) || $ya($m['_luar'] ?? null))) {
            $d['domisili'] = $ya($m['_dalam'] ?? null) ? 'Di Dalam Wilayah Pelayanan' : 'Di Luar Wilayah Pelayanan';
        } elseif (isset($d['domisili'])) {
            $d['domisili'] = str_contains($kecil($d['domisili']), 'luar') ? 'Di Luar Wilayah Pelayanan' : 'Di Dalam Wilayah Pelayanan';
        }

        // Kolom centang potensi. "Bekerja"/"Mencari Pekerjaan" belum ada di pilihan form → Lainnya.
        if (! isset($d['pekerjaan'])) {
            foreach (['Pelajar', 'Mahasiswa', 'Bekerja', 'Mencari Pekerjaan'] as $p) {
                if ($ya($m['_'.$p] ?? null)) {
                    $d['pekerjaan'] = in_array($p, ['Pelajar', 'Mahasiswa']) ? $p : 'Lainnya';
                    break;
                }
            }
        }

        if (! isset($d['keanggotaan']) && (isset($m['_sidi']) || isset($m['_baptis']))) {
            $d['keanggotaan'] = $ya($m['_sidi'] ?? null) ? 'SIDI' : ($ya($m['_baptis'] ?? null) ? 'BAPTIS' : 'BELUM');
        } elseif (isset($d['keanggotaan'])) {
            $d['keanggotaan'] = mb_strtoupper($d['keanggotaan']);
        }

        if (isset($d['golongan_darah'])) {
            $g = mb_strtoupper(str_replace(' ', '', $d['golongan_darah']));
            // "A+" sekaligus mengisi rhesus
            if (preg_match('/^(AB|A|B|O)([+-])$/', $g, $x)) {
                [$g, $d['rhesus']] = [$x[1], $d['rhesus'] ?? $x[2]];
            }
            $d['golongan_darah'] = in_array($g, ['A', 'B', 'AB', 'O']) ? $g : 'Tidak Tahu';
        }
        if (isset($d['rhesus'])) {
            $r = $kecil($d['rhesus']);
            $d['rhesus'] = match (true) {
                str_contains($r, '-') || str_contains($r, 'neg') => '-',
                str_contains($r, '+') || str_contains($r, 'pos') => '+',
                default => 'Tidak Tahu',
            };
        }
        if (isset($d['bersedia'])) {
            $d['bersedia'] = $ya($d['bersedia']) ? 'Ya' : 'Tidak';
        }
        if (isset($d['status'])) {
            $d['status'] = preg_match('/belum|tidak|lajang|single|bujang/', $kecil($d['status'])) ? 'Belum Menikah' : 'Menikah';
        }
        // "7,37101E+15" (CSV dari Excel): digit aslinya sudah hilang, jangan disimpan sebagai nomor palsu.
        foreach (['nik', 'no_hp'] as $k) {
            if (isset($d[$k]) && preg_match('/\dE\+?\d/i', $d[$k])) {
                unset($d[$k]);
            }
        }
        if (isset($d['nik'])) {
            $d['nik'] = preg_replace('/\D/', '', $d['nik']) ?: null;
        }
        if (isset($d['no_hp'])) {
            $hp = preg_replace('/\D/', '', $d['no_hp']);
            $d['no_hp'] = str_starts_with($hp, '62') ? '0'.substr($hp, 2) : ($hp !== '' && $hp[0] !== '0' ? '0'.$hp : $hp);
        }
        if (isset($d['email'])) {
            $d['email'] = filter_var(mb_strtolower($d['email']), FILTER_VALIDATE_EMAIL) ?: null;
        }

        // Kolom database maksimal 255 huruf (kecuali alamat); satu sel kepanjangan tidak boleh menggagalkan seluruh potongan.
        foreach ($d as $k => $v) {
            if ($k !== 'alamat' && is_string($v)) {
                $d[$k] = mb_substr($v, 0, 255);
            }
        }

        // Pelatihan: kolom centang dan/atau kolom tahun. Tahun 0 = tahun tidak diketahui.
        $pelatihan = [];
        foreach (['LKPD', 'LKPL', 'LKPA', 'TOT'] as $p) {
            $tahun = $m["_{$p}_thn"] ?? null;
            if ($ya($m["_$p"] ?? null) || $ya($tahun)) {
                $pelatihan[] = [$p, is_numeric($tahun) ? (int) $tahun : 0];
            }
        }

        return [array_filter($d, fn ($v) => $v !== null && $v !== ''), $pelatihan];
    }

    /**
     * Cocokkan dengan anggota yang sudah ada. Sama = NIK sama, atau nama sama dan tanggal lahir sama/salah satunya kosong
     * (kecuali NIK keduanya terisi dan berbeda: itu orang lain).
     * Hasil: [id anggota lama | null, ...] sejajar dengan $baris; baris yang ganda di dalam file bernilai false.
     */
    /**
     * Isian kolom KELOMPOK → nama di menu Kelompok periode ini: cocok persis (tanpa beda huruf besar/kecil),
     * atau angka yang sama dengan angka di nama kelompok ("1" → "Kelompok 1" / "Wilayah 1").
     * Tidak ada yang cocok → angka jadi "Kelompok N", teks dirapikan (tetap disimpan, ditandai kelompok baru).
     */
    public static function kelompok(string $w, ?array $daftar = null): string
    {
        static $cache; // dipanggil per baris Excel → cukup satu query per proses import
        $daftar ??= $cache ??= \App\Models\Kelompok::pilihan()->pluck('nama')->all();
        foreach ($daftar as $nama) {
            if (mb_strtolower($nama) === mb_strtolower($w)) {
                return $nama;
            }
            if (is_numeric($w) && preg_match('/(\d+)\s*$/', $nama, $m) && (int) $m[1] === (int) $w) {
                return $nama;
            }
        }

        return is_numeric($w) ? 'Kelompok '.(int) $w : mb_convert_case($w, MB_CASE_TITLE);
    }

    public static function cocokkan(array $baris): array
    {
        $ada = DataAnggota::get(['id', 'nama', 'nik', 'tanggal_lahir']);
        $nik = $ada->whereNotNull('nik')->where('nik', '!=', '')->pluck('id', 'nik');
        $nama = $ada->groupBy(fn ($a) => DataAnggota::namaNormal($a->nama));

        $dilihat = [];
        $hasil = [];
        foreach ($baris as [, $d]) {
            $n = DataAnggota::namaNormal($d['nama']);
            $tgl = $d['tanggal_lahir'] ?? null;
            $kunciFile = $d['nik'] ?? $n.'|'.$tgl;
            if (isset($dilihat[$kunciFile])) {
                $hasil[] = false;

                continue;
            }
            $dilihat[$kunciFile] = true;

            $calon = ($nama[$n] ?? collect())->filter(fn ($a) => (! $tgl || ! $a->tanggal_lahir || substr($a->tanggal_lahir, 0, 10) === $tgl)
                && (! isset($d['nik']) || ! $a->nik || (string) $a->nik === (string) $d['nik']));
            $hasil[] = (isset($d['nik']) ? $nik[$d['nik']] ?? null : null) ?? ($calon->count() === 1 ? $calon->first()->id : null);
        }

        return $hasil;
    }

    /** Simpan sebagian baris. Data lama hanya dilengkapi (kolom kosong diisi), tidak ditimpa. */
    public static function simpan(array $baris): array
    {
        $cocok = self::cocokkan($baris);
        $idPelatihan = Pelatihan::pluck('id', 'nama_pelatihan');
        // Log aktivitas dicatat sekali (ringkasan) oleh controller, bukan per baris.
        return DataAnggota::withoutEvents(fn () => DB::transaction(function () use ($baris, $cocok, $idPelatihan) {
            $hitung = ['baru' => 0, 'dilengkapi' => 0, 'dilewati' => 0];
            foreach ($baris as $i => [, $d, $pelatihan]) {
                if ($cocok[$i] === false) {
                    $hitung['dilewati']++;

                    continue;
                }
                if ($id = $cocok[$i]) {
                    $a = DataAnggota::find($id);
                    $a->fill(array_filter($d, fn ($k) => blank($a->$k), ARRAY_FILTER_USE_KEY))->save();
                    $hitung['dilengkapi']++;
                } else {
                    $a = DataAnggota::create($d + ['status_active' => true, 'keterangan_anggota' => 'Aktif']);
                    $hitung['baru']++;
                }

                $sudah = Kaderisasi::where('anggota_id', $a->id)->pluck('pelatihan_id');
                $tambah = collect($pelatihan ?: ($sudah->isEmpty() ? [['Belum Pernah Ikut', 0]] : []))
                    ->filter(fn ($p) => isset($idPelatihan[$p[0]]) && ! $sudah->contains($idPelatihan[$p[0]]))
                    ->map(fn ($p) => ['anggota_id' => $a->id, 'pelatihan_id' => $idPelatihan[$p[0]], 'tahun' => $p[1], 'created_at' => now(), 'updated_at' => now()]);
                if ($tambah->isNotEmpty()) {
                    Kaderisasi::insert($tambah->values()->all());
                }
                // Sudah ikut pelatihan → "Belum Pernah Ikut" dihapus (bila tertinggal, form ubah akan menghapus pelatihannya).
                if ($pelatihan && isset($idPelatihan['Belum Pernah Ikut'])) {
                    Kaderisasi::where('anggota_id', $a->id)->where('pelatihan_id', $idPelatihan['Belum Pernah Ikut'])->delete();
                }
            }

            return $hitung;
        }));
    }
}
