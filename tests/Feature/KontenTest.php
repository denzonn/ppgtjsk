<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Artikel;
use App\Models\Bidang;
use App\Models\DataAnggota;
use App\Models\faq;
use App\Models\GalleryKegiatan;
use App\Models\Kegiatan;
use App\Models\KegiatanMingguan;
use App\Models\PenerimaNotifikasi;
use App\Models\Periode;
use App\Models\ProgramKerja;
use App\Models\RenunganHarian;
use App\Models\Saran;
use App\Models\UnitUsaha;
use App\Models\User;
use App\Support\Notifikasi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Modul konten admin: artikel, kegiatan, program kerja, galeri, renungan, saran, unit usaha, notifikasi. */
class KontenTest extends TestCase
{
    use RefreshDatabase;

    private $p1;
    private $p2;
    private $akun;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('public');
        Http::preventStrayRequests();
        config(['services.telegram.token' => '123:RAHASIA', 'services.fonnte.token' => null]);
        Carbon::setTestNow('2027-06-01 07:00');
        $this->p1 = Periode::firstOrCreate(['tahun_mulai' => 2024, 'tahun_selesai' => 2026]);
        $this->p2 = Periode::firstOrCreate(['tahun_mulai' => 2027, 'tahun_selesai' => 2029]);
        $this->akun = User::factory()->admin($this->p2)->create();
        $this->siapkanPeriode($this->p2);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function program(Periode $p, array $o = []): ProgramKerja
    {
        $b = Bidang::create(['nama_bidang' => 'Bidang ' . uniqid(), 'foto_bidang' => 'a.jpg', 'periode_id' => $p->id]);

        return ProgramKerja::create($o + ['name' => 'Program', 'description' => 'x', 'bidang_id' => $b->id, 'periode_id' => $p->id]);
    }

    private function kegiatan(ProgramKerja $pk, array $o = []): Kegiatan
    {
        return Kegiatan::create($o + ['name' => 'Natal', 'slug' => 'natal', 'program_id' => $pk->id, 'bidang_id' => $pk->bidang_id,
            'periode_id' => $pk->periode_id, 'checked' => false, 'description' => 'x', 'photo' => 'photo/' . uniqid() . '.jpg']);
    }

    private function isiArtikel(array $o = []): array
    {
        return $o + ['judul' => 'Ibadah Natal', 'isi' => '<p>Isi</p>', 'tanggal' => '2027-05-01', 'tags' => 'Natal',
            'photo' => UploadedFile::fake()->image('a.jpg')];
    }

    public function test_artikel_judul_sama_punya_slug_dan_foto_sendiri()
    {
        $this->actingAs($this->akun);
        $this->post(route('artikel.store'), $this->isiArtikel())->assertSessionHasNoErrors();
        $this->post(route('artikel.store'), $this->isiArtikel())->assertSessionHasNoErrors();
        $this->post(route('artikel.store'), $this->isiArtikel(['judul' => '???']))->assertSessionHasNoErrors();

        [$a, $b, $c] = Artikel::orderBy('id')->get()->all();
        $this->assertSame(['ibadah-natal', 'ibadah-natal-2', 'artikel'], [$a->slug, $b->slug, $c->slug]);
        $this->assertCount(3, Storage::disk('public')->allFiles('photo'));

        // Simpan ulang tanpa mengganti judul → alamat artikel tetap.
        $this->put(route('artikel.update', $b->id), $this->isiArtikel(['photo' => null]))->assertSessionHasNoErrors();
        $this->assertSame('ibadah-natal-2', $b->fresh()->slug);

        $this->delete(route('artikel.destroy', $a->id));
        $this->assertCount(2, Storage::disk('public')->allFiles('photo'));
    }

