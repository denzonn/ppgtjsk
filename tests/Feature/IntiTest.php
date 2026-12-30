<?php

namespace Tests\Feature;

use App\Http\Middleware\AksesMenu;
use App\Models\AnggotaBidang;
use App\Models\Bidang;
use App\Models\JabatanBidang;
use App\Models\Periode;
use App\Models\User;
use App\Support\Menu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class IntiTest extends TestCase
{
    use RefreshDatabase;

    private Periode $p;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Carbon::setTestNow('2026-06-01');
        $this->p = Periode::firstOrCreate(['tahun_mulai' => 2024, 'tahun_selesai' => 2026]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function akun(?array $akses = null): User
    {
        return User::factory()->admin($this->p)->create(['akses' => $akses]);
    }

    public function test_admin_utama_tidak_bisa_acc_anggota()
    {
        $a = $this->anggota('daftar@x.com', false);
        $this->actingAs(User::factory()->admin()->create())->patch(route('data-anggota.accData', $a->id))->assertSessionHas('error');
        $this->assertEquals(0, $a->fresh()->status_active);
        // Lewat GET (tautan dari luar) tidak boleh mengubah apa pun, juga untuk admin periode.
        $this->siapkanPeriode($this->p);
        $this->actingAs($this->akun())->get(route('data-anggota.accData', $a->id))->assertStatus(405);
        $this->assertEquals(0, $a->fresh()->status_active);
        $this->patch(route('data-anggota.accData', $a->id));
        $this->assertEquals(1, $a->fresh()->status_active);
    }

    public function test_api_mengikuti_akses_menu_akun()
    {
        \Laravel\Passport\Passport::actingAs($this->akun(['faq']));
        $this->getJson('/api/faq')->assertOk();
        $this->getJson('/api/keuangan')->assertStatus(403);
        $this->getJson('/api/data-anggota')->assertStatus(403);
        $this->deleteJson('/api/pemasukan/destroy/1')->assertStatus(403);
    }

    public function test_sudah_login_membuka_halaman_login_tidak_404()
    {
        $this->actingAs($this->akun())->followingRedirects()->get('/login')->assertOk();
        $this->actingAs(User::factory()->create(['role' => 'USER']))->get('/admin/dashboard')->assertRedirect(route('home'));
    }

    public function test_ubah_akses_tidak_mencabut_menu_yang_tidak_dimiliki_pengubah()
    {
        $pengubah = $this->akun(['akun', 'artikel', 'faq']);
        $target = $this->akun(['artikel', 'iuran']);

        // "keuangan" bukan milik pengubah maupun target → tidak bisa diberikan; "iuran" terkunci di form → tetap ada.
        $this->actingAs($pengubah)->put(route('akun.update', $target), ['akses' => ['faq', 'keuangan']])->assertSessionHasNoErrors();
        $this->assertEqualsCanonicalizing(['faq', 'iuran'], $target->fresh()->akses);
    }

    public function test_akun_terbatas_tidak_bisa_menaikkan_akses_sendiri()
    {
        $a = $this->akun(['akun', 'artikel']);
        $this->actingAs($a)->put(route('akun.update', $a), ['akses' => Menu::semua()])->assertForbidden();
        $this->post(route('akun.store'), ['data_anggota_id' => $this->anggota('baru@x.com')->id, 'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123', 'periode_id' => $this->p->id, 'akses' => Menu::semua()])->assertSessionHasNoErrors();
        $this->assertEqualsCanonicalizing(['akun', 'artikel'], User::where('email', 'baru@x.com')->first()->akses);
    }

    public function test_persiapan_belum_lengkap_tanpa_akses_kelompok_tetap_terbaca_pesannya()
    {
        $this->actingAs($this->akun(['artikel']))->get(route('artikel.index'))
            ->assertRedirect(route('dashboard'))->assertSessionHas('warning');
        $this->actingAs($this->akun())->get(route('artikel.index'))->assertRedirect(route('bidang.index')); // kelompok 2024-2026 diisi migrasi
    }

    public function test_kuota_bidang_di_detail_periode_tidak_menghitung_riwayat()
    {
        $b = Bidang::forceCreate(['nama_bidang' => 'Musik', 'foto_bidang' => 'x.jpg', 'maksimal_orang' => 2, 'periode_id' => $this->p->id]);
        $j = JabatanBidang::forceCreate(['nama_jabatan' => 'Ketua', 'periode_id' => $this->p->id]);
        foreach ([null, '2026-05-01'] as $selesai) {
            AnggotaBidang::forceCreate(['nama_anggota' => 'X', 'foto' => 'x.jpg', 'jabatans_id' => $j->id, 'bidangs_id' => $b->id,
                'periode_id' => $this->p->id, 'selesai' => $selesai]);
        }
        $this->actingAs(User::factory()->admin()->create())->get(route('periode.show', [$this->p, 'tab' => 'bidang']))
            ->assertOk()->assertSee('1 / 2 orang')->assertDontSee('Kuota penuh');
    }

    public function test_dashboard_hanya_menghitung_anggota_yang_sudah_acc()
    {
        $this->anggota('aktif@x.com');
        $this->anggota('belum@x.com', false);
        $this->actingAs($this->akun())->get(route('dashboard'))->assertOk()->assertSee('Ringkasan 1 anggota');
    }

    public function test_akses_menu_berlaku_untuk_segmen_api()
    {
        $cek = function (string $uri, User $u) {
            $r = Request::create($uri);
            $r->setUserResolver(fn () => $u);

            return (new AksesMenu)->handle($r, fn () => response('ok'))->getStatusCode();
        };
        $u = $this->akun(['artikel', 'document']);
        $this->assertSame(200, $cek('/api/dokument/1', $u));
        $this->assertSame(403, $cek('/api/pemasukan', $u));
        $this->assertSame(200, $cek('/api/pemasukan', $this->akun()));

        // Semua endpoint API yang butuh login harus dikenali modulnya; yang tidak dikenali lolos tanpa dicek.
        foreach (Route::getRoutes() as $r) {
            if (str_starts_with($r->uri(), 'api/') && in_array('auth:api', $r->gatherMiddleware(), true)) {
                // Endpoint mobile memakai akses.menu:<modul> (users.akses_mobile), kecuali profil sendiri & logout.
                $mobile = str_starts_with($r->uri(), 'api/mobile/');
                $dijaga = $mobile
                    ? in_array($r->uri(), ['api/mobile/saya', 'api/mobile/logout'], true) || array_intersect(array_map(fn ($m) => "akses.menu:$m", Menu::MOBILE), $r->gatherMiddleware())
                    : Menu::modulDari(explode('/', $r->uri())[1]) !== null;
                $this->assertTrue((bool) $dijaga, $r->uri());
            }
        }
    }
}
