<?php

namespace Tests\Feature;

use App\Models\Bidang;
use App\Models\Dokument;
use App\Models\Inventaris;
use App\Models\Iuran;
use App\Models\JabatanBidang;
use App\Models\JenisInventaris;
use App\Models\Kelompok;
use App\Models\NotulensiRapat;
use App\Models\PemasukanKeuangan;
use App\Models\PengeluaranKeuangan;
use App\Models\Periode;
use App\Models\PiutangKeuangan;
use App\Models\PundiKasih;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KeuanganTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('public');
        Carbon::setTestNow('2027-06-15');
        $p = Periode::firstOrCreate(['tahun_mulai' => 2027, 'tahun_selesai' => 2029]);
        // Persiapan periode (Kelompok → Bidang → Jabatan) harus lengkap supaya menu keuangan terbuka.
        Kelompok::forceCreate(['nama' => 'Kelompok 1', 'periode_id' => $p->id]);
        Bidang::forceCreate(['nama_bidang' => 'B', 'foto_bidang' => 'b.jpg', 'periode_id' => $p->id]);
        JabatanBidang::forceCreate(['nama_jabatan' => 'J', 'periode_id' => $p->id]);
        $this->actingAs(User::factory()->admin($p)->create());
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function masuk(array $o = []): array
    {
        return $o + ['keterangan' => 'Persembahan Minggu', 'jumlah' => 10000, 'tanggal' => '2027-06-01'];
    }

    private function path(string $url): string
    {
        return \App\Casts\PublicUrl::toPath($url);
    }

    public function test_transaksi_kembar_tetap_dihitung_di_saldo()
    {
        PemasukanKeuangan::create($this->masuk());
        PemasukanKeuangan::create($this->masuk());
        PengeluaranKeuangan::create($this->masuk(['jumlah' => 5000]));

        $this->get(route('keuangan'))->assertOk()->assertSee('Rp 15.000')->assertViewHas('keuangan', fn ($k) => $k->count() === 3);
    }

    public function test_rata_rata_tidak_bulat_tidak_membengkak()
    {
        foreach ([10000, 10000, 10001] as $j) {
            PemasukanKeuangan::create($this->masuk(['jumlah' => $j]));
        }
        $this->get(route('pemasukan.index'))->assertOk()->assertSeeInOrder(['Rata-rata', 'Rp 10.000', 'per transaksi']);
    }

    public function test_nominal_tidak_wajar_ditolak()
    {
        foreach (['60.000', '-5000', '0', '3000000000'] as $j) {
            $this->post(route('pemasukan.store'), $this->masuk(['jumlah' => $j]))->assertSessionHasErrors('jumlah');
        }
        $this->post(route('iuran.store'), ['nama' => 'A', 'tahun' => 2027, 'bulan' => [1], 'jumlah' => '-5000'])->assertSessionHasErrors('jumlah');
        $this->post(route('iuran.store'), ['nama' => 'A', 'tahun' => 2027, 'bulan' => [1], 'jumlah' => 'Rp 60.000', 'bukti' => UploadedFile::fake()->image('b.jpg')])->assertSessionHasNoErrors();
        $this->assertSame('60000', Iuran::sole()->jumlah);
    }

    public function test_bukti_dengan_keterangan_sama_tidak_saling_menimpa()
    {
        foreach (['pemasukan' => PemasukanKeuangan::class, 'pengeluaran' => PengeluaranKeuangan::class, 'piutang' => PiutangKeuangan::class] as $rute => $model) {
            foreach ([1, 2] as $i) {
                $this->post(route("$rute.store"), $this->masuk(['photo' => UploadedFile::fake()->image("$i.jpg")]))->assertSessionHasNoErrors();
            }
            [$a, $b] = $model::all()->all();
            $this->assertNotSame($a->photo, $b->photo);

            // Ganti bukti A: berkas lama A hilang, bukti B tetap ada.
            $this->put(route("$rute.update", $a->id), $this->masuk(['photo' => UploadedFile::fake()->image('3.jpg')]))->assertSessionHasNoErrors();
            Storage::disk('public')->assertMissing($this->path($a->photo));
            Storage::disk('public')->assertExists([$this->path($b->photo), $this->path($a->fresh()->photo)]);

            // Ubah tanpa foto: bukti tidak hilang.
            $this->put(route("$rute.update", $b->id), $this->masuk());
            Storage::disk('public')->assertExists($this->path($b->fresh()->photo));
            $this->get(route("$rute.index"))->assertOk();
            $this->get(route("$rute.edit", $b->id))->assertOk();
            $this->get(route("$rute.create"))->assertOk();
        }
    }

    public function test_dokumen_ekstensi_dari_isi_dan_judul_aman_untuk_url()
    {
        $isi = tempnam(sys_get_temp_dir(), 'dok');
        file_put_contents($isi, "catatan biasa\n<script>alert(1)</script>");
        $this->post(route('document.store'), ['judul' => 'AD/ART #1 50%?', 'file' => new UploadedFile($isi, 'x.html', 'text/plain', null, true)]);
        @unlink($isi);

        foreach (Dokument::all() as $d) { // boleh ditolak; kalau diterima tidak boleh tersimpan sebagai .html
            $this->assertStringEndsWith('.txt', $d->file);
        }

        $this->post(route('document.store'), ['judul' => 'AD/ART #1 50%?', 'file' => UploadedFile::fake()->create('a.pdf', 5, 'application/pdf')])->assertSessionHasNoErrors();
        $d = Dokument::latest('id')->first();
        $this->assertMatchesRegularExpression('~/storage/file/dokumen-[a-z0-9-]+\.pdf$~', $d->file);
        Storage::disk('public')->assertExists($this->path($d->file));
        $this->get('/dokument')->assertOk()->assertSee($d->file);
    }

    public function test_berkas_lama_yang_dipakai_bersama_tidak_ikut_terhapus()
    {
        Storage::disk('public')->put('file/dokumen-lama.pdf', 'x');
        $a = Dokument::create(['judul' => 'Lama', 'file' => 'file/dokumen-lama.pdf']);
        $b = Dokument::create(['judul' => 'Lama', 'file' => 'file/dokumen-lama.pdf']);

        $this->delete(route('document.destroy', $a->id));
        Storage::disk('public')->assertExists('file/dokumen-lama.pdf');
        $this->delete(route('document.destroy', $b->id));
        Storage::disk('public')->assertMissing('file/dokumen-lama.pdf');
    }

    public function test_iuran_bisa_dikosongkan_dan_keterangan_api_tetap_terbaca()
    {
        $this->post(route('iuran.store'), ['data_anggota_id' => '', 'nama' => 'Andi', 'tahun' => 2027, 'bulan' => [1, 2, 3], 'bukti' => UploadedFile::fake()->image('b.jpg')]);
        $i = Iuran::sole();
        $this->assertSame(['Januari-Maret', '15000'], [$i->keterangan, $i->jumlah]);

        $this->put(route('iuran.update', $i->id), ['data_anggota_id' => '', 'nama' => 'Andi', 'tahun' => 2027]);
        $i = $i->fresh();
        $this->assertSame([[], 'Belum bayar', '0'], [$i->bulan, $i->keterangan, $i->jumlah]);

        $i->update(['keterangan' => 'Januari-Mei', 'jumlah' => '25000']); // cara API lama
        $this->assertSame([1, 2, 3, 4, 5], $i->fresh()->bulan);
        $i->fresh()->update(['keterangan' => 'Januari-Juni']);
        $this->assertSame([1, 2, 3, 4, 5, 6], $i->fresh()->bulan);
        $this->assertSame([1, 2], Iuran::create(['nama' => 'B', 'kelompok' => '-', 'keterangan' => 'Januari-Februari', 'jumlah' => '0'])->bulan);
    }

    public function test_iuran_wajib_bukti_tiap_ada_tambahan_pembayaran()
    {
        $foto = fn () => UploadedFile::fake()->image('b.jpg');
        $isi = fn (array $bulan, array $o = []) => $o + ['nama' => 'Andi', 'tahun' => 2027, 'bulan' => $bulan];
        $this->post(route('iuran.store'), $isi([1]))->assertSessionHasErrors('bukti');
        $this->post(route('iuran.store'), $isi([1], ['bukti' => UploadedFile::fake()->create('a.pdf', 1, 'application/pdf')]))->assertSessionHasErrors('bukti');
        $this->assertSame(0, Iuran::count());

        $this->post(route('iuran.store'), $isi([1], ['bukti' => $foto()]))->assertSessionHasNoErrors();
        $i = Iuran::sole();
        [$pertama] = $i->bukti;
        Storage::disk('public')->assertExists($pertama);

        // Tanpa tambahan bulan/nominal: tidak perlu foto. Bertambah: wajib, dan bukti lama tetap ada.
        $this->put(route('iuran.update', $i->id), $isi([1], ['catatan' => 'x']))->assertSessionHasNoErrors();
        $this->put(route('iuran.update', $i->id), $isi([1, 2]))->assertSessionHasErrors('bukti');
        $this->put(route('iuran.update', $i->id), $isi([1], ['jumlah' => '50.000']))->assertSessionHasErrors('bukti');
        $this->put(route('iuran.update', $i->id), $isi([1, 2], ['bukti' => $foto()]))->assertSessionHasNoErrors();
        $this->assertCount(2, $dua = $i->fresh()->bukti);
        Storage::disk('public')->assertExists($dua);
        $this->get(route('iuran.edit', $i->id))->assertOk()->assertSee($pertama);
        $this->get(route('iuran.index', ['tahun' => 2027]))->assertOk()->assertSee('2 bukti');

        // Hapus foto salah unggah; path milik data lain diabaikan; tidak boleh sampai habis.
        Storage::disk('public')->put('rahasia.txt', 'x');
        $this->put(route('iuran.update', $i->id), $isi([1, 2], ['hapus_bukti' => [$pertama, 'rahasia.txt']]))->assertSessionHasNoErrors();
        Storage::disk('public')->assertMissing($pertama);
        Storage::disk('public')->assertExists(['rahasia.txt', $dua[1]]);
        $this->put(route('iuran.update', $i->id), $isi([1, 2], ['hapus_bukti' => [$dua[1]]]))->assertSessionHasErrors('bukti');

        $this->delete(route('iuran.destroy', $i->id));
        Storage::disk('public')->assertMissing($dua[1]);
    }

    public function test_iuran_ganda_ditolak_dan_semua_yang_terhitung_ikut_tampil()
    {
        $aktif = $this->anggota('aktif@x.id');
        $non = $this->anggota('non@x.id', false);
        $isi = ['tahun' => 2027, 'bulan' => [1]];
        $this->post(route('iuran.store'), $isi + ['data_anggota_id' => $aktif->id, 'bukti' => UploadedFile::fake()->image('b.jpg')])->assertSessionHasNoErrors();
        $this->post(route('iuran.store'), $isi + ['data_anggota_id' => $aktif->id])->assertSessionHasErrors('data_anggota_id');

        $ganda = Iuran::create($isi + ['data_anggota_id' => $aktif->id, 'nama' => $aktif->nama, 'kelompok' => '-']); // data lama hasil migrasi
        $milikNon = Iuran::create($isi + ['data_anggota_id' => $non->id, 'nama' => $non->nama, 'kelompok' => '-']);

        $this->get(route('iuran.index', ['tahun' => 2027]))->assertOk()
            ->assertViewHas('baris', fn ($b) => $b->pluck('iuran.id')->filter()->sort()->values()->all() === Iuran::pluck('id')->sort()->values()->all());
        $this->get(route('iuran.edit', $milikNon->id))->assertOk()->assertSee('value="'.$non->id.'"', false);
        $this->get(route('iuran.edit', $ganda->id))->assertOk();
        $this->post(route('iuran.store'), ['nama' => 'C', 'catatan' => str_repeat('a', 256)] + $isi)->assertSessionHasErrors('catatan');
    }

    public function test_jenis_inventaris_yang_dipakai_tidak_bisa_dihapus()
    {
        $j = JenisInventaris::create(['nama' => 'Elektronik']);
        $isi = ['nama' => 'Mic', 'jenis_id' => $j->id, 'kode' => 'M1', 'jumlah' => 1, 'keterangan' => 'Baik'];
        $this->post(route('inventaris.store'), ['kode' => ''] + $isi + ['photo' => UploadedFile::fake()->image('m.jpg')])->assertSessionHasErrors('kode');
        $this->post(route('inventaris.store'), $isi + ['photo' => UploadedFile::fake()->image('m.jpg')])->assertSessionHasNoErrors();

        $this->delete(route('jenis-inventaris.destroy', $j->id))->assertSessionHasErrors('jenis');
        $this->assertSame(1, Inventaris::count());
        foreach (['inventaris.index', 'inventaris.print', 'inventaris.create', 'jenis-inventaris.index'] as $r) {
            $this->get(route($r))->assertOk();
        }

        $this->delete(route('inventaris.destroy', Inventaris::sole()->id));
        $this->delete(route('jenis-inventaris.destroy', $j->id))->assertSessionHasNoErrors();
        $this->assertSame(0, JenisInventaris::count());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_notulensi_isi_wajib_dan_tidak_rusak_saat_diedit()
    {
        $isi = ['judul' => 'Rapat', 'tanggal' => '2027-06-01', 'file' => UploadedFile::fake()->create('a.pdf', 5, 'application/pdf')];
        $this->post(route('notulensi-rapat.store'), $isi + ['isi' => ''])->assertSessionHasErrors('isi');
        $this->post(route('notulensi-rapat.store'), $isi + ['isi' => '<p>a &amp; b</p></textarea><script>x</script>'])->assertSessionHasNoErrors();

        $n = NotulensiRapat::sole();
        $this->get(route('notulensi-rapat.edit', $n->id))->assertOk()->assertSee($n->isi)->assertDontSee('</textarea><script>x', false);
        $this->get(route('notulensi-rapat.index'))->assertOk()->assertSee('a &amp; b', false);
    }

    public function test_pundi_kasih_bisa_diubah()
    {
        $bank = DB::table('nama_banks')->insertGetId(['name' => 'BRI']);
        $p = PundiKasih::create(['bank_id' => $bank, 'no_rek' => '-']);
        $this->get(route('pundi-kasih.edit', $p->id))->assertOk();
        $this->put(route('pundi-kasih.update', $p->id), ['no_rek' => '1234-56', 'atas_nama' => 'PPGT']);
        $this->get(route('pundi-kasih.index'))->assertOk()->assertSee('1234-56');
    }

    public function test_halaman_publik_tahan_parameter_aneh_dan_tidak_membocorkan_data()
    {
        $a = $this->anggota('rahasia@x.id');
        $a->update(['no_hp' => '081234567890', 'wilayah' => 'Kelompok 1']);
        Iuran::create(['data_anggota_id' => $a->id, 'tahun' => 2027, 'bulan' => [1], 'nama' => $a->nama, 'kelompok' => '-', 'jumlah' => '77777', 'catatan' => 'catatan-internal']);
        auth()->logout();

        $this->get('/iuran?kelompok[]=x&cari[]=y&tahun[]=z')->assertOk();
        $this->get('/dokument/search?search[]=x')->assertOk();
        $this->get('/dokument/search')->assertOk();
        $this->get('/iuran?kelompok=Kelompok+1&cari=Anggota')->assertOk()->assertSee($a->nama)
            ->assertDontSee('081234567890')->assertDontSee('catatan-internal')->assertDontSee('77.777');
        $this->get('/iuran?cari=%25')->assertOk()->assertSee('tidak ditemukan');
    }
}
