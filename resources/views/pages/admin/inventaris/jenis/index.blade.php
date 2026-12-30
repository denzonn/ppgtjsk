@extends('layouts.admin')

@section('title')
    Jenis Inventaris
@endsection

@section('content')
    @php
        $input = 'block w-full rounded-lg border border-admin-border bg-white px-3 py-2 text-sm outline-none transition focus:border-bronze-400 focus:ring-4 focus:ring-bronze-100';
        // Ikon ditebak dari nama jenis; selain itu ikon kategori umum.
        $ikon = fn ($n) => collect([
            'elektron|listrik|sound|speaker|mic|lampu|proyektor|laptop|komputer' => 'devices',
            'musik|gitar|keyboard|drum|piano|bass' => 'music_note',
            'kursi|meja|lemari|rak|perabot|mebel' => 'chair',
            'buku|kitab|alkitab|kidung|dokumen|arsip' => 'menu_book',
            'baju|kaos|seragam|pakaian|kain|tenda|spanduk|bendera' => 'checkroom',
            'dapur|piring|gelas|panci|alat makan' => 'restaurant',
            'olahraga|bola|raket|net' => 'sports_volleyball',
        ])->first(fn ($ik, $pola) => preg_match("/$pola/i", $n)) ?? 'category';
        $totalBarang = $isi->sum(fn ($x) => $x[0]);
    @endphp

    <div class="mx-auto flex w-full max-w-5xl flex-col gap-6">
        <header class="overflow-hidden rounded-2xl bg-bronze-800 text-bronze-50">
            <div class="flex flex-wrap items-center justify-between gap-4 p-6">
                <div class="flex items-center gap-4">
                    <a href="{{ route('inventaris.index') }}" title="Kembali ke Gudang"
                        class="grid size-9 place-items-center rounded-lg bg-white/10 text-bronze-200 hover:bg-white/20 hover:text-white">
                        <span class="material-symbols-outlined text-[18px]!" aria-hidden="true">arrow_back</span>
                    </a>
                    <span class="grid size-12 place-items-center rounded-xl bg-bronze-400 text-bronze-950">
                        <span class="material-symbols-outlined text-[26px]!" aria-hidden="true">inventory_2</span>
                    </span>
                    <div>
                        <h1 class="text-xl font-bold tracking-tight text-white">Jenis Inventaris</h1>
                        <p class="text-sm text-bronze-300">Kategori untuk mengelompokkan barang di gudang.</p>
                    </div>
                </div>
                <dl class="flex gap-6 text-right">
                    <div><dd class="text-2xl font-bold tabular-nums text-white">{{ $jenisInventaris->count() }}</dd><dt class="text-xs text-bronze-300">jenis</dt></div>
                    <div><dd class="text-2xl font-bold tabular-nums text-white">{{ $totalBarang }}</dd><dt class="text-xs text-bronze-300">barang tercatat</dt></div>
                </dl>
            </div>
        </header>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($jenisInventaris as $item)
                @php [$barang, $unit] = $isi[$item->id] ?? [0, 0]; @endphp
                <article class="group flex flex-col rounded-2xl border border-admin-border bg-white p-5 transition hover:-translate-y-0.5 hover:border-bronze-300 hover:shadow-md">
                    <div class="flex items-start justify-between gap-3">
                        <span class="grid size-12 place-items-center rounded-xl bg-bronze-50 text-bronze-600 ring-1 ring-bronze-200 transition-colors group-hover:bg-bronze-400 group-hover:text-white">
                            <span class="material-symbols-outlined text-[24px]!" aria-hidden="true">{{ $ikon($item->nama) }}</span>
                        </span>
                        <span class="text-right">
                            <span class="block text-2xl font-bold leading-none tabular-nums">{{ $barang }}</span>
                            <span class="text-xs text-admin-text">barang · {{ $unit }} unit</span>
                        </span>
                    </div>
                    <h2 class="mt-3 text-base font-bold">{{ $item->nama }}</h2>
                    <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-admin-body" title="Porsi dari seluruh barang">
                        <div class="h-full rounded-full bg-bronze-400" style="width: {{ $totalBarang ? round($barang / $totalBarang * 100) : 0 }}%"></div>
                    </div>

                    <details class="group/ubah mt-4 border-t border-admin-border pt-3">
                        <summary class="flex cursor-pointer list-none items-center justify-between text-xs font-semibold text-admin-text hover:text-admin-heading [&::-webkit-details-marker]:hidden">
                            <span class="flex items-center gap-1"><span class="material-symbols-outlined text-[15px]!" aria-hidden="true">edit</span> Ubah / hapus</span>
                            <span class="material-symbols-outlined text-[16px]! transition-transform group-open/ubah:rotate-180" aria-hidden="true">expand_more</span>
                        </summary>
                        <form action="{{ route('jenis-inventaris.update', $item->id) }}" method="POST" class="mt-3 flex gap-2">
                            @csrf
                            @method('PUT')
                            <input name="nama" value="{{ $item->nama }}" required maxlength="255" class="{{ $input }}" aria-label="Nama jenis">
                            <button type="submit" class="shrink-0 rounded-lg bg-bronze-500 px-3 text-xs font-semibold text-white hover:bg-bronze-600">Simpan</button>
                        </form>
                        <form action="{{ route('jenis-inventaris.destroy', $item->id) }}" method="POST" class="mt-2">
                            @csrf
                            @method('DELETE')
                            <button type="submit" data-konfirmasi-judul="Hapus jenis {{ $item->nama }}?"
                                data-konfirmasi="{{ $barang ? $barang . ' barang memakai jenis ini; pindahkan atau hapus barangnya dulu.' : 'Belum ada barang dengan jenis ini.' }}"
                                class="w-full rounded-lg border border-admin-border px-3 py-1.5 text-xs font-semibold text-danger-600 hover:bg-danger-50">Hapus jenis</button>
                        </form>
                    </details>
                </article>
            @endforeach

            <form action="{{ route('jenis-inventaris.store') }}" method="POST"
                class="flex flex-col gap-2 rounded-2xl border-2 border-dashed border-bronze-200 bg-bronze-50/40 p-5">
                @csrf
                <span class="flex items-center gap-2 text-sm font-bold text-admin-heading">
                    <span class="material-symbols-outlined text-[20px]! text-bronze-500" aria-hidden="true">add_circle</span> Jenis baru
                </span>
                <p class="text-xs text-admin-text">Contoh: Elektronik, Alat Musik, Perabot.</p>
                <input name="nama" value="{{ old('nama') }}" required maxlength="255" placeholder="Nama jenis" class="{{ $input }}" aria-label="Nama jenis">
                <button type="submit" class="mt-auto rounded-lg bg-bronze-500 px-3 py-2 text-sm font-semibold text-white hover:bg-bronze-600">Tambah</button>
            </form>
        </div>
    </div>
@endsection
