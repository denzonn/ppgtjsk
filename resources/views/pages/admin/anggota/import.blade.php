@extends('layouts.admin')

@section('title')
    Import Data Anggota
@endsection

@push('addon-style')
    <style>
        @keyframes import-garis { to { background-position: 40px 0; } }
        .import-garis {
            background-image: linear-gradient(45deg, rgb(255 255 255 / .22) 25%, transparent 25%, transparent 50%, rgb(255 255 255 / .22) 50%, rgb(255 255 255 / .22) 75%, transparent 75%);
            background-size: 40px 40px;
            animation: import-garis 1s linear infinite;
        }
        @keyframes import-muncul { from { opacity: 0; transform: translateY(8px); } }
        .import-muncul { animation: import-muncul .3s ease-out; }
    </style>
@endpush

@section('content')
    @php
        $kolom = ['NAMA LENGKAP', 'NIK', 'JENIS KELAMIN', 'TEMPAT LAHIR', 'TANGGAL LAHIR', 'NO HP', 'EMAIL', 'ALAMAT', 'KELOMPOK',
            'STATUS TINGGAL', 'DOMISILI', 'PENDIDIKAN TERAKHIR', 'PEKERJAAN', 'STATUS PERNIKAHAN', 'KEANGGOTAAN', 'GOLONGAN DARAH',
            'RHESUS', 'BERSEDIA DONOR', 'NAMA AYAH', 'NAMA IBU', 'TAHUN LKPD/LKPL/LKPA/TOT'];
        $langkah = [['description', 'Siapkan file'], ['upload_file', 'Unggah'], ['fact_check', 'Periksa'], ['rocket_launch', 'Import']];
    @endphp

    <div class="mx-auto flex w-full max-w-5xl flex-col gap-6" data-import
        data-baca="{{ route('data-anggota.import.baca') }}" data-simpan="{{ route('data-anggota.import.simpan') }}">

        {{-- Judul --}}
        <header class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <a href="{{ route('data-anggota.index') }}" title="Kembali ke Data Anggota"
                    class="grid size-9 place-items-center rounded-lg border border-admin-border bg-white text-admin-text hover:text-admin-heading">
                    <span class="material-symbols-outlined text-[18px]!" aria-hidden="true">arrow_back</span>
                </a>
                <span class="grid size-11 place-items-center rounded-xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-600/15">
                    <span class="material-symbols-outlined text-[22px]!" aria-hidden="true">upload_file</span>
                </span>
                <div>
                    <h1 class="text-xl font-bold tracking-tight">Import Data Anggota</h1>
                    <p class="text-sm text-admin-text">Masukkan banyak anggota sekaligus dari file Excel. Data yang sudah ada tidak dibuat dobel.</p>
                </div>
            </div>
        </header>

        {{-- Stepper --}}
        <ol class="grid grid-cols-4 gap-2 rounded-2xl border border-admin-border bg-white p-2" data-langkah>
            @foreach ($langkah as [$ik, $label])
                <li data-langkah-ke="{{ $loop->iteration }}"
                    class="group flex items-center gap-2.5 rounded-xl px-3 py-2.5 text-sm font-medium text-admin-text transition-colors data-[aktif]:bg-admin-light data-[aktif]:font-semibold data-[aktif]:text-admin data-[selesai]:text-emerald-700">
                    <span class="grid size-8 shrink-0 place-items-center rounded-full bg-admin-body transition-colors group-data-[aktif]:bg-admin group-data-[aktif]:text-white group-data-[selesai]:bg-emerald-500 group-data-[selesai]:text-white">
                        <span class="material-symbols-outlined text-[17px]!" aria-hidden="true">{{ $ik }}</span>
                    </span>
                    <span class="hidden sm:inline">{{ $label }}</span>
                </li>
            @endforeach
        </ol>

        {{-- 1 & 2: format + unggah --}}
        <div class="grid gap-4 lg:grid-cols-5" data-tahap="unggah">
            <section class="flex flex-col gap-4 rounded-2xl border border-admin-border bg-white p-5 lg:col-span-2">
                <div>
                    <h2 class="flex items-center gap-2 text-base font-bold"><span class="grid size-6 place-items-center rounded-full bg-admin text-xs text-white">1</span> Siapkan file</h2>
                    <p class="mt-1 text-sm text-admin-text">Unduh contoh format, isi datanya, lalu unggah. Hanya <b class="text-admin-heading">Nama Lengkap</b> yang wajib.</p>
                </div>
                <a href="{{ asset('templates/format-import-anggota.xlsx') }}" download
                    class="group flex items-center gap-3 rounded-xl border border-emerald-200 bg-emerald-50/60 p-3 transition hover:border-emerald-400 hover:bg-emerald-50">
                    <span class="grid size-11 shrink-0 place-items-center rounded-lg bg-emerald-600 font-mono text-[11px] font-bold text-white">XLSX</span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-sm font-semibold text-admin-heading">format-import-anggota.xlsx</span>
                        <span class="block text-xs text-admin-text">Berisi contoh, pilihan dropdown, dan petunjuk</span>
                    </span>
                    <span class="material-symbols-outlined text-[20px]! text-emerald-600 transition-transform group-hover:translate-y-0.5" aria-hidden="true">download</span>
                </a>
                <p class="flex gap-2 rounded-lg bg-admin-body p-3 text-xs leading-relaxed text-admin-text">
                    <span class="material-symbols-outlined text-[16px]! text-admin" aria-hidden="true">info</span>
                    Format pendataan jemaat lama (seperti <i>Database Lampiran.xlsx</i>) juga bisa langsung diunggah tanpa diubah.
                </p>
                <details class="group text-xs">
                    <summary class="flex cursor-pointer list-none items-center gap-1 font-semibold text-admin-text hover:text-admin-heading [&::-webkit-details-marker]:hidden">
                        <span class="material-symbols-outlined text-[16px]! transition-transform group-open:rotate-90" aria-hidden="true">chevron_right</span> Kolom yang dikenali
                    </summary>
                    <div class="mt-2 flex flex-wrap gap-1">
                        @foreach ($kolom as $k)
                            <span class="rounded-md px-1.5 py-0.5 font-mono text-[10px] {{ $loop->first ? 'bg-danger-50 font-bold text-danger-700' : 'bg-admin-body text-admin-text' }}">{{ $k }}</span>
                        @endforeach
                    </div>
                    @if ($kelompok->isNotEmpty())
                        <p class="mt-2 text-admin-text">Kelompok periode ini: <b class="text-admin-heading">{{ $kelompok->implode(', ') }}</b></p>
                    @endif
                </details>
            </section>

            <section class="flex flex-col gap-3 rounded-2xl border border-admin-border bg-white p-5 lg:col-span-3">
                <h2 class="flex items-center gap-2 text-base font-bold"><span class="grid size-6 place-items-center rounded-full bg-admin text-xs text-white">2</span> Unggah file</h2>
                <label data-zona
                    class="group relative flex min-h-56 flex-1 cursor-pointer flex-col items-center justify-center gap-3 rounded-2xl border-2 border-dashed border-admin-border bg-admin-body/40 p-6 text-center transition-colors hover:border-admin/50 hover:bg-admin-light/50 data-[seret]:border-admin data-[seret]:bg-admin-light">
                    <input type="file" accept=".xlsx,.csv" class="sr-only" data-file>
                    <span class="grid size-16 place-items-center rounded-2xl bg-white text-admin shadow-sm ring-1 ring-admin-border transition-transform group-hover:-translate-y-1 group-data-[seret]:scale-110">
                        <span class="material-symbols-outlined text-[32px]!" aria-hidden="true">cloud_upload</span>
                    </span>
                    <span>
                        <span class="block text-sm font-semibold text-admin-heading">Seret file ke sini, atau <span class="text-admin underline underline-offset-2">pilih file</span></span>
                        <span class="mt-1 block text-xs text-admin-text">.xlsx atau .csv · maksimal 10 MB</span>
                    </span>
                </label>
                {{-- Status unggah & baca --}}
                <div data-unggah hidden class="import-muncul rounded-xl border border-admin-border p-3">
                    <div class="flex items-center gap-3">
                        <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-emerald-600 font-mono text-[10px] font-bold text-white">XLS</span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold" data-unggah-nama></p>
                            <p class="text-xs text-admin-text" data-unggah-status>Mengunggah…</p>
                        </div>
                        <span class="font-mono text-xs font-semibold text-admin tabular-nums" data-unggah-persen>0%</span>
                    </div>
                    <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-admin-body">
                        <div class="import-garis h-full w-0 rounded-full bg-admin transition-[width] duration-200" data-unggah-bar></div>
                    </div>
                </div>
                <p data-galat hidden class="import-muncul flex items-start gap-2 rounded-xl bg-danger-50 p-3 text-sm text-danger-700">
                    <span class="material-symbols-outlined text-[18px]!" aria-hidden="true">error</span><span data-galat-isi></span>
                </p>
            </section>
        </div>

        {{-- 3: pratinjau --}}
        <section data-tahap="periksa" hidden class="import-muncul flex flex-col gap-4">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 class="flex items-center gap-2 text-base font-bold"><span class="grid size-6 place-items-center rounded-full bg-admin text-xs text-white">3</span> Periksa hasil baca</h2>
                    <p class="text-sm text-admin-text"><span data-nama-file class="font-semibold text-admin-heading"></span> · belum ada yang disimpan.</p>
                </div>
                <button type="button" data-ganti class="inline-flex items-center gap-1 text-sm font-semibold text-admin-text hover:text-admin-heading">
                    <span class="material-symbols-outlined text-[17px]!" aria-hidden="true">swap_horiz</span> Ganti file
                </button>
            </div>

            <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
                @foreach ([['semua', 'Total baris', 'table_rows', 'bg-admin-ink text-white', 'text-slate-300'],
                    ['baru', 'Anggota baru', 'person_add', 'bg-emerald-50 text-emerald-800 ring-1 ring-emerald-200', 'text-emerald-600'],
                    ['lengkapi', 'Sudah ada · dilengkapi', 'published_with_changes', 'bg-sky-50 text-sky-800 ring-1 ring-sky-200', 'text-sky-600'],
                    ['ganda', 'Ganda di file · dilewati', 'content_copy', 'bg-amber-50 text-amber-800 ring-1 ring-amber-200', 'text-amber-600']] as [$k, $label, $ik, $nada, $nadaIk])
                    <button type="button" data-saring="{{ $k }}"
                        class="flex items-center gap-3 rounded-2xl p-4 text-left transition hover:-translate-y-0.5 hover:shadow-md data-[pilih]:ring-2 data-[pilih]:ring-admin {{ $nada }}">
                        <span class="material-symbols-outlined text-[24px]! {{ $nadaIk }}" aria-hidden="true">{{ $ik }}</span>
                        <span>
                            <span class="block text-2xl font-bold leading-none tabular-nums" data-jumlah="{{ $k }}">0</span>
                            <span class="mt-1 block text-xs opacity-80">{{ $label }}</span>
                        </span>
                    </button>
                @endforeach
            </div>

            <div data-peringatan class="flex flex-col gap-2"></div>

            <div class="overflow-hidden rounded-2xl border border-admin-border bg-white">
                <div class="max-h-[420px] overflow-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="sticky top-0 z-10 bg-admin-body text-xs uppercase tracking-wide text-admin-text">
                            <tr>
                                <th class="px-3 py-2.5 font-semibold">Baris</th>
                                <th class="px-3 py-2.5 font-semibold">Status</th>
                                <th class="px-3 py-2.5 font-semibold">Nama</th>
                                <th class="px-3 py-2.5 font-semibold">Tempat, tgl lahir</th>
                                <th class="px-3 py-2.5 font-semibold">L/P</th>
                                <th class="px-3 py-2.5 font-semibold">Kelompok</th>
                                <th class="px-3 py-2.5 font-semibold">Pendidikan</th>
                                <th class="px-3 py-2.5 font-semibold">Pelatihan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-admin-border" data-tabel></tbody>
                    </table>
                </div>
                <p data-terpotong hidden class="border-t border-admin-border bg-admin-body/50 px-4 py-2 text-xs text-admin-text"></p>
            </div>

            <div class="sticky bottom-4 z-10 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-admin-border bg-white/95 p-4 shadow-lg backdrop-blur">
                <p class="text-sm text-admin-text">Data lama <b class="text-admin-heading">tidak ditimpa</b>, hanya kolom yang masih kosong yang diisi.</p>
                <button type="button" data-mulai
                    class="inline-flex items-center gap-2 rounded-xl bg-admin px-5 py-2.5 text-sm font-semibold text-white shadow-md shadow-admin/30 transition hover:bg-admin-dark disabled:opacity-50">
                    <span class="material-symbols-outlined text-[18px]!" aria-hidden="true">rocket_launch</span>
                    <span data-mulai-label>Import</span>
                </button>
            </div>
        </section>

        {{-- 4: progres --}}
        <section data-tahap="proses" hidden class="import-muncul overflow-hidden rounded-2xl border border-admin-border bg-white">
            <div class="bg-admin-ink p-6 text-white">
                <div class="flex items-end justify-between gap-4">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-400" data-proses-judul>Mengimport data anggota…</p>
                        <p class="mt-1 text-5xl font-bold tabular-nums" data-proses-persen>0%</p>
                    </div>
                    <div class="text-right text-sm text-slate-300">
                        <p class="tabular-nums"><b class="text-white" data-proses-n>0</b> dari <span data-proses-total>0</span> baris</p>
                        <p class="text-xs text-slate-400" data-proses-sisa>menghitung waktu…</p>
                    </div>
                </div>
                <div class="mt-4 h-4 overflow-hidden rounded-full bg-white/10 p-0.5">
                    <div class="import-garis h-full w-0 rounded-full bg-linear-to-r from-[#3b82f6] to-[#aec7f7] transition-[width] duration-500 ease-out data-[selesai]:bg-none data-[selesai]:bg-emerald-400" data-proses-bar></div>
                </div>
            </div>
            <div class="grid grid-cols-3 divide-x divide-admin-border">
                @foreach ([['baru', 'Ditambahkan', 'text-emerald-600'], ['dilengkapi', 'Dilengkapi', 'text-sky-600'], ['dilewati', 'Dilewati', 'text-amber-600']] as [$k, $label, $nada])
                    <div class="p-4 text-center">
                        <p class="text-2xl font-bold tabular-nums {{ $nada }}" data-hasil="{{ $k }}">0</p>
                        <p class="text-xs text-admin-text">{{ $label }}</p>
                    </div>
                @endforeach
            </div>
            <div data-selesai hidden class="import-muncul flex flex-col items-center gap-3 border-t border-admin-border p-6 text-center">
                <span class="grid size-14 place-items-center rounded-full bg-emerald-100 text-emerald-600">
                    <span class="material-symbols-outlined text-[30px]!" aria-hidden="true">task_alt</span>
                </span>
                <p class="text-base font-bold">Import selesai</p>
                <p class="max-w-md text-sm text-admin-text">Cek panel <b>kemungkinan data ganda</b> di halaman Data Anggota untuk menggabungkan nama yang mirip.</p>
                <div class="flex gap-2">
                    <a href="{{ route('data-anggota.index') }}" class="rounded-lg bg-admin px-4 py-2 text-sm font-semibold text-white hover:bg-admin-dark">Lihat Data Anggota</a>
                    <a href="{{ route('data-anggota.import') }}" class="rounded-lg border border-admin-border px-4 py-2 text-sm font-semibold hover:bg-admin-body">Import file lain</a>
                </div>
            </div>
            <div data-gagal hidden class="import-muncul flex flex-wrap items-center justify-between gap-3 border-t border-danger-200 bg-danger-50 p-4 text-sm text-danger-700">
                <span data-gagal-isi></span>
                <button type="button" data-lanjut class="rounded-lg bg-danger-600 px-4 py-2 font-semibold text-white hover:bg-danger-700">Coba lanjutkan</button>
            </div>
        </section>
    </div>
