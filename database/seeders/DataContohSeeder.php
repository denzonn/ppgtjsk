<?php

namespace Database\Seeders;

use App\Models\Admin\Profil;
use App\Models\AnggotaBidang;
use App\Models\Artikel;
use App\Models\Bidang;
use App\Models\DataAnggota;
use App\Models\FotoKsb;
use App\Models\GalleryKegiatan;
use App\Models\Inventaris;
use App\Models\Iuran;
use App\Models\JabatanBidang;
use App\Models\JenisInventaris;
use App\Models\Kegiatan;
use App\Models\KegiatanMingguan;
use App\Models\LinkTerkait;
use App\Models\NotulensiRapat;
use App\Models\PemasukanKeuangan;
use App\Models\PengeluaranKeuangan;
use App\Models\Periode;
use App\Models\PiutangKeuangan;
use App\Models\ProgramKerja;
use App\Models\RenunganHarian;
use App\Models\SekilasAnggota;
use App\Models\faq;
use Faker\Factory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Data contoh supaya semua halaman terisi. Hanya mengisi tabel (untuk periode berjalan) yang MASIH KOSONG,
 * tidak pernah mengubah/menghapus data yang ada, jadi aman dijalankan ulang.
 * Foto memakai URL internet (picsum.photos, randomuser.me).
 *
 *   php artisan db:seed --class=DataContohSeeder
 */
class DataContohSeeder extends Seeder
{
    const PARAGRAF = [
        'Sebagai pemuda gereja, kita dipanggil bukan hanya untuk hadir dalam ibadah, tetapi juga untuk menjadi terang di tengah keluarga, kampus, dan tempat kerja.',
        'Kegiatan ini diikuti dengan antusias oleh anggota dari kedua kelompok. Suasana persekutuan terasa hangat sejak sesi pembukaan hingga penutupan.',
        'Firman Tuhan mengingatkan bahwa setiap talenta yang dipercayakan perlu dikembangkan. Karena itu PPGT terus membuka ruang belajar bagi anggotanya.',
        'Panitia mengucapkan terima kasih kepada majelis jemaat, orang tua, dan para donatur yang telah mendukung terlaksananya kegiatan ini.',
        'Melalui pelayanan sederhana, kita belajar bahwa kasih tidak cukup diucapkan, tetapi perlu diwujudkan dalam tindakan nyata bagi sesama.',
        'Ke depan, pengurus berharap semakin banyak anggota yang terlibat aktif, baik sebagai peserta maupun sebagai panitia pelaksana.',
    ];

    private $faker;

    private Periode $periode;

    private array $laporan = [];

    public function run()
    {
        $this->faker = Factory::create('id_ID');
        $this->faker->seed(2026);
        $this->periode = Periode::berjalan() ?? throw new \RuntimeException('Belum ada periode. Buat periode dulu.');

        // Tanpa event model: tidak membanjiri log aktivitas & tidak bergantung pada login.
        // Satu transaksi: gagal di tengah → tidak ada yang tersimpan setengah.
        Model::withoutEvents(fn () => \Illuminate\Support\Facades\DB::transaction(function () {
            $this->organisasi();
            $this->konten();
            $this->beranda();
            $this->asetKeuangan();
            $this->pendaftar();
            $this->iuran();
        }));

        foreach ($this->laporan as $baris) {
            $this->command?->line($baris);
        }
    }

    private function foto(string $kunci, int $w = 800, int $h = 600): string
    {
        return "https://picsum.photos/seed/ppgt-$kunci/$w/$h";
    }

    private function orang(int $n, bool $perempuan): string
    {
        return 'https://randomuser.me/api/portraits/'.($perempuan ? 'women' : 'men').'/'.($n % 90).'.jpg';
    }

    /** Isi hanya kalau kosong; $kosong = query yang dicek. */
    private function bila(string $nama, $kosong, callable $isi): void
    {
        if ($kosong->exists()) {
            $this->laporan[] = "  - $nama: sudah ada, dilewati";

            return;
        }
        $n = $isi();
        $this->laporan[] = "  + $nama: $n data contoh";
    }

