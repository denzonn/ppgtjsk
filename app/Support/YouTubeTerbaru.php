<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;

/**
 * Ambil video terbaru sebuah channel YouTube lewat feed RSS publik (tanpa API key).
 * Feed hanya memuat ±15 video terakhir — cukup untuk "video terbaru".
 */
class YouTubeTerbaru
{
    /** Link channel / @handle / ID "UC…" → ID channel "UC…", atau null kalau tidak ketemu. */
    public static function channelId(string $masukan): ?string
    {
        $masukan = trim($masukan);
        if (preg_match('~(UC[\w-]{22})~', $masukan, $m)) {
            return $m[1];
        }
        // @handle atau link channel (dengan/tanpa https://, www., m.) → buka halamannya lalu cari ID channel di HTML-nya.
        $jalur = preg_replace('~^(https?://)?((www|m)\.)?youtube\.com/?~i', '', $masukan);
        $jalur = strtok($jalur, '?#'); // buang ?si=… dsb.
        if (trim((string) $jalur, '/') === '') {
            return null; // hanya "youtube.com": halaman depan memuat ID channel acak
        }
        $url = 'https://www.youtube.com/' . ltrim($jalur, '/');
        try {
            $html = Http::timeout(15)->withHeaders(['Accept-Language' => 'id,en'])->get($url)->body();
        } catch (\Throwable) {
            return null;
        }
        foreach (['~"externalId":"(UC[\w-]{22})"~', '~<meta itemprop="identifier" content="(UC[\w-]{22})"~', '~"channelId":"(UC[\w-]{22})"~', '~channel/(UC[\w-]{22})~'] as $pola) {
            if (preg_match($pola, $html, $m)) {
                return $m[1];
            }
        }

        return null;
    }

    /** Unduh feed channel lalu pilih video terbaru yang cocok. */
    public static function ambil(string $channelId, ?string $kataKunci = null): ?array
    {
        $res = Http::timeout(15)->get('https://www.youtube.com/feeds/videos.xml', ['channel_id' => $channelId]);
        if (! $res->successful()) {
            throw new \RuntimeException('Feed channel tidak bisa dibuka (HTTP ' . $res->status() . ')');
        }

        return self::pilih($res->body(), $kataKunci);
    }

    /**
     * Dari XML feed: video terbaru (bukan Shorts) yang judulnya memuat salah satu kata kunci (dipisah koma).
     * Mengembalikan ['id', 'judul', 'terbit'] atau null.
     */
    public static function pilih(string $xml, ?string $kataKunci = null): ?array
    {
        $feed = @simplexml_load_string($xml);
        if (! $feed) {
            return null;
        }
        $kunci = array_filter(array_map(fn ($k) => mb_strtolower(trim($k)), explode(',', (string) $kataKunci)));

        $video = [];
        foreach ($feed->entry as $e) {
            $id = (string) $e->children('yt', true)->videoId;
            $judul = (string) $e->title;
            $link = (string) $e->link['href'];
            if (! $id || str_contains($link, '/shorts/')) continue;
            if ($kunci && ! array_filter($kunci, fn ($k) => str_contains(mb_strtolower($judul), $k))) continue;
            $deskripsi = (string) $e->children('media', true)->group->description;
            $video[] = ['id' => $id, 'judul' => $judul, 'terbit' => (string) $e->published, 'deskripsi' => $deskripsi];
        }
        usort($video, fn ($a, $b) => strcmp($b['terbit'], $a['terbit'])); // terbaru dulu

        return $video[0] ?? null;
    }

    /** Nama kitab Alkitab (TB) untuk mengenali ayat bacaan, mis. "Roma 12:1-2", "1 Korintus 13 : 4–7". */
    const KITAB = 'Kejadian|Keluaran|Imamat|Bilangan|Ulangan|Yosua|Hakim-hakim|Rut|Samuel|Raja-raja|Tawarikh|Ezra|Nehemia|Ester|Ayub|Mazmur|Amsal|Pengkhotbah|Kidung Agung|Yesaya|Yeremia|Ratapan|Yehezkiel|Daniel|Hosea|Yoel|Amos|Obaja|Yunus|Mikha|Nahum|Habakuk|Zefanya|Hagai|Zakharia|Maleakhi|Matius|Markus|Lukas|Yohanes|Kisah Para Rasul|Roma|Korintus|Galatia|Efesus|Filipi|Kolose|Tesalonika|Timotius|Titus|Filemon|Ibrani|Yakobus|Petrus|Yudas|Wahyu';

    /** Ayat bacaan dari judul/deskripsi: baris berlabel "Bacaan/Nas/Ayat" didahulukan, lalu rujukan pertama. */
    public static function ayat(string $judul, string $deskripsi): ?string
    {
        $pola = '~\b(?:[1-3]\s?)?(?:' . self::KITAB . ')\s+\d+\s*:\s*\d+(?:\s*[-–—]\s*\d+)?(?:\s*[,;]\s*\d+(?:\s*[-–—]\s*\d+)?)*~iu';
        foreach (preg_split('/\R/u', $deskripsi) as $baris) {
            if (preg_match('~^\s*(bacaan|nas|ayat|firman)\b~iu', $baris) && preg_match($pola, $baris, $m)) {
                return self::rapikanAyat($m[0]);
            }
        }

        return preg_match($pola, $judul . "\n" . $deskripsi, $m) ? self::rapikanAyat($m[0]) : null;
    }

    private static function rapikanAyat(string $a): string
    {
        $a = preg_replace('/\s*:\s*/u', ':', $a);
        $a = preg_replace('/\s*[-–—]\s*/u', '–', $a);

        return preg_replace('/\s+/u', ' ', trim($a));
    }

    /**
     * Deskripsi video → HTML isi renungan: paragraf dipisah baris kosong; baris yang hanya link,
     * hashtag, atau ajakan subscribe dibuang.
     */
    public static function isiDariDeskripsi(string $deskripsi, string $judul = ''): string
    {
        $baris = array_filter(preg_split('/\R/u', trim($deskripsi)), function ($b) use ($judul) {
            $t = trim($b);

            return ! ($t !== '' && (preg_match('~^(https?://\S+|www\.\S+)$~i', $t)
                || ($judul !== '' && mb_strtolower($t) === mb_strtolower(trim($judul))) // deskripsi yang hanya mengulang judul
                || preg_match('~^(#\w+\s*)+$~u', $t)
                || preg_match('~\b(subscribe|like\s*(dan|&)\s*share|follow\s+(us|kami)|instagram|tiktok)\b~iu', $t)));
        });
        $paragraf = preg_split('/\n\s*\n/u', implode("\n", $baris));

        return implode('', array_map(fn ($p) => '<p>' . nl2br(e(trim($p)), false) . '</p>', array_filter($paragraf, fn ($p) => trim($p) !== '')));
    }
}
