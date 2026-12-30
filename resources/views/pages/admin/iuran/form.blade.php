@extends('layouts.admin')

@section('title')
    {{ $iuran->exists ? 'Ubah' : 'Catat' }} Iuran
@endsection

@section('content')
    @php
        $field = 'block w-full rounded-lg border border-admin-border bg-white px-3.5 py-2.5 text-sm outline-none transition focus:border-admin focus:ring-4 focus:ring-admin/10';
        $label = 'mb-1.5 block text-sm font-semibold text-admin-heading';
        // Setelah galat validasi, semua centang kosong berarti old('bulan') tidak ada: jangan kembali ke isi database.
        $dipilih = old('bulan', session()->hasOldInput() ? [] : ($iuran->bulan ?? []));
        $sekarang = (int) old('tahun', $iuran->tahun) === now()->year ? now()->month : 12;
    @endphp

    <form action="{{ $iuran->exists ? route('iuran.update', $iuran->id) : route('iuran.store') }}" method="POST" enctype="multipart/form-data"
        class="mx-auto flex w-full max-w-3xl flex-col gap-5" data-form-iuran data-tarif="{{ \App\Models\Iuran::TARIF }}" data-bulan-lama="{{ json_encode($iuran->bulan ?? []) }}" data-jumlah-lama="{{ nominal($iuran->jumlah) }}">
        @csrf
        @if ($iuran->exists)
            @method('PUT')
        @endif

        <header class="flex items-center gap-3">
            <a href="{{ route('iuran.index', ['tahun' => $iuran->tahun]) }}" title="Kembali"
                class="grid size-9 place-items-center rounded-lg border border-admin-border bg-white text-admin-text hover:text-admin-heading">
                <span class="material-symbols-outlined text-[18px]!" aria-hidden="true">arrow_back</span>
            </a>
            <span class="grid size-11 place-items-center rounded-xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-200">
                <span class="material-symbols-outlined text-[22px]!" aria-hidden="true">edit_calendar</span>
            </span>
            <div>
                <h1 class="text-xl font-bold tracking-tight">{{ $iuran->exists ? 'Ubah iuran ' . $iuran->nama : 'Catat iuran' }}</h1>
                <p class="text-sm text-admin-text">Centang bulan-bulan yang sudah dibayar.</p>
            </div>
        </header>

        <section class="grid gap-4 rounded-2xl border border-admin-border bg-white p-5 sm:grid-cols-[1fr_140px]">
            <div>
                <label for="data_anggota_id" class="{{ $label }}">Anggota <span class="text-danger-500">*</span></label>
                <select name="data_anggota_id" id="data_anggota_id" class="{{ $field }}" data-cari="— Cari nama anggota —">
                    <option value="">— Belum tertaut ke data anggota —</option>
                    @foreach ($anggota as $a)
                        <option value="{{ $a->id }}" data-sub="{{ $a->wilayah }}" @selected(old('data_anggota_id', $iuran->data_anggota_id) == $a->id)>{{ $a->nama }}</option>
                    @endforeach
                </select>
                @if (! $iuran->data_anggota_id)
                    <div class="mt-2" data-nama-manual>
                        <input name="nama" value="{{ old('nama', $iuran->nama) }}" placeholder="Nama (bila belum ada di data anggota)" class="{{ $field }}">
                        @if ($iuran->exists)
                            <p class="mt-1 text-xs text-amber-700">Data lama ini belum tertaut. Pilih anggotanya di atas supaya statusnya ikut terhitung.</p>
                        @endif
                    </div>
                @endif
            </div>
            <div>
                <label for="tahun" class="{{ $label }}">Tahun</label>
                <input type="number" name="tahun" id="tahun" value="{{ old('tahun', $iuran->tahun) }}" min="2000" max="2100" required class="{{ $field }}">
            </div>
        </section>

        <section class="rounded-2xl border border-admin-border bg-white p-5">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-sm font-bold">Bulan yang sudah dibayar</h2>
                <div class="flex gap-1.5 text-xs font-semibold">
                    <button type="button" data-pilih-bulan="{{ $sekarang }}" class="rounded-lg bg-admin-light px-2.5 py-1.5 text-admin hover:bg-admin hover:text-white">s.d. {{ \App\Models\Iuran::BULAN[$sekarang] }}</button>
                    <button type="button" data-pilih-bulan="12" class="rounded-lg bg-admin-light px-2.5 py-1.5 text-admin hover:bg-admin hover:text-white">Setahun</button>
                    <button type="button" data-pilih-bulan="0" class="rounded-lg px-2.5 py-1.5 text-admin-text hover:bg-admin-body">Kosongkan</button>
                </div>
            </div>
            <div class="grid grid-cols-3 gap-2 sm:grid-cols-4 md:grid-cols-6">
                @foreach (\App\Models\Iuran::BULAN as $no => $nm)
                    <label class="group relative flex cursor-pointer flex-col items-center gap-1 rounded-xl border-2 border-admin-border px-2 py-3 text-center transition
                        hover:border-emerald-300 has-checked:border-emerald-500 has-checked:bg-emerald-50">
                        <input type="checkbox" name="bulan[]" value="{{ $no }}" @checked(in_array($no, $dipilih)) class="peer sr-only">
                        <span class="grid size-6 place-items-center rounded-full border-2 border-admin-border text-transparent transition peer-checked:border-emerald-500 peer-checked:bg-emerald-500 peer-checked:text-white">
                            <span class="material-symbols-outlined text-[16px]!" aria-hidden="true">check</span>
                        </span>
                        <span class="text-sm font-semibold text-admin-heading">{{ $nm }}</span>
                        @if ($no === $sekarang && $sekarang !== 12)
                            <span class="absolute -top-2 rounded-full bg-admin px-1.5 text-[9px] font-bold uppercase text-white">bulan ini</span>
                        @endif
                    </label>
                @endforeach
            </div>
            <p class="mt-3 text-xs text-admin-text"><b class="text-admin-heading" data-ringkas>0 bulan</b> dipilih</p>
        </section>

        <section class="grid gap-4 rounded-2xl border border-admin-border bg-white p-5 sm:grid-cols-2">
            <div>
                <label for="jumlah" class="{{ $label }}">Nominal dibayar</label>
                <div class="flex items-center rounded-lg border border-admin-border focus-within:border-admin focus-within:ring-4 focus-within:ring-admin/10">
                    <span class="pl-3.5 text-sm font-semibold text-admin-text">Rp</span>
                    <input type="text" inputmode="numeric" data-rupiah name="jumlah" id="jumlah" value="{{ old('jumlah', $iuran->exists ? nominal($iuran->jumlah) : '') }}"
                        class="w-full bg-transparent px-2 py-2.5 text-sm outline-none">
                </div>
                <p class="mt-1 text-xs text-admin-text">Terisi otomatis {{ rupiah(\App\Models\Iuran::TARIF) }} × jumlah bulan; boleh diubah.</p>
            </div>
            <div>
                <label for="catatan" class="{{ $label }}">Catatan</label>
                <textarea name="catatan" id="catatan" rows="2" class="{{ $field }}" placeholder="Opsional">{{ old('catatan', $iuran->catatan) }}</textarea>
            </div>
        </section>

        <section class="flex flex-col gap-4 rounded-2xl border border-admin-border bg-white p-5">
            @include('pages.admin.partials.photo-picker', [
                'name' => 'bukti', 'label' => $iuran->bukti ? 'Tambah Foto Bukti' : 'Foto Bukti Pembayaran', 'shape' => 'wide', 'kelas' => '',
                'hint' => 'Foto bukti transfer atau kwitansi (JPG/PNG/WebP, maks. 5 MB). Wajib setiap ada bulan atau nominal yang bertambah.',
            ])
            @error('bukti')
                <p class="text-sm font-semibold text-danger-600">{{ $message }}</p>
            @enderror
            @if ($iuran->bukti)
                <div>
                    <h2 class="mb-2 text-sm font-bold">Bukti tersimpan</h2>
                    <ul class="flex flex-wrap gap-3">
                        @foreach ($iuran->daftarBukti() as $path => $url)
                            <li class="flex w-32 flex-col gap-1.5">
                                <a href="{{ $url }}" target="_blank" rel="noopener" title="Buka bukti {{ $loop->iteration }}"
                                    class="block overflow-hidden rounded-lg ring-1 ring-admin-border hover:ring-admin">
                                    <img src="{{ $url }}" alt="Bukti pembayaran {{ $loop->iteration }}" loading="lazy" class="aspect-video w-full object-cover">
                                </a>
                                <label class="flex cursor-pointer items-center gap-1.5 text-xs text-danger-600">
                                    <input type="checkbox" name="hapus_bukti[]" value="{{ $path }}" @checked(in_array($path, (array) old('hapus_bukti', [])))> Hapus foto ini
                                </label>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </section>

        <div class="flex flex-wrap items-center justify-between gap-3">
            @if ($iuran->exists)
                <button type="submit" form="hapus-iuran" data-konfirmasi-judul="Hapus data iuran {{ $iuran->nama }}?"
                    data-konfirmasi="Catatan iuran tahun {{ $iuran->tahun }} beserta foto buktinya akan dihapus."
                    class="rounded-lg px-3 py-2 text-sm font-semibold text-danger-600 hover:bg-danger-50">Hapus data iuran</button>
            @else
                <span></span>
            @endif
            <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-admin px-6 py-2.5 text-sm font-semibold text-white shadow-md shadow-admin/30 hover:bg-admin-dark">
                <span class="material-symbols-outlined text-[18px]!" aria-hidden="true">save</span> Simpan
            </button>
        </div>
    </form>

    @if ($iuran->exists)
        <form id="hapus-iuran" action="{{ route('iuran.destroy', $iuran->id) }}" method="POST" class="hidden">
            @csrf
            @method('DELETE')
        </form>
    @endif
