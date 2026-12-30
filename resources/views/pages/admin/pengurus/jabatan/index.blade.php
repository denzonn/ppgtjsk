@extends('layouts.admin')

@section('title')
    Jabatan
@endsection

@section('content')
    @php
        $input = 'block w-full rounded-lg border border-admin-border bg-white px-3 py-2 text-sm outline-none transition focus:border-admin focus:ring-4 focus:ring-admin/10';
        // Pimpinan tampil menonjol
        $pimpinan = fn ($n) => (bool) preg_match('/^(ketua|wakil|sekretaris|bendahara|koordinator)/i', $n);
        $terisi = $jabatan->filter(fn ($j) => $pemegang->has($j->id))->count();
    @endphp

    <div class="mx-auto flex w-full max-w-5xl flex-col gap-6">
        <header class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <a href="{{ route('pengurus.index') }}" title="Kembali ke Pengurus"
                    class="grid size-9 place-items-center rounded-lg border border-admin-border bg-white text-admin-text hover:text-admin-heading">
                    <span class="material-symbols-outlined text-[18px]!" aria-hidden="true">arrow_back</span>
                </a>
                <span class="grid size-11 place-items-center rounded-xl bg-bronze-50 text-bronze-500 ring-1 ring-bronze-200">
                    <span class="material-symbols-outlined text-[22px]! [font-variation-settings:'FILL'_1]" aria-hidden="true">military_tech</span>
                </span>
                <div>
                    <h1 class="text-xl font-bold tracking-tight">Daftar Jabatan</h1>
                    <p class="text-sm text-admin-text">Dipilih saat menempatkan pengurus ke dalam bidang.</p>
                </div>
            </div>
            <div class="flex gap-2 text-xs font-semibold tabular-nums">
                <span class="rounded-full bg-white px-3 py-1 text-admin-text ring-1 ring-admin-border">{{ $jabatan->count() }} jabatan</span>
                <span class="rounded-full bg-emerald-50 px-3 py-1 text-emerald-700 ring-1 ring-emerald-200">{{ $terisi }} terisi</span>
                @if ($jabatan->count() - $terisi)
                    <span class="rounded-full bg-amber-50 px-3 py-1 text-amber-700 ring-1 ring-amber-200">{{ $jabatan->count() - $terisi }} kosong</span>
                @endif
            </div>
        </header>

        @if ($jabatan->isEmpty() && \App\Models\Periode::aktif()?->sebelumnya())
            <form action="{{ route('jabatan.salin-format') }}" method="POST"
                class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border-2 border-admin/30 bg-linear-to-br from-admin-light to-white p-5">
                @csrf
                <span>
                    <span class="flex items-center gap-2 text-sm font-bold text-admin"><span class="material-symbols-outlined text-[20px]!" aria-hidden="true">history</span> Pakai jabatan periode sebelumnya</span>
                    <span class="text-sm text-admin-text">Salin daftar jabatan lama supaya tidak perlu mengetik ulang.</span>
                </span>
                <button type="submit" class="rounded-lg bg-admin px-4 py-2 text-sm font-semibold text-white hover:bg-admin-dark">Salin jabatan</button>
            </form>
        @endif

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($jabatan as $item)
                @php
                    $orang = $pemegang[$item->id] ?? collect();
                    $utama = $pimpinan($item->nama_jabatan);
                @endphp
                <article class="flex flex-col rounded-2xl border bg-white p-5 transition hover:shadow-md {{ $utama ? 'border-bronze-200' : 'border-admin-border' }}">
                    <div class="flex items-start justify-between gap-3">
                        <span class="grid size-11 place-items-center rounded-xl {{ $utama ? 'bg-bronze-400 text-white' : 'bg-admin-light text-admin' }}">
                            <span class="material-symbols-outlined text-[22px]! [font-variation-settings:'FILL'_1]" aria-hidden="true">{{ $utama ? 'workspace_premium' : 'badge' }}</span>
                        </span>
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold tabular-nums {{ $orang->isEmpty() ? 'bg-amber-50 text-amber-700' : 'bg-emerald-50 text-emerald-700' }}">
                            {{ $orang->isEmpty() ? 'Kosong' : $orang->count() . ' orang' }}
                        </span>
                    </div>
                    <h2 class="mt-3 text-base font-bold leading-snug">{{ $item->nama_jabatan }}</h2>
                    <div class="mt-2 flex min-h-7 flex-wrap gap-1">
                        @forelse ($orang->take(3) as $p)
                            <span class="max-w-full truncate rounded-full bg-admin-body px-2 py-0.5 text-[11px] text-admin-text">{{ $p->nama_anggota }}</span>
                        @empty
                            <span class="text-xs text-admin-text">Belum ada pengurus di jabatan ini.</span>
                        @endforelse
                        @if ($orang->count() > 3)
                            <span class="rounded-full bg-admin-light px-2 py-0.5 text-[11px] font-semibold text-admin">+{{ $orang->count() - 3 }}</span>
                        @endif
                    </div>

                    <details class="group mt-auto border-t border-admin-border pt-3 [&[open]]:mt-4">
                        <summary class="flex cursor-pointer list-none items-center justify-between text-xs font-semibold text-admin-text hover:text-admin-heading [&::-webkit-details-marker]:hidden">
                            <span class="flex items-center gap-1"><span class="material-symbols-outlined text-[15px]!" aria-hidden="true">edit</span> Ubah / hapus</span>
                            <span class="material-symbols-outlined text-[16px]! transition-transform group-open:rotate-180" aria-hidden="true">expand_more</span>
                        </summary>
                        <form action="{{ route('jabatan.update', $item->id) }}" method="POST" class="mt-3 flex gap-2">
                            @csrf
                            @method('PUT')
                            <input name="nama_jabatan" value="{{ $item->nama_jabatan }}" required maxlength="255" class="{{ $input }}" aria-label="Nama jabatan">
                            <button type="submit" class="shrink-0 rounded-lg bg-admin px-3 text-xs font-semibold text-white hover:bg-admin-dark">Simpan</button>
                        </form>
                        <form action="{{ route('jabatan.destroy', $item->id) }}" method="POST" class="mt-2">
                            @csrf
                            @method('DELETE')
                            <button type="submit" data-konfirmasi-judul="Hapus jabatan {{ $item->nama_jabatan }}?"
                                data-konfirmasi="{{ $orang->isEmpty() ? 'Jabatan ini belum dipakai pengurus.' : 'Masih dipakai ' . $orang->count() . ' pengurus, jadi tidak bisa dihapus.' }}"
                                class="w-full rounded-lg border border-admin-border px-3 py-1.5 text-xs font-semibold text-danger-600 hover:bg-danger-50">Hapus jabatan</button>
                        </form>
                    </details>
                </article>
            @endforeach

            <form action="{{ route('jabatan.store') }}" method="POST"
                class="flex flex-col gap-2 rounded-2xl border-2 border-dashed border-admin-border bg-white/60 p-5">
                @csrf
                <span class="flex items-center gap-2 text-sm font-bold text-admin-heading">
                    <span class="material-symbols-outlined text-[20px]! text-admin" aria-hidden="true">add_circle</span> Jabatan baru
                </span>
                <p class="text-xs text-admin-text">Contoh: Ketua Bidang, Anggota Bidang, Koordinator Kelompok 1.</p>
                <input name="nama_jabatan" value="{{ old('nama_jabatan') }}" required maxlength="255" placeholder="Nama jabatan" class="{{ $input }}" aria-label="Nama jabatan">
                <button type="submit" class="mt-auto rounded-lg bg-admin px-3 py-2 text-sm font-semibold text-white hover:bg-admin-dark">Tambah</button>
            </form>
        </div>
    </div>
@endsection
