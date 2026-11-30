<?php

namespace Tests\Unit;

use App\Models\Admin\Profil;
use PHPUnit\Framework\TestCase;

class ProfilSusunanTest extends TestCase
{
    public function test_kolom_nbsp_dipecah_jadi_grup(): void
    {
        $sp = str_repeat('&nbsp;', 8);
        $html = '<p>' . str_repeat('Narasi panjang pembentukan pengurus. ', 5) . '</p>'
            . '<p><strong>Penasehat :</strong></p><ol><li>Ketua BPM</li></ol>'
            . "<p>Ketua{$sp}: Andarias</p>"
            . "<p><strong>Bidang I{$sp}Bidang III</strong></p>"
            . "<p>Ketua{$sp}: A{$sp}Ketua{$sp}: B</p>"
            . "<p>{$sp}: C</p>";

        $b = Profil::susunan($html);

        $this->assertSame('teks', $b[0][0]);
        $this->assertSame(['grup', 'Penasehat', [['', 'Ketua BPM']]], $b[1]);
        $this->assertSame(['grup', 'Pengurus Inti', [['Ketua', 'Andarias']]], $b[2]);
        $this->assertSame(['grup', 'Bidang I', [['Ketua', 'A'], ['', 'C']]], $b[3]);
        $this->assertSame(['grup', 'Bidang III', [['Ketua', 'B']]], $b[4]);
    }
}