    public function test_file_unggahan_memakai_ekstensi_sesuai_isinya()
    {
        $foto = UploadedFile::fake()->image('a.jpg');
        $jahat = new UploadedFile($foto->getPathname(), 'x.html', null, null, true);
        $this->actingAs($this->akun)->post(route('artikel.store'), $this->isiArtikel(['photo' => $jahat]))->assertSessionHasNoErrors();
        $k = $this->kegiatan($this->program($this->p2), ['name' => 'Apa itu PPGT? 50% / 17:00']);
        $jahat = new UploadedFile($foto->getPathname(), 'x.html', null, null, true);
        $this->post(route('gallery-kegiatan.store'), ['kegiatan_id' => $k->id, 'photo' => [$jahat]])->assertSessionHasNoErrors();

        $berkas = Storage::disk('public')->allFiles('photo');
        $this->assertCount(2, $berkas);
        foreach ($berkas as $f) {
            $this->assertMatchesRegularExpression('~^photo/\w+\.jpe?g$~', $f);
        }
    }

    public function test_html_editor_dibersihkan_saat_disimpan()
    {
        $isi = '<h2>Judul</h2><p onclick="x()">Halo <strong>dunia</strong> &lt;b&gt; é <a href="https://a.id/?a=1&amp;b=2" onmouseover="x()">tautan</a></p>'
            . '<script>alert(1)</script><img src="x" onerror="alert(1)"><a href="java&#9;script:alert(1)">j</a><svg><script>1</script></svg><iframe src="//x"></iframe>'
            . '<figure class="media"><oembed url="https://youtu.be/abc"></oembed></figure>';
        $this->actingAs($this->akun)->post(route('faq.store'), ['pertanyaan' => 'Apa?', 'jawaban' => '<p onclick="x()">Ya</p><script>alert(1)</script>'])->assertSessionHasNoErrors();
        $this->assertSame('<p>Ya</p>', faq::first()->jawaban);

        $this->post(route('artikel.store'), $this->isiArtikel(['isi' => $isi]))->assertSessionHasNoErrors();
        $a = Artikel::first();
        $this->assertSame('<h2>Judul</h2><p>Halo <strong>dunia</strong> &lt;b&gt; é <a href="https://a.id/?a=1&amp;b=2">tautan</a></p>'
            . '<img src="x"><a>j</a><figure class="media"><oembed url="https://youtu.be/abc"></oembed></figure>', $a->isi);
        // Menyimpan ulang hasil bersih tidak mengubah apa pun.
        $a->isi = $a->isi;
        $this->assertFalse($a->isDirty('isi'));

        // Textarea harus memuat HTML persis; tanpa escape, "&lt;b&gt;" berubah jadi tag saat dibuka lagi.
        $this->get(route('artikel.edit', $a->id))->assertOk()->assertSee(e('&lt;b&gt;'), false);
    }

    public function test_unggah_gambar_editor_tanpa_file_atau_bukan_gambar_ditolak()
    {
        $this->actingAs($this->akun)->postJson(route('ckeditor.upload'))->assertStatus(422);
        $this->postJson(route('ckeditor.upload'), ['upload' => UploadedFile::fake()->create('a.html', 1, 'text/html')])->assertStatus(422);
        $this->postJson(route('ckeditor.upload'), ['upload' => UploadedFile::fake()->image('a.png')])->assertOk()->assertJsonStructure(['url']);
    }