    private function diPeriode(string $kelas)
    {
        return $kelas::withoutGlobalScopes()->where('periode_id', $this->periode->id);
    }

    private function organisasi(): void
    {
        $pid = $this->periode->id;
        $bidang = $this->diPeriode(Bidang::class)->get();
        $jabatan = $this->diPeriode(JabatanBidang::class)->pluck('id', 'nama_jabatan');

        $this->bila('Pengurus', $this->diPeriode(AnggotaBidang::class), function () use ($bidang, $jabatan, $pid) {
            $n = 0;
            foreach ($bidang as $i => $b) {
                $susunan = match (true) {
                    str_contains($b->nama_bidang, 'Manajemen') => ['Ketua', 'Sekretaris', 'Wakil Sekretaris', 'Bendahara'],
                    str_contains($b->nama_bidang, 'Kelompok') => ['Koordinator Kelompok 1', 'Wakil Koordinator Kelompok 1', 'Koordinator Kelompok 2', 'Wakil Koordinator Kelompok 2'],
                    default => ['Ketua Bidang', 'Anggota Bidang', 'Anggota Bidang', 'Anggota Bidang'],
                };
                foreach ($susunan as $j => $nmJabatan) {
                    if (! isset($jabatan[$nmJabatan])) {
                        continue;
                    }
                    $perempuan = ($i + $j) % 2 === 1;
                    AnggotaBidang::create([
                        'nama_anggota' => $this->faker->firstName($perempuan ? 'female' : 'male').' '.$this->faker->lastName,
                        'foto' => $this->orang($i * 7 + $j + 3, $perempuan),
                        'jabatans_id' => $jabatan[$nmJabatan], 'bidangs_id' => $b->id, 'periode_id' => $pid,
                    ]);
                    $n++;
                }
            }

            return $n;
        });

        $this->bila('Foto KSB', $this->diPeriode(FotoKsb::class), function () use ($pid) {
            $motto = ['Melayani dengan hati, bertumbuh dalam iman.', 'Setia dalam perkara kecil, dipercaya dalam perkara besar.', 'Bersama kita kuat, dalam Kristus kita teguh.'];
            foreach (['Ketua', 'Sekretaris', 'Bendahara'] as $i => $jbt) {
                $perempuan = $i > 0;
                FotoKsb::create([
                    'foto' => $this->orang(40 + $i, $perempuan),
                    'nama' => $this->faker->firstName($perempuan ? 'female' : 'male').' '.$this->faker->lastName,
                    'jabatan' => $jbt, 'motto' => $motto[$i], 'periode_id' => $pid,
                    'instagram' => 'https://instagram.com/ppgt.satriakasih', 'facebook' => 'https://facebook.com/ppgt.satriakasih', 'whatsapp' => '6281200000'.($i + 1).'00',
                ]);
            }

            return 3;
        });

        $this->bila('Program kerja', $this->diPeriode(ProgramKerja::class), function () use ($bidang, $pid) {
            $contoh = [
                'Manajemen' => [['Rapat Kerja Tahunan', 'Menyusun dan mengevaluasi program kerja seluruh bidang.'], ['Pembenahan Administrasi', 'Merapikan arsip surat, data anggota, dan inventaris sekretariat.']],
                'Pengakaran' => [['Ibadah Pemuda Mingguan', 'Ibadah rutin setiap Sabtu malam bergiliran di tiap kelompok.'], ['Retret Rohani', 'Retret dua hari untuk memperdalam iman dan persekutuan.']],
                'Organisasi' => [['Kaderisasi LKPD', 'Latihan Kepemimpinan Pemuda Dasar bagi anggota baru.'], ['Kunjungan Antar Jemaat', 'Membangun persekutuan dengan PPGT jemaat tetangga.']],
                'Sumber Daya' => [['Kelas Keterampilan', 'Pelatihan desain grafis, fotografi, dan public speaking.'], ['Bimbingan Karier', 'Sharing alumni tentang dunia kerja dan studi lanjut.']],
                'Sosial' => [['Bakti Sosial', 'Pembagian sembako dan pemeriksaan kesehatan gratis.'], ['Donor Darah', 'Aksi donor darah bekerja sama dengan PMI kota.']],
                'Kelompok' => [['Ibadah Kelompok', 'Persekutuan doa bergilir di rumah anggota kelompok.'], ['Olahraga Bersama', 'Futsal dan voli antar kelompok setiap bulan.']],
            ];
            $n = 0;
            foreach ($bidang as $b) {
                foreach (collect($contoh)->first(fn ($v, $k) => str_contains($b->nama_bidang, $k)) ?? [] as [$nama, $desk]) {
                    ProgramKerja::create(['name' => $nama, 'description' => $desk, 'bidang_id' => $b->id, 'periode_id' => $pid, 'tahun' => Periode::find($pid)->tahunBawaan()]);
                    $n++;
                }
            }

            return $n;
        });

        $this->bila('Notulensi rapat', $this->diPeriode(NotulensiRapat::class), function () use ($pid) {
            $rapat = ['Rapat Pleno Awal Periode', 'Rapat Persiapan Natal Pemuda', 'Rapat Evaluasi Semester I', 'Rapat Koordinasi Bakti Sosial'];
            foreach ($rapat as $i => $judul) {
                NotulensiRapat::create([
                    'tanggal' => now()->subMonths(8 - $i * 2)->startOfMonth()->addDays(9)->toDateString(), 'judul' => $judul, 'periode_id' => $pid,
                    'isi' => '<p>Rapat dihadiri pengurus inti dan koordinator bidang. Keputusan:</p><ol><li>Pembagian penanggung jawab kegiatan.</li><li>Anggaran disetujui sesuai usulan bendahara.</li><li>Evaluasi dilakukan satu bulan setelah kegiatan.</li></ol>',
                    'file' => 'https://www.w3.org/WAI/ER/tests/xhtml/testfiles/resources/pdf/dummy.pdf',
                ]);
            }

            return count($rapat);
        });

        $this->bila('Profil periode', Profil::where('periode_id', $pid), function () use ($pid) {
            Profil::create(['periode_id' => $pid, 'photo' => $this->foto('profil-'.$pid, 1200, 700),
                'content' => '<p>Kepengurusan periode '.$this->periode->label().' melanjutkan pelayanan PPGT Jemaat Satria Kasih dengan fokus pada pembinaan iman, kaderisasi, dan pelayanan sosial.</p><p>Seluruh pengurus berkomitmen menghadirkan persekutuan pemuda yang hangat, aktif, dan berdampak bagi jemaat serta masyarakat.</p>']);

            return 1;
        });
    }

