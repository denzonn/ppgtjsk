<?php

namespace App\Models;

use App\Casts\PublicUrl;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * Iuran satu anggota dalam satu tahun. `bulan` = bulan yang sudah dibayar ([1, 2, 3] = Januari–Maret).
 * `keterangan` diisi otomatis dari `bulan` (dipakai halaman publik & API lama); sebaliknya API lama yang
 * hanya mengirim keterangan "Januari-Mei" tetap diubah menjadi daftar bulan.
 */
class Iuran extends Model
{
    use \App\Models\Concerns\TercatatDiLog;
    use HasFactory;

    protected $table = 'iurans';

    const BULAN = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    // ponytail: tarif tetap Rp5.000/bulan (dari data lama 60.000/tahun); jadikan pengaturan kalau tarif berubah per periode.
    const TARIF = 5000;

    protected $fillable = [
        'data_anggota_id',
        'tahun',
        'bulan',
        'nama',
        'kelompok',
        'keterangan',
        'jumlah',
        'catatan',
        'bukti',
    ];

    protected $casts = ['bulan' => 'array', 'bukti' => 'array'];

    protected static function booted()
    {
        static::saving(function (Iuran $i) {
            // Teks hanya dibaca bila bulan tidak ikut dikirim; kalau tidak, bulan yang dikosongkan akan terisi lagi dari keterangan lama.
            $dariTeks = $i->exists ? $i->isDirty('keterangan') && ! $i->isDirty('bulan') : ! $i->bulan;
            $bulan = $dariTeks ? static::bulanDariTeks($i->keterangan) : $i->bulan;
            $i->bulan = collect($bulan)->map(fn ($b) => (int) $b)->filter(fn ($b) => $b >= 1 && $b <= 12)->unique()->sort()->values()->all();
            $i->keterangan = static::ringkas($i->bulan);
            $i->tahun ??= now()->year;
            $i->jumlah = (string) nominal($i->jumlah);
        });
        static::deleted(fn (Iuran $i) => Storage::disk('public')->delete($i->bukti ?? []));
    }

    /** Foto bukti pembayaran: [path di disk public => URL]. */
    public function daftarBukti(): array
    {
        return array_combine($this->bukti ?? [], array_map(PublicUrl::toUrl(...), $this->bukti ?? []));
    }

    public function anggota()
    {
        return $this->belongsTo(DataAnggota::class, 'data_anggota_id');
    }

    /**
     * Status iuran semua anggota aktif di satu tahun (panel admin & aplikasi mobile).
     * baris: [{anggota, iuran, nama, kelompok, bulan, status: lunas|tunggak|belum, tunggakan}]; acuan: bulan patokan status.
     */
    public static function daftar(int $tahun): array
    {
        // Bulan acuan status: bulan berjalan untuk tahun ini, Desember untuk tahun lalu, Januari untuk tahun depan.
        $acuan = $tahun === now()->year ? now()->month : ($tahun < now()->year ? 12 : 1);

        $iuran = static::where('tahun', $tahun)->get();
        $perAnggota = $iuran->whereNotNull('data_anggota_id')->keyBy('data_anggota_id');

        // Semua anggota aktif + sisa data iuran tahun ini (belum tertaut, anggotanya nonaktif, atau ganda) supaya semua yang terhitung di total juga terlihat.
        $aktif = DataAnggota::where('status_active', 1)->orderBy('nama')->get(['id', 'nama', 'wilayah', 'jenis_kelamin']);
        $tampil = $perAnggota->whereIn('data_anggota_id', $aktif->modelKeys())->pluck('id');
        $baris = $aktif->toBase()
            ->map(fn ($a) => (object) ['anggota' => $a, 'iuran' => $perAnggota[$a->id] ?? null, 'nama' => $a->nama, 'kelompok' => $a->wilayah])
            ->concat($iuran->whereNotIn('id', $tampil)->toBase()->map(fn ($i) => (object) ['anggota' => null, 'iuran' => $i, 'nama' => $i->nama, 'kelompok' => $i->kelompok]))
            ->each(function ($b) use ($acuan) {
                $bulan = $b->iuran?->bulan ?? [];
                $b->bulan = $bulan;
                $b->status = ! $bulan ? 'belum' : (in_array($acuan, $bulan) ? 'lunas' : 'tunggak');
                $b->tunggakan = count(array_diff(range(1, $acuan), $bulan));
            })
            ->sortBy(fn ($b) => [['belum' => 2, 'tunggak' => 1, 'lunas' => 0][$b->status], $b->nama])->values();

        return compact('baris', 'acuan', 'iuran');
    }

    /** "Januari-Mei" → [1..5]; "Januari, Maret" → [1, 3]. */
    public static function bulanDariTeks(?string $teks): array
    {
        $no = array_flip(array_map('mb_strtolower', self::BULAN));
        $bulan = [];
        foreach (preg_split('/\s*,\s*/', mb_strtolower(trim((string) $teks))) as $bagian) {
            $ujung = array_map('trim', preg_split('/\s*[-–]\s*/', $bagian));
            if (isset($no[$ujung[0]])) {
                $bulan = array_merge($bulan, range($no[$ujung[0]], $no[end($ujung)] ?? $no[$ujung[0]]));
            }
        }

        return array_values(array_unique($bulan));
    }

    /** [1, 2, 3, 5] → "Januari-Maret, Mei"; [] → "Belum bayar". */
    public static function ringkas(array $bulan): string
    {
        $bagian = [];
        foreach ($bulan as $b) {
            if ($bagian && end($bagian)[1] === $b - 1) {
                $bagian[array_key_last($bagian)][1] = $b;
            } else {
                $bagian[] = [$b, $b];
            }
        }

        return implode(', ', array_map(fn ($r) => self::BULAN[$r[0]].($r[1] !== $r[0] ? '-'.self::BULAN[$r[1]] : ''), $bagian)) ?: 'Belum bayar';
    }
}
