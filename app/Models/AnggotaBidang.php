<?php

namespace App\Models;

use App\Models\Concerns\BerPeriode;

use App\Casts\PublicUrl;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AnggotaBidang extends Model
{
    use \App\Models\Concerns\TercatatDiLog, BerPeriode, HasFactory;

    protected $table = 'anggota_bidangs';

    protected $fillable = [
        'periode_id',
        'data_anggota_id',
        'kelompok_id',
        'peran_kelompok',
        'nama_anggota',
        'foto',
        'jabatans_id',
        'bidangs_id',
        'mulai',
        'selesai',
        'alasan_selesai',
        'catatan',
        'jenis',
        'sebelumnya_id',
    ];

    /** URL lengkap berbasis APP_URL saat dibaca; database tetap menyimpan path relatif. */
    protected $casts = [
        'foto' => PublicUrl::class,
        'mulai' => 'date',
        'selesai' => 'date',
    ];

    /** Pengurus kelompok (di luar bidang): kelompok_id + peran_kelompok. */
    const PERAN_KELOMPOK = ['koordinator' => 'Koordinator', 'wakil' => 'Wakil Koordinator'];

    /** Masa koreksi: dalam sekian hari setelah dibuat, data boleh diubah/dihapus bebas (salah input). Lewat itu → PAW. */
    const BATAS_UBAH_HARI = 2;

    public function anggota()
    {
        return $this->belongsTo(DataAnggota::class, 'data_anggota_id');
    }

    public function kelompok()
    {
        return $this->belongsTo(Kelompok::class);
    }

    public function scopeDiBidang($q)
    {
        return $q->whereNotNull($q->qualifyColumn('bidangs_id'));
    }

    public function diKelompok(): bool
    {
        return $this->kelompok_id !== null;
    }

    /** Nama jabatan untuk tampilan: jabatan bidang, atau peran di kelompok. */
    public function namaJabatan(): string
    {
        return $this->diKelompok() ? (self::PERAN_KELOMPOK[$this->peran_kelompok] ?? '-') : ($this->jabatan->nama_jabatan ?? '-');
    }

    /** Tempat tugas: nama bidang, atau nama kelompok. */
    public function namaTempat(): string
    {
        return $this->diKelompok() ? ($this->kelompok->nama ?? '-') : ($this->bidang->nama_bidang ?? '-');
    }

    /** Masih dalam masa koreksi (boleh ganti orang / hapus permanen)? */
    public function bolehDiubah(): bool
    {
        return $this->created_at === null || $this->created_at->gt(now()->subDays(self::BATAS_UBAH_HARI));
    }

    /** Alasan berakhirnya masa tugas (PAW / akhiri). "Reshuffle" diisi otomatis saat pindah posisi. */
    const ALASAN = ['Mengundurkan diri', 'Pindah domisili', 'Studi / bekerja di luar daerah', 'Meninggal dunia', 'Diberhentikan', 'Lainnya'];

    /** Pengurus yang masih menjabat (belum ditutup karena PAW / reshuffle / diakhiri). */
    public function scopeAktif($q)
    {
        return $q->whereNull($q->qualifyColumn('selesai'));
    }

    public function masihAktif(): bool
    {
        return $this->selesai === null;
    }

    /** PAW: orang yang digantikan; reshuffle: posisi lama orang yang sama. */
    public function sebelumnya()
    {
        return $this->belongsTo(self::class, 'sebelumnya_id');
    }

    /** Siapa yang melanjutkan posisi ini (pengganti PAW / posisi baru setelah reshuffle). */
    public function penerus()
    {
        return $this->hasOne(self::class, 'sebelumnya_id');
    }

    public function jabatan()
    {
        return $this->belongsTo(JabatanBidang::class, 'jabatans_id', 'id');
    }

    public function bidang()
    {
        return $this->belongsTo(Bidang::class, 'bidangs_id', 'id');
    }
}
