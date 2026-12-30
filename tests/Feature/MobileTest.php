<?php

namespace Tests\Feature;

use App\Models\DataAnggota;
use App\Models\Iuran;
use App\Models\Kegiatan;
use App\Models\Periode;
use App\Models\User;
use App\Support\Menu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Laravel\Passport\Passport;
use Tests\TestCase;

class MobileTest extends TestCase
{
    use RefreshDatabase;

    private Periode $p;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Carbon::setTestNow('2027-06-10 10:00:00');
        $this->p = Periode::firstOrCreate(['tahun_mulai' => 2027, 'tahun_selesai' => 2029]);
        $this->artisan('passport:keys');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function masuk(array $isi = []): User
    {
        return Passport::actingAs(User::factory()->admin($this->p)->create($isi), [], 'api');
    }

    private function bayar(array $isi)
    {
        return $this->post('/api/mobile/iuran', $isi + ['tahun' => 2027, 'bukti' => UploadedFile::fake()->image('b.jpg')], ['Accept' => 'application/json']);
    }

    private function kegiatan(Periode $p, string $nama): int
    {
        $b = DB::table('bidangs')->insertGetId(['nama_bidang' => 'B', 'foto_bidang' => 'b.jpg', 'periode_id' => $p->id]);
        $pk = DB::table('program_kerjas')->insertGetId(['name' => 'P', 'description' => 'd', 'bidang_id' => $b, 'periode_id' => $p->id, 'tahun' => $p->tahun_mulai]);

        return DB::table('kegiatans')->insertGetId(['name' => $nama, 'slug' => \Str::slug($nama), 'program_id' => $pk, 'bidang_id' => $b,
            'description' => 'x', 'photo' => 'x.jpg', 'checked' => 0, 'periode_id' => $p->id, 'tahun' => $p->tahun_mulai]);
    }

    public function test_login_token_sungguhan_lalu_logout()
    {
        Artisan::call('passport:client', ['--personal' => true, '--name' => 'mobile', '--no-interaction' => true]);
        $u = User::factory()->admin($this->p)->create(['akses' => ['faq'], 'akses_mobile' => ['iuran']]);
        $token = $this->postJson('/api/login', ['email' => $u->email, 'password' => 'password'])->assertOk()->json('data.token');
        $this->app['auth']->forgetGuards();
        $h = ['Authorization' => "Bearer $token"];
        $this->getJson('/api/mobile/saya', $h)->assertOk()->assertJsonPath('data.periode', '2027-2029')
            ->assertJsonPath('data.menu', [['kunci' => 'iuran', 'label' => 'Iuran Anggota']]);
        $this->postJson('/api/mobile/logout', [], $h)->assertOk();
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/mobile/saya', $h)->assertUnauthorized();
    }

    public function test_akses_mobile_terpisah_dari_web()
    {
        $cek = function (array $isi, array $boleh) {
            $this->masuk($isi);
            foreach (Menu::MOBILE as $m) {
                $this->assertSame(in_array($m, $boleh) ? 200 : 403, $this->getJson("/api/mobile/$m")->status(), $m);
            }
            $this->assertSame($boleh, $this->getJson('/api/mobile/saya')->assertOk()->json('data.menu.*.kunci'));
        };
        $cek(['akses' => ['faq'], 'akses_mobile' => ['iuran', 'kegiatan-mingguan']], ['iuran', 'kegiatan-mingguan']);
        $cek(['akses' => null, 'akses_mobile' => []], []);
        $cek(['akses' => ['faq', 'data-anggota'], 'akses_mobile' => null], ['data-anggota']); // belum diatur → ikut web
        $cek(['akses' => null, 'akses_mobile' => null], Menu::MOBILE);

        // Tambah data tanpa akses ditolak juga.
        $this->masuk(['akses_mobile' => ['iuran']]);
        $this->postJson('/api/mobile/data-anggota', [])->assertForbidden();
        $this->postJson('/api/mobile/kegiatan-mingguan', [])->assertForbidden();
    }

    public function test_admin_utama_hanya_melihat()
    {
        $u = User::factory()->create();
        $u->forceFill(['role' => 'ADMIN', 'periode_id' => null])->save();
        Passport::actingAs($u, [], 'api');
        $this->getJson('/api/mobile/saya')->assertJsonPath('data.hanya_lihat', true);
        $this->getJson('/api/mobile/iuran')->assertOk();
        $this->bayar(['anggota_id' => $this->anggota('a@x.id')->id, 'bulan' => [1]])->assertForbidden();
    }

