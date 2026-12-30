<?php

namespace Tests\Feature;

use App\Models\DataAnggota;
use App\Models\Iuran;
use App\Models\Kaderisasi;
use App\Models\Kelompok;
use App\Models\Pelatihan;
use App\Models\Periode;
use App\Models\User;
use App\Support\ImportAnggota;
use App\Support\Spreadsheet;
use App\Support\UlangTahun;
use Database\Seeders\PelatihanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use ZipArchive;

class AnggotaTest extends TestCase
{
    use RefreshDatabase;

    private $periode;
    private $akun;
    private array $sementara = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Carbon::setTestNow('2027-06-01');
        $this->periode = Periode::firstOrCreate(['tahun_mulai' => 2027, 'tahun_selesai' => 2029]);
        $this->akun = User::factory()->admin($this->periode)->create();
        if (! Pelatihan::exists()) {
            $this->seed(PelatihanSeeder::class);
        }
        // Prasyarat menu (PersiapanPeriode): kelompok, bidang, jabatan.
        foreach (['kelompoks' => ['nama' => 'Kelompok 1'], 'bidangs' => ['nama_bidang' => 'B', 'foto_bidang' => 'b.jpg'], 'jabatan_bidangs' => ['nama_jabatan' => 'J']] as $tabel => $isi) {
            DB::table($tabel)->insert($isi + ['periode_id' => $this->periode->id]);
        }
    }

    protected function tearDown(): void
    {
        array_map('unlink', $this->sementara);
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function idPelatihan(string $nama): int
    {
        return Pelatihan::where('nama_pelatihan', $nama)->value('id');
    }

    /** Satu baris spreadsheet (header => nilai) → data hasil normalisasi. */
    private function normal(array $isi): array
    {
        $isi += ['NAMA LENGKAP' => 'Budi Santoso'];

        return ImportAnggota::olah([1 => array_keys($isi), 2 => array_values($isi)])['baris'][0][1];
    }

    private function xlsx(string $sheet): string
    {
        $path = $this->sementara[] = tempnam(sys_get_temp_dir(), 'xls');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);
        $zip->addFromString('xl/workbook.xml', '<workbook xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="A" r:id="r1"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<Relationships><Relationship Id="r1" Target="worksheets/sheet1.xml"/></Relationships>');
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheet);
        $zip->close();

        return $path;
    }

    private function csv(string $isi): string
    {
        $path = $this->sementara[] = tempnam(sys_get_temp_dir(), 'csv');
        file_put_contents($path, $isi);

        return $path;
    }

    private function isianForm(array $ubah = []): array
    {
        return $ubah + [
            'nik' => '7371010101000001', 'nama' => 'Ani', 'email' => 'ani@x.id', 'no_hp' => '081234567890', 'tempat_lahir' => 'Makassar',
            'tanggal_lahir' => '2000-01-31', 'alamat' => 'Jl. A', 'jenis_kelamin' => 'Perempuan', 'golongan_darah' => 'O', 'rhesus' => '+',
            'bersedia' => 'Ya', 'status' => 'Belum Menikah', 'keanggotaan' => 'SIDI', 'pendidikan' => 'S1 (Sarjana)', 'pekerjaan' => 'PNS',
            'domisili' => 'Di Dalam Wilayah Pelayanan', 'nama_ayah' => 'A', 'nama_ibu' => 'I', 'keterangan_tinggal' => 'Asrama',
            'wilayah' => 'Kelompok 1', 'keterangan_anggota' => 'Aktif', 'kaderisasi' => [$this->idPelatihan('LKPL')], 'tahun' => [],
        ];
    }

    public function test_gabung_memindahkan_iuran_dan_kepengurusan(): void
    {
        $a = $this->anggota('a@x.id');
        $b = $this->anggota('b@x.id');
        $iuran = fn ($id, $tahun) => Iuran::create(['data_anggota_id' => $id, 'tahun' => $tahun, 'bulan' => [1], 'nama' => 'X', 'kelompok' => '-', 'jumlah' => 5000])->id;
        $punyaA = $iuran($a->id, 2027);
        $bentrok = $iuran($b->id, 2027);
        $pindah = $iuran($b->id, 2026);
        // Kepengurusan di periode LAIN pun harus ikut pindah.
        $lama = Periode::firstOrCreate(['tahun_mulai' => 2024, 'tahun_selesai' => 2026]);
        $pengurus = DB::table('anggota_bidangs')->insertGetId(['data_anggota_id' => $b->id, 'nama_anggota' => 'X', 'periode_id' => $lama->id]);

        $this->actingAs($this->akun)->post(route('data-anggota.gabung'), ['pertahankan' => $a->id, 'ids' => [$a->id, $b->id]])->assertSessionHas('success');

        $this->assertModelMissing($b);
        $this->assertDatabaseHas('iurans', ['id' => $pindah, 'data_anggota_id' => $a->id]);
        $this->assertDatabaseHas('iurans', ['id' => $punyaA, 'data_anggota_id' => $a->id]);
        // Tahun yang sama sudah ada → tidak boleh dobel; tetap tampil sebagai iuran tanpa tautan.
        $this->assertDatabaseHas('iurans', ['id' => $bentrok, 'data_anggota_id' => null]);
        $this->assertDatabaseHas('anggota_bidangs', ['id' => $pengurus, 'data_anggota_id' => $a->id]);
    }

    public function test_ubah_anggota_import_tidak_mengarang_data_yang_kosong(): void
    {
        $a = DataAnggota::create(['nama' => 'Budi', 'status_active' => true]);
        $html = $this->actingAs($this->akun)->get(route('data-anggota.edit', $a->id))->assertOk()->getContent();
        foreach (['jenis_kelamin', 'golongan_darah', 'rhesus', 'bersedia', 'status', 'keanggotaan', 'pendidikan', 'wilayah'] as $k) {
            $this->assertMatchesRegularExpression('/<select name="'.$k.'"[^>]*>\s*<option value="" selected>/', $html, $k);
        }

        $kosong = array_fill_keys(array_keys($this->isianForm()), '');
        $this->put(route('data-anggota.update', $a->id), ['nama' => 'Budi S', 'kaderisasi' => [$this->idPelatihan('Belum Pernah Ikut')], 'tahun' => []] + $kosong)
            ->assertSessionHasNoErrors()->assertRedirect(route('data-anggota.index'));
        $this->assertDatabaseHas('data_anggotas', ['id' => $a->id, 'nama' => 'Budi S', 'golongan_darah' => null, 'status' => null, 'wilayah' => null]);
    }

    public function test_tambah_gagal_validasi_tidak_mencentang_ulang_belum_pernah_ikut(): void
    {
        $lkpd = $this->idPelatihan('LKPD');
        $this->actingAs($this->akun)->from(route('data-anggota.create'))
            ->post(route('data-anggota.store'), $this->isianForm(['nik' => '123', 'kaderisasi' => [$lkpd]]))->assertSessionHasErrors('nik');
        $html = $this->get(route('data-anggota.create'))->getContent();
        preg_match_all('/name="kaderisasi\[\]"[^>]*value="(\d+)"[^>]*\schecked/', $html, $m);
        $this->assertSame([(string) $lkpd], $m[1]);
    }

    public function test_cetak_hanya_anggota_disetujui_dan_tahun_kosong_tidak_jadi_nol(): void
    {
        $a = $this->anggota('aktif@x.id');
        $this->anggota('menunggu@x.id', false);
        Pelatihan::simpanKaderisasi($a->id, [$this->idPelatihan('LKPL')], [$this->idPelatihan('LKPL') => 2021]);

        $this->actingAs($this->akun)->get(route('data-anggota.print'))->assertOk()
            ->assertSee('aktif@x.id')->assertDontSee('menunggu@x.id')->assertSee('Tahun 2021')->assertDontSee('Tahun 0');
    }

    public function test_pendaftar_publik_tidak_bisa_memalsukan_status_atau_kelompok(): void
    {
        $this->get(route('form-anggota'))->assertOk()->assertSee('Kelompok 1');
        $this->postJson(route('form-anggota-store'), $this->isianForm(['wilayah' => 'Kelompok Siluman']))->assertJsonValidationErrors('wilayah');
        $this->postJson(route('form-anggota-store'), $this->isianForm(['status_active' => 1, 'id' => 999]))->assertRedirect(route('home'));
        $a = DataAnggota::sole();
        $this->assertNotSame(999, $a->id);
        $this->assertFalse((bool) $a->status_active);
        $this->assertSame(2, Kaderisasi::where('anggota_id', $a->id)->count()); // LKPL + prasyarat LKPD
    }

    public function test_hapus_anggota_mempertahankan_catatan_iuran(): void
    {
        $a = $this->anggota('a@x.id');
        $i = Iuran::create(['data_anggota_id' => $a->id, 'tahun' => 2027, 'bulan' => [1], 'nama' => 'X', 'kelompok' => '-', 'jumlah' => 5000]);
        $this->actingAs($this->akun)->delete(route('data-anggota.destroy', $a->id))->assertRedirect();
        $this->assertDatabaseHas('iurans', ['id' => $i->id, 'data_anggota_id' => null, 'nama' => 'X']);
    }

    public function test_import_tanggal_lahir(): void
    {
        $tgl = fn ($v) => $this->normal(['TANGGAL LAHIR' => $v])['tanggal_lahir'] ?? null;
        $this->assertSame('2000-01-01', $tgl('36526'));
        $this->assertSame('2000-01-01', $tgl('36526.9'));
        $this->assertSame('2000-01-31', $tgl('31/01/2000'));
        $this->assertSame('2000-01-31', $tgl('2000-01-31'));
        foreach (['2000', '20000131', '31/02/2000', '2090-01-01', 'abc'] as $salah) {
            $this->assertNull($tgl($salah), $salah);
        }
        $this->assertArrayNotHasKey('tanggal_lahir', $this->normal(['TGL' => '1', 'BLN' => '2', 'THN' => '85'])); // bukan tahun 0085
    }

    public function test_import_isian_tidak_dibalik_artinya(): void
    {
        $this->assertSame('Laki-laki', $this->normal(['JENIS KELAMIN' => 'Pria'])['jenis_kelamin']);
        $this->assertSame('Perempuan', $this->normal(['JENIS KELAMIN' => 'Wanita'])['jenis_kelamin']);
        $this->assertSame('Tidak Tahu', $this->normal(['RHESUS' => 'Tidak Tahu'])['rhesus']);
        $this->assertSame('-', $this->normal(['RHESUS' => 'Negatif'])['rhesus']);
        $this->assertSame('+', $this->normal(['GOLONGAN DARAH' => 'AB+'])['rhesus']);
        $this->assertSame('Belum Menikah', $this->normal(['STATUS PERNIKAHAN' => 'Lajang'])['status']);
        $this->assertSame('Menikah', $this->normal(['STATUS PERNIKAHAN' => 'Sudah menikah'])['status']);
        $this->assertSame('Tidak', $this->normal(['BERSEDIA DONOR' => 'Tidak bersedia'])['bersedia']);
        $this->assertSame([], ImportAnggota::olah([1 => ['NAMA', 'LKPD'], 2 => ['Budi', 'Belum']])['baris'][0][2]);
    }

    public function test_import_teks_terlalu_panjang_dan_nik_notasi_ilmiah(): void
    {
        $d = $this->normal(['NIK' => '7,37101E+15', 'NO HP' => '8.12346E+11', 'TEMPAT LAHIR' => str_repeat('é', 300)]);
        $this->assertArrayNotHasKey('nik', $d);
        $this->assertArrayNotHasKey('no_hp', $d);
        $this->assertSame(255, mb_strlen($d['tempat_lahir']));
    }

    public function test_import_nama_sama_nik_beda_tetap_orang_berbeda(): void
    {
        $a = DataAnggota::create(['nama' => 'Budi', 'nik' => '7371010101000001', 'status_active' => true]);
        $this->assertSame([null], ImportAnggota::cocokkan([[2, ['nama' => 'Budi', 'nik' => '7371010101000002'], []]]));
        $this->assertSame([$a->id], ImportAnggota::cocokkan([[2, ['nama' => 'Budi'], []]]));
    }

    public function test_import_pelatihan_menghapus_belum_pernah_ikut(): void
    {
        $a = DataAnggota::create(['nama' => 'Budi', 'status_active' => true]);
        Pelatihan::simpanKaderisasi($a->id, [$this->idPelatihan('Belum Pernah Ikut')], []);
        ImportAnggota::simpan([[2, ['nama' => 'Budi'], [['LKPD', 2020]]]]);
        $this->assertSame([$this->idPelatihan('LKPD')], Kaderisasi::where('anggota_id', $a->id)->pluck('pelatihan_id')->all());
    }

    public function test_csv_ansi_dan_header_dua_baris(): void
    {
        $r = Spreadsheet::baca($this->csv("NAMA;KOTA\nRen\xE9;Makassar\n"), 'csv');
        $this->assertSame('René', $r[2][0]);

        $r = Spreadsheet::baca($this->csv("NAMA;TANGGAL LAHIR;;\n;TGL;BLN;THN\nBudi;31;1;2000\n"), 'csv');
        $this->assertSame('2000-01-31', ImportAnggota::olah($r)['baris'][0][1]['tanggal_lahir']);

        // Baris pertama tanpa nama bukan sub-judul: judul kolom tidak boleh tertimpa.
        $r = Spreadsheet::baca($this->csv("NAMA;NIK\n;123\nBudi;7371010101000001\n"), 'csv');
        $this->assertSame('7371010101000001', ImportAnggota::olah($r)['baris'][0][1]['nik']);
    }

    public function test_xlsx_angka_ilmiah_dan_isi_berbahaya(): void
    {
        $r = Spreadsheet::baca($this->xlsx('<worksheet><sheetData><row r="1"><c r="A1"><v>8.1234567890E10</v></c></row></sheetData></worksheet>'), 'xlsx');
        $this->assertSame('81234567890', $r[1][0]);

        foreach (['<!DOCTYPE w [<!ENTITY a "boom">]><worksheet><sheetData><row r="1"><c r="A1"><v>&a;</v></c></row></sheetData></worksheet>',
            str_repeat(' ', Spreadsheet::MAKS_XML + 1)] as $isi) {
            try {
                Spreadsheet::baca($this->xlsx($isi), 'xlsx');
                $this->fail('Seharusnya ditolak.');
            } catch (\RuntimeException $e) {
                $this->assertStringContainsString('File', $e->getMessage());
            }
        }
    }

    public function test_import_lewat_unggah_sampai_selesai_dan_file_rusak(): void
    {
        $this->actingAs($this->akun);
        $this->postJson(route('data-anggota.import.baca'), ['file' => UploadedFile::fake()->createWithContent('x.xlsx', "PK\x03\x04rusak")])->assertStatus(422);

        $isi = "NAMA LENGKAP,KELOMPOK\n".implode("\n", array_map(fn ($i) => 'Orang '.str_repeat(chr(97 + $i % 26), 3 + intdiv($i, 26)).',1', range(0, 59)));
        $r = $this->postJson(route('data-anggota.import.baca'), ['file' => UploadedFile::fake()->createWithContent('x.csv', $isi)])
            ->assertOk()->assertJson(['total' => 60, 'ringkas' => ['baru' => 60], 'kelompokBaru' => []])->json();
        $this->postJson(route('data-anggota.import.simpan'), ['token' => $r['token'], 'mulai' => 0])->assertJson(['diproses' => 50, 'selesai' => false]);
        $this->postJson(route('data-anggota.import.simpan'), ['token' => $r['token'], 'mulai' => 50])->assertJson(['diproses' => 10, 'selesai' => true]);
        $this->assertSame(60, DataAnggota::where('wilayah', 'Kelompok 1')->count());
        $this->postJson(route('data-anggota.import.simpan'), ['token' => $r['token'], 'mulai' => 0])->assertStatus(410);
    }

    public function test_umur_lahir_29_februari_di_tahun_biasa(): void
    {
        $a = (object) ['nama' => 'Budi', 'tanggal_lahir' => '2000-02-29', 'wilayah' => null, 'no_hp' => null];
        $this->assertStringContainsString('(27 th)', UlangTahun::pesan([$a], Carbon::parse('2027-02-28'), 0));
        $this->assertStringContainsString('(28 th)', UlangTahun::pesan([$a], Carbon::parse('2028-02-29'), 0));
    }

    public function test_pindah_domisili_beberapa_anggota()
    {
        $buat = fn ($email, $aktif = true) => DataAnggota::forceCreate(['nama' => $email, 'email' => $email, 'domisili' => 'Di Dalam Wilayah Pelayanan', 'status_active' => $aktif]);
        [$a, $b, $c, $pendaftar] = [$buat('a@x.id'), $buat('b@x.id'), $buat('c@x.id'), $buat('d@x.id', false)];
        $luar = 'Di Luar Wilayah Pelayanan';
        $rute = route('data-anggota.domisili');

        $this->actingAs($this->akun)->get(route('data-anggota.index'))->assertOk()->assertSee('Keterangan Domisili')->assertSee('data-pilih-semua', false);
        $this->post($rute, ['ids' => "{$a->id},{$b->id},{$pendaftar->id}", 'domisili' => $luar])->assertSessionHas('success');
        $this->assertSame([$luar, $luar], [$a->fresh()->domisili, $b->fresh()->domisili]);
        $this->assertSame([$c->domisili, $c->domisili], [$c->fresh()->domisili, $pendaftar->fresh()->domisili]);
        $this->assertDatabaseHas('activity_logs', ['aksi' => 'ubah', 'model' => DataAnggota::class, 'model_id' => $a->id]);

        $this->post($rute, ['ids' => '', 'domisili' => $luar])->assertSessionHasErrors('ids');
        $this->post($rute, ['ids' => "{$c->id}", 'domisili' => 'Karangan'])->assertSessionHasErrors('domisili');
        $utama = User::factory()->admin()->create();
        $this->actingAs($utama)->post($rute, ['ids' => "{$c->id}", 'domisili' => $luar])->assertSessionHas('error');
        $this->assertSame($c->domisili, $c->fresh()->domisili);
        $this->get(route('data-anggota.index'))->assertOk()->assertDontSee('data-pilih-semua', false);
    }
}
