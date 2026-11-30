<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pelatihan extends Model
{
    use HasFactory;

    protected $table = 'pelatihans';

    protected $fillable = [
        'nama_pelatihan',
    ];

    /** Jenjang kaderisasi: ikut pelatihan ini berarti sudah ikut prasyaratnya (dicocokkan lewat nama). */
    const SYARAT = [
        'LKPL' => ['LKPD'],
        'LKPA' => ['LKPD', 'LKPL'],
        'TOT' => ['LKPD', 'LKPL'],
    ];

    /**
     * Pilihan kaderisasi dari form → [pelatihan_id => tahun]. Prasyarat ditambahkan otomatis,
     * "Belum Pernah Ikut" berdiri sendiri, tahun dipasangkan per ID pelatihan (kosong → "0").
     * $nama = [id => nama_pelatihan]; $tahun = [pelatihan_id => tahun].
     */
    public static function susun(array $nama, array $kaderisasi, array $tahun): array
    {
        $kode = array_map(fn ($n) => strtoupper(trim($n)), $nama);
        $idDari = array_flip($kode);
        $dipilih = array_values(array_intersect(array_map('intval', $kaderisasi), array_keys($nama)));

        $belum = array_filter($dipilih, fn ($id) => str_starts_with($kode[$id], 'BELUM'));
        if ($belum) {
            return [reset($belum) => '0'];
        }

        foreach ($dipilih as $id) {
            foreach (self::SYARAT[$kode[$id]] ?? [] as $syarat) {
                if (isset($idDari[$syarat])) {
                    $dipilih[] = $idDari[$syarat];
                }
            }
        }
        $dipilih = array_unique($dipilih);
        sort($dipilih);

        $hasil = [];
        foreach ($dipilih as $id) {
            $t = trim((string) ($tahun[$id] ?? ''));
            $hasil[$id] = $t !== '' ? $t : '0';
        }

        return $hasil;
    }

    /** Ganti seluruh kaderisasi anggota dengan pilihan dari form. */
    public static function simpanKaderisasi(int $anggotaId, array $kaderisasi, array $tahun): void
    {
        $baris = [];
        foreach (self::susun(static::pluck('nama_pelatihan', 'id')->all(), $kaderisasi, $tahun) as $id => $t) {
            $baris[] = ['anggota_id' => $anggotaId, 'pelatihan_id' => $id, 'tahun' => $t, 'created_at' => now(), 'updated_at' => now()];
        }
        Kaderisasi::where('anggota_id', $anggotaId)->delete();
        Kaderisasi::insert($baris);
    }
}
