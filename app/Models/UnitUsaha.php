<?php

namespace App\Models;

use App\Casts\PublicUrl;
use Illuminate\Database\Eloquent\Model;

/** Jasa / produk / sewa yang ditawarkan Unit Usaha PPGT (menu admin Unit Usaha, halaman publik /unit-usaha). */
class UnitUsaha extends Model
{
    use \App\Models\Concerns\TercatatDiLog;

    protected $fillable = ['nama', 'jenis', 'ringkasan', 'deskripsi', 'harga', 'foto', 'nama_kontak', 'no_wa', 'tersedia'];

    protected $casts = ['foto' => PublicUrl::class, 'tersedia' => 'boolean'];

    /** jenis => [label, ikon Material Symbols] */
    public const JENIS = [
        'jasa' => ['Jasa', 'handshake'],
        'produk' => ['Produk', 'shopping_bag'],
        'sewa' => ['Sewa Alat', 'speaker'],
    ];

    /** Link wa.me berisi pesan pembuka tentang layanan ini. */
    public function linkWa(): string
    {
        $pesan = "Halo {$this->nama_kontak}, saya ingin bertanya tentang \"{$this->nama}\" dari Unit Usaha PPGT Jemaat Satria Kasih.";

        return 'https://wa.me/' . KontakSitus::nomorWa($this->no_wa) . '?text=' . rawurlencode($pesan);
    }
}
