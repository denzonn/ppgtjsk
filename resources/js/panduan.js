// Panduan coach mark admin. Konfigurasi dari <script data-panduan> di layouts/admin.
// - Akun baru (wajib): tur pengenalan sesuai peran, tanpa tombol lewati, ditandai selesai di server.
// - Tiap halaman: tur singkat otomatis sekali (localStorage), bisa dilewati, diulang lewat tombol Panduan.

const cfgEl = document.querySelector('script[data-panduan]');
const cfg = cfgEl && JSON.parse(cfgEl.textContent);

// [selector | Element | null (di tengah layar), judul, isi]
const pengenalan = {
    utama: () => [
        [null, `Selamat datang, ${cfg.nama}`, 'Anda masuk sebagai Admin Utama. Tugas utama Anda: membuat periode kepengurusan dan akun pengurusnya. Data lainnya hanya bisa dilihat, tidak diubah.'],
        ['[data-tour="periode.index"]', '1. Buat periode', 'Mulai dari sini: buat periode kepengurusan (mis. 2025–2028). Setiap periode punya data sendiri. Buka satu periode untuk melihat datanya.'],
        ['[data-tour="akun.index"]', '2. Buat akun pengurus', 'Setelah periode ada, buat akun untuk pengurusnya. Akun diambil dari data anggota yang sudah di-ACC, lalu pilih periodenya.'],
        ['[data-tour="grup-data-bersama"]', 'Data bersama', 'Beranda, keanggotaan, profil, aset, dan saran dipakai semua periode. Anda bisa memantaunya di sini.'],
        ['[data-tour="log.index"]', 'Log aktivitas', 'Semua perubahan data oleh pengurus tercatat di sini: siapa, kapan, dan apa yang diubah.'],
        ['[data-tour="panduan"]', 'Butuh bantuan?', 'Klik Panduan kapan saja untuk melihat penjelasan halaman yang sedang dibuka.'],
    ],
    periode: () => [
        [null, `Selamat datang, ${cfg.nama}`, `Anda mengelola data PPGT untuk periode ${cfg.periode ?? 'kepengurusan Anda'}. Akun ini hanya bisa dipakai selama periode tersebut aktif. Ikuti alurnya sebentar.`],
        ['[data-tour="dashboard"]', 'Dashboard', 'Ringkasan anggota dan aktivitas terbaru ada di sini.'],
        ['[data-tour="data-anggota.index"]', '1. Keanggotaan', 'Periksa dan ACC pendaftaran anggota baru. Anggota yang sudah di-ACC bisa dijadikan pengurus atau dibuatkan akun.'],
        ['[data-tour="grup-organisasi"]', '2. Organisasi', 'Atur Bidang dan Jabatan dulu, lalu isi Pengurus. Program kerja beserta kegiatannya dan notulensi rapat juga dicatat di sini.'],
        ['[data-tour="grup-konten"]', '3. Konten', 'Tulis artikel dan unggah foto galeri kegiatan. Konten ini tampil di situs publik.'],
        ['[data-tour="grup-aset-keuangan"]', '4. Aset & keuangan', 'Kelola inventaris, pemasukan/pengeluaran, iuran anggota, dan baca saran yang masuk.'],
        ['[data-tour="periode.index"]', '5. Serah terima', 'Menjelang akhir masa jabatan, buat periode berikutnya di sini…'],
        ['[data-tour="akun.index"]', '…lalu buat akunnya', 'Buat akun untuk pengurus periode baru (satu akun serah terima), juga akun rekan pengurus di periode Anda.'],
        ['[data-tour="panduan"]', 'Butuh bantuan?', 'Klik Panduan kapan saja untuk melihat penjelasan halaman yang sedang dibuka.'],
    ],
};