    private function konten(): void
    {
        $pid = $this->periode->id;

        $this->bila('Kegiatan + galeri', $this->diPeriode(Kegiatan::class), function () use ($pid) {
            $program = $this->diPeriode(ProgramKerja::class)->get();
            $nama = ['Ibadah Pemuda Awal Tahun', 'Retret Pemuda di Malino', 'Bakti Sosial Ramadhan', 'Donor Darah Bersama PMI', 'Natal Pemuda Satria Kasih',
                'Kelas Fotografi Dasar', 'Turnamen Futsal Antar Kelompok', 'Kunjungan PPGT Jemaat Bethel'];
            foreach ($nama as $i => $n) {
                $p = $program[$i % max(1, $program->count())] ?? null;
                if (! $p) {
                    break;
                }
                $k = Kegiatan::create([
                    'name' => $n, 'slug' => Str::slug($n).'-'.$pid, 'program_id' => $p->id, 'bidang_id' => $p->bidang_id, 'periode_id' => $pid, 'tahun' => $p->tahun,
                    'description' => "<p>$n dilaksanakan sebagai bagian dari program {$p->name}. Kegiatan diikuti puluhan anggota PPGT dan berjalan dengan baik.</p>",
                    'photo' => $this->foto("kegiatan-$i"), 'link_drive' => json_encode(['https://drive.google.com/drive/folders/contoh']), 'checked' => $i < 4,
                ]);
                foreach (range(1, 3) as $g) {
                    GalleryKegiatan::create(['kegiatan_id' => $k->id, 'photo' => $this->foto("galeri-$i-$g", 900, 650), 'periode_id' => $pid]);
                }
            }

            return count($nama).' kegiatan, '.(count($nama) * 3).' foto';
        });

        $this->bila('Artikel', $this->diPeriode(Artikel::class), function () use ($pid) {
            $judul = ['Pemuda yang Berakar dalam Firman', 'Catatan Retret: Tiga Hari yang Mengubahkan', 'Mengapa Donor Darah Itu Pelayanan',
                'Belajar Memimpin dari Kisah Nehemia', 'Serunya Natal Pemuda Tahun Ini', 'Tips Mengatur Waktu antara Kuliah dan Pelayanan'];
            foreach ($judul as $i => $j) {
                Artikel::create([
                    'judul' => $j, 'slug' => Str::slug($j).'-'.$pid, 'photo' => $this->foto("artikel-$i", 1200, 700),
                    'tags' => json_encode([['Rohani', 'Pemuda'], ['Retret', 'Kesaksian'], ['Sosial', 'Kesehatan'], ['Kepemimpinan', 'Alkitab'], ['Natal', 'Kegiatan'], ['Tips', 'Mahasiswa']][$i]),
                    'tanggal' => now()->subDays(12 * $i + 3)->toDateString(), 'view_count' => 40 + $i * 23, 'penulis' => 'Admin PPGT', 'periode_id' => $pid,
                    'isi' => '<p>'.implode('</p><p>', collect(self::PARAGRAF)->shuffle($i)->take(3)->all()).'</p>',
                ]);
            }

            return count($judul);
        });
    }

