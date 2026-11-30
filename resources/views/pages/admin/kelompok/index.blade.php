@extends('layouts.admin')

@section('title')
    Kelompok
@endsection

@section('content')
    @php
        $input = 'block w-full rounded-lg border border-admin-border bg-white px-3 py-2 text-sm outline-none transition focus:border-admin focus:ring-4 focus:ring-admin/10';
        $warna = ['bg-admin', 'bg-emerald-500', 'bg-amber-500', 'bg-rose-500', 'bg-violet-500', 'bg-cyan-500'];
        $totalAnggota = $jumlah->sum(fn ($j) => $j[0]);
    @endphp

    <div class="mx-auto flex w-full max-w-5xl flex-col gap-6">
        <header class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <span class="grid size-11 place-items-center rounded-xl bg-admin-light text-admin ring-1 ring-admin/15">
                    <span class="material-symbols-outlined text-[22px]! [font-variation-settings:'FILL'_1]" aria-hidden="true">diversity_3</span>
                </span>
                <div>
                    <h1 class="text-xl font-bold tracking-tight">Kelompok</h1>
                    <p class="text-sm text-admin-text">Wilayah pelayanan anggota untuk periode {{ $periode?->label() ?? '-' }}. Dipakai di form anggota dan import.</p>
                </div>
            </div>
            <span class="rounded-full bg-white px-3 py-1 text-xs font-semibold text-admin-text ring-1 ring-admin-border tabular-nums">{{ $kelompok->count() }} kelompok · {{ $totalAnggota }} anggota</span>
        </header>


        {{-- Periode baru tanpa kelompok: pilih lanjutkan atau mulai baru --}}
        @if ($kelompok->isEmpty())
            <div class="grid gap-4 md:grid-cols-2">
                @if ($sebelumnya && $kelompokLama->isNotEmpty())
                    <form action="{{ route('kelompok.salin') }}" method="POST"
                        class="flex flex-col gap-3 rounded-2xl border-2 border-admin/30 bg-linear-to-br from-admin-light to-white p-5">
                        @csrf
                        <span class="flex items-center gap-2 text-sm font-bold text-admin">
                            <span class="material-symbols-outlined text-[20px]!" aria-hidden="true">history</span> Lanjutkan kelompok lama
                        </span>
                        <p class="text-sm text-admin-text">Pakai kelompok periode {{ $sebelumnya->label() }}. Anggota tetap di kelompoknya masing-masing.</p>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach ($kelompokLama as $k)
                                <span class="rounded-full bg-white px-2.5 py-1 text-xs font-semibold text-admin-heading ring-1 ring-admin-border">{{ $k->nama }}</span>
                            @endforeach
                        </div>
                        <button type="submit" class="mt-auto self-start rounded-lg bg-admin px-4 py-2 text-sm font-semibold text-white hover:bg-admin-dark">Lanjutkan {{ $kelompokLama->count() }} kelompok</button>
                    </form>
                @endif
                <a href="#kelompok-baru"
                    class="flex flex-col gap-3 rounded-2xl border-2 border-dashed border-admin-border bg-white p-5 transition hover:border-admin/40">
                    <span class="flex items-center gap-2 text-sm font-bold text-admin-heading">
                        <span class="material-symbols-outlined text-[20px]!" aria-hidden="true">add_circle</span> Mulai kelompok baru
                    </span>
                    <p class="text-sm text-admin-text">Susun kelompok dari awal. Anggota dari kelompok lama bisa dipindahkan setelahnya.</p>
                </a>
            </div>
        @endif

        {{-- Daftar kelompok --}}
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($kelompok as $k)
                @php [$total, $l, $p] = $jumlah[$k->nama] ?? [0, 0, 0]; @endphp
                <article class="flex flex-col rounded-2xl border border-admin-border bg-white p-5 transition hover:shadow-md">
                    <div class="flex items-start justify-between gap-3">
                        <span class="grid size-11 place-items-center rounded-xl text-lg font-bold text-white {{ $warna[$loop->index % count($warna)] }}">{{ preg_match('/\d+/', $k->nama, $m) ? $m[0] : mb_substr($k->nama, 0, 1) }}</span>
                        <div class="text-right">
                            <p class="text-2xl font-bold leading-none tabular-nums">{{ $total }}</p>
                            <p class="text-xs text-admin-text">anggota</p>
                        </div>
                    </div>
                    <h2 class="mt-3 text-base font-bold">{{ $k->nama }}</h2>
                    <p class="mt-0.5 min-h-10 text-xs leading-relaxed text-admin-text">{{ $k->keterangan ?: 'Belum ada keterangan wilayah.' }}</p>

                    <div class="mt-3 flex h-2 overflow-hidden rounded-full bg-admin-body" title="{{ $l }} laki-laki · {{ $p }} perempuan">
                        @if ($total)
                            <span class="bg-admin" style="width: {{ $l / $total * 100 }}%"></span>
                            <span class="bg-rose-400" style="width: {{ $p / $total * 100 }}%"></span>
                        @endif
                    </div>
                    <div class="mt-1.5 flex justify-between text-[11px] text-admin-text tabular-nums">
                        <span><span class="mr-1 inline-block size-2 rounded-full bg-admin"></span>{{ $l }} laki-laki</span>
                        <span><span class="mr-1 inline-block size-2 rounded-full bg-rose-400"></span>{{ $p }} perempuan</span>
                    </div>

                    {{-- Pengurus kelompok (read-only di sini): diatur di menu Pengurus supaya PAW & riwayat berlaku --}}
                    @php $urus = $k->pengurus->keyBy('peran_kelompok'); @endphp
                    <div class="mt-4 flex flex-col gap-1.5 border-t border-admin-border pt-3">
                        @foreach (\App\Models\AnggotaBidang::PERAN_KELOMPOK as $peran => $label)
                            <div class="flex items-center justify-between gap-2 text-xs">
                                <span class="text-admin-text">{{ $label }}</span>
                                @if ($p = $urus[$peran] ?? null)
                                    <span class="truncate font-semibold text-admin-heading">{{ $p->nama_anggota }}</span>
                                @else
                                    <span class="italic text-slate-400">Belum diisi</span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                    <a href="{{ route('pengurus.index') }}#kelompok-{{ $k->id }}"
                        class="mt-2 flex items-center justify-between rounded-xl bg-admin-body/60 px-3 py-2 text-xs font-semibold text-admin hover:bg-admin-light/40 hover:text-admin-dark">
                        <span class="flex items-center gap-1"><span class="material-symbols-outlined text-[15px]!" aria-hidden="true">manage_accounts</span> Atur di menu Pengurus</span>
                        <span class="material-symbols-outlined text-[16px]!" aria-hidden="true">arrow_forward</span>
                    </a>

                    <details class="group mt-2 border-t border-admin-border pt-3">
                        <summary class="flex cursor-pointer list-none items-center justify-between text-xs font-semibold text-admin-text hover:text-admin-heading [&::-webkit-details-marker]:hidden">
                            <span class="flex items-center gap-1"><span class="material-symbols-outlined text-[15px]!" aria-hidden="true">edit</span> Ubah / hapus</span>
                            <span class="material-symbols-outlined text-[16px]! transition-transform group-open:rotate-180" aria-hidden="true">expand_more</span>
                        </summary>
                        <form action="{{ route('kelompok.update', $k) }}" method="POST" class="mt-3 flex flex-col gap-2">
                            @csrf
                            @method('PUT')
                            <input name="nama" value="{{ $k->nama }}" required maxlength="100" class="{{ $input }}" aria-label="Nama kelompok">
                            <input name="keterangan" value="{{ $k->keterangan }}" maxlength="255" placeholder="Keterangan wilayah" class="{{ $input }}" aria-label="Keterangan">
                            <p class="text-[11px] text-admin-text">Ganti nama ikut memperbarui kelompok {{ $total }} anggotanya.</p>
                            <button type="submit" class="rounded-lg bg-admin px-3 py-1.5 text-xs font-semibold text-white hover:bg-admin-dark">Simpan</button>
                        </form>
                        <form action="{{ route('kelompok.destroy', $k) }}" method="POST" class="mt-2">
                            @csrf
                            @method('DELETE')
                            <button type="submit" data-konfirmasi-judul="Hapus {{ $k->nama }}?" data-konfirmasi="Anggotanya tidak ikut terhapus dan bisa dipindahkan ke kelompok lain."
                                class="w-full rounded-lg border border-admin-border px-3 py-1.5 text-xs font-semibold text-danger-600 hover:bg-danger-50">Hapus kelompok</button>
                        </form>
                    </details>
                </article>
            @endforeach

            {{-- Tambah kelompok --}}
            <form id="kelompok-baru" action="{{ route('kelompok.store') }}" method="POST"
                class="flex scroll-mt-24 flex-col gap-2 rounded-2xl border-2 border-dashed border-admin-border bg-white/60 p-5 target:border-admin target:bg-admin-light/40">
                @csrf
                <span class="flex items-center gap-2 text-sm font-bold text-admin-heading">
                    <span class="material-symbols-outlined text-[20px]! text-admin" aria-hidden="true">add_circle</span> Kelompok baru
                </span>
                <input name="nama" value="{{ old('nama') }}" required maxlength="100" placeholder="mis. Kelompok 3" class="{{ $input }}" aria-label="Nama kelompok">
                <input name="keterangan" value="{{ old('keterangan') }}" maxlength="255" placeholder="Keterangan wilayah (opsional)" class="{{ $input }}" aria-label="Keterangan">
                <button type="submit" class="mt-auto rounded-lg bg-admin px-3 py-2 text-sm font-semibold text-white hover:bg-admin-dark">Tambah</button>
            </form>
        </div>

        {{-- Anggota di luar kelompok periode ini --}}
        @if ($luar->isNotEmpty())
            <section class="overflow-hidden rounded-2xl border border-amber-200 bg-amber-50/60">
                <div class="flex items-center gap-2 border-b border-amber-200 px-5 py-3">
                    <span class="material-symbols-outlined text-[20px]! text-amber-600" aria-hidden="true">move_down</span>
                    <div>
                        <h2 class="text-sm font-bold text-amber-900">Anggota belum masuk kelompok periode ini</h2>
                        <p class="text-xs text-amber-800/80">Berasal dari kelompok lama atau belum pernah diisi. Pindahkan sekaligus ke kelompok yang ada.</p>
                    </div>
                </div>
                <ul class="divide-y divide-amber-200/70">
                    @foreach ($luar as $wilayah => [$total])
                        <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-3">
                            <span class="text-sm">
                                <span class="font-semibold text-admin-heading">{{ $wilayah !== '' ? $wilayah : 'Tanpa kelompok' }}</span>
                                <span class="text-admin-text">· {{ $total }} anggota</span>
                            </span>
                            @if ($kelompok->isNotEmpty())
                                <form action="{{ route('kelompok.pindah') }}" method="POST" class="flex items-center gap-2">
                                    @csrf
                                    <input type="hidden" name="dari" value="{{ $wilayah }}">
                                    <select name="ke" class="rounded-lg border border-amber-300 bg-white px-2.5 py-1.5 text-sm" aria-label="Pindahkan ke">
                                        @foreach ($kelompok as $k)
                                            <option value="{{ $k->id }}">{{ $k->nama }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="rounded-lg bg-amber-500 px-3 py-1.5 text-sm font-semibold text-white hover:bg-amber-600">Pindahkan</button>
                                </form>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
@endsection
