<?php

namespace App\Models;

use App\Casts\HtmlBersih;
use App\Support\YouTubeTerbaru;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RenunganHarian extends Model
{
    use \App\Models\Concerns\TercatatDiLog;
    use HasFactory;

    protected $table = 'renungan';

    protected $fillable = [
        'judul',
        'ayat',
        'isi',
        'url_youtube',
        'youtube_otomatis',
        'youtube_channel',
        'youtube_kata_kunci',
    ];

    protected $casts = ['isi' => HtmlBersih::class, 'youtube_otomatis' => 'boolean', 'youtube_dicek_at' => 'datetime'];

    protected static function booted(): void
    {
        // Channel diganti → ID channel lama tidak berlaku lagi.
        // (Blok biasa, bukan arrow fn: nilai balik false/null dari "saving" bisa membatalkan simpan.)
        static::saving(function (self $r) {
            if ($r->isDirty('youtube_channel')) {
                $r->youtube_channel_id = null;
            }
            // Isian boleh dikosongkan, tapi kolomnya tidak boleh null di database.
            foreach (['judul', 'ayat', 'isi', 'url_youtube'] as $k) {
                $r->{$k} ??= '';
            }
        });
    }

    /**
     * Ganti video renungan dengan video terbaru dari channel (kalau berbeda). Pergantian video
     * tercatat di log; status pengecekan disimpan tanpa log supaya log tidak penuh tiap jam.
     */
    public function sinkronYoutube(): string
    {
        if (! $this->youtube_channel) {
            return 'Channel YouTube belum diisi.';
        }

        try {
            $channelId = $this->youtube_channel_id ?: YouTubeTerbaru::channelId($this->youtube_channel);
            if (! $channelId) {
                return $this->catatStatus('Gagal: channel tidak ditemukan. Periksa link channel-nya.');
            }
            static::whereKey($this->id)->update(['youtube_channel_id' => $channelId]);
            $this->youtube_channel_id = $channelId;

            $video = YouTubeTerbaru::ambil($channelId, $this->youtube_kata_kunci);
        } catch (\Throwable $e) {
            return $this->catatStatus('Gagal: ' . $e->getMessage());
        }

        if (! $video) {
            return $this->catatStatus('Tidak ada video yang cocok' . ($this->youtube_kata_kunci ? ' dengan kata kunci "' . $this->youtube_kata_kunci . '"' : '') . '.');
        }

        // Semua ikut video: judul = judul video, ayat dicari di judul/deskripsi, isi = deskripsi
        // (deskripsi yang hanya mengulang judul tidak dihitung sebagai isi).
        $videoBaru = ! str_contains((string) $this->url_youtube, $video['id']);
        // Dibersihkan dulu seperti saat disimpan, supaya teks yang sama tidak dianggap berubah tiap jam.
        $isi = HtmlBersih::bersihkan(YouTubeTerbaru::isiDariDeskripsi($video['deskripsi'], $video['judul']));
        $baru = array_filter([
            'url_youtube' => $videoBaru ? 'https://www.youtube.com/embed/' . $video['id'] : null,
            'judul' => $video['judul'],
            // Video berganti tapi tidak membawa ayat/isi → kosongkan, supaya teks renungan kemarin tidak tertinggal.
            'ayat' => YouTubeTerbaru::ayat($video['judul'], $video['deskripsi']) ?? ($videoBaru ? '' : null),
            'isi' => $isi !== '' ? $isi : ($videoBaru ? '' : null),
        ], fn ($v) => $v !== null);
        $berubah = array_filter($baru, fn ($v, $k) => (string) $this->{$k} !== $v, ARRAY_FILTER_USE_BOTH);

        if ($berubah) {
            $this->update($berubah); // tercatat di log aktivitas
            return $this->catatStatus((isset($berubah['url_youtube']) ? 'Video baru: ' : 'Teks diperbarui: ') . $video['judul']);
        }

        return $this->catatStatus('Sudah video terbaru: ' . $video['judul']);
    }

    private function catatStatus(string $status): string
    {
        static::whereKey($this->id)->update(['youtube_dicek_at' => now(), 'youtube_status' => mb_substr($status, 0, 250)]);

        return $status;
    }
}
