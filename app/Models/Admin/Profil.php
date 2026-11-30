<?php

namespace App\Models\Admin;

use App\Casts\PublicUrl;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Profil extends Model implements HasMedia
{
    use \App\Models\Concerns\TercatatDiLog;
    use HasFactory, InteractsWithMedia;

    protected $table = 'profils';

    protected $fillable = [
        'periode_id',
        'content',
        'photo'
    ];

    /** URL lengkap berbasis APP_URL saat dibaca; database tetap menyimpan path relatif. */
    protected $casts = [
        'photo' => PublicUrl::class,
    ];

    protected $appends = ['periode'];

    public function periodeKepengurusan()
    {
        return $this->belongsTo(\App\Models\Periode::class, 'periode_id');
    }

    /**
     * Pecah isi CKEditor jadi blok rapi untuk halaman publik:
     *   ['teks', 'paragraf...']  atau  ['grup', 'Judul', [[label, nilai], ...]]
     * Isi lama menyusun "kolom" dengan deretan &nbsp; (mis. "Bidang I      Bidang III" lalu
     * "Ketua : A      Ketua : B"); deretan spasi ≥3 dianggap pemisah kolom.
     * ponytail: heuristik khusus format isi profil yang ada; isi dengan format lain tetap tampil sebagai paragraf.
     */
    public static function susunan(?string $html): array
    {
        $html = preg_replace('~</(p|li|h\d|div)>|<br\s*/?>~i', "\n", (string) $html);
        $html = preg_replace('~<li[^>]*>~i', "\n• ", $html);
        $html = preg_replace('~<(strong|b)\b[^>]*>~i', '[B]', preg_replace('~</(strong|b)>~i', '[/B]', $html));
        $teks = str_replace("\u{00a0}", ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5));

        $blok = [];
        $kolom = [];   // indeks grup aktif per kolom
        $baruGrup = function (string $judul) use (&$blok) {
            $blok[] = ['grup', $judul, []];
            return array_key_last($blok);
        };

        foreach (explode("\n", $teks) as $baris) {
            $tebal = str_contains($baris, '[B]');
            $baris = str_replace(['[B]', '[/B]'], '', $baris);
            $sel = array_values(array_filter(array_map('trim', preg_split('/ {3,}/', $baris)), 'strlen'));
            if (! $sel) continue;
            $polos = trim(preg_replace('/ +/', ' ', implode(' ', $sel)));

            // Kalimat panjang = narasi; menutup susunan kolom sebelumnya.
            if (mb_strlen($polos) > 120) {
                $blok[] = ['teks', $polos];
                $kolom = [];
                continue;
            }

            // Ubah sel jadi pasangan [label, nilai]; label tanpa nilai disimpan di $sisa.
            $pasangan = [];
            $sisa = [];
            foreach ($sel as $s) {
                $s = preg_replace('/ +/', ' ', $s);
                if (str_starts_with($s, ':')) {
                    $pasangan[] = [array_pop($sisa) ?? '', trim(substr($s, 1))];
                } elseif (preg_match('/^(.*?)\s*:\s*(.*)$/', $s, $m)) {
                    $m[2] === '' ? $sisa[] = $m[1] : $pasangan[] = [$m[1], $m[2]];
                } else {
                    $sisa[] = $s;
                }
            }

            if ($pasangan) {
                // Grup daftar berbutir (mis. Penasehat) tidak menampung baris "Ketua : ..." berikutnya.
                $daftar = count($kolom) === 1 && $blok[$kolom[0]][2] && ! array_filter(array_column($blok[$kolom[0]][2], 0));
                if (! $kolom || ($daftar && $pasangan[0][0] !== '')) $kolom = [$baruGrup('Pengurus Inti')];
                foreach ($pasangan as $i => $p) {
                    $blok[$kolom[min($i, count($kolom) - 1)]][2][] = $p;
                }
            } elseif (str_starts_with($polos, '•')) {
                // Butir di bawah judul grup (mis. Penasehat) masuk kartu; butir lain tetap daftar narasi.
                $kolom ? $blok[$kolom[0]][2][] = ['', trim(ltrim($polos, '•'))] : $blok[] = ['teks', $polos];
            } elseif ($tebal || (! str_contains($baris, ':') && mb_strlen($polos) < 60 && ! str_ends_with($polos, '.'))) {
                // Judul grup: teks tebal, atau baris pendek tanpa titik dua yang bukan kalimat.
                $kolom = array_map($baruGrup, $sisa);
            } else {
                $blok[] = ['teks', $polos];
                $kolom = [];
            }
        }

        // Grup tanpa isi (judul yatim) tidak perlu ditampilkan.
        return array_values(array_filter($blok, fn ($b) => $b[0] === 'teks' || $b[2]));
    }

    /** Teks periode format lama ("Periode 2013 - 2015") untuk view publik dan API. */
    public function getPeriodeAttribute()
    {
        $p = $this->periodeKepengurusan;

        return $p ? "Periode {$p->tahun_mulai} - {$p->tahun_selesai}" : null;
    }
}