// Penjelasan per fitur. Kunci = nama route (data-anggota.approval) atau tanpa aksinya (data-anggota).
// fungsi: kegunaan fitur. ekstra: langkah khusus halaman. tambah/cari/daftar/form: ganti teks langkah umum.
const a = (url) => `main a[href$="${url}"]`;
const fitur = {
    dashboard: {
        ekstra: [
            ['main [aria-label="Statistik ringkas anggota"]', 'Statistik anggota', 'Jumlah anggota terdaftar dan rinciannya. Angka diperbarui otomatis dari data keanggotaan.'],
            ['main [data-bar-tab]', 'Grafik anggota', 'Pilih tab untuk melihat sebaran anggota dari sudut yang berbeda.'],
            [a('/admin/data-anggota/create'), 'Tambah anggota cepat', 'Pintasan untuk mendaftarkan anggota baru langsung dari dashboard.'],
        ],
    },
    'site-image': { fungsi: 'Ganti gambar beranda, logo, dan favicon situs tanpa menyentuh kode.', ekstra: [['main input[type=file]', 'Unggah gambar', 'Pilih atau seret gambar ke slot yang ingin diganti, lalu simpan. Slot kosong memakai gambar bawaan.']] },
    'renungan-harian': { fungsi: 'Renungan terbaru tampil di beranda bersama videonya.', ubah: 'Ubah judul, ayat, isi renungan, dan tautan video YouTube-nya.' },
    'kegiatan-mingguan': { fungsi: 'Jadwal ibadah/kegiatan rutin yang tampil di tabel "Kegiatan Seminggu" pada beranda.', tambah: 'Tambah jadwal: kegiatan, tanggal, jam, tempat, dan link Google Maps-nya.' },
    faq: { fungsi: 'Pertanyaan yang sering diajukan beserta jawabannya, tampil di beranda.', tambah: 'Tambah pasangan pertanyaan dan jawaban baru.' },
    'sekilas-anggota': { fungsi: 'Catatan singkat yang muncul di kotak "Sekilas Info" pada beranda.' },
    'link-terkait': { fungsi: 'Tautan ke situs lain (sinode, jemaat, dll.) yang tampil di footer situs.', tambah: 'Tambah tautan baru: nama dan alamat URL-nya.' },
    'pundi-kasih': { fungsi: 'Rekening persembahan/donasi yang ditampilkan di beranda. Rekening berisi "-" atau kosong tidak ditampilkan.', ubah: 'Ubah nomor rekening dan nama pemiliknya.' },
    'foto-ksb': { fungsi: 'Foto Ketua, Sekretaris, dan Bendahara yang tampil sebagai galeri di beranda, lengkap dengan mottonya.', ubah: 'Ubah nama, jabatan, motto, dan tautan media sosial pimpinan.' },
    bidang: { fungsi: 'Bidang adalah kelompok kerja pengurus (mis. Bidang Ibadah). Atur bidang sebelum mengisi pengurus.', tambah: 'Tambah bidang baru: nama bidang dan batas jumlah orangnya.' },
    kelompok: {
        fungsi: 'Kelompok/wilayah pelayanan anggota untuk periode ini. Pilihannya muncul di form anggota, form pendaftaran publik, dan import.',
        ekstra: [
            ['main form[action$="/kelompok-salin"]', 'Lanjutkan kelompok lama', 'Periode baru bisa memakai kelompok periode sebelumnya. Anggota tetap di kelompoknya masing-masing.'],
            ['main #kelompok-baru', 'Kelompok baru', 'Atau susun kelompok baru dari awal: isi nama dan keterangan wilayahnya.'],
            ['main details summary', 'Ubah / hapus', 'Ganti nama kelompok ikut memperbarui kelompok anggotanya. Menghapus kelompok tidak menghapus anggotanya.'],
            ['main form[action$="/kelompok-pindah"]', 'Pindahkan anggota', 'Anggota dari kelompok lama (atau yang belum punya kelompok) bisa dipindahkan sekaligus ke kelompok periode ini.'],
        ],
    },
    'data-anggota.import': {
        fungsi: 'Masukkan banyak data anggota sekaligus dari file Excel atau CSV.',
        ekstra: [
            ['main a[download]', '1. Unduh format', 'Unduh contoh format berisi pilihan dropdown dan petunjuk. Format pendataan jemaat lama juga diterima.'],
            ['main [data-zona]', '2. Unggah file', 'Seret file ke sini atau klik untuk memilih. Isi file dibaca dulu tanpa disimpan.'],
            ['main [data-langkah]', '3. Periksa lalu import', 'Setelah dibaca, Anda melihat mana yang baru, mana yang sudah ada (hanya dilengkapi), dan mana yang ganda. Klik Import dan pantau progress bar-nya.'],
        ],
    },
    jabatan: { fungsi: 'Daftar jabatan (Ketua, Sekretaris, Anggota…) yang dipilih saat mengisi pengurus.', tambah: 'Tambah jabatan baru.' },
    pengurus: {
        fungsi: 'Susunan pengurus periode ini. Pengurus diambil dari anggota, lalu diberi jabatan dan bidang.',
        ekstra: [
            [a('/admin/jabatan'), 'Kelola jabatan', 'Langkah 1: siapkan daftar jabatan.'],
            [a('/admin/bidang'), 'Kelola bidang', 'Langkah 2: siapkan bidang dan batas jumlah orangnya.'],
            [a('/admin/pengurus/create'), 'Tambah pengurus', 'Langkah 3: masukkan orang ke jabatan dan bidangnya.'],
        ],
    },
    'program-kerja': { fungsi: 'Rencana program tiap bidang beserta kegiatan yang sudah dilaksanakan. Klik baris program untuk melihat kegiatannya, atau tombol "+ Kegiatan" untuk mencatat yang baru. Tandai bintang agar kegiatan tampil di beranda.', tambah: 'Tambah program: nama, bidang penanggung jawab, dan deskripsinya.' },
    'notulensi-rapat': { fungsi: 'Catatan hasil rapat pengurus beserta lampiran filenya.', tambah: 'Catat notulensi: judul, tanggal, isi rapat, dan lampiran file.' },
    'data-anggota': {
        fungsi: 'Database anggota PPGT. Anggota yang sudah di-ACC bisa dijadikan pengurus atau dibuatkan akun.',
        ekstra: [
            [a('/admin/data-anggota-approval'), 'Menunggu persetujuan', 'Pendaftar dari formulir publik masuk ke sini dulu. Periksa datanya lalu ACC agar menjadi anggota.'],
            [a('/admin/data-anggota-print'), 'Cetak data', 'Cetak atau simpan daftar anggota sebagai PDF.'],
            [a('/admin/data-anggota-import'), 'Import dari Excel', 'Masukkan banyak anggota sekaligus dari file Excel. Contoh formatnya bisa diunduh di halaman import.'],
            ['main [data-ganda]', 'Kemungkinan data ganda', 'Nama yang terlihat seperti orang yang sama dikumpulkan di sini. Bandingkan isiannya (yang berbeda diberi warna), pilih data yang dipertahankan, lalu Gabungkan. Kalau ternyata orang berbeda, klik "Bukan orang yang sama".'],
        ],
        tambah: 'Daftarkan anggota secara manual (tanpa lewat formulir publik). Langsung tersimpan sebagai anggota.',
        daftar: 'Seluruh anggota aktif. Klik Ubah di tiap baris untuk memperbarui datanya.',
    },
    'data-anggota.detail-approval': { fungsi: 'Detail data pendaftar. Periksa kebenarannya; kalau sudah sesuai, klik ACC agar ia resmi menjadi anggota.' },
    'data-anggota.approval': { fungsi: 'Pendaftar dari formulir keanggotaan publik yang belum disetujui. Buka detailnya, periksa, lalu ACC.' },
    'profil-ppgt': { fungsi: 'Sejarah dan foto pengurus tiap periode yang tampil di halaman Profil situs.', tambah: 'Tambah profil untuk satu periode: foto pengurus dan kisahnya.' },
    document: { fungsi: 'Arsip dokumen PPGT (mis. AD/ART, surat, laporan) yang bisa diunduh dari situs.', tambah: 'Unggah dokumen baru beserta judulnya.' },
    artikel: { fungsi: 'Berita dan tulisan yang tampil di halaman Artikel situs.', tambah: 'Tulis artikel baru: judul, tanggal, tag, dan isi tulisan.', cari: 'Cari artikel berdasarkan judul.' },
    kegiatan: { fungsi: 'Kegiatan yang dilaksanakan sebagai bagian dari program kerja.', tambah: 'Catat kegiatan: nama, program kerja terkait, deskripsi, dan link Google Drive dokumentasinya.' },
    'gallery-kegiatan': { fungsi: 'Foto-foto kegiatan. Lima foto terbaru tampil di slider beranda.', tambah: 'Unggah foto kegiatan, bisa beberapa sekaligus.' },
    inventaris: {
        fungsi: 'Barang milik PPGT: kode, jenis, jumlah, dan kondisinya.',
        ekstra: [
            [a('/admin/jenis-inventaris'), 'Jenis inventaris', 'Atur kategori barang (mis. Elektronik, Alat Musik) sebelum menambah barang.'],
            [a('/admin/inventaris-print'), 'Cetak inventaris', 'Cetak daftar barang untuk laporan.'],
        ],
        tambah: 'Tambah barang baru ke gudang.',
    },
    'jenis-inventaris': { fungsi: 'Kategori barang inventaris yang dipilih saat menambah barang.' },
    keuangan: {
        fungsi: 'Ringkasan kas PPGT: saldo = total pemasukan − total pengeluaran.',
        ekstra: [
            [a('/admin/keuangan/pemasukan'), 'Pemasukan', 'Catat uang masuk (persembahan, iuran, donasi).'],
            [a('/admin/keuangan/pengeluaran'), 'Pengeluaran', 'Catat uang keluar beserta keperluannya.'],
            [a('/admin/keuangan/piutang'), 'Piutang', 'Catat pinjaman/tagihan yang belum lunas.'],
        ],
        daftar: 'Riwayat transaksi terbaru dari pemasukan dan pengeluaran.',
    },
    pemasukan: { fungsi: 'Catatan uang masuk. Totalnya menambah saldo kas.', tambah: 'Catat pemasukan: tanggal, jumlah, keterangan, dan foto bukti.' },
    pengeluaran: { fungsi: 'Catatan uang keluar. Totalnya mengurangi saldo kas.', tambah: 'Catat pengeluaran: tanggal, jumlah, keperluan, dan foto bukti.' },
    piutang: { fungsi: 'Pinjaman atau tagihan yang belum dibayar. Setelah dibayar, ubah statusnya menjadi lunas.', tambah: 'Catat piutang baru.' },
    iuran: { fungsi: 'Iuran anggota per kelompok. Daftar ini juga tampil di halaman publik "Iuran".', tambah: 'Catat iuran anggota: nama, kelompok, dan jumlahnya.' },
    saran: { fungsi: 'Masukan dari pengunjung lewat formulir "Saran" di situs. Hanya bisa dibaca.', cari: 'Cari saran berdasarkan nama atau isinya.' },
    periode: {
        fungsi: 'Daftar periode kepengurusan. Tiap periode punya data sendiri; akun hanya aktif selama periodenya berjalan.',
        tambah: 'Buat periode baru. Admin periode hanya bisa membuat periode lanjutan (dimulai saat periodenya berakhir).',
        ekstra: [['main a[href*="/admin/periode/"]:not([href$="/create"])', 'Buka periode', 'Klik untuk melihat seluruh data periode tersebut.']],
    },
    'periode.show': { fungsi: 'Seluruh data yang diisi pengurus periode ini.', ekstra: [['main a[href*="tab="]', 'Pilih jenis data', 'Pindah tab untuk melihat pengurus, kegiatan, keuangan, dan data lain periode ini.']] },
    akun: {
        fungsi: 'Akun login pengurus, dikelompokkan per periode.',
        tambah: 'Buat akun: pilih anggota yang sudah di-ACC (email diambil dari datanya), periode, dan kata sandi.',
        hapus: 'Hapus akun yang tidak dipakai lagi. Data yang sudah diisi tetap ada.',
    },
    log: { fungsi: 'Riwayat tambah, ubah, dan hapus data: siapa, kapan, menu apa, dan detail perubahannya.', ekstra: [['main form[method=GET] button', 'Saring log', 'Pilih periode, user, menu, atau jenis aksi lalu klik Filter.']] },
};

