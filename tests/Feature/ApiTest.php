<?php

namespace Tests\Feature;

use App\Casts\PublicUrl;
use App\Models\AnggotaBidang;
use App\Models\Bidang;
use App\Models\DataAnggota;
use App\Models\Dokument;
use App\Models\FotoKsb;
use App\Models\Iuran;
use App\Models\JabatanBidang;
use App\Models\Kaderisasi;
use App\Models\Kegiatan;
use App\Models\KegiatanMingguan;
use App\Models\PemasukanKeuangan;
use App\Models\PengeluaranKeuangan;
use App\Models\Periode;
use App\Models\PiutangKeuangan;
use App\Models\ProgramKerja;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Laravel\Passport\Passport;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    private Periode $p1;
    private Periode $p2;
    private Bidang $bidang;
    private JabatanBidang $jabatan;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Carbon::setTestNow('2027-06-10 10:00:00');
        $this->p1 = Periode::firstOrCreate(['tahun_mulai' => 2024, 'tahun_selesai' => 2026]);
        $this->p2 = Periode::firstOrCreate(['tahun_mulai' => 2027, 'tahun_selesai' => 2029]);
        $this->bidang = Bidang::create(['nama_bidang' => 'Kerohanian', 'foto_bidang' => 'a.jpg', 'periode_id' => $this->p2->id]);
        $this->jabatan = JabatanBidang::create(['nama_jabatan' => 'Ketua', 'periode_id' => $this->p2->id]);
        $this->artisan('passport:keys'); // dibuat hanya bila belum ada
        Passport::actingAs(User::factory()->admin($this->p2)->create(), [], 'api');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function gambar(): UploadedFile
    {
        return UploadedFile::fake()->image('a.jpg');
    }

    private function kirim(string $metode, string $url, array $data = [])
    {
        return $this->call($metode, '/api/'.$url, array_filter($data, fn ($v) => ! $v instanceof UploadedFile), [],
            array_filter($data, fn ($v) => $v instanceof UploadedFile), ['HTTP_ACCEPT' => 'application/json']);
    }

    private function program(Periode $p, ?Bidang $b = null): ProgramKerja
    {
        $b ??= Bidang::create(['nama_bidang' => 'B', 'foto_bidang' => 'b.jpg', 'periode_id' => $p->id]);

        return ProgramKerja::create(['name' => 'P', 'description' => 'd', 'bidang_id' => $b->id, 'periode_id' => $p->id, 'tahun' => $p->tahun_mulai]);
    }

    private function kegiatanLama(): Kegiatan
    {
        // Sisipkan langsung: trait BerPeriode akan menimpa periode_id saat admin login lewat API.
        $b = DB::table('bidangs')->insertGetId(['nama_bidang' => 'L', 'foto_bidang' => 'l.jpg', 'periode_id' => $this->p1->id]);
        $pk = DB::table('program_kerjas')->insertGetId(['name' => 'L', 'description' => 'd', 'bidang_id' => $b, 'periode_id' => $this->p1->id, 'tahun' => 2025]);
        $id = DB::table('kegiatans')->insertGetId(['name' => 'Lama', 'slug' => 'lama', 'program_id' => $pk, 'bidang_id' => $b,
            'description' => 'x', 'photo' => 'x.jpg', 'checked' => 0, 'periode_id' => $this->p1->id, 'tahun' => 2025]);

        return Kegiatan::withoutGlobalScopes()->find($id);
    }

    public function test_isian_kosong_ditolak_bukan_error_500()
    {
        $pk = $this->program($this->p2, $this->bidang);
        foreach ([
            ['POST', 'bidang', ['foto_bidang' => $this->gambar()], 'nama_bidang'],
            ['PUT', 'bidang/'.$this->bidang->id, ['nama_bidang' => ''], 'nama_bidang'],
            ['POST', 'pengurus', ['foto' => $this->gambar(), 'bidangs_id' => $this->bidang->id, 'jabatans_id' => $this->jabatan->id], 'nama_anggota'],
            ['POST', 'pengurus', ['foto' => $this->gambar(), 'nama_anggota' => 'Ani'], 'bidangs_id'],
            ['POST', 'program-kerja', ['bidang_id' => $this->bidang->id], 'name'],
            ['PUT', 'program-kerja/'.$pk->id, ['bidang_id' => $this->bidang->id], 'name'],
            ['POST', 'jenis-inventaris', [], 'nama'],
            ['POST', 'iuran', [], 'nama'],
            ['POST', 'data-anggota', [], 'nama'],
            ['POST', 'gallery', ['photo' => $this->gambar()], 'kegiatan_id'],
        ] as [$metode, $url, $data, $kolom]) {
            $r = $this->kirim($metode, $url, $data);
            $this->assertSame(422, $r->status(), "$metode $url: ".$r->json('message'));
            $this->assertArrayHasKey($kolom, $r->json('errors'), "$metode $url");
        }
    }

    public function test_isian_opsional_kosong_tetap_tersimpan()
    {
        $this->kirim('POST', 'program-kerja', ['name' => 'Ibadah', 'bidang_id' => $this->bidang->id])->assertOk();
        $this->assertDatabaseHas('program_kerjas', ['name' => 'Ibadah', 'tahun' => 2027]);
        $this->kirim('POST', 'notulensi-rapat', ['judul' => 'R', 'tanggal' => '2027-06-01', 'isi' => '',
            'file' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')])->assertOk();
        $jenis = DB::table('jenis_inventaris')->insertGetId(['nama' => 'Kursi']);
        $this->kirim('POST', 'inventaris', ['nama' => 'Kursi', 'jenis_id' => $jenis, 'jumlah' => 1, 'keterangan' => 'Baik',
            'kode' => '', 'photo' => $this->gambar()])->assertOk();
        $r = DB::table('renungan')->insertGetId(['judul' => 'a', 'ayat' => 'b', 'isi' => 'c', 'url_youtube' => 'd']);
        $this->kirim('PUT', 'renungan/'.$r, ['judul' => 'Baru', 'ayat' => ''])->assertOk();
        $this->assertDatabaseHas('renungan', ['judul' => 'Baru', 'ayat' => '', 'isi' => 'c']);
    }

    public function test_program_kerja_tahun_harus_dalam_periode()
    {
        $d = ['name' => 'X', 'description' => 'y', 'bidang_id' => $this->bidang->id];
        $this->postJson('/api/program-kerja', $d + ['tahun' => 2025])->assertStatus(422);
        $this->postJson('/api/program-kerja', $d + ['tahun' => 2028])->assertOk()->assertJsonPath('data.tahun', 2028);
    }

    public function test_tambah_kegiatan_dan_program_periode_lain_404()
    {
        $d = ['name' => 'Retret/Akhir Tahun', 'description' => 'x', 'photo' => $this->gambar()];
        $id = $this->kirim('POST', 'kegiatan', $d + ['program_id' => $this->program($this->p2, $this->bidang)->id])->assertOk()->json('data.id');
        $this->assertDatabaseHas('kegiatans', ['id' => $id, 'checked' => 0, 'tahun' => 2027, 'periode_id' => $this->p2->id]);

        $sebelum = Storage::disk('public')->allFiles();
        $this->kirim('POST', 'kegiatan', $d + ['program_id' => $this->kegiatanLama()->program_id])->assertNotFound();
        $this->assertSame($sebelum, Storage::disk('public')->allFiles(), 'file tidak boleh tertinggal');
    }

    public function test_judul_sama_tidak_menimpa_file_dan_file_lama_dibersihkan()
    {
        $pdf = fn () => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf');
        $a = $this->kirim('POST', 'dokument', ['judul' => 'Surat 1/2027', 'file' => $pdf()])->assertOk()->json('data');
        $b = $this->kirim('POST', 'dokument', ['judul' => 'Surat 1/2027', 'file' => $pdf()])->assertOk()->json('data');
        $this->assertNotSame($a['file'], $b['file']);

        $baru = $this->kirim('PUT', 'dokument/'.$a['id'], ['judul' => str_repeat('x', 250), 'file' => $pdf()])->assertOk()->json('data.file');
        $this->assertLessThanOrEqual(255, strlen($baru));
        Storage::disk('public')->assertMissing(PublicUrl::toPath($a['file']));
        Storage::disk('public')->assertExists([PublicUrl::toPath($baru), PublicUrl::toPath($b['file'])]);
        $this->kirim('DELETE', 'dokument/destroy/'.$b['id'])->assertOk();
        Storage::disk('public')->assertMissing(PublicUrl::toPath($b['file']));
    }

    public function test_ubah_data_tidak_ada_tidak_meninggalkan_file()
    {
        $this->kirim('PUT', 'dokument/999', ['judul' => 'x', 'file' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')])->assertNotFound();
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_file_yang_masih_dipakai_data_lain_tidak_dihapus()
    {
        Storage::disk('public')->put('file/sama.pdf', 'x');
        $a = Dokument::create(['judul' => 'A', 'file' => 'file/sama.pdf']);
        Dokument::create(['judul' => 'B', 'file' => 'file/sama.pdf']);
        $this->kirim('DELETE', 'dokument/destroy/'.$a->id)->assertOk();
        Storage::disk('public')->assertExists('file/sama.pdf');
    }

    public function test_ekstensi_file_ikut_isi_bukan_nama_dari_klien()
    {
        $f = UploadedFile::fake()->image('a.html', 10, 10); // isi JPEG, nama .html
        $url = $this->kirim('POST', 'pemasukan', ['keterangan' => 'x', 'jumlah' => 1, 'tanggal' => '2027-06-01', 'photo' => $f]);
        if ($url->status() === 200) {
            $this->assertStringEndsNotWith('.html', $url->json('data.photo'));
        } else {
            $url->assertStatus(422);
        }
    }

    public function test_foto_ksb_bisa_diganti()
    {
        $k = FotoKsb::create(['periode_id' => $this->p2->id, 'nama' => 'A', 'jabatan' => 'Ketua', 'motto' => 'm', 'foto' => 'foto-ksb/lama.jpg']);
        Storage::disk('public')->put('foto-ksb/lama.jpg', 'x');
        $this->kirim('PUT', 'foto-ksb/'.$k->id, ['nama' => 'B', 'jabatan' => 'Ketua', 'motto' => 'm', 'foto' => $this->gambar()])->assertOk();
        Storage::disk('public')->assertMissing('foto-ksb/lama.jpg');
        Storage::disk('public')->assertExists(PublicUrl::toPath($k->fresh()->getRawOriginal('foto')));
    }

    public function test_pengurus_lewat_masa_koreksi_terkunci()
    {
        $p = AnggotaBidang::create(['periode_id' => $this->p2->id, 'nama_anggota' => 'Ani', 'bidangs_id' => $this->bidang->id, 'jabatans_id' => $this->jabatan->id, 'foto' => 'x.jpg']);
        $d = ['nama_anggota' => 'Budi', 'bidangs_id' => $this->bidang->id, 'jabatans_id' => $this->jabatan->id];
        $this->putJson('/api/pengurus/'.$p->id, $d + ['selesai' => '2027-01-01', 'jenis' => 'paw'])->assertOk()->assertJsonPath('data.nama_anggota', 'Budi');
        $this->assertDatabaseHas('anggota_bidangs', ['id' => $p->id, 'selesai' => null, 'jenis' => 'awal']);

        Carbon::setTestNow(now()->addDays(3));
        $this->putJson('/api/pengurus/'.$p->id, ['nama_anggota' => 'Cici'] + $d)->assertStatus(422);
        $this->kirim('PUT', 'pengurus/'.$p->id, $d + ['foto' => $this->gambar()])->assertOk(); // foto saja boleh
        $this->deleteJson('/api/pengurus/destroy/'.$p->id)->assertStatus(422);
        $this->assertDatabaseHas('anggota_bidangs', ['id' => $p->id, 'nama_anggota' => 'Budi']);

        $p->update(['selesai' => '2027-06-12']);
        $this->putJson('/api/pengurus/'.$p->id, $d)->assertNotFound();
        $this->deleteJson('/api/pengurus/destroy/'.$p->id)->assertNotFound();
    }

    public function test_pengurus_ganti_nama_melepas_tautan_anggota_lama()
    {
        $a = $this->anggota('ani@x.id');
        $b = $this->anggota('budi@x.id');
        $d = ['bidangs_id' => $this->bidang->id, 'jabatans_id' => $this->jabatan->id];
        $p = AnggotaBidang::create($d + ['periode_id' => $this->p2->id, 'nama_anggota' => $a->nama, 'data_anggota_id' => $a->id, 'foto' => 'x.jpg']);
        $this->putJson('/api/pengurus/'.$p->id, $d + ['nama_anggota' => $a->nama])->assertOk();
        $this->assertSame($a->id, $p->fresh()->data_anggota_id);
        $this->putJson('/api/pengurus/'.$p->id, $d + ['nama_anggota' => 'Orang Lain'])->assertOk();
        $this->assertNull($p->fresh()->data_anggota_id);
        $this->putJson('/api/pengurus/'.$p->id, $d + ['data_anggota_id' => $b->id])->assertOk()->assertJsonPath('data.nama_anggota', $b->nama);
    }

    private function dataAnggota(array $ganti = []): array
    {
        return $ganti + ['nik' => '1234567890123456', 'nama' => 'Ani', 'email' => 'ani@x.id', 'no_hp' => '081234567890', 'tempat_lahir' => 'Makassar',
            'tanggal_lahir' => '2000-01-01', 'alamat' => 'Jl', 'jenis_kelamin' => 'Perempuan', 'golongan_darah' => 'A', 'rhesus' => '+', 'bersedia' => 'Ya',
            'status' => 'Belum Menikah', 'keanggotaan' => 'SIDI', 'pendidikan' => 'S1 (Sarjana)', 'pekerjaan' => 'PNS', 'domisili' => 'Di Dalam Wilayah Pelayanan',
            'nama_ayah' => 'A', 'nama_ibu' => 'B', 'keterangan_tinggal' => 'Asrama', 'wilayah' => 'Kelompok 1'];
    }

    public function test_data_anggota_tambah_dan_ubah()
    {
        DB::table('pelatihans')->delete();
        foreach ([1 => 'Belum Pernah Ikut', 2 => 'LKPD', 3 => 'LKPL'] as $id => $nama) {
            DB::table('pelatihans')->insert(['id' => $id, 'nama_pelatihan' => $nama]);
        }
        $tahun = fn ($id) => Kaderisasi::where('anggota_id', $id)->orderBy('pelatihan_id')->pluck('tahun', 'pelatihan_id')->all();

        // Format klien lama: tahun berupa daftar berurutan (slot pertama untuk "Belum Pernah Ikut").
        $id = $this->postJson('/api/data-anggota', $this->dataAnggota(['kaderisasi' => ['2', '3'], 'tahun' => [null, '2020', '2021']]))->assertOk()->json('data.id');
        $this->assertDatabaseHas('data_anggotas', ['id' => $id, 'status_active' => 1]);
        $this->assertEquals([2 => '2020', 3 => '2021'], $tahun($id));

        // NIK/email sendiri tidak dianggap ganda; tahun sebagian kosong; tahun per ID pelatihan (format web).
        $this->putJson('/api/data-anggota/'.$id, $this->dataAnggota(['nama' => 'Ani B', 'kaderisasi' => ['2', '3'], 'tahun' => [null, null, '2022']]))->assertOk();
        $this->assertEquals([2 => '0', 3 => '2022'], $tahun($id));
        $this->putJson('/api/data-anggota/'.$id, $this->dataAnggota(['kaderisasi' => [2], 'tahun' => ['2' => '2019']]))->assertOk();
        $this->assertEquals([2 => '2019'], $tahun($id));

        // Opsi "belum" dari endpoint edit harus bisa dikirim balik; anggota import tanpa NIK tetap bisa disunting.
        $opsi = array_values($this->getJson('/api/data-anggota/'.$id)->assertOk()->json('data.keanggotaan_options'));
        $this->putJson('/api/data-anggota/'.$id, $this->dataAnggota(['keanggotaan' => end($opsi), 'nik' => null, 'kaderisasi' => [1]]))->assertOk();
        $this->assertDatabaseHas('data_anggotas', ['id' => $id, 'nik' => null, 'keanggotaan' => 'BELUM']);

        $this->putJson('/api/data-anggota/'.$id, ['nama' => 'X'])->assertStatus(422);
        $lain = $this->anggota('lain@x.id');
        $this->putJson('/api/data-anggota/'.$lain->id, $this->dataAnggota(['email' => 'ani@x.id', 'kaderisasi' => [1]]))->assertStatus(422);
        $this->putJson('/api/data-anggota/999999', $this->dataAnggota(['nik' => null, 'email' => null, 'no_hp' => null, 'kaderisasi' => [1]]))->assertNotFound();
    }

    public function test_iuran()
    {
        $id = Iuran::create(['nama' => 'Ani', 'kelompok' => '1', 'keterangan' => 'Januari', 'jumlah' => 5000])->id;
        // Klien lama hanya mengirim keterangan
        $this->putJson('/api/iuran/'.$id, ['nama' => 'Ani', 'keterangan' => 'Januari-Mei', 'jumlah' => '25.000'])->assertOk();
        $this->assertSame([1, 2, 3, 4, 5], Iuran::find($id)->bulan);
        $this->putJson('/api/iuran/'.$id, ['bulan' => []])->assertOk();
        $this->assertSame([], Iuran::find($id)->bulan);
        $this->postJson('/api/iuran', ['nama' => 'Budi', 'keterangan' => 'Januari', 'jumlah' => 5000])->assertOk()->assertJsonPath('data.nama', 'Budi');
        $a = $this->anggota('a@x.id');
        $this->postJson('/api/iuran', ['data_anggota_id' => $a->id, 'tahun' => 2027, 'bulan' => [1]])->assertOk();
        $this->postJson('/api/iuran', ['data_anggota_id' => $a->id, 'bulan' => [2]])->assertStatus(422);
        $this->deleteJson('/api/iuran/destroy/'.$id)->assertOk()->assertJsonPath('data.id', $id);
        $this->assertDatabaseMissing('iurans', ['id' => $id]);
        $this->deleteJson('/api/iuran/destroy/'.$id)->assertNotFound();
    }

    public function test_piutang_hapus_dan_status_kosong()
    {
        $id = PiutangKeuangan::create(['keterangan' => 'x', 'jumlah' => 5, 'status' => 'Belum Lunas'])->id;
        $this->putJson('/api/piutang/'.$id, ['keterangan' => 'y', 'jumlah' => 6, 'status' => ''])->assertOk();
        $this->assertDatabaseHas('piutang_keuangans', ['id' => $id, 'keterangan' => 'y', 'status' => 'Belum Lunas']);
        $this->deleteJson('/api/piutang/destroy/'.$id)->assertOk();
        $this->assertDatabaseMissing('piutang_keuangans', ['id' => $id]);
    }

    public function test_keuangan_transaksi_kembar_tidak_hilang()
    {
        $d = ['tanggal' => '2027-06-01', 'keterangan' => 'Kas', 'jumlah' => 100];
        PemasukanKeuangan::create($d);
        PemasukanKeuangan::create($d);
        PengeluaranKeuangan::create(['tanggal' => '2027-05-01'] + $d);
        $r = $this->getJson('/api/keuangan')->assertOk()->assertJsonCount(3, 'data');
        $this->assertSame(['Keluar', 'Masuk', 'Masuk'], $r->json('data.*.jenis'));
    }

    public function test_jadwal_kegiatan_periode_lain_ditolak()
    {
        $k = $this->kegiatanLama();
        $d = ['kegiatan_id' => $k->id, 'tanggal' => '2027-06-01', 'waktu' => '18:00', 'tempat' => 'Gereja'];
        $this->postJson('/api/jadwal-kegiatan', $d)->assertStatus(422)->assertJsonValidationErrors('kegiatan_id');
        $lama = KegiatanMingguan::create($d);
        $this->putJson('/api/jadwal-kegiatan/'.$lama->id, ['tempat' => 'Aula'] + $d)->assertOk(); // kegiatan tidak diganti
        $this->putJson('/api/jadwal-kegiatan/'.$lama->id, ['waktu' => '99:99'] + $d)->assertStatus(422);
    }

    public function test_inventaris_edit_tidak_mengulang_jenis_terpilih()
    {
        $a = DB::table('jenis_inventaris')->insertGetId(['nama' => 'A']);
        $b = DB::table('jenis_inventaris')->insertGetId(['nama' => 'B']);
        $i = DB::table('inventaris')->insertGetId(['nama' => 'x', 'jenis_id' => $a, 'kode' => '', 'jumlah' => 1, 'keterangan' => 'Baik', 'photo' => 'x.jpg']);
        $r = $this->getJson('/api/inventaris/'.$i)->assertOk();
        $this->assertSame([$b], array_column($r->json('data.jenisInventaris'), 'id'));
    }

    public function test_data_tidak_ada_404()
    {
        foreach (['renungan', 'jadwal-kegiatan', 'faq', 'foto-ksb', 'jabatan', 'bidang', 'pengurus', 'program-kerja', 'notulensi-rapat', 'profil',
            'dokument', 'data-anggota', 'kegiatan', 'jenis-inventaris', 'inventaris', 'pemasukan', 'pengeluaran', 'piutang', 'iuran',
            'pengurus/jabatan', 'pengurus/bidang', 'program-kerja/bidang-except'] as $u) {
            $this->assertSame(404, $this->getJson("/api/$u/999999")->status(), $u);
        }
    }

    public function test_login_dibatasi_dan_isian_aneh_tidak_500()
    {
        $this->app['auth']->setDefaultDriver('web'); // Passport::actingAs mengganti guard bawaan
        $u = User::factory()->admin($this->p2)->create();
        $this->postJson('/api/login', ['email' => $u->email, 'password' => ['x']])->assertStatus(400);
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/login', ['email' => $u->email, 'password' => 'salah'])->assertNotFound();
        }
        $this->postJson('/api/login', ['email' => strtoupper($u->email), 'password' => 'password'])->assertStatus(429)->assertJsonPath('success', false);
        $this->travel(61)->seconds();
        $this->postJson('/api/login', ['email' => $u->email, 'password' => 'salah'])->assertNotFound();
    }
}
