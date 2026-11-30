<?php

namespace Tests\Unit;

use App\Support\UlangTahun;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\TestCase;

class UlangTahunTest extends TestCase
{
    private function a(string $nama, ?string $lahir): object
    {
        return (object) ['nama' => $nama, 'tanggal_lahir' => $lahir, 'wilayah' => 'Kelompok 1', 'no_hp' => '0812'];
    }

    public function test_pilih_yang_berulang_tahun_pada_tanggal(): void
    {
        $anggota = [$this->a('Budi', '2000-12-02'), $this->a('Ani', '1999-12-02'), $this->a('Cici', '2000-12-03'), $this->a('Tanpa', null)];
        $hasil = UlangTahun::pada($anggota, Carbon::parse('2026-12-02'));

        $this->assertSame(['Ani', 'Budi'], array_column($hasil, 'nama'));
    }

    public function test_lahir_29_februari_dirayakan_28_februari_di_tahun_biasa(): void
    {
        $anggota = [$this->a('Kabisat', '2004-02-29')];

        $this->assertCount(1, UlangTahun::pada($anggota, Carbon::parse('2026-02-28')));
        $this->assertCount(0, UlangTahun::pada($anggota, Carbon::parse('2028-02-28')));
        $this->assertCount(1, UlangTahun::pada($anggota, Carbon::parse('2028-02-29')));
    }

    public function test_pesan_memuat_umur_dan_keterangan_hari(): void
    {
        $tgl = Carbon::parse('2026-12-02');
        $pesan = UlangTahun::pesan([$this->a('Budi', '2000-12-02')], $tgl, 2);

        $this->assertStringContainsString('2 hari lagi', $pesan);
        $this->assertStringContainsString('1. Budi (26 th • Kelompok 1 • 0812)', $pesan);
    }

    public function test_pesan_telegram_berisi_tautan_wa_dan_nama_aman_html(): void
    {
        $a = $this->a('Budi & <Ani>', '2000-12-02');
        $a->no_hp = '0812-3456-7890';
        $pesan = UlangTahun::pesan([$a], Carbon::parse('2026-12-02'), 0, true);

        $this->assertStringContainsString('<b>Budi &amp; &lt;Ani&gt;</b>', $pesan);
        $this->assertStringContainsString('<a href="https://wa.me/6281234567890?text=Selamat', $pesan);
        $this->assertStringContainsString('>Chat WA 0812-3456-7890</a>', $pesan);
        $this->assertStringNotContainsString('<Ani>', $pesan);
        // Telegram menolak HTML dengan "&" mentah: semua & harus berupa entitas.
        $this->assertDoesNotMatchRegularExpression('/&(?!amp;|lt;|gt;|quot;|#039;)/', strip_tags(str_replace('href="', 'x="', $pesan)));
    }
}