const halaman = () => {
    const nama = cfg.halaman ?? '';
    const f = fitur[nama] ?? fitur[nama.replace(/\.[a-z]+$/, '')] ?? {};
    const h1 = document.querySelector('main h1');
    const form = /\.(create|edit)$/.test(nama);
    return [
        [h1, h1?.textContent.trim(), f.fungsi ?? (h1?.parentElement.querySelector('p')?.textContent.trim() || 'Halaman yang sedang Anda buka.')],
        ...(form ? [] : f.ekstra ?? []),
        [!form && 'main a[href$="/create"]', 'Tambah data', f.tambah ?? 'Klik di sini untuk menambah data baru.'],
        [!form && 'main .dataTables_filter input, main [data-filter], main input[type=search]', 'Cari data', f.cari ?? 'Ketik kata kunci untuk menyaring daftar.'],
        [!form && 'main table', 'Daftar data', f.daftar ?? 'Gunakan tombol di tiap baris untuk melihat, mengubah, atau menghapus data.'],
        [!form && 'main a[href$="/edit"]', 'Ubah', f.ubah ?? 'Klik untuk mengubah data ini.'],
        [!form && 'main form:has(input[name=_method][value=DELETE]) button', 'Hapus', f.hapus ?? 'Menghapus data ini. Akan diminta konfirmasi dulu.'],
        [form && 'main form :is(input, select, textarea):not([type=hidden])', 'Isi formulir', f.form ?? 'Lengkapi kolom yang dibutuhkan. Kolom bertanda * wajib diisi.'],
        [form && 'main form button[type=submit]', 'Simpan', 'Klik untuk menyimpan. Perubahan tercatat di log aktivitas.'],
        ['[data-tour="panduan"]', 'Panduan', 'Klik tombol ini kapan saja untuk mengulang penjelasan halaman ini.'],
    ];
};