    public function test_bayar_iuran_menambah_bulan_dan_bukti()
    {
        $this->masuk();
        $a = $this->anggota('a@x.id');
        $this->bayar(['anggota_id' => $a->id, 'bulan' => [1, 2]])->assertOk()
            ->assertJsonPath('data.bulan', [1, 2])->assertJsonPath('data.jumlah', 10000)->assertJsonCount(1, 'data.bukti');
        $this->bayar(['anggota_id' => $a->id, 'bulan' => ['3'], 'jumlah' => 7000])->assertOk()
            ->assertJsonPath('data.bulan', [1, 2, 3])->assertJsonPath('data.jumlah', 17000)->assertJsonCount(2, 'data.bukti');
        $this->bayar(['anggota_id' => $a->id, 'bulan' => [3, 4]])->assertStatus(422)->assertJsonValidationErrors('bulan');
        $this->bayar(['anggota_id' => $a->id, 'bulan' => [4], 'bukti' => null])->assertStatus(422)->assertJsonValidationErrors('bukti');
        $this->assertSame(1, Iuran::count());
        $this->assertCount(2, Storage::disk('public')->allFiles());

        $this->anggota('b@x.id');
        $this->getJson('/api/mobile/iuran?tahun=2027')->assertOk()->assertJsonPath('data.total', 2)->assertJsonPath('data.bulan_acuan', 6);
        $this->getJson('/api/mobile/iuran?status=tunggak&cari=A@X')->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.anggota_id', $a->id)->assertJsonPath('data.items.0.tunggakan', 3);
        $this->getJson('/api/mobile/iuran?per_halaman=1&page=2')->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.halaman', 2)->assertJsonPath('data.halaman_terakhir', 2);
    }

    public function test_data_anggota()
    {
        $this->masuk();
        $this->anggota('nonaktif@x.id', false);
        $pil = $this->getJson('/api/mobile/data-anggota/pilihan')->assertOk()->json('data');
        $id = DB::table('pelatihans')->insertGetId(['nama_pelatihan' => 'Pelatihan Uji']);
        // Isian contoh persis dari pilihan yang dikirim server, tanpa identitas opsional.
        $isi = ['nama' => 'Ani 100%', 'wilayah' => 'Kelompok 1', 'kaderisasi' => [$id], 'tahun' => [$id => 2020]];
        foreach (array_diff(array_keys(DataAnggota::OPSI), ['keterangan_anggota']) as $k) {
            $isi[$k] = end($pil[$k]);
        }
        $baru = $this->postJson('/api/mobile/data-anggota', $isi)->assertOk()->json('data.id');
        $this->getJson("/api/mobile/data-anggota/$baru")->assertOk()->assertJsonPath('data.keterangan_anggota', 'Aktif')
            ->assertJsonPath('data.kaderisasi', [['pelatihan_id' => $id, 'nama' => 'Pelatihan Uji', 'tahun' => 2020]]);
        $this->getJson('/api/mobile/data-anggota?cari='.urlencode('100%'))->assertJsonPath('data.total', 1)->assertJsonMissingPath('data.items.0.nik');
        $this->getJson('/api/mobile/data-anggota')->assertJsonPath('data.total', 1);
        $this->postJson('/api/mobile/data-anggota', [])->assertStatus(422)->assertJsonValidationErrors(['nama', 'kaderisasi']);
        $this->getJson('/api/mobile/data-anggota/999')->assertNotFound();
    }