    public function test_kegiatan_program_periode_lain_ditolak_tanpa_file_yatim()
    {
        $lain = $this->program($this->p1);
        $this->actingAs($this->akun)->post(route('kegiatan.store'), ['name' => 'X', 'program_id' => $lain->id, 'description' => 'y',
            'photo' => UploadedFile::fake()->image('a.jpg')])->assertSessionHasErrors('program_id');
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_hapus_program_kerja_membersihkan_foto_kegiatan_tapi_bukan_foto_yang_dipakai_bersama()
    {
        $disk = Storage::disk('public');
        foreach (['photo/k.jpg', 'photo/g.jpg', 'photo/bersama.jpg'] as $f) {
            $disk->put($f, 'x');
        }
        $pk = $this->program($this->p2);
        $k = $this->kegiatan($pk, ['photo' => 'photo/k.jpg']);
        GalleryKegiatan::create(['kegiatan_id' => $k->id, 'photo' => 'photo/g.jpg', 'periode_id' => $this->p2->id]);
        $this->kegiatan($pk, ['photo' => 'photo/bersama.jpg']);
        $this->kegiatan($this->program($this->p1), ['photo' => 'photo/bersama.jpg']); // data lama: nama sama = file sama

        $this->actingAs($this->akun)->delete(route('program-kerja.destroy', $pk->id))->assertRedirect();
        $this->assertSame(['photo/bersama.jpg'], $disk->allFiles());
        $this->assertSame(1, Kegiatan::withoutGlobalScopes()->count());
        $this->assertSame(0, GalleryKegiatan::withoutGlobalScopes()->count());
    }

    public function test_ganti_bidang_program_ikut_memindahkan_kegiatannya()
    {
        $pk = $this->program($this->p2);
        $k = $this->kegiatan($pk);
        $baru = Bidang::create(['nama_bidang' => 'Baru', 'foto_bidang' => 'a.jpg', 'periode_id' => $this->p2->id]);
        $this->actingAs($this->akun)->put(route('program-kerja.update', $pk->id), ['name' => 'P', 'bidang_id' => $baru->id, 'tahun' => 2028, 'description' => null])
            ->assertSessionHasNoErrors();
        $this->assertSame([$baru->id, 2028], [(int) $k->fresh()->bidang_id, (int) $k->fresh()->tahun]);
        $this->assertSame('', $pk->fresh()->description);
    }

    public function test_agenda_mingguan_dari_kegiatan_periode_lama_tetap_bisa_dibuka_dan_diubah()
    {
        $lama = $this->kegiatan($this->program($this->p1), ['name' => 'Ibadah Lama']);
        $km = KegiatanMingguan::create(['kegiatan_id' => $lama->id, 'tanggal' => '2027-06-02', 'waktu' => '17:00', 'tempat' => 'Gereja']);

        $this->actingAs($this->akun)->get(route('kegiatan-mingguan.index'))->assertOk()->assertSee('Ibadah Lama');
        $this->get(route('kegiatan-mingguan.edit', $km->id))->assertOk()->assertSee('Ibadah Lama');
        $isi = ['kegiatan_id' => $lama->id, 'tanggal' => '2027-06-03', 'waktu' => '18:00', 'tempat' => 'Aula'];
        $this->put(route('kegiatan-mingguan.update', $km->id), $isi)->assertSessionHasNoErrors();
        $this->assertSame('Aula', $km->fresh()->tempat);
        // Agenda baru hanya dari kegiatan periode sendiri.
        $this->post(route('kegiatan-mingguan.store'), $isi)->assertSessionHasErrors('kegiatan_id');
    }

    public function test_isian_yang_melebihi_kolom_database_ditolak_validasi()
    {
        $panjang = str_repeat('Kata baru ', 600);
        $url = 'https://contoh.id/' . str_repeat('a', 600);
        $this->actingAs($this->akun);
        $this->post(route('faq.store'), ['pertanyaan' => $panjang, 'jawaban' => $panjang])->assertSessionHasErrors(['pertanyaan', 'jawaban']);
        $this->post(route('link-terkait.store'), ['label' => 'x', 'link' => $url])->assertSessionHasErrors('link');
        $this->post(route('kegiatan-mingguan.store'), ['maps' => $url])->assertSessionHasErrors('maps');
        $this->post(route('program-kerja.store'), ['name' => 'x', 'tahun' => 2027, 'bidang_id' => $this->program($this->p2)->bidang_id, 'description' => $panjang])
            ->assertSessionHasErrors('description');
        $this->post(route('user.saran'), ['_mulai' => encrypt(now()->timestamp - 10), 'saran' => $panjang])->assertSessionHasErrors('saran');
        // Lebih dari 255 karakter tetap boleh (kolomnya sudah dilebarkan).
        $this->post(route('faq.store'), ['pertanyaan' => 'x', 'jawaban' => str_repeat('Kata baru ', 30)])->assertSessionHasNoErrors();
    }

    private function renungan(array $o = []): RenunganHarian
    {
        return RenunganHarian::create($o + ['judul' => 'Manual', 'ayat' => 'Roma 1:1', 'isi' => '<p>Isi manual</p>', 'url_youtube' => 'https://www.youtube.com/embed/abcdefghijk']);
    }

    public function test_renungan_manual_boleh_kosong_dan_tidak_ditimpa_youtube()
    {
        $r = $this->renungan(['youtube_channel' => 'UC' . str_repeat('a', 22)]);
        $this->actingAs($this->akun);
        // Menekan Enter di form memicu tombol submit pertama ("Simpan & Cek Sekarang") walau mode manual.
        $this->put(route('renungan-harian.cek-youtube', $r->id), ['judul' => 'Baru', 'ayat' => '', 'isi' => '', 'url_youtube' => '', 'youtube_channel' => $r->youtube_channel])->assertSessionHasNoErrors();
        Http::assertNothingSent();
        $this->assertSame(['Baru', '', '', ''], array_values($r->fresh()->only(['judul', 'ayat', 'isi', 'url_youtube'])));

        $this->put(route('renungan-harian.update', $r->id), ['url_youtube' => 'javascript:alert(1)'])->assertSessionHasErrors('url_youtube');
    }

    public function test_sinkron_youtube_kedua_kali_tidak_dianggap_berubah()
    {
        $xml = '<feed xmlns="http://www.w3.org/2005/Atom" xmlns:yt="http://www.youtube.com/xml/schemas/2015" xmlns:media="http://search.yahoo.com/mrss/">'
            . '<entry><yt:videoId>zzzzzzzzzzz</yt:videoId><title>Renungan</title><link rel="alternate" href="https://www.youtube.com/watch?v=zzzzzzzzzzz"/>'
            . '<published>2027-06-01T00:00:00+00:00</published><media:group><media:description>Baris "satu" &amp; it\'s' . "\n" . 'baris dua — é</media:description></media:group></entry></feed>';
        Http::fake(['www.youtube.com/*' => Http::sequence()->push($xml)->push($xml)->push('', 500)]);
        $r = $this->renungan(['youtube_channel' => 'UC' . str_repeat('a', 22), 'youtube_otomatis' => true]);
        $this->assertStringStartsWith('Video baru', $r->fresh()->sinkronYoutube());
        $this->assertStringStartsWith('Sudah video terbaru', $r->fresh()->sinkronYoutube());
        $this->assertStringStartsWith('Gagal', $r->fresh()->sinkronYoutube());
        $this->assertSame('Renungan', $r->fresh()->judul);
    }

    public function test_saran_dengan_tanda_kurang_dari_tidak_terpotong()
    {
        $this->post(route('user.saran'), ['_mulai' => encrypt(now()->timestamp - 10), 'saran' => 'Adakan kelas untuk umur <17 tahun <b>ya</b>'])->assertSessionHasNoErrors();
        $this->assertSame('Adakan kelas untuk umur <17 tahun ya', Saran::first()->saran);
    }

    public function test_unit_usaha_status_tersedia_yang_dimatikan_bertahan_setelah_validasi_gagal()
    {
        $u = UnitUsaha::create(['nama' => 'Sewa', 'jenis' => 'sewa', 'ringkasan' => 'r', 'nama_kontak' => 'k', 'no_wa' => '081234567890', 'tersedia' => true]);
        $this->actingAs($this->akun)->from(route('unit-usaha.edit', $u->id))->put(route('unit-usaha.update', $u->id), ['nama' => 'x']);
        $html = $this->get(route('unit-usaha.edit', $u->id))->getContent();
        $this->assertDoesNotMatchRegularExpression('~name="tersedia"[^>]*\schecked~', $html);
    }

    public function test_enam_kontak_situs_bisa_disimpan_ulang()
    {
        $kontak = array_fill(0, 6, ['jabatan' => 'J', 'nama' => 'N', 'wa' => '081234567890']);
        $this->actingAs($this->akun)->put(route('kontak-situs.update'), ['alamat' => 'A', 'kontak' => $kontak])->assertSessionHasNoErrors();
        $this->get(route('kontak-situs.edit'))->assertSee('kontak[5][nama]', false)->assertDontSee('kontak[6][nama]', false);
    }

    private function penerima(array $o = []): PenerimaNotifikasi
    {
        DB::table('data_anggotas')->insert(['nama' => 'Ani', 'tanggal_lahir' => '2000-06-01', 'status_active' => 1] + $this->kolomAnggota());

        return PenerimaNotifikasi::create($o + ['periode_id' => $this->p2->id, 'nama' => 'Sek', 'saluran' => 'telegram', 'tujuan' => '12345', 'hari' => 0, 'aktif' => true]);
    }

    /** Kolom wajib data_anggotas yang tidak relevan untuk tes ini. */
    private function kolomAnggota(): array
    {
        return collect(DB::select('PRAGMA table_info(data_anggotas)'))
            ->filter(fn ($c) => $c->notnull && $c->dflt_value === null && ! $c->pk && ! in_array($c->name, ['nama', 'tanggal_lahir', 'status_active']))
            ->mapWithKeys(fn ($c) => [$c->name => '1'])->all();
    }

    public function test_ulang_tahun_gagal_kirim_dicoba_lagi_dan_yang_berhasil_tidak_ganda()
    {
        $p = $this->penerima();
        $kirim = 0;
        Http::fake([
            '*/getUpdates*' => Http::response(['ok' => true, 'result' => []]),
            '*/sendMessage' => function () use (&$kirim) {
                return ++$kirim === 1 ? Http::response(['ok' => false, 'description' => 'Bad Gateway'], 502) : Http::response(['ok' => true]);
            },
        ]);
        $this->artisan('notifikasi:ulang-tahun');
        $this->assertNull($p->fresh()->terakhir_kirim);
        $this->assertStringStartsWith('Gagal', $p->fresh()->terakhir_status);
        $this->actingAs($this->akun)->get(route('notifikasi.index'))->assertSee('Bad Gateway');

        $this->artisan('notifikasi:ulang-tahun');
        $this->artisan('notifikasi:ulang-tahun');
        $this->assertSame(2, $kirim);
        $this->assertTrue($p->fresh()->terakhir_kirim->isToday());
    }

    public function test_proses_kedua_yang_berjalan_bersamaan_tidak_mengirim_ganda()
    {
        $this->penerima();
        $kirim = 0;
        Http::fake([
            '*/getUpdates*' => Http::response(['ok' => true, 'result' => []]),
            '*/sendMessage' => function () use (&$kirim) {
                // Selagi pengiriman pertama belum selesai, cron lain menjalankan perintah yang sama.
                if (++$kirim === 1) {
                    \Illuminate\Support\Facades\Artisan::call('notifikasi:ulang-tahun');
                }

                return Http::response(['ok' => true]);
            },
        ]);
        $this->artisan('notifikasi:ulang-tahun');
        $this->assertSame(1, $kirim);
    }

    public function test_semua_halaman_modul_konten_terbuka()
    {
        $pk = $this->program($this->p2);
        $k = $this->kegiatan($pk, ['link_drive' => json_encode(['https://a.id'])]);
        GalleryKegiatan::create(['kegiatan_id' => $k->id, 'photo' => 'photo/g.jpg', 'periode_id' => $this->p2->id]);
        $wa = $this->penerima(['saluran' => 'whatsapp', 'tujuan' => '081234567890']);
        Http::fake(['*/getUpdates*' => Http::response(['ok' => true, 'result' => []])]);
        $r = $this->renungan();
        $f = faq::create(['pertanyaan' => 'a', 'jawaban' => 'b']);
        Saran::create(['nama' => null, 'saran' => 'Saran bagus']);
        $this->actingAs($this->akun);
        foreach (['artikel', 'program-kerja', 'gallery-kegiatan', 'faq', 'link-terkait', 'unit-usaha', 'kegiatan-mingguan'] as $m) {
            $this->get(route("$m.index", ['tahun' => 'semua']))->assertOk();
            $this->get(route("$m.create"))->assertOk();
        }
        foreach ([route('kegiatan.create'), route('kegiatan.edit', $k->id), route('program-kerja.edit', $pk->id), route('faq.edit', $f->id), route('renungan-harian.index'),
            route('renungan-harian.edit', $r->id), route('saran.index'), route('site-image.index'), route('notifikasi.index', ['ubah' => $wa->id])] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_token_bot_tidak_bocor_di_pesan_gagal()
    {
        Http::fake(fn ($r) => throw new ConnectionException('cURL error 28: timeout for ' . $r->url()));
        [$ok, $ket] = Notifikasi::kirim('telegram', '1', 'x');
        $this->assertFalse($ok);
        $this->assertStringNotContainsString('RAHASIA', $ket);
    }

    public function test_program_kerja_dan_kegiatan_saling_terhubung()
    {
        [$a, $b] = [$this->program($this->p2), $this->program($this->p2)];
        foreach ([[$a, 'Bakti Satu', true], [$b, 'Retret Dua', true]] as [$p, $nama, $unggulan]) {
            Kegiatan::forceCreate(['name' => $nama, 'slug' => $nama, 'program_id' => $p->id, 'bidang_id' => $p->bidang_id, 'periode_id' => $this->p2->id, 'description' => 'x', 'photo' => 'x.jpg', 'checked' => $unggulan]);
        }
        $this->actingAs($this->akun);
        $this->get(route('program-kerja.index', ['tahun' => 'semua']))->assertOk()
            ->assertSee(route('kegiatan.create', ['program' => $a->id]), false)->assertSee('Terlaksana');
        // Kegiatan tampil di bawah programnya; alamat menu lama dialihkan.
        $this->get(route('program-kerja.index', ['tahun' => 'semua']))->assertSee('Bakti Satu')->assertSee('Retret Dua')->assertViewHas('unggulanLain', fn ($u) => $u->isEmpty());
        $this->get(route('kegiatan.index', ['tahun' => 'semua', 'program' => $a->id]))->assertRedirect(route('program-kerja.index', ['tahun' => 'semua', 'program' => $a->id]));
        // Unggulan tahun lain tidak tampil, tetapi dipertahankan saat menyimpan.
        $b->update(['tahun' => $a->tahun + 1]);
        $retret = Kegiatan::where('name', 'Retret Dua')->sole();
        $this->get(route('program-kerja.index', ['tahun' => $a->tahun]))->assertSee('Bakti Satu')->assertDontSee('Retret Dua')
            ->assertViewHas('unggulanLain', fn ($u) => $u->all() === [$retret->id]);
        $this->delete(route('kegiatan.destroy', $retret->id))->assertRedirect(route('program-kerja.index', ['tahun' => $b->tahun, 'program' => $b->id]).'#program-'.$b->id);
        $this->get(route('kegiatan.create', ['program' => $b->id]))->assertOk()
            ->assertSee('value="'.$b->id.'" data-tahun="'.$b->tahun.'" selected', false);
    }

    public function test_akses_kegiatan_menyatu_dengan_program_kerja()
    {
        $u = User::factory()->admin($this->p2)->create(['akses' => ['faq', 'kegiatan', 'gallery-kegiatan']]);
        $semua = User::factory()->admin($this->p2)->create(['akses' => null]);
        (require database_path('migrations/2026_12_30_000002_satukan_akses_kegiatan.php'))->up();
        $this->assertSame(['faq', 'program-kerja', 'gallery-kegiatan'], $u->fresh()->akses);
        $this->assertNull($semua->fresh()->akses);
        $this->actingAs($u->fresh())->get(route('program-kerja.index'))->assertOk();
        $this->get(route('kegiatan.create'))->assertOk();
        $lain = User::factory()->admin($this->p2)->create(['akses' => ['faq']]);
        $this->actingAs($lain)->get(route('kegiatan.create'))->assertRedirect(route('dashboard'));
    }
}