const cari = (t) => {
    const el = typeof t === 'string' ? document.querySelector(t) : t;
    return el && el.getClientRects().length && getComputedStyle(el).visibility !== 'hidden' ? el : null;
};

function mulai(langkah, { wajib = false, selesai } = {}) {
    // Sidebar tertutup di layar kecil: buka selama tur kalau ada target di dalamnya.
    const bukaSidebar = innerWidth < 1024 && !document.body.hasAttribute('data-sidebar-open')
        && langkah.some(([t]) => typeof t === 'string' && document.querySelector(`aside ${t}`));
    if (bukaSidebar) document.body.setAttribute('data-sidebar-open', '');

    // Target dicari setelah sidebar terbuka; langkah dengan target yang tidak ada dibuang.
    // Elemen yang sama tidak disorot dua kali (langkah khusus fitur menang atas langkah umum).
    const prosesLangkah = () => {
        const dipakai = new Set();
        return langkah.filter(([t, judul]) => {
            const el = t === null ? null : cari(t);
            if (!judul || (t !== null && (!el || dipakai.has(el)))) return false;
            dipakai.add(el);
            return true;
        });
    };

    const root = document.createElement('div');
    root.className = 'fixed inset-0 z-[10000]';
    root.innerHTML = `
        <div data-sorot class="pointer-events-none absolute rounded-xl ring-4 ring-white/90 shadow-[0_0_0_9999px_rgba(15,23,42,0.55)] transition-all duration-200"></div>
        <div data-kartu role="dialog" aria-modal="true" aria-labelledby="panduan-judul"
            class="absolute w-80 max-w-[calc(100vw-16px)] rounded-2xl bg-white p-5 shadow-2xl transition-[top,left] duration-200">
            <h2 id="panduan-judul" class="text-base font-bold text-admin-heading"></h2>
            <p data-isi class="mt-1.5 text-sm leading-relaxed text-admin-text"></p>
            <p data-hitung class="mt-3 text-right text-xs text-admin-text"></p>
            <div class="mt-3 flex items-center justify-between gap-2">
                <button type="button" data-lewati class="text-sm font-semibold text-admin-text hover:text-admin-heading">Lewati tur</button>
                <span class="ml-auto flex gap-2">
                    <button type="button" data-kembali class="rounded-lg border border-admin-border px-3 py-2 text-sm font-semibold text-admin-heading hover:bg-admin-body">Kembali</button>
                    <button type="button" data-lanjut class="rounded-lg bg-admin px-4 py-2 text-sm font-semibold text-white hover:bg-admin-dark"></button>
                </span>
            </div>
        </div>`;
    const $ = (s) => root.querySelector(s);
    const sorot = $('[data-sorot]');
    const kartu = $('[data-kartu]');
    if (wajib) $('[data-lewati]').remove();

    let daftar = [];
    let i = 0;

    const posisi = () => {
        const [t] = daftar[i];
        const el = t && cari(t);
        const k = kartu.getBoundingClientRect();
        const jepit = (v, max) => Math.max(8, Math.min(v, max - 8));
        if (!el) {
            sorot.style.cssText = `top:50%;left:50%;width:0;height:0;`;
            kartu.style.top = `${(innerHeight - k.height) / 2}px`;
            kartu.style.left = `${(innerWidth - k.width) / 2}px`;
            return;
        }
        const r = el.getBoundingClientRect();
        const p = 6;
        sorot.style.cssText = `top:${r.top - p}px;left:${r.left - p}px;width:${r.width + p * 2}px;height:${r.height + p * 2}px;`;
        const g = 16;
        let top;
        let left;
        if (r.right + g + k.width <= innerWidth) [top, left] = [r.top, r.right + g];
        else if (r.left - g - k.width >= 0) [top, left] = [r.top, r.left - g - k.width];
        else if (r.bottom + g + k.height <= innerHeight) [top, left] = [r.bottom + g, r.left];
        else [top, left] = [r.top - g - k.height, r.left];
        kartu.style.top = `${jepit(top, innerHeight - k.height)}px`;
        kartu.style.left = `${jepit(left, innerWidth - k.width)}px`;
    };

    const tampil = () => {
        const [t, judul, isi] = daftar[i];
        cari(t ?? null)?.scrollIntoView({ block: 'nearest' });
        $('#panduan-judul').textContent = judul;
        $('[data-isi]').textContent = isi;
        $('[data-hitung]').textContent = `Langkah ${i + 1} dari ${daftar.length}`;
        $('[data-kembali]').hidden = i === 0;
        $('[data-lanjut]').textContent = i === daftar.length - 1 ? (wajib ? 'Mengerti, mulai' : 'Selesai') : 'Lanjut';
        posisi();
        $('[data-lanjut]').focus();
    };

    const tutup = (tuntas) => {
        root.remove();
        removeEventListener('resize', posisi);
        removeEventListener('scroll', posisi, true);
        document.removeEventListener('keydown', tombol);
        if (bukaSidebar) document.body.removeAttribute('data-sidebar-open');
        // Tur biasa: dilewati pun dianggap sudah dilihat. Tur wajib: hanya kalau tuntas.
        if (tuntas || !wajib) selesai?.();
    };

    const geser = (d) => {
        if (i + d >= daftar.length) return tutup(true);
        i = Math.max(0, i + d);
        tampil();
    };

    function tombol(e) {
        if (e.key === 'Escape' && !wajib) tutup(false);
        else if (e.key === 'ArrowRight') geser(1);
        else if (e.key === 'ArrowLeft') geser(-1);
        else if (e.key === 'Tab') {
            // Fokus tetap di dalam kartu.
            const f = [...kartu.querySelectorAll('button:not([hidden])')];
            if (!f.includes(document.activeElement)) return;
            const n = (f.indexOf(document.activeElement) + (e.shiftKey ? -1 : 1) + f.length) % f.length;
            e.preventDefault();
            f[n].focus();
        }
    }

    $('[data-lanjut]').onclick = () => geser(1);
    $('[data-kembali]').onclick = () => geser(-1);
    $('[data-lewati]')?.addEventListener('click', () => tutup(false));
    addEventListener('resize', posisi);
    addEventListener('scroll', posisi, true);
    document.addEventListener('keydown', tombol);
    document.body.append(root);

    // Tunggu animasi sidebar (200ms) sebelum mengukur posisi target.
    setTimeout(() => {
        daftar = prosesLangkah();
        if (daftar.length) tampil();
        else tutup(true);
    }, bukaSidebar ? 220 : 0);
}

// Alur pengenalan + fitur dashboard (langkah dashboard hilang sendiri di halaman lain), tombol Panduan tetap terakhir.
const turPengenalan = () => {
    const l = pengenalan[cfg.peran]();
    return [...l.slice(0, -1), ...fitur.dashboard.ekstra, l.at(-1)];
};

if (cfg) {
    const kunci = `panduan:${cfg.uid}:${cfg.halaman}`;
    const tandai = () => localStorage.setItem(kunci, '1');
    const turHalaman = () => mulai(cfg.halaman === 'dashboard' ? turPengenalan() : halaman(), { selesai: tandai });

    document.querySelector('[data-panduan-buka]')?.addEventListener('click', turHalaman);

    if (cfg.wajib) {
        mulai(turPengenalan(), {
            wajib: true,
            selesai: () => {
                tandai();
                fetch(cfg.selesai, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, Accept: 'application/json' },
                });
            },
        });
    } else if (!localStorage.getItem(kunci)) {
        // DataTables dirender saat document ready; beri jeda agar kolom cari sudah ada.
        setTimeout(turHalaman, 400);
    }
}