    private function beranda(): void
    {
        $this->bila('Kegiatan mingguan', KegiatanMingguan::query(), function () {
            $kegiatan = $this->diPeriode(Kegiatan::class)->pluck('id');
            if ($kegiatan->isEmpty()) {
                return 0;
            }
            $jadwal = [['19:00', 'Gedung Gereja Satria Kasih'], ['18:30', 'Rumah Kel. Pasolang'], ['16:00', 'Lapangan Telkomas'], ['19:30', 'Aula Pastori'], ['07:00', 'Gedung Gereja Satria Kasih']];
            foreach ($jadwal as $i => [$jam, $tempat]) {
                KegiatanMingguan::create(['tanggal' => now()->startOfWeek()->addDays($i + 1)->toDateString(), 'kegiatan_id' => $kegiatan[$i % $kegiatan->count()],
                    'waktu' => $jam, 'tempat' => $tempat, 'maps' => 'https://maps.google.com/?q=Gereja+Toraja+Jemaat+Satria+Kasih+Makassar']);
            }

            return count($jadwal);
        });

        $this->bila('FAQ tambahan', faq::where('pertanyaan', 'like', 'Bagaimana cara mendaftar%'), function () {
            $isi = [
                ['Bagaimana cara mendaftar menjadi anggota PPGT?', 'Isi formulir pendaftaran anggota di situs ini, lalu pengurus akan memeriksa dan menyetujui data Anda.'],
                ['Berapa iuran anggota setiap bulan?', 'Iuran anggota sebesar Rp 5.000 per bulan dan dapat dibayar ke koordinator kelompok.'],
                ['Kapan ibadah pemuda dilaksanakan?', 'Ibadah pemuda dilaksanakan setiap Sabtu malam pukul 19.00 WITA, jadwal lengkap ada di bagian Kegiatan Seminggu.'],
            ];
            foreach ($isi as [$t, $j]) {
                faq::create(['pertanyaan' => $t, 'jawaban' => $j]);
            }

            return count($isi);
        });

        $this->bila('Link terkait tambahan', LinkTerkait::where('label', 'Gereja Toraja'), function () {
            foreach ([['Gereja Toraja', 'https://gerejatoraja.org'], ['Alkitab SABDA', 'https://alkitab.sabda.org'], ['PGI', 'https://pgi.or.id']] as [$l, $u]) {
                LinkTerkait::create(['label' => $l, 'link' => $u]);
            }

            return 3;
        });

        $this->bila('Sekilas anggota tambahan', SekilasAnggota::where('description', 'like', '%Selamat kepada%'), function () {
            foreach (['Selamat kepada anggota PPGT yang telah menyelesaikan LKPD tahun ini!', 'Pendaftaran retret pemuda dibuka sampai akhir bulan, hubungi koordinator kelompok.'] as $d) {
                SekilasAnggota::create(['description' => $d]);
            }

            return 2;
        });

        $this->bila('Renungan tambahan', RenunganHarian::where('judul', 'Kuat dan Teguhlah'), function () {
            RenunganHarian::create(['judul' => 'Kuat dan Teguhlah', 'ayat' => 'Yosua 1:9', 'url_youtube' => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ',
                'isi' => '<p>Tuhan tidak meminta kita kuat dengan kekuatan sendiri. Ia berjanji menyertai ke mana pun kita pergi. Hari ini, melangkahlah dengan berani.</p>']);

            return 1;
        });
    }

