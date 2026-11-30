<?php

namespace Tests\Unit;

use App\Models\Pelatihan;
use PHPUnit\Framework\TestCase;

class PelatihanSusunTest extends TestCase
{
    private array $nama = [1 => 'Belum Pernah Ikut', 2 => 'LKPD', 3 => 'LKPL', 4 => 'LKPA', 5 => 'TOT'];

    public function test_lkpl_otomatis_menambah_lkpd(): void
    {
        $this->assertSame([2 => '0', 3 => '2020'], Pelatihan::susun($this->nama, ['3'], [3 => '2020']));
    }

    public function test_lkpa_atau_tot_otomatis_menambah_lkpd_dan_lkpl(): void
    {
        $this->assertSame([2 => '2018', 3 => '2019', 4 => '2021'], Pelatihan::susun($this->nama, ['4'], [2 => '2018', 3 => '2019', 4 => '2021']));
        $this->assertSame([2 => '0', 3 => '0', 5 => '2022'], Pelatihan::susun($this->nama, ['5'], [5 => '2022']));
    }

    public function test_tahun_dipasangkan_per_pelatihan_bukan_urutan(): void
    {
        // Dulu: tahun LKPD kosong → tahun LKPL ikut tercatat ke LKPD.
        $this->assertSame([2 => '0', 3 => '2020'], Pelatihan::susun($this->nama, ['2', '3'], [2 => '', 3 => '2020']));
    }

    public function test_belum_pernah_ikut_berdiri_sendiri_dan_id_asing_diabaikan(): void
    {
        $this->assertSame([1 => '0'], Pelatihan::susun($this->nama, ['1', '3'], [3 => '2020']));
        $this->assertSame([2 => '2019'], Pelatihan::susun($this->nama, ['2', '99'], [2 => '2019']));
    }
}