@endsection

@push('addon-script')
    <script>
        (() => {
            const root = document.querySelector('[data-import]');
            const $ = (s) => root.querySelector(s);
            const csrf = document.querySelector('meta[name=csrf-token]').content;
            const tahap = (nama) => root.querySelectorAll('[data-tahap]').forEach((el) => (el.hidden = el.dataset.tahap !== nama));
            const langkah = (n) => root.querySelectorAll('[data-langkah-ke]').forEach((el) => {
                el.toggleAttribute('data-aktif', +el.dataset.langkahKe === n);
                el.toggleAttribute('data-selesai', +el.dataset.langkahKe < n);
            });
            const galat = (pesan) => {
                $('[data-galat]').hidden = !pesan;
                $('[data-galat-isi]').textContent = pesan || '';
            };
            const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => `&#${c.charCodeAt(0)};`);
            const angka = (n) => n.toLocaleString('id-ID');
            let hasil = null;
            let saring = 'semua';
            langkah(1);

            // ---- Unggah & baca ----
            const zona = $('[data-zona]');
            const input = $('[data-file]');
            ['dragenter', 'dragover'].forEach((e) => zona.addEventListener(e, (ev) => { ev.preventDefault(); zona.setAttribute('data-seret', ''); }));
            ['dragleave', 'drop'].forEach((e) => zona.addEventListener(e, () => zona.removeAttribute('data-seret')));
            zona.addEventListener('drop', (e) => { e.preventDefault(); if (e.dataTransfer.files[0]) unggah(e.dataTransfer.files[0]); });
            input.addEventListener('change', () => input.files[0] && unggah(input.files[0]));

            function unggah(file) {
                galat('');
                langkah(2);
                $('[data-unggah]').hidden = false;
                $('[data-unggah-nama]').textContent = `${file.name} · ${Math.max(1, Math.round(file.size / 1024))} KB`;
                const bar = $('[data-unggah-bar]');
                const status = (teks, persen) => {
                    $('[data-unggah-status]').textContent = teks;
                    $('[data-unggah-persen]').textContent = `${persen}%`;
                    bar.style.width = `${persen}%`;
                };
                status('Mengunggah…', 0);

                const form = new FormData();
                form.append('file', file);
                const xhr = new XMLHttpRequest();
                xhr.open('POST', root.dataset.baca);
                xhr.setRequestHeader('X-CSRF-TOKEN', csrf);
                xhr.setRequestHeader('Accept', 'application/json');
                xhr.responseType = 'json';
                xhr.upload.onprogress = (e) => e.lengthComputable && status('Mengunggah…', Math.round((e.loaded / e.total) * 90));
                xhr.upload.onload = () => status('Membaca isi file…', 95);
                xhr.onload = () => {
                    const r = xhr.response || {};
                    if (xhr.status !== 200) {
                        status('Gagal', 0);
                        input.value = '';
                        return galat(r.message || Object.values(r.errors || {})[0]?.[0] || 'File tidak bisa dibaca.');
                    }
                    status('Selesai dibaca', 100);
                    hasil = { ...r, file: file.name };
                    tampilPratinjau();
                };
                xhr.onerror = () => { status('Gagal', 0); galat('Koneksi terputus saat mengunggah.'); };
                xhr.send(form);
            }

            // ---- Pratinjau ----
            const label = { baru: ['Baru', 'bg-emerald-100 text-emerald-700'], lengkapi: ['Dilengkapi', 'bg-sky-100 text-sky-700'], ganda: ['Ganda', 'bg-amber-100 text-amber-700'] };
            function tampilPratinjau() {
                langkah(3);
                tahap('periksa');
                $('[data-nama-file]').textContent = hasil.file;
                const r = hasil.ringkas;
                const jumlah = { semua: hasil.total, baru: r.baru || 0, lengkapi: r.lengkapi || 0, ganda: r.ganda || 0 };
                Object.entries(jumlah).forEach(([k, v]) => ($(`[data-jumlah="${k}"]`).textContent = angka(v)));
                const masuk = jumlah.baru + jumlah.lengkapi;
                $('[data-mulai-label]').textContent = `Import ${angka(masuk)} data`;
                $('[data-mulai]').disabled = masuk === 0;

                const peringatan = [];
                if (hasil.kelompokBaru.length) {
                    peringatan.push(['bg-amber-50 text-amber-800 ring-amber-200', 'diversity_3', `Kelompok <b>${hasil.kelompokBaru.map(esc).join(', ')}</b> belum ada di menu Kelompok periode ini. Data tetap disimpan; tambahkan kelompoknya atau pindahkan anggotanya nanti.`]);
                }
                if (hasil.diabaikan.length) {
                    peringatan.push(['bg-slate-50 text-slate-700 ring-slate-200', 'visibility_off', `Kolom tidak dikenali dan diabaikan: ${hasil.diabaikan.map((k) => `<code class="rounded bg-white px-1">${esc(k)}</code>`).join(' ')}`]);
                }
                $('[data-peringatan]').innerHTML = peringatan.map(([w, ik, t]) =>
                    `<p class="flex items-start gap-2 rounded-xl p-3 text-sm ring-1 ${w}"><span class="material-symbols-outlined text-[18px]!">${ik}</span><span>${t}</span></p>`).join('');
                isiTabel();
            }

            function isiTabel() {
                root.querySelectorAll('[data-saring]').forEach((b) => b.toggleAttribute('data-pilih', b.dataset.saring === saring));
                const baris = hasil.baris.filter((b) => saring === 'semua' || b.status === saring);
                $('[data-tabel]').innerHTML = baris.map((b) => `
                    <tr class="${b.status === 'ganda' ? 'bg-amber-50/50 text-admin-text' : 'hover:bg-admin-body/40'}">
                        <td class="px-3 py-2 font-mono text-xs text-admin-text">${b.baris}</td>
                        <td class="px-3 py-2"><span class="rounded-full px-2 py-0.5 text-[11px] font-semibold ${label[b.status][1]}">${label[b.status][0]}</span></td>
                        <td class="px-3 py-2 font-semibold text-admin-heading">${esc(b.nama)}</td>
                        <td class="px-3 py-2 text-xs">${esc(b.lahir) || '<span class="text-slate-300">—</span>'}</td>
                        <td class="px-3 py-2 text-xs">${b.jk ? (b.jk === 'Perempuan' ? 'P' : 'L') : '—'}</td>
                        <td class="px-3 py-2 text-xs">${esc(b.kelompok) || '—'}</td>
                        <td class="px-3 py-2 text-xs">${esc(b.pendidikan) || '—'}</td>
                        <td class="px-3 py-2 text-xs">${esc(b.pelatihan) || '—'}</td>
                    </tr>`).join('') || '<tr><td colspan="8" class="px-3 py-8 text-center text-sm text-admin-text">Tidak ada baris.</td></tr>';
                const terpotong = hasil.total > hasil.baris.length;
                $('[data-terpotong]').hidden = !terpotong;
                $('[data-terpotong]').textContent = `Pratinjau menampilkan ${angka(hasil.baris.length)} baris pertama dari ${angka(hasil.total)}. Semua baris tetap diimport.`;
            }
            root.querySelectorAll('[data-saring]').forEach((b) => b.addEventListener('click', () => { saring = b.dataset.saring; isiTabel(); }));
            $('[data-ganti]').addEventListener('click', () => { input.value = ''; tahap('unggah'); langkah(1); $('[data-unggah]').hidden = true; });

            // ---- Import per potongan ----
            const total = { baru: 0, dilengkapi: 0, dilewati: 0 };
            let mulai = 0;
            let waktuMulai = 0;
            $('[data-mulai]').addEventListener('click', () => {
                langkah(4);
                tahap('proses');
                $('[data-proses-total]').textContent = angka(hasil.total);
                waktuMulai = performance.now();
                jalankan();
            });
            $('[data-lanjut]').addEventListener('click', () => { $('[data-gagal]').hidden = true; jalankan(); });

            async function jalankan() {
                try {
                    while (true) {
                        const res = await fetch(root.dataset.simpan, {
                            method: 'POST',
                            headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json', 'Content-Type': 'application/json' },
                            body: JSON.stringify({ token: hasil.token, mulai }),
                        });
                        const r = await res.json().catch(() => ({}));
                        if (!res.ok) throw new Error(r.message || `Server menolak (${res.status}).`);
                        mulai += r.diproses;
                        Object.keys(total).forEach((k) => (total[k] += r.hitung[k] || 0));
                        progres(r.selesai);
                        if (r.selesai) return;
                    }
                } catch (e) {
                    $('[data-gagal]').hidden = false;
                    $('[data-gagal-isi]').textContent = `${e.message} Baris yang sudah tersimpan aman; klik untuk melanjutkan dari baris ${mulai + 1}.`;
                }
            }

            function progres(selesai) {
                const persen = Math.round((mulai / hasil.total) * 100);
                $('[data-proses-persen]').textContent = `${persen}%`;
                $('[data-proses-n]').textContent = angka(mulai);
                $('[data-proses-bar]').style.width = `${persen}%`;
                Object.entries(total).forEach(([k, v]) => ($(`[data-hasil="${k}"]`).textContent = angka(v)));
                const detik = ((performance.now() - waktuMulai) / mulai) * (hasil.total - mulai) / 1000;
                $('[data-proses-sisa]').textContent = selesai ? 'selesai' : `± ${Math.max(1, Math.ceil(detik))} detik lagi`;
                if (selesai) {
                    $('[data-proses-judul]').textContent = 'Semua data sudah diproses';
                    $('[data-proses-bar]').classList.remove('import-garis');
                    $('[data-proses-bar]').setAttribute('data-selesai', '');
                    $('[data-selesai]').hidden = false;
                    root.querySelector('[data-langkah-ke="4"]').setAttribute('data-selesai', '');
                }
            }
        })();
    </script>
@endpush
