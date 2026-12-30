<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/** Pilih anggota yang berulang tahun pada tanggal tertentu & susun pesan pengingatnya. */
class UlangTahun
{
    /**
     * Anggota (punya tanggal_lahir) yang berulang tahun pada $tanggal.
     * Lahir 29 Februari: di tahun bukan kabisat dirayakan 28 Februari.
     */
    public static function pada(iterable $anggota, CarbonInterface $tanggal): array
    {
        $kabisat = $tanggal->isLeapYear();

        return collect($anggota)->filter(function ($a) use ($tanggal, $kabisat) {
            if (! $a->tanggal_lahir) return false;
            $lahir = Carbon::parse($a->tanggal_lahir);
            [$b, $h] = [$lahir->month, $lahir->day];
            if ($b === 2 && $h === 29 && ! $kabisat) $h = 28;

            return $b === $tanggal->month && $h === $tanggal->day;
        })->sortBy('nama')->values()->all();
    }

    /**
     * Susun pesan pengingat. $html = true untuk Telegram (parse_mode HTML): nomor HP jadi tautan
     * wa.me yang langsung membuka chat WhatsApp berisi ucapan. WhatsApp: teks biasa (nomor otomatis bisa diklik).
     */
    public static function pesan(array $anggota, CarbonInterface $tanggal, int $hari, bool $html = false): string
    {
        $e = fn ($s) => $html ? htmlspecialchars((string) $s, ENT_QUOTES) : (string) $s;
        $kapan = match ($hari) {
            0 => 'Hari ini',
            1 => 'Besok',
            default => "{$hari} hari lagi",
        };
        $baris = [
            '🎂 Pengingat Ulang Tahun — PPGT Jemaat Satria Kasih',
            '',
            $kapan . ' (' . $tanggal->locale('id')->isoFormat('dddd, D MMMM YYYY') . '):',
        ];
        foreach ($anggota as $i => $a) {
            $umur = $tanggal->year - Carbon::parse($a->tanggal_lahir)->year; // selisih tahun: lahir 29 Feb yang dirayakan 28 Feb tetap tepat
            $wa = \App\Models\KontakSitus::nomorWa($a->no_hp);
            $info = array_filter([$umur . ' th', $a->wilayah, $html ? null : $a->no_hp]);
            $nama = $html ? '<b>' . $e($a->nama) . '</b>' : $a->nama;
            $baris[] = ($i + 1) . '. ' . $nama . ' (' . $e(implode(' • ', $info)) . ')';

            if ($html && strlen($wa) >= 10) {
                $ucapan = "Selamat ulang tahun, {$a->nama}! 🎉 Tuhan Yesus memberkati selalu. — PPGT Jemaat Satria Kasih";
                $tautan = 'https://wa.me/' . $wa . '?text=' . rawurlencode($ucapan);
                $baris[] = '    💬 <a href="' . $e($tautan) . '">Chat WA ' . $e(\App\Models\KontakSitus::nomorTampil($a->no_hp)) . '</a>';
            }
        }
        $baris[] = '';
        $baris[] = $e('Jangan lupa ucapkan selamat & doakan ya 🙏'); // "&" wajib di-escape di HTML Telegram

        return implode("\n", $baris);
    }
}
