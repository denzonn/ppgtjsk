<?php

namespace Tests\Feature;

use App\Casts\PublicUrl;
use App\Models\Admin\Profil;
use App\Models\AnggotaBidang;
use App\Models\Bidang;
use App\Models\DataAnggota;
use App\Models\FotoKsb;
use App\Models\JabatanBidang;
use App\Models\Kelompok;
use App\Models\Periode;
use App\Models\ProgramKerja;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PengurusAreaTest extends TestCase
{
    use RefreshDatabase;

    private $periode;
    private $kelompok;
    private $bidang;
    private $jabatan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('public');
        Carbon::setTestNow('2027-06-01 10:00');
        $this->periode = Periode::create(['tahun_mulai' => 2027, 'tahun_selesai' => 2029]);
        $pid = ['periode_id' => $this->periode->id];
        $this->kelompok = Kelompok::create($pid + ['nama' => 'Sion']);
        $this->bidang = Bidang::create($pid + ['nama_bidang' => 'Musik', 'foto_bidang' => 'foto_bidang/m.jpg']);
        $this->jabatan = JabatanBidang::create($pid + ['nama_jabatan' => 'Ketua Bidang']);
        $this->actingAs(User::factory()->admin($this->periode)->create());
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function warga(string $nama, ?string $wilayah = 'Sion'): DataAnggota
    {
        return DataAnggota::forceCreate(['nama' => $nama, 'wilayah' => $wilayah, 'status_active' => 1, 'jenis_kelamin' => 'Laki-laki']);
    }

    private function pengurus(string $nama = 'Budi', array $isi = []): AnggotaBidang
    {
        return AnggotaBidang::create($isi + ['periode_id' => $this->periode->id, 'data_anggota_id' => $this->warga($nama)->id, 'nama_anggota' => $nama,
            'foto' => "assets/foto-pengurus/$nama.jpg", 'jabatans_id' => $this->jabatan->id, 'bidangs_id' => $this->bidang->id]);
    }

    public function test_semua_halaman_area_tampil()
    {
        $p = $this->pengurus();
        $k = $this->pengurus('Ani', ['bidangs_id' => null, 'jabatans_id' => null, 'kelompok_id' => $this->kelompok->id, 'peran_kelompok' => 'wakil']);
        $ksb = FotoKsb::create(['periode_id' => $this->periode->id, 'foto' => 'x.jpg', 'nama' => 'A', 'jabatan' => 'Ketua', 'motto' => 'a &lt;b&gt;']);
        $profil = Profil::create(['periode_id' => $this->periode->id, 'content' => '<p>1 &lt; 2 &lt;/textarea&gt;</p>', 'photo' => 'photo/x.jpg']);
        $sekilas = \App\Models\SekilasAnggota::create(['description' => '<p>hai</p>']);
        foreach (['pengurus.index', 'pengurus.create', 'bidang.index', 'bidang.create', 'jabatan.index', 'jabatan.create', 'kelompok.index',
            'profil-ppgt.index', 'profil-ppgt.create', 'foto-ksb.index', 'sekilas-anggota.index'] as $r) {
            $this->get(route($r))->assertOk();
        }
        foreach ([$p, $k] as $x) {
            $this->get(route('pengurus.edit', $x->id))->assertOk();
            $this->get(route('pengurus.perubahan', $x->id))->assertOk();
        }
        $this->get(route('bidang.edit', $this->bidang->id))->assertOk();
        $this->get(route('jabatan.edit', $this->jabatan->id))->assertOk();
        $this->get(route('foto-ksb.edit', $ksb->id))->assertOk()->assertSee('a &lt;b&gt;');
        $this->get(route('sekilas-anggota.edit', $sekilas->id))->assertOk();
        // Isi HTML harus di-escape di <textarea>; kalau tidak, "&lt;" berubah jadi tag saat dibuka lagi.
        $this->get(route('profil-ppgt.edit', $profil->id))->assertOk()->assertSee($profil->content);
    }

    public function test_reshuffle_lalu_ganti_foto_tidak_menghapus_foto_posisi_lama()
    {
        $p = $this->pengurus();
        Storage::disk('public')->put('assets/foto-pengurus/Budi.jpg', 'x');
        $lain = JabatanBidang::create(['nama_jabatan' => 'Anggota', 'periode_id' => $this->periode->id]);
        $this->post(route('pengurus.perubahan.simpan', $p->id), ['jenis' => 'reshuffle', 'tanggal' => '2027-06-01',
            'bidangs_id' => $this->bidang->id, 'jabatans_id' => $lain->id])->assertSessionHasNoErrors();
        $baru = AnggotaBidang::aktif()->sole();
        $this->assertSame($p->id, $baru->sebelumnya_id);

        $isi = ['data_anggota_id' => $p->data_anggota_id, 'bidangs_id' => $this->bidang->id, 'jabatans_id' => $lain->id];
        $this->put(route('pengurus.update', $baru->id), $isi + ['foto' => UploadedFile::fake()->image('b.jpg')])->assertSessionHasNoErrors();
        Storage::disk('public')->assertExists('assets/foto-pengurus/Budi.jpg');

        $fotoBaru = PublicUrl::toPath($baru->fresh()->getRawOriginal('foto'));
        Storage::disk('public')->assertExists($fotoBaru);
        $this->delete(route('pengurus.destroy', $baru->id))->assertSessionHas('success');
        Storage::disk('public')->assertMissing($fotoBaru);
    }

    public function test_masa_koreksi_paw_dan_akhiri()
    {
        $p = $this->pengurus();
        $ani = $this->warga('Ani');
        Carbon::setTestNow('2027-06-04 10:00');
        $this->delete(route('pengurus.destroy', $p->id))->assertRedirect(route('pengurus.perubahan', $p->id));
        $this->put(route('pengurus.update', $p->id), ['data_anggota_id' => $ani->id])->assertSessionHasNoErrors();
        $this->assertSame('Budi', $p->fresh()->nama_anggota);

        $paw = ['jenis' => 'paw', 'alasan' => 'Lainnya', 'pengganti_anggota' => $ani->id];
        // Pengurus tanpa tanggal mulai = sejak awal periode: tidak bisa berakhir sebelum periodenya.
        $this->post(route('pengurus.perubahan.simpan', $p->id), $paw + ['tanggal' => '1990-01-01'])->assertSessionHasErrors('tanggal');
        $this->post(route('pengurus.perubahan.simpan', $p->id), $paw + ['tanggal' => '2027-01-01'])->assertSessionHasNoErrors();
        $baru = AnggotaBidang::aktif()->sole();
        $this->assertSame(['Ani', 'paw'], [$baru->nama_anggota, $baru->jenis]);

        $this->post(route('pengurus.perubahan.simpan', $baru->id), ['jenis' => 'akhiri', 'alasan' => 'Lainnya', 'tanggal' => '2026-12-31'])->assertSessionHasErrors('tanggal');
        $this->post(route('pengurus.perubahan.simpan', $baru->id), ['jenis' => 'akhiri', 'alasan' => 'Lainnya', 'tanggal' => '2027-06-04'])->assertSessionHasNoErrors();
        $this->assertSame([0, 2], [AnggotaBidang::aktif()->count(), AnggotaBidang::count()]);
        $this->get(route('pengurus.index'))->assertOk()->assertSee('Riwayat Perubahan Pengurus');
    }

    public function test_akhiri_di_periode_yang_belum_berjalan_tetap_bisa()
    {
        $nanti = Periode::create(['tahun_mulai' => 2029, 'tahun_selesai' => 2031]);
        $b = Bidang::create(['periode_id' => $nanti->id, 'nama_bidang' => 'X', 'foto_bidang' => 'x.jpg']);
        // Halaman admin menolak akun periode mendatang di middleware; di sini hanya aturan tanggalnya yang diuji.
        $this->withoutMiddleware()->actingAs(User::factory()->admin($nanti)->create());
        Kelompok::withoutGlobalScopes()->create(['nama' => 'N', 'periode_id' => $nanti->id]);
        $p = $this->pengurus('Budi', ['periode_id' => $nanti->id, 'bidangs_id' => $b->id]);
        $p->forceFill(['periode_id' => $nanti->id])->saveQuietly();
        $r = $this->post(route('pengurus.perubahan.simpan', $p->id), ['jenis' => 'akhiri', 'alasan' => 'Lainnya', 'tanggal' => '2027-06-01']);
        $r->assertRedirect(route('pengurus.index'));
        $this->assertNotNull($p->fresh()->selesai);
    }

    public function test_koreksi_di_bidang_yang_melebihi_batas_tetap_boleh()
    {
        $p = $this->pengurus();
        $this->pengurus('Ani');
        $this->bidang->update(['maksimal_orang' => 1]);
        $isi = ['data_anggota_id' => $p->data_anggota_id, 'bidangs_id' => $this->bidang->id, 'jabatans_id' => $this->jabatan->id];
        $this->put(route('pengurus.update', $p->id), $isi)->assertSessionHasNoErrors();
        $this->post(route('pengurus.store'), ['posisi' => 'bidang', 'foto' => UploadedFile::fake()->image('a.jpg')] + $isi)->assertSessionHasErrors('bidangs_id');
    }

    public function test_hapus_ditolak_selama_masih_dipakai_termasuk_riwayat()
    {
        Storage::disk('public')->put('foto_bidang/m.jpg', 'x');
        $p = $this->pengurus('Budi', ['selesai' => '2027-05-01']);
        $k = $this->pengurus('Ani', ['bidangs_id' => null, 'jabatans_id' => null, 'kelompok_id' => $this->kelompok->id, 'peran_kelompok' => 'wakil']);

        $this->delete(route('jabatan.destroy', $this->jabatan->id))->assertSessionHasErrors('hapus');
        $this->delete(route('bidang.destroy', $this->bidang->id))->assertSessionHasErrors('hapus');
        $this->delete(route('kelompok.destroy', $this->kelompok->id))->assertSessionHasErrors('hapus');
        Storage::disk('public')->assertExists('foto_bidang/m.jpg');
        $this->assertSame(2, AnggotaBidang::count());

        $p->delete();
        $pk = ProgramKerja::create(['name' => 'P', 'description' => 'y', 'bidang_id' => $this->bidang->id, 'periode_id' => $this->periode->id]);
        $this->delete(route('bidang.destroy', $this->bidang->id))->assertSessionHasErrors('hapus');
        $pk->delete();
        $k->delete();

        $this->delete(route('kelompok.destroy', $this->kelompok->id))->assertSessionHasNoErrors();
        $this->assertSame(0, Kelompok::count());
        Kelompok::create(['nama' => 'Baru', 'periode_id' => $this->periode->id]);
        $this->delete(route('jabatan.destroy', $this->jabatan->id))->assertSessionHasNoErrors();
        $this->delete(route('bidang.destroy', $this->bidang->id))->assertSessionHasNoErrors();
        Storage::disk('public')->assertMissing('foto_bidang/m.jpg');
    }

    public function test_pindah_hanya_anggota_di_luar_kelompok_periode_ini()
    {
        $tujuan = Kelompok::create(['nama' => 'Eden', 'periode_id' => $this->periode->id]);
        $tetap = $this->warga('Tetap', 'Sion');
        $spasi = $this->warga('Spasi', 'Sion ');
        $kosong = $this->warga('Kosong', null);

        $this->post(route('kelompok.pindah'), ['dari' => 'Sion ', 'ke' => $tujuan->id])->assertSessionHas('success');
        $this->assertSame(['Sion', 'Eden', null], [$tetap->fresh()->wilayah, $spasi->fresh()->wilayah, $kosong->fresh()->wilayah]);

        $this->post(route('kelompok.pindah'), ['ke' => $tujuan->id])->assertSessionHas('success');
        $this->assertSame('Eden', $kosong->fresh()->wilayah);
        $this->assertSame('Sion', $tetap->fresh()->wilayah);
    }

    public function test_ganti_nama_kelompok_memindahkan_anggotanya()
    {
        $a = $this->warga('Ani', 'Sion');
        $this->put(route('kelompok.update', $this->kelompok), ['nama' => 'Sion Baru'])->assertSessionHas('success');
        $this->assertSame('Sion Baru', $a->fresh()->wilayah);
    }

    public function test_foto_ksb_bersama_dan_antar_periode_tidak_saling_menimpa()
    {
        $lama = Periode::create(['tahun_mulai' => 2020, 'tahun_selesai' => 2022]);
        Storage::disk('public')->put('foto-ksb.jpg', 'x');
        Storage::disk('public')->put('foto-ksb/foto-ksbSekretaris/Bendahara.jpg', 'periode lama');
        $isi = ['nama' => 'A', 'jabatan' => 'Sekretaris/Bendahara', 'motto' => 'm'];
        $ksb = FotoKsb::create($isi + ['foto' => 'foto-ksb.jpg', 'periode_id' => $this->periode->id]);
        FotoKsb::create($isi + ['foto' => 'foto-ksb.jpg', 'periode_id' => $this->periode->id]);

        $this->put(route('foto-ksb.update', $ksb->id), $isi + ['foto' => UploadedFile::fake()->image('b.jpg')])->assertSessionHasNoErrors();
        Storage::disk('public')->assertExists('foto-ksb.jpg');
        $this->assertSame('periode lama', Storage::disk('public')->get('foto-ksb/foto-ksbSekretaris/Bendahara.jpg'));
        $this->put(route('foto-ksb.update', $ksb->id), ['motto' => str_repeat('a', 256)] + $isi)->assertSessionHasErrors('motto');
    }

    public function test_profil_foto_wajib_dan_tidak_saling_menimpa()
    {
        $d = fn ($foto = null) => array_filter(['periode_id' => $this->periode->id, 'content' => 'x', 'photo' => $foto]);
        $this->post(route('profil-ppgt.store'), $d())->assertSessionHasErrors('photo');
        $this->post(route('profil-ppgt.store'), $d(UploadedFile::fake()->image('a.jpg')))->assertSessionHasNoErrors();
        $this->post(route('profil-ppgt.store'), $d(UploadedFile::fake()->image('b.jpg')))->assertSessionHasNoErrors();
        $this->assertCount(2, Profil::pluck('photo')->unique());
    }

    public function test_unggah_gambar_editor_hanya_menerima_gambar()
    {
        $this->post('/admin/upload', ['upload' => UploadedFile::fake()->createWithContent('x.html', '<script>1</script>')], ['Accept' => 'application/json'])->assertStatus(422);
        $this->post('/admin/upload', [], ['Accept' => 'application/json'])->assertStatus(422);
        $this->post('/admin/upload', ['upload' => UploadedFile::fake()->image('a.jpg')], ['Accept' => 'application/json'])->assertOk()->assertJsonStructure(['url']);
    }
}
