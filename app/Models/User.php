<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Support\Menu;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Passport\HasApiTokens;

class User extends Authenticatable
{
    use \App\Models\Concerns\TercatatDiLog;
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'periode_id',
        'dibuat_oleh',
        'data_anggota_id',
        'akses',
        'akses_mobile',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'akses' => 'array',
        'akses_mobile' => 'array',
    ];

    public function periode()
    {
        return $this->belongsTo(Periode::class);
    }

    public function pembuat()
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function isAdminUtama(): bool
    {
        return $this->role === 'ADMIN' && $this->periode_id === null;
    }

    /** Modul menu yang boleh dibuka (App\Support\Menu). akses null = semua. */
    public function modulDiizinkan(): array
    {
        return $this->isAdminUtama() || $this->akses === null ? \App\Support\Menu::semua() : $this->akses;
    }

    /** Menu yang boleh dibuka di aplikasi mobile. akses_mobile null = mengikuti akses web. */
    public function modulMobile(): array
    {
        return array_values(array_intersect(Menu::MOBILE, $this->isAdminUtama() ? Menu::MOBILE : $this->akses_mobile ?? $this->modulDiizinkan()));
    }

    /** Boleh membuka route ini? Dashboard & utilitas selalu boleh. */
    public function bolehAkses(?string $route): bool
    {
        $modul = \App\Support\Menu::modulDari($route);

        return $modul === null || in_array($modul, $this->modulDiizinkan(), true);
    }

    public function bolehMasuk(): bool
    {
        return $this->isAdminUtama() || (bool) $this->periode?->isAktif();
    }

    public function bolehBuatPeriode(int $mulai, int $selesai): bool
    {
        return $this->isAdminUtama() || $mulai === $this->periode?->tahun_selesai;
    }

    public function bolehBuatAkunDi(Periode $p): bool
    {
        if ($this->isAdminUtama() || $p->id === $this->periode_id) {
            return true;
        }
        if ($p->tahun_mulai !== $this->periode?->tahun_selesai) {
            return false;
        }

        return ! static::where('periode_id', $p->id)
            ->whereIn('dibuat_oleh', static::where('periode_id', $this->periode_id)->select('id'))
            ->exists();
    }

    public function bolehKelolaAkun(User $u): bool
    {
        return $this->isAdminUtama() || $u->periode_id === $this->periode_id;
    }
}