@endsection

@push('addon-script')
    <script>
        (() => {
            const form = document.querySelector('[data-form-iuran]');
            const kotak = [...form.querySelectorAll('input[name="bulan[]"]')];
            const jumlah = form.querySelector('[name=jumlah]');
            const tarif = +form.dataset.tarif;
            const bukti = form.querySelector('[name=bukti]');
            const hapusBukti = [...form.querySelectorAll('[name="hapus_bukti[]"]')];
            const bulanLama = JSON.parse(form.dataset.bulanLama);
            // Sama dengan aturan server: bulan/nominal bertambah, atau semua bukti lama dihapus.
            const wajibBukti = () => {
                const dipilih = kotak.filter((k) => k.checked);
                bukti.required = dipilih.some((k) => !bulanLama.includes(+k.value))
                    || +jumlah.value.replace(/\D/g, '') > +form.dataset.jumlahLama
                    || (dipilih.length > 0 && hapusBukti.length > 0 && hapusBukti.every((h) => h.checked));
            };
            hapusBukti.forEach((h) => h.addEventListener('change', wajibBukti));
            let diubahManual = jumlah.value !== '';
            jumlah.addEventListener('input', () => { diubahManual = true; wajibBukti(); });
            const perbarui = () => {
                const n = kotak.filter((k) => k.checked).length;
                form.querySelector('[data-ringkas]').textContent = `${n} bulan`;
                if (!diubahManual) {
                    jumlah.value = n ? (n * tarif).toLocaleString('id-ID') : '';
                }
                wajibBukti();
            };
            kotak.forEach((k) => k.addEventListener('change', () => { diubahManual = false; perbarui(); }));
            form.querySelectorAll('[data-pilih-bulan]').forEach((b) => b.addEventListener('click', () => {
                kotak.forEach((k) => (k.checked = +k.value <= +b.dataset.pilihBulan));
                diubahManual = false;
                perbarui();
            }));
            // Pilih anggota → kolom nama manual tidak perlu
            const manual = form.querySelector('[data-nama-manual]');
            const pilih = form.querySelector('[name=data_anggota_id]');
            const sinkron = () => manual && (manual.hidden = !!pilih.value);
            pilih.addEventListener('change', sinkron);
            sinkron();
            perbarui();
        })();
    </script>
@endpush
