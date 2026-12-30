@extends('layouts.admin')

@section('title', $data ? 'Ubah Layanan Unit Usaha' : 'Tambah Layanan Unit Usaha')

@section('content')
    {{-- Form tambah/ubah layanan unit usaha. $data = null saat tambah. --}}
    <x-admin.form :kembali="route('unit-usaha.index')" label="Unit Usaha" :judul="$data ? 'Ubah Layanan' : 'Tambah Layanan'" lebar="6xl">
        <form action="{{ $data ? route('unit-usaha.update', $data->id) : route('unit-usaha.store') }}" method="POST" enctype="multipart/form-data"
            class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
            @csrf
            @if ($data) @method('put') @endif

            <div class="f-kartu lg:col-span-8">
                <fieldset class="flex flex-col gap-2">
                    <legend class="mb-2 text-xs font-semibold text-admin-heading">Jenis layanan <span class="f-wajib">*</span></legend>
                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-3">
                        @foreach (\App\Models\UnitUsaha::JENIS as $k => [$label, $ikon])
                            <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-admin-border bg-white p-3 text-sm font-semibold text-admin-heading transition-colors has-checked:border-ink-500 has-checked:bg-ink-50">
                                <input type="radio" name="jenis" value="{{ $k }}" @checked(old('jenis', $data?->jenis ?? 'jasa') === $k) class="size-4 accent-[var(--color-ink-500)]" required>
                                <span class="material-symbols-outlined text-[18px]! text-ink-500">{{ $ikon }}</span>{{ $label }}
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                <label class="f-label">
                    <span>Nama layanan <span class="f-wajib">*</span></span>
                    <input type="text" name="nama" value="{{ old('nama', $data?->nama) }}" maxlength="100" class="f-input" placeholder="mis. Sewa Sound System, Jasa Dokumentasi, Kaos PPGT" required>
                </label>

                <label class="f-label">
                    <span>Ringkasan <span class="f-wajib">*</span> <span class="font-normal text-slate-400">(1–2 kalimat, tampil di kartu)</span></span>
                    <input type="text" name="ringkasan" value="{{ old('ringkasan', $data?->ringkasan) }}" maxlength="200" class="f-input" placeholder="mis. Sound system lengkap untuk ibadah, acara keluarga, dan pesta." required>
                </label>

                <label class="f-label">
                    <span>Penjelasan lengkap <span class="font-normal text-slate-400">(opsional)</span></span>
                    <textarea name="deskripsi" rows="6" maxlength="3000" class="f-input" placeholder="Apa saja yang termasuk, syarat, cara pemesanan, area layanan, dll. Tiap baris baru tetap tampil sebagai baris baru.">{{ old('deskripsi', $data?->deskripsi) }}</textarea>
                </label>

                <label class="f-label">
                    <span>Harga / tarif <span class="font-normal text-slate-400">(opsional, teks bebas)</span></span>
                    <input type="text" name="harga" value="{{ old('harga', $data?->harga) }}" maxlength="100" class="f-input" placeholder="mis. Mulai Rp 150.000 / hari · atau kosongkan = &quot;Hubungi kami&quot;">
                </label>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <label class="f-label">
                        <span>Nama kontak <span class="f-wajib">*</span></span>
                        <input type="text" name="nama_kontak" value="{{ old('nama_kontak', $data?->nama_kontak) }}" maxlength="100" class="f-input" placeholder="mis. Kak Yohanes" required>
                    </label>
                    <label class="f-label">
                        <span>Nomor WhatsApp <span class="f-wajib">*</span></span>
                        <input type="tel" name="no_wa" value="{{ old('no_wa', $data?->no_wa) }}" maxlength="20" inputmode="tel" class="f-input f-mono" placeholder="0812-3456-7890" required>
                    </label>
                </div>

                <label class="f-label">
                    <span>Foto <span class="font-normal text-slate-400">(opsional, JPG/PNG/WebP maks. 2 MB{{ $data?->foto ? ' — kosongkan bila tidak diganti' : '' }})</span></span>
                    <input type="file" name="foto" accept="image/jpeg,image/png,image/webp" class="f-input">
                </label>

                <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-admin-border p-3">
                    <input type="checkbox" name="tersedia" value="1" @checked(session()->hasOldInput() ? old('tersedia') : ($data?->tersedia ?? true)) class="size-4 accent-[var(--color-ink-500)]">
                    <span class="text-sm">
                        <span class="font-semibold text-admin-heading">Sedang tersedia</span>
                        <span class="block text-xs text-slate-500">Matikan bila sementara tidak bisa dipesan, layanan tetap tampil dengan tanda "Sedang tidak tersedia".</span>
                    </span>
                </label>

                <div class="f-aksi">
                    <a href="{{ route('unit-usaha.index') }}" class="btn-batal">Batal</a>
                    <button type="submit" class="btn-simpan"><span class="material-symbols-outlined text-[18px]!">save</span>Simpan Layanan</button>
                </div>
            </div>

            <aside class="flex flex-col gap-4 lg:col-span-4">
                @if ($data?->foto)
                    <div class="overflow-hidden rounded-2xl border border-admin-border bg-white">
                        <img src="{{ $data->foto }}" alt="" class="h-44 w-full object-cover">
                        <p class="p-3 text-xs text-slate-500">Foto saat ini</p>
                    </div>
                @endif
                <div class="f-kartu-sm">
                    <span class="f-eyebrow text-ink-500!">Tips</span>
                    <ul class="flex flex-col gap-2 text-[13px] leading-relaxed text-slate-600">
                        <li class="flex gap-2"><span class="material-symbols-outlined text-[18px]! text-ink-500">chat</span>Pengunjung menekan tombol WhatsApp dan langsung terhubung ke nomor di atas, dengan pesan pembuka berisi nama layanan.</li>
                        <li class="flex gap-2"><span class="material-symbols-outlined text-[18px]! text-ink-500">photo_camera</span>Foto landscape (mis. 1200×800) paling bagus di kartu.</li>
                        <li class="flex gap-2"><span class="material-symbols-outlined text-[18px]! text-ink-500">sell</span>Harga boleh teks bebas: "Mulai Rp 50.000", "Rp 100.000 / pcs", atau kosongkan.</li>
                    </ul>
                </div>
            </aside>
        </form>
    </x-admin.form>
@endsection
