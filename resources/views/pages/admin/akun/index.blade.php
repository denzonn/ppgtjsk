@extends('layouts.admin')

@section('title')
    Akun Admin
@endsection

@section('content')
    @php
        $semuaAkun = $akun->flatten();
        $belumMasuk = $semuaAkun->whereNull('panduan_selesai_at')->count();
        $inisial = fn ($nama) => collect(preg_split('/\s+/', trim($nama)))->take(2)->map(fn ($k) => mb_strtoupper(mb_substr($k, 0, 1)))->implode('');
        // Warna kartu per status periode: [pita, avatar, badge]
        $nada = [
            'Aktif' => ['from-admin to-[#3b82f6]', 'bg-admin text-white', 'bg-emerald-50 text-emerald-700 ring-emerald-600/20'],
            'Akan datang' => ['from-amber-400 to-amber-300', 'bg-amber-500 text-white', 'bg-amber-50 text-amber-700 ring-amber-600/20'],
            'Selesai' => ['from-slate-400 to-slate-300', 'bg-slate-500 text-white', 'bg-slate-100 text-slate-600 ring-slate-500/20'],
        ];
    @endphp

    <div class="mx-auto flex w-full max-w-5xl flex-col gap-6">
        {{-- Judul + ringkasan --}}
        <header class="overflow-hidden rounded-2xl bg-admin-ink text-white">
            <div class="flex flex-wrap items-center justify-between gap-4 p-6">
                <div class="flex items-center gap-4">
                    <span class="grid size-12 place-items-center rounded-xl bg-white/10 text-[#aec7f7]">
                        <span class="material-symbols-outlined text-[26px]!" aria-hidden="true">manage_accounts</span>
                    </span>
                    <div>
                        <h1 class="text-xl font-bold tracking-tight">Akun Admin</h1>
                        <p class="text-sm text-slate-400">Akun pengelola per periode kepengurusan, dibuat dari data anggota.</p>
                    </div>
                </div>
                <a href="{{ route('akun.create') }}"
                    class="inline-flex items-center gap-1.5 rounded-lg bg-white px-4 py-2 text-sm font-semibold text-admin-ink transition-colors hover:bg-[#aec7f7]">
                    <span class="material-symbols-outlined text-[18px]!" aria-hidden="true">person_add</span> Tambah Akun
                </a>
            </div>
            <dl class="grid grid-cols-3 border-t border-white/10 text-center sm:text-left">
                @foreach ([['Total akun', $semuaAkun->count(), 'group'], ['Periode', $akun->count(), 'calendar_month'], ['Belum pernah masuk', $belumMasuk, 'hourglass_empty']] as [$label, $nilai, $ik])
                    <div class="flex flex-col items-center gap-1 px-6 py-4 sm:flex-row sm:gap-3 not-first:border-l not-first:border-white/10">
                        <span class="material-symbols-outlined text-[20px]! text-slate-500" aria-hidden="true">{{ $ik }}</span>
                        <div>
                            <dd class="text-xl font-bold leading-none tabular-nums">{{ $nilai }}</dd>
                            <dt class="mt-1 text-xs text-slate-400">{{ $label }}</dt>
                        </div>
                    </div>
                @endforeach
            </dl>
        </header>


        @forelse ($akun as $periodeId => $daftar)
            @php
                $p = $periode[$periodeId];
                $status = $p->status();
                [$pita, $avatar, $badge] = $nada[$status];
            @endphp
            <section class="flex flex-col gap-3">
                <div class="flex items-center gap-3">
                    <h2 class="text-lg font-bold tabular-nums">Periode {{ $p->tahun_mulai }}–{{ $p->tahun_selesai }}</h2>
                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 {{ $badge }}">{{ $status }}</span>
                    <span class="h-px flex-1 bg-admin-border"></span>
                    <span class="text-xs text-admin-text tabular-nums">{{ $daftar->count() }} akun</span>
                </div>

                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($daftar as $a)
                        @php $saya = $a->id === auth()->id(); @endphp
                        <article class="group relative flex flex-col overflow-hidden rounded-2xl border bg-white transition hover:-translate-y-0.5 hover:shadow-lg {{ $saya ? 'border-admin ring-2 ring-admin/20' : 'border-admin-border' }}">
                            {{-- Pita atas bergaya kartu identitas --}}
                            <div class="relative h-16 bg-linear-to-r {{ $pita }}">
                                <span class="absolute right-3 top-2.5 font-mono text-[10px] font-semibold uppercase tracking-[0.2em] text-white/80">SATKAS · {{ $p->label() }}</span>
                                @if ($saya)
                                    <span class="absolute left-3 top-2.5 rounded-full bg-white/90 px-2 py-0.5 text-[10px] font-bold text-admin">Anda</span>
                                @endif
                            </div>

                            <div class="-mt-8 flex flex-1 flex-col px-4 pb-4">
                                <span class="relative grid size-16 place-items-center rounded-2xl text-lg font-bold shadow-md ring-4 ring-white {{ $avatar }}">{{ $inisial($a->name) }}</span>
                                <h3 class="mt-3 truncate text-base font-bold text-admin-heading">{{ $a->name }}</h3>
                                <p class="flex items-center gap-1 truncate text-xs text-admin-text">
                                    <span class="material-symbols-outlined text-[14px]!" aria-hidden="true">mail</span> {{ $a->email }}
                                </p>

                                <ul class="mt-3 flex flex-col gap-1.5 border-t border-dashed border-admin-border pt-3 text-xs text-admin-text">
                                    <li class="flex items-center gap-1.5">
                                        <span class="material-symbols-outlined text-[15px]! {{ $a->data_anggota_id ? 'text-emerald-600' : 'text-slate-400' }}" aria-hidden="true">{{ $a->data_anggota_id ? 'verified' : 'person_off' }}</span>
                                        {{ $a->data_anggota_id ? 'Terhubung ke data anggota' : 'Belum terhubung ke data anggota' }}
                                    </li>
                                    <li class="flex items-center gap-1.5">
                                        <span class="material-symbols-outlined text-[15px]! text-slate-400" aria-hidden="true">badge</span>
                                        <span class="truncate">Dibuat {{ $a->pembuat ? 'oleh ' . $a->pembuat->name : '' }} · {{ $a->created_at?->locale('id')->isoFormat('D MMM YYYY') ?? '-' }}</span>
                                    </li>
                                    <li class="flex items-center gap-1.5">
                                        @if ($a->panduan_selesai_at)
                                            <span class="size-2 rounded-full bg-emerald-500"></span> Sudah pernah masuk
                                        @else
                                            <span class="size-2 animate-pulse rounded-full bg-amber-500"></span> Belum pernah masuk
                                        @endif
                                    </li>
                                </ul>

                                {{-- Akses menu --}}
                                @php $modul = collect(\App\Support\Menu::MODUL)->collapse(); @endphp
                                <div class="mt-3 rounded-lg bg-admin-body/70 p-2.5">
                                    <p class="flex items-center justify-between text-[11px] font-semibold uppercase tracking-wider text-admin-text">
                                        Akses menu
                                        <span class="normal-case tracking-normal {{ $a->akses === null ? 'text-emerald-700' : 'text-admin' }}">{{ $a->akses === null ? 'Semua menu' : count($a->akses) . ' dari ' . $modul->count() }}</span>
                                    </p>
                                    @if ($a->akses !== null)
                                        <div class="mt-1.5 flex flex-wrap gap-1">
                                            @foreach (array_slice($a->akses, 0, 5) as $k)
                                                <span class="rounded bg-white px-1.5 py-0.5 text-[10px] font-medium text-admin-heading ring-1 ring-admin-border">{{ $modul[$k][0] ?? $k }}</span>
                                            @endforeach
                                            @if (count($a->akses) > 5)
                                                <span class="rounded bg-admin-light px-1.5 py-0.5 text-[10px] font-semibold text-admin">+{{ count($a->akses) - 5 }}</span>
                                            @endif
                                        </div>
                                    @endif
                                    <p class="mt-1.5 flex items-start gap-1 text-[11px] text-admin-text">
                                        <span class="material-symbols-outlined text-[14px]!" aria-hidden="true">smartphone</span>
                                        Mobile: {{ implode(', ', array_map(fn ($k) => $modul[$k][0], $a->modulMobile())) ?: 'tidak ada' }}
                                    </p>
                                </div>

                                @unless ($saya)
                                    <a href="{{ route('akun.edit', $a) }}"
                                        class="mt-3 inline-flex w-full items-center justify-center gap-1 rounded-lg bg-admin-light py-1.5 text-xs font-semibold text-admin transition-colors hover:bg-admin hover:text-white">
                                        <span class="material-symbols-outlined text-[15px]!" aria-hidden="true">admin_panel_settings</span> Atur akses menu
                                    </a>
                                    <form action="{{ route('akun.destroy', $a->id) }}" method="POST" class="mt-2">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" data-konfirmasi-judul="Hapus akun {{ $a->name }}?" data-konfirmasi="Akun tidak bisa dipakai login lagi. Data yang sudah diisi tetap ada." data-konfirmasi-ya="Ya, hapus akun"
                                            class="inline-flex w-full items-center justify-center gap-1 rounded-lg border border-admin-border py-1.5 text-xs font-semibold text-admin-text transition-colors hover:border-danger-200 hover:bg-danger-50 hover:text-danger-700">
                                            <span class="material-symbols-outlined text-[15px]!" aria-hidden="true">delete</span> Hapus akun
                                        </button>
                                    </form>
                                @endunless
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @empty
            <div class="flex flex-col items-center gap-3 rounded-2xl border border-dashed border-admin-border bg-white px-6 py-14 text-center">
                <span class="grid size-14 place-items-center rounded-full bg-admin-light text-admin">
                    <span class="material-symbols-outlined text-[28px]!" aria-hidden="true">person_add</span>
                </span>
                <p class="font-semibold text-admin-heading">Belum ada akun</p>
                <p class="max-w-sm text-sm text-admin-text">Buat akun untuk pengurus dari anggota yang sudah di-ACC, lalu pilih periodenya.</p>
                <a href="{{ route('akun.create') }}" class="rounded-lg bg-admin px-4 py-2 text-sm font-semibold text-white hover:bg-admin-dark">Tambah Akun</a>
            </div>
        @endforelse
    </div>
@endsection
