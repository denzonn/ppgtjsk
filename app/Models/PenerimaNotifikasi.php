<?php

namespace App\Models;

use App\Models\Concerns\BerPeriode;
use App\Support\Notifikasi;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/** Penerima pengingat ulang tahun anggota (Telegram / WhatsApp), diatur pengurus tiap periode. */
class PenerimaNotifikasi extends Model
{
    use \App\Models\Concerns\TercatatDiLog, BerPeriode;

    protected $table = 'penerima_notifikasi';

    protected $fillable = ['periode_id', 'nama', 'saluran', 'tujuan', 'hari', 'aktif'];

    protected $casts = ['aktif' => 'boolean', 'terakhir_kirim' => 'date', 'hari' => 'integer'];

    const SALURAN = ['telegram' => 'Telegram', 'whatsapp' => 'WhatsApp'];

    protected static function booted(): void
    {
        // Penerima Telegram selalu punya kode tautan sambung.
        // (Blok biasa, bukan arrow fn: nilai balik false dari "saving" membatalkan simpan — dulu penerima WhatsApp gagal tersimpan.)
        static::saving(function (self $p) {
            if ($p->saluran === 'telegram') {
                $p->kode ??= Str::lower(Str::random(10));
            }
        });
    }

    public function terhubung(): bool
    {
        return filled($this->tujuan);
    }

    /** Tautan yang dikirim ke penerima: buka → tekan Start → chat ID tersimpan. */
    public function tautanTelegram(): ?string
    {
        $bot = config('services.telegram.username');

        return $bot && $this->kode ? "https://t.me/{$bot}?start={$this->kode}" : null;
    }

    /**
     * Tandai "sudah dikirim hari ini" SEBELUM mengirim, dalam satu query: bila scheduler dan cron URL berjalan
     * bersamaan, hanya satu yang mendapat giliran. False = sudah dikirim / sedang dikirim proses lain.
     */
    public function ambilGiliran(string $hariIni): bool
    {
        return static::withoutGlobalScopes()->whereKey($this->id)
            ->where(fn ($q) => $q->whereNull('terakhir_kirim')->orWhere('terakhir_kirim', '<>', $hariIni))
            ->update(['terakhir_kirim' => $hariIni]) > 0;
    }

    /**
     * Catat hasil kirim tanpa memicu log aktivitas (bukan perubahan oleh pengurus).
     * Gagal → tanggal kirim dikembalikan supaya dicoba lagi pada jadwal berikutnya.
     */
    public function catatKirim(bool $ok, string $status): void
    {
        static::withoutGlobalScopes()->whereKey($this->id)->update([
            'terakhir_kirim' => $ok ? now('Asia/Makassar')->toDateString() : $this->terakhir_kirim?->toDateString(),
            'terakhir_status' => mb_substr($status, 0, 250),
        ]);
    }

    /**
     * Ambil pesan "/start <kode>" yang masuk ke bot (getUpdates, tanpa webhook → jalan juga di localhost)
     * lalu simpan chat ID ke penerima yang kodenya cocok. Mengembalikan jumlah penerima yang baru tersambung.
     * ponytail: polling saat halaman admin dibuka & sebelum kirim harian; pakai webhook bila situs sudah HTTPS publik.
     */
    public static function sambungDariTelegram(): int
    {
        if (! Notifikasi::siap('telegram')) return 0;

        try {
            $res = Http::timeout(8)->get('https://api.telegram.org/bot' . config('services.telegram.token') . '/getUpdates', [
                'offset' => Cache::get('telegram_offset', 0),
                'allowed_updates' => json_encode(['message']),
            ]);
        } catch (\Throwable) {
            return 0;
        }

        $baru = 0;
        foreach ($res->json('result') ?? [] as $u) {
            Cache::forever('telegram_offset', $u['update_id'] + 1); // tandai sudah dibaca
            $pesan = $u['message'] ?? null;
            if (! $pesan || ! preg_match('~^/start\s+([a-z0-9]{10})$~', trim($pesan['text'] ?? ''), $m)) continue;

            $p = static::withoutGlobalScopes()->where('saluran', 'telegram')->where('kode', $m[1])->first();
            if (! $p) continue;

            // Tanpa log aktivitas: ini penerima yang menyambung sendiri, bukan perubahan pengurus.
            static::withoutGlobalScopes()->whereKey($p->id)->update(['tujuan' => (string) $pesan['chat']['id']]);
            Notifikasi::kirim('telegram', (string) $pesan['chat']['id'],
                '✅ Terhubung! Halo ' . e($p->nama) . ", Anda akan menerima pengingat ulang tahun anggota PPGT Jemaat Satria Kasih di sini.");
            $baru++;
        }

        return $baru;
    }
}
