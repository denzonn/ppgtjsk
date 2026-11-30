<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class Periode extends Model
{
    protected $fillable = ['tahun_mulai', 'tahun_selesai', 'dibuat_oleh'];

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function isAktif(): bool
    {
        $tahun = now()->year;

        return $this->tahun_mulai <= $tahun && $tahun <= $this->tahun_selesai;
    }

    /** Aktif | Akan datang | Selesai */
    public function status(): string
    {
        return $this->isAktif() ? 'Aktif' : ($this->tahun_mulai > now()->year ? 'Akan datang' : 'Selesai');
    }

    public function sebelumnya(): ?Periode
    {
        return static::where('tahun_selesai', $this->tahun_mulai)->first();
    }

    public function label(): string
    {
        return $this->tahun_mulai.'-'.$this->tahun_selesai;
    }

    /** Tahun-tahun dalam rentang periode, mis. [2026, 2027, 2028]. */
    public function daftarTahun(): array
    {
        return range($this->tahun_mulai, $this->tahun_selesai);
    }

    /** Tahun berjalan bila masuk rentang periode; kalau tidak, tahun terdekat di dalam rentang. */
    public function tahunBawaan(): int
    {
        return max($this->tahun_mulai, min($this->tahun_selesai, now()->year));
    }

    /** Tahun yang dipilih di halaman daftar (?tahun=), default tahun berjalan; null = semua tahun. */
    public static function tahunDipilih(): ?int
    {
        $p = static::aktif();
        if (! $p) return null;
        if (request('tahun') === 'semua') return null;
        $t = (int) request('tahun');

        return in_array($t, $p->daftarTahun(), true) ? $t : $p->tahunBawaan();
    }

    public static function aktif(): ?Periode
    {
        $user = Auth::user();
        if (! $user || $user->role !== 'ADMIN' || ! request()->is('admin', 'admin/*', 'api/*')) {
            return null;
        }
        if ($user->periode_id) {
            return $user->periode;
        }

        if (request()->hasSession() && ($id = session('periode_id')) && ($p = static::find($id))) {
            return $p;
        }

        return static::berjalan();
    }

    /** Periode yang mencakup tahun ini (tanpa melihat siapa yang login), atau yang terbaru. */
    public static function berjalan(): ?Periode
    {
        $tahun = now()->year;

        return static::where('tahun_mulai', '<=', $tahun)->where('tahun_selesai', '>=', $tahun)
            ->orderByDesc('tahun_mulai')->first()
            ?? static::orderByDesc('tahun_mulai')->first();
    }
}
