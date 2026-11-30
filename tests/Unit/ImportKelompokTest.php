<?php

namespace Tests\Unit;

use App\Support\ImportAnggota;
use PHPUnit\Framework\TestCase;

class ImportKelompokTest extends TestCase
{
    public function test_kelompok_import_mengikuti_nama_di_menu_kelompok(): void
    {
        $daftar = ['Wilayah 1', 'Wilayah 2', 'Kelompok Pemuda Telkomas'];

        $this->assertSame('Wilayah 2', ImportAnggota::kelompok('2', $daftar));                       // angka → nama dengan angka sama
        $this->assertSame('Kelompok Pemuda Telkomas', ImportAnggota::kelompok('kelompok pemuda telkomas', $daftar));
        $this->assertSame('Kelompok 5', ImportAnggota::kelompok('5', $daftar));                     // tidak ada → bawaan lama
        $this->assertSame('Kelompok Baru', ImportAnggota::kelompok('kelompok baru', $daftar));
    }
}