    private function asetKeuangan(): void
    {
        $this->bila('Inventaris', Inventaris::query(), function () {
            $jenis = JenisInventaris::pluck('id', 'nama');
            $barang = [
                ['Sound System Portable', 'Barang Elektronik', 2], ['Proyektor', 'Barang Elektronik', 1], ['Mikrofon Wireless', 'Barang Elektronik', 4],
                ['Map Arsip', 'Pelengkap Kesekretariatan', 20], ['Stempel PPGT', 'Pelengkap Kesekretariatan', 2], ['Piagam Juara Paduan Suara', 'Piagam-piagam', 3],
                ['Gitar Akustik', 'Peralatan Ibadah', 2], ['Kidung Jemaat', 'Buku-Buku', 30], ['Panci Besar', 'Peralatan Dapur', 3],
                ['Bola Voli', 'Peralatan Olahraga', 4], ['Kostum Tari Pa\'gellu', 'Peralatan Sanggar Tari', 12],
            ];
            $n = 0;
            foreach ($barang as $i => [$nama, $j, $jml]) {
                if (! isset($jenis[$j])) {
                    continue;
                }
                Inventaris::create(['nama' => $nama, 'jenis_id' => $jenis[$j], 'kode' => sprintf('INV-%03d', $i + 1), 'jumlah' => $jml,
                    'keterangan' => $i % 4 === 3 ? 'Perlu perbaikan' : 'Baik', 'photo' => $this->foto("inventaris-$i", 600, 600)]);
                $n++;
            }

            return $n;
        });

        $tgl = fn ($bulanLalu, $hari) => now()->subMonths($bulanLalu)->startOfMonth()->addDays($hari)->toDateString();

        $this->bila('Pemasukan', PemasukanKeuangan::where('keterangan', 'Iuran anggota Kelompok 1'), function () use ($tgl) {
            $data = [['Iuran anggota Kelompok 1', 450000, 0, 4], ['Iuran anggota Kelompok 2', 380000, 0, 6], ['Persembahan ibadah pemuda', 725000, 1, 2],
                ['Donasi alumni untuk retret', 1500000, 2, 10], ['Hasil penjualan kue Natal', 2150000, 3, 15], ['Iuran anggota Kelompok 1', 420000, 4, 5]];
            foreach ($data as $i => [$k, $j, $b, $h]) {
                PemasukanKeuangan::create(['tanggal' => $tgl($b, $h), 'keterangan' => $k, 'jumlah' => $j, 'catatan' => 'Diterima bendahara.', 'photo' => $this->foto("masuk-$i", 600, 800)]);
            }

            return count($data);
        });

        $this->bila('Pengeluaran', PengeluaranKeuangan::query(), function () use ($tgl) {
            $data = [['Konsumsi ibadah pemuda', 350000, 0, 3], ['Sewa bus retret', 2400000, 2, 12], ['Cetak spanduk Natal', 275000, 3, 8],
                ['Perlengkapan bakti sosial', 1200000, 1, 18], ['Pulsa & kuota sekretariat', 150000, 0, 9]];
            foreach ($data as $i => [$k, $j, $b, $h]) {
                PengeluaranKeuangan::create(['tanggal' => $tgl($b, $h), 'keterangan' => $k, 'jumlah' => $j, 'catatan' => 'Nota terlampir.', 'photo' => $this->foto("keluar-$i", 600, 800)]);
            }

            return count($data);
        });

        $this->bila('Piutang', PiutangKeuangan::query(), function () {
            $data = [['Pinjaman kas untuk panitia Natal', 1000000, 'Belum Lunas'], ['Pinjaman sound system ke PPGT Bethel', 300000, 'Lunas'],
                ['Uang muka sewa bus', 800000, 'Belum Lunas'], ['Talangan konsumsi rapat', 250000, 'Lunas']];
            foreach ($data as $i => [$k, $j, $s]) {
                PiutangKeuangan::create(['keterangan' => $k, 'jumlah' => (string) $j, 'status' => $s, 'catatan' => 'Dicatat oleh bendahara.',
                    'photo' => $this->foto("piutang-$i", 600, 800), 'created_at' => now()->subWeeks($i * 3 + 1)]);
            }

            return count($data);
        });
    }