    public function test_ulang_tahun()
    {
        $lahir = function (string $email, string $tgl, bool $aktif = true, string $hp = '-') {
            DB::table('data_anggotas')->where('id', $id = $this->anggota($email, $aktif)->id)->update(['tanggal_lahir' => $tgl, 'no_hp' => $hp]);

            return $id;
        };
        $ini = $lahir('ini@x.id', '2000-06-10', true, '081234567890');
        $nanti = $lahir('nanti@x.id', '1999-06-17');
        $lewat = $lahir('lewat@x.id', '2001-06-02');
        $kabisat = $lahir('kabisat@x.id', '2004-02-29');
        $lahir('nonaktif@x.id', '2000-06-10', false);
        $this->masuk(['akses_mobile' => ['data-anggota']]);
        $u = '/api/mobile/data-anggota/ulang-tahun';

        $this->getJson($u)->assertOk()->assertJsonPath('data.total', 2)->assertJsonPath('data.items.*.id', [$ini, $nanti])
            ->assertJsonPath('data.items.*.hari_lagi', [0, 7])->assertJsonPath('data.items.*.umur', [27, 28])
            ->assertJsonPath('data.items.*.whatsapp', ['6281234567890', null]);
        $this->getJson("$u?hari=0")->assertJsonPath('data.items.*.id', [$ini]);
        $this->getJson("$u?bulan=6")->assertJsonPath('data.items.*.id', [$lewat, $ini, $nanti])->assertJsonPath('data.items.0.hari_lagi', -8);
        $this->getJson("$u?bulan=2")->assertJsonPath('data.items.*.id', [$kabisat])->assertJsonPath('data.items.0.tanggal', '2027-02-28');
        $this->getJson("$u?bulan=13")->assertStatus(422);
        Carbon::setTestNow('2027-12-31 23:00:00'); // melewati tahun baru
        $baru = $lahir('baru@x.id', '2000-01-02');
        $this->getJson($u)->assertJsonPath('data.items.0.id', $baru)->assertJsonPath('data.items.0.umur', 28)->assertJsonPath('data.items.0.tanggal', '2028-01-02');

        $this->masuk(['akses_mobile' => ['iuran']]);
        $this->getJson($u)->assertForbidden();
    }

    public function test_kegiatan_mingguan()
    {
        $this->masuk();
        $k = $this->kegiatan($this->p, 'Ibadah');
        $lama = $this->kegiatan(Periode::firstOrCreate(['tahun_mulai' => 2024, 'tahun_selesai' => 2026]), 'Lama');
        $this->assertSame([['id' => $k, 'nama' => 'Ibadah']], $this->getJson('/api/mobile/kegiatan-mingguan/pilihan')->json('data'));
        $isi = ['kegiatan_id' => $k, 'tanggal' => '2027-06-12', 'waktu' => '18:30', 'tempat' => 'Rumah Kel. A & B'];
        $harap = ['kegiatan' => 'Ibadah', 'waktu' => '18:30', 'tempat' => 'Rumah Kel. A & B', 'maps' => null];
        $this->postJson('/api/mobile/kegiatan-mingguan', $isi)->assertOk()->assertJson(['data' => $harap]);
        $this->postJson('/api/mobile/kegiatan-mingguan', ['kegiatan_id' => $lama] + $isi)->assertStatus(422);
        DB::table('kegiatan_mingguans')->update(['tempat' => '<p>Aula &amp; Taman</p>']);
        $this->getJson('/api/mobile/kegiatan-mingguan?dari=2027-06-12&sampai=2027-06-12')->assertJsonPath('data.items.0.tempat', 'Aula & Taman');
        $this->getJson('/api/mobile/kegiatan-mingguan?dari=2027-06-13')->assertJsonPath('data.total', 0);
    }

    public function test_atur_akses_mobile_di_menu_akun()
    {
        $admin = User::factory()->admin($this->p)->create(['akses' => ['akun', 'iuran'], 'akses_mobile' => ['iuran']]);
        $target = User::factory()->admin($this->p)->create(['akses' => ['iuran'], 'akses_mobile' => ['data-anggota']]);
        $this->siapkanPeriode($this->p);
        $this->actingAs($admin);
        $this->get(route('akun.edit', $target))->assertOk()->assertSee('Akses di Aplikasi Mobile');
        $this->get(route('akun.create'))->assertOk()->assertSee('Akses di Aplikasi Mobile');
        $this->get(route('akun.index'))->assertOk()->assertSee('Mobile: Keanggotaan');

        // Boleh khusus mobile; menu yang tidak dimiliki pengubah tidak bisa ditambah maupun tercabut.
        $this->put(route('akun.update', $target), ['akses_mobile' => ['iuran', 'kegiatan-mingguan']])->assertSessionHasNoErrors();
        $this->assertSame([], $target->fresh()->akses);
        $this->assertEqualsCanonicalizing(['iuran', 'data-anggota'], $target->fresh()->akses_mobile);
        $this->actingAs($target->fresh())->get(route('dashboard'))->assertOk();

        $kosong = User::factory()->admin($this->p)->create(['akses' => ['iuran'], 'akses_mobile' => ['iuran']]);
        $this->actingAs($admin)->put(route('akun.update', $kosong), [])->assertSessionHasErrors('akses');
    }
}
