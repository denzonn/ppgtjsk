<?php

namespace Tests\Unit;

use App\Support\YouTubeTerbaru;
use PHPUnit\Framework\TestCase;

class YouTubeTerbaruTest extends TestCase
{
    private function feed(array $video): string
    {
        $entri = '';
        foreach ($video as [$id, $judul, $terbit, $shorts]) {
            $link = $shorts ? "https://www.youtube.com/shorts/$id" : "https://www.youtube.com/watch?v=$id";
            $entri .= "<entry><yt:videoId>$id</yt:videoId><title>$judul</title><link rel=\"alternate\" href=\"$link\"/><published>$terbit</published></entry>";
        }

        return '<?xml version="1.0"?><feed xmlns:yt="http://www.youtube.com/xml/schemas/2015" xmlns="http://www.w3.org/2005/Atom">' . $entri . '</feed>';
    }

    public function test_ambil_video_terbaru_lewati_shorts_dan_saring_kata_kunci(): void
    {
        $xml = $this->feed([
            ['aaaaaaaaaaa', 'Renungan Harian: Kasih', '2026-11-28T00:00:00+00:00', false],
            ['bbbbbbbbbbb', 'Ibadah Minggu Live', '2026-11-30T00:00:00+00:00', false],
            ['ccccccccccc', 'Renungan singkat', '2026-11-30T05:00:00+00:00', true],
            ['ddddddddddd', 'RENUNGAN Pagi: Iman', '2026-11-29T00:00:00+00:00', false],
        ]);

        $this->assertSame('bbbbbbbbbbb', YouTubeTerbaru::pilih($xml)['id']);              // tanpa kata kunci: terbaru, bukan shorts
        $this->assertSame('ddddddddddd', YouTubeTerbaru::pilih($xml, 'renungan')['id']);  // kata kunci, tidak peka huruf besar
        $this->assertSame('ddddddddddd', YouTubeTerbaru::pilih($xml, 'saat teduh, renungan')['id']);
        $this->assertNull(YouTubeTerbaru::pilih($xml, 'natal'));
        $this->assertNull(YouTubeTerbaru::pilih('bukan xml'));
    }

    public function test_ayat_dikenali_dari_label_bacaan_atau_rujukan_pertama(): void
    {
        $this->assertSame('Roma 12:1–2', YouTubeTerbaru::ayat('Renungan Pagi', "Shalom!\nBacaan : Roma 12 : 1 - 2\nTuhan memberkati"));
        $this->assertSame('1 Korintus 13:4–7', YouTubeTerbaru::ayat('Kasih itu sabar (1 Korintus 13:4-7)', 'Selamat pagi'));
        $this->assertSame('Mazmur 23:1', YouTubeTerbaru::ayat('Renungan', "Seperti kata Yohanes 3:16 ...\nNas: Mazmur 23:1"));
        $this->assertNull(YouTubeTerbaru::ayat('Ibadah Minggu', 'Tanpa ayat di sini, jam 10:30'));
    }

    public function test_isi_dari_deskripsi_jadi_paragraf_tanpa_link_dan_hashtag(): void
    {
        $isi = YouTubeTerbaru::isiDariDeskripsi("Paragraf satu\nbaris dua <b>\n\nParagraf dua\nhttps://instagram.com/ppgt\n#renungan #ppgt\nJangan lupa subscribe ya!");

        $this->assertSame('<p>Paragraf satu<br>' . "\n" . 'baris dua &lt;b&gt;</p><p>Paragraf dua</p>', $isi);
        // Deskripsi yang cuma mengulang judul (pola channel GT Satria Kasih) → tidak ada isi.
        $this->assertSame('', YouTubeTerbaru::isiDariDeskripsi('Renungan Harian. Senin, 30 November 2026', 'Renungan Harian. Senin, 30 November 2026'));
    }
}