    private function pendaftar(): void
    {
        $this->bila('Pendaftar menunggu ACC', DataAnggota::where('status_active', 0), function () {
            foreach (range(1, 3) as $i) {
                $perempuan = $i % 2 === 0;
                DataAnggota::create([
                    'nik' => '737101'.str_pad((string) (900000 + $i), 10, '0', STR_PAD_LEFT), 'nama' => $this->faker->firstName($perempuan ? 'female' : 'male').' '.$this->faker->lastName,
                    'email' => "pendaftar.contoh$i@example.test", 'no_hp' => '0812000000'.$i.$i, 'tempat_lahir' => $this->faker->city,
                    'tanggal_lahir' => now()->subYears(19 + $i)->subDays($i * 40)->toDateString(), 'alamat' => $this->faker->streetAddress.', Makassar',
                    'jenis_kelamin' => $perempuan ? 'Perempuan' : 'Laki-laki', 'golongan_darah' => ['A', 'B', 'O'][$i - 1], 'rhesus' => '+', 'bersedia' => 'Ya',
                    'status' => 'Belum Menikah', 'keanggotaan' => 'SIDI', 'pendidikan' => 'S1 (Sarjana)', 'pekerjaan' => 'Mahasiswa',
                    'domisili' => 'Di Dalam Wilayah Pelayanan', 'nama_ayah' => $this->faker->name('male'), 'nama_ibu' => $this->faker->name('female'),
                    'keterangan_tinggal' => 'Kos-kosan', 'wilayah' => 'Kelompok '.(($i % 2) + 1), 'status_active' => 0, 'keterangan_anggota' => 'Aktif',
                ]);
            }

            return 3;
        });
    }

    private function iuran(): void
    {
        $tahun = now()->year;
        $this->bila("Iuran $tahun", Iuran::where('tahun', $tahun), function () use ($tahun) {
            // ±1/3 lunas s.d. bulan ini, ±1/3 menunggak, sisanya belum bayar sama sekali.
            $anggota = DataAnggota::where('status_active', 1)->inRandomOrder(2026)->get(['id', 'nama', 'wilayah']);
            $n = 0;
            foreach ($anggota as $i => $a) {
                $sampai = match ($i % 3) { 0 => now()->month + ($i % 2), 1 => max(1, now()->month - 1 - ($i % 4)), default => 0 };
                if (! $sampai) {
                    continue;
                }
                $bulan = range(1, min(12, $sampai));
                Iuran::create(['data_anggota_id' => $a->id, 'tahun' => $tahun, 'bulan' => $bulan, 'nama' => $a->nama, 'kelompok' => $a->wilayah ?? '-',
                    'keterangan' => Iuran::ringkas($bulan), 'jumlah' => (string) (count($bulan) * Iuran::TARIF)]);
                $n++;
            }

            return $n;
        });
    }
}
