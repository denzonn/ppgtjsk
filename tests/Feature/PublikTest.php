<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Admin\Profil;
use App\Models\AnggotaBidang;
use App\Models\Artikel;
use App\Models\Bidang;
use App\Models\faq;
use App\Models\FotoKsb;
use App\Models\GalleryKegiatan;
use App\Models\JabatanBidang;
use App\Models\Kegiatan;
use App\Models\KegiatanMingguan;
use App\Models\Kelompok;
use App\Models\LinkTerkait;
use App\Models\Periode;
use App\Models\ProgramKerja;
use App\Models\RenunganHarian;
use App\Models\SekilasAnggota;
use App\Models\UnitUsaha;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PublikTest extends TestCase
{
    use RefreshDatabase;

    const HALAMAN = ['/', '/artikel', '/gallery', '/dokument', '/dokument/search', '/iuran', '/profil-ppgt', '/kegiatan', '/unit-usaha', '/form-anggota'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->withoutExceptionHandling([\Symfony\Component\HttpKernel\Exception\NotFoundHttpException::class, \Illuminate\Database\Eloquent\ModelNotFoundException::class]);
        \Illuminate\Support\Carbon::setTestNow('2027-06-01 08:00');
    }

    protected function tearDown(): void
    {
        \Illuminate\Support\Carbon::setTestNow();
        parent::tearDown();
    }

    private function periode(int $mulai = 2027): Periode
    {
        return Periode::firstOrCreate(['tahun_mulai' => $mulai, 'tahun_selesai' => $mulai + 2]);
    }

    private function kegiatan(Periode $p, string $nama, array $lain = []): Kegiatan
    {
        $bidang = Bidang::create(['nama_bidang' => 'Bidang '.$nama, 'foto_bidang' => 'b.jpg', 'periode_id' => $p->id]);
        $program = ProgramKerja::forceCreate(['name' => 'Program '.$nama, 'bidang_id' => $bidang->id, 'description' => '-', 'tahun' => $p->tahun_mulai, 'periode_id' => $p->id]);

        return Kegiatan::create($lain + ['name' => $nama, 'slug' => \Str::slug($nama), 'program_id' => $program->id, 'bidang_id' => $bidang->id,
            'description' => '<p>Isi '.$nama.'</p>', 'photo' => 'photo/k.jpg', 'checked' => true, 'periode_id' => $p->id]);
    }

    private function artikel(string $judul, array $tags = []): Artikel
    {
        return Artikel::create(['judul' => $judul, 'slug' => \Str::slug($judul), 'photo' => 'photo/a.jpg', 'isi' => '<p>Isi '.$judul.'</p>',
            'tags' => json_encode($tags), 'tanggal' => '2027-05-01', 'penulis' => 'Admin']);
    }

    public function test_semua_halaman_terbuka_saat_database_kosong()
    {
        foreach (['kontak_situs', 'periodes', 'renungan', 'faqs', 'pundi_kasihs', 'sekilas_anggotas', 'link_terkaits'] as $t) {
            DB::table($t)->delete();
        }
        foreach (self::HALAMAN as $url) {
            $this->assertSame(200, $this->get($url)->status(), $url);
        }
        $this->get('/artikel/tidak-ada')->assertNotFound();
        $this->get('/kegiatan/detail/tidak-ada')->assertNotFound();
    }

    public function test_semua_halaman_terbuka_saat_ada_data()
    {
        $p = $this->periode();
        $k = $this->kegiatan($p, 'Natal');
        $lama = $this->kegiatan($this->periode(2024), 'Paskah Lama');
        GalleryKegiatan::create(['kegiatan_id' => $k->id, 'photo' => 'photo/g.jpg', 'periode_id' => $p->id]);
        KegiatanMingguan::create(['kegiatan_id' => $k->id, 'tanggal' => '2027-06-02', 'waktu' => '19:00:00', 'tempat' => 'Gereja']);
        $anggota = $this->anggota('a@x.id');
        $anggota->update(['tanggal_lahir' => '2000-06-03']);
        $kel = Kelompok::create(['nama' => 'Kelompok 1', 'periode_id' => $p->id]);
        AnggotaBidang::create(['nama_anggota' => 'Koor', 'kelompok_id' => $kel->id, 'peran_kelompok' => 'koordinator', 'data_anggota_id' => $anggota->id, 'periode_id' => $p->id]);
        $jab = JabatanBidang::create(['nama_jabatan' => 'Ketua Bidang', 'periode_id' => $p->id]);
        AnggotaBidang::create(['nama_anggota' => 'Budi Ketua', 'bidangs_id' => $k->bidang_id, 'jabatans_id' => $jab->id, 'periode_id' => $p->id]);
        FotoKsb::create(['foto' => 'x.jpg', 'nama' => 'Ani', 'jabatan' => 'Ketua', 'motto' => '<p>Maju</p>', 'periode_id' => $p->id]);
        RenunganHarian::create(['judul' => 'Renungan', 'ayat' => 'Roma 1:1', 'isi' => '<p>Halo</p>', 'url_youtube' => 'https://www.youtube.com/live/abc-DEF_123?si=x']);
        faq::create(['pertanyaan' => 'Apa?', 'jawaban' => '<p>Itu</p>']);
        SekilasAnggota::create(['description' => '<p>Info</p>']);
        LinkTerkait::create(['label' => 'Sinode', 'link' => 'https://x.id']);
        Profil::create(['periode_id' => $p->id, 'photo' => 'p.jpg', 'content' => '<p>Sejarah.</p><p><strong>Penasehat</strong></p><ul><li>Pdt. A</li></ul>']);
        Profil::create(['periode_id' => $this->periode(2024)->id, 'photo' => 'p.jpg', 'content' => '<p>Lama.</p>']);
        foreach (['jasa' => true, 'produk' => false] as $jenis => $ada) {
            UnitUsaha::create(['nama' => "Usaha $jenis", 'jenis' => $jenis, 'ringkasan' => 'r', 'deskripsi' => 'd', 'nama_kontak' => 'n', 'no_wa' => '081234567890', 'tersedia' => $ada]);
        }
        $this->artikel('Satu', ['Iman']);
        $this->artikel('Dua');

        foreach ([...self::HALAMAN, '/artikel/satu', '/artikel/dua', '/kegiatan/detail/natal', '/kegiatan/detail/paskah-lama', "/gallery?kegiatan=$k->id",
            '/kegiatan?bidang='.$k->bidang_id, '/profil-ppgt?periode=2', '/unit-usaha?jenis=jasa'] as $url) {
            $this->assertSame(200, $this->get($url)->status(), $url);
        }
        $this->get('/')->assertSee('Natal')->assertDontSee('Paskah Lama')->assertSee('Budi Ketua')->assertSee('Ulang Tahun Minggu Ini')
            ->assertSee('19:00')->assertDontSee('19:00:00')
            ->assertSee('youtube.com/embed/abc-DEF_123"', false);
        $this->get('/kegiatan')->assertSee('Natal')->assertDontSee('Paskah Lama');
        $this->get('/artikel/satu')->assertSeeInOrder(['<title>', 'Satu', '</title>'], false);
    }

    public function test_query_berbentuk_array_tidak_membuat_error()
    {
        $this->artikel('Satu', ['Iman']);
        foreach (['/artikel?tag[]=x', '/gallery?kegiatan[]=x', '/kegiatan?bidang[]=x', '/profil-ppgt?periode[]=x', '/unit-usaha?jenis[]=x'] as $url) {
            $this->assertSame(200, $this->get($url)->status(), $url);
        }
    }

    public function test_membuka_artikel_menambah_view_tanpa_mengisi_log_atau_mengubah_updated_at()
    {
        $a = $this->artikel('Satu');
        $diubah = $a->fresh()->updated_at;
        $log = ActivityLog::count();
        $this->travel(1)->hours();

        $this->get('/artikel/satu')->assertOk();

        $this->assertEquals(1, $a->fresh()->view_count);
        $this->assertEquals($diubah, $a->fresh()->updated_at);
        $this->assertSame($log, ActivityLog::count());
    }

    /** MySQL menyimpan JSON tanpa escape (é, /), beda dengan json_encode PHP. */
    public function test_saring_topik_dengan_karakter_khusus()
    {
        $a = $this->artikel('Cocok');
        DB::table('artikels')->where('id', $a->id)->update(['tags' => '["Iman/Kasih", "Café"]']);
        $this->artikel('Lainnya', ['Iman']);

        foreach (['Iman/Kasih', 'Café'] as $tag) {
            $this->assertSame(['Cocok'], $this->get(route('artikel', ['tag' => $tag]))->viewData('artikel')->pluck('judul')->all(), $tag);
        }
    }

    public function test_nama_kegiatan_sama_punya_alamat_sendiri()
    {
        $this->kegiatan($this->periode(2024), 'Natal', ['description' => 'Tahun lama']);
        $this->kegiatan($this->periode(), 'Natal', ['description' => 'Tahun baru']);

        $this->get('/kegiatan/detail/natal')->assertSee('Tahun lama')->assertDontSee('Tahun baru');
        $this->get('/kegiatan/detail/natal-2')->assertSee('Tahun baru')->assertDontSee('Tahun lama');
    }
}
