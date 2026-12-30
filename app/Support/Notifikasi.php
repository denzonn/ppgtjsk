<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;

/**
 * Kirim pesan teks ke Telegram (Bot API) atau WhatsApp (gateway Fonnte).
 * Token di .env: TELEGRAM_BOT_TOKEN, FONNTE_TOKEN. Mengembalikan [berhasil, keterangan].
 */
class Notifikasi
{
    public static function siap(string $saluran): bool
    {
        return filled($saluran === 'telegram' ? config('services.telegram.token') : config('services.fonnte.token'));
    }

    public static function kirim(string $saluran, string $tujuan, string $pesan): array
    {
        if (! self::siap($saluran)) {
            return [false, $saluran === 'telegram' ? 'TELEGRAM_BOT_TOKEN belum diisi di .env' : 'FONNTE_TOKEN belum diisi di .env'];
        }

        try {
            if ($saluran === 'telegram') {
                $res = Http::timeout(15)->asForm()->post('https://api.telegram.org/bot' . config('services.telegram.token') . '/sendMessage', [
                    'chat_id' => $tujuan,
                    'text' => $pesan,
                    'parse_mode' => 'HTML', // pesan Telegram disusun dalam HTML (tautan & huruf tebal)
                    'link_preview_options' => json_encode(['is_disabled' => true]),
                ]);

                return $res->json('ok') ? [true, 'Terkirim'] : [false, 'Telegram: ' . ($res->json('description') ?? 'HTTP ' . $res->status())];
            }

            $res = Http::timeout(15)->asForm()->withHeaders(['Authorization' => config('services.fonnte.token')])
                ->post('https://api.fonnte.com/send', ['target' => $tujuan, 'message' => $pesan, 'countryCode' => '62']);

            return $res->json('status') ? [true, 'Terkirim'] : [false, 'WhatsApp: ' . ($res->json('reason') ?? 'HTTP ' . $res->status())];
        } catch (\Throwable $e) {
            report($e);

            // Pesan asli memuat URL berisi token bot, jadi tidak boleh tampil di layar / tersimpan di status.
            return [false, 'Gagal terhubung ke server ' . ($saluran === 'telegram' ? 'Telegram' : 'WhatsApp') . '. Coba lagi beberapa saat lagi.'];
        }
    }
}
