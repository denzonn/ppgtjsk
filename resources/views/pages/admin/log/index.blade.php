@extends('layouts.admin')

@section('title', 'Log Aktivitas')

@section('content')
    @php
        $fmt = fn ($v) => is_scalar($v) || $v === null ? (string) $v : json_encode($v, JSON_UNESCAPED_UNICODE);
        $labelMenu = fn ($model) => \App\Models\ActivityLog::LABEL[$model] ?? class_basename($model);
        $gayaAksi = [
            'tambah' => ['bg-ink-50 text-ink-700', 'bg-ink-500', 'menambahkan'],
            'ubah' => ['bg-bronze-100 text-bronze-700', 'bg-bronze-500', 'mengubah'],
            'hapus' => ['bg-danger-50 text-danger-700', 'bg-danger-500', 'menghapus'],
        ];
        $inisial = fn ($nama) => $nama ? collect(preg_split('/\s+/', trim($nama)))->take(2)->map(fn ($k) => mb_strtoupper(mb_substr($k, 0, 1)))->join('') : 'SP';

        // Kelompokkan log beruntun: user, aksi & menu sama, selisih waktu maks 10 menit → satu "sesi".
        $sesi = [];
        foreach ($logs as $log) {
            $akhir = end($sesi);
            if ($akhir && $akhir['user_id'] === $log->user_id && $akhir['aksi'] === $log->aksi && $akhir['model'] === $log->model
                && $akhir['items']->last()->created_at->diffInMinutes($log->created_at, true) <= 10) {
                $sesi[array_key_last($sesi)]['items']->push($log);
                continue;
            }
            $sesi[] = ['user_id' => $log->user_id, 'aksi' => $log->aksi, 'model' => $log->model, 'items' => collect([$log])];
        }
        $perHari = collect($sesi)->groupBy(fn ($s) => $s['items']->first()->created_at->toDateString());

        $aktifHariIni = $hariIni->groupBy('user_id')->sortByDesc(fn ($g) => $g->count())->first();
        $query = fn ($ubah) => array_filter(array_merge(request()->except('page'), $ubah), fn ($v) => $v !== null && $v !== '');
    @endphp

    <div class="mx-auto flex w-full max-w-6xl flex-col gap-6">
        <section class="grid grid-cols-1 gap-4 lg:grid-cols-12">
            <div class="flex flex-col justify-between gap-4 rounded-2xl bg-ink-800 p-6 text-white lg:col-span-5">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <p class="mb-1 text-xs font-medium uppercase tracking-wider text-slate-400">Audit &amp; Jejak Perubahan</p>
                        <h1 class="text-2xl font-bold tracking-tight">Log Aktivitas</h1>
                        <p class="mt-1 text-[13px] text-slate-400">Riwayat tambah, ubah, dan hapus data, dikelompokkan per sesi kerja.</p>
                    </div>
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-ink-700"><span class="material-symbols-outlined text-[20px]!">timeline</span></span>
                </div>
                <div class="flex items-center gap-4 border-t border-ink-700 pt-3">
                    <div><p class="text-xl font-bold tabular-nums">{{ $hariIni->count() }}</p><p class="text-[13px] text-slate-400">Aksi hari ini</p></div>
                    <span class="h-8 w-px bg-ink-700"></span>
                    <div><p class="text-xl font-bold tabular-nums">{{ count($sesi) }}</p><p class="text-[13px] text-slate-400">Sesi di halaman ini</p></div>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3 lg:col-span-7">
                @foreach (['tambah' => 'Penambahan', 'ubah' => 'Pembaruan'] as $a => $judul)
                    @php $hari = $hariIni->where('aksi', $a); @endphp
                    <article class="flex flex-col justify-between rounded-2xl border border-admin-border bg-white p-6">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold text-slate-500">{{ $judul }}</span>
                            <span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $gayaAksi[$a][0] }}">{{ $a }}</span>
                        </div>
                        <div class="mt-4">
                            <p class="text-4xl font-bold tabular-nums text-admin-heading">{{ $hari->count() }}</p>
                            <p class="truncate text-[13px] text-slate-500">
                                {{ $hari->isEmpty() ? 'Belum ada hari ini' : $hari->map(fn ($l) => $labelMenu($l->model))->unique()->take(3)->join(', ') }}
                            </p>
                        </div>
                    </article>
                @endforeach
                <article class="flex flex-col justify-between rounded-2xl border border-admin-border bg-white p-6">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-slate-500">Admin Paling Aktif</span>
                        <span class="size-2.5 rounded-full {{ $aktifHariIni ? 'bg-success-500' : 'bg-slate-300' }}"></span>
                    </div>
                    <div class="mt-4">
                        <p class="truncate text-base font-semibold text-admin-heading">{{ $aktifHariIni ? ($aktifHariIni->first()->user?->name ?? 'Sistem/Publik') : '—' }}</p>
                        <p class="text-[13px] text-slate-500">
                            @if ($aktifHariIni)
                                {{ $aktifHariIni->count() }} aksi • terakhir {{ $aktifHariIni->max('created_at')->format('H:i') }}
                            @else
                                Belum ada aktivitas hari ini
                            @endif
                        </p>
                    </div>
                </article>
            </div>
        </section>

        <section class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-admin-border bg-white p-4">
            <div class="flex flex-wrap items-center gap-1" role="group" aria-label="Filter aksi">
                @foreach (['' => 'Semua', 'tambah' => 'Tambah', 'ubah' => 'Ubah', 'hapus' => 'Hapus'] as $a => $l)
                    @php $aktif = (string) request('aksi') === $a; @endphp
                    <a href="{{ route('log.index', $query(['aksi' => $a])) }}"
                        class="rounded-full px-3.5 py-1.5 text-xs font-semibold transition-colors {{ $aktif ? 'bg-ink-500 text-white' : 'bg-slate-100 text-slate-600 hover:bg-ink-50 hover:text-ink-700' }}">
                        {{ $l }} ({{ $a === '' ? $jumlahAksi->sum() : ($jumlahAksi[$a] ?? 0) }})
                    </a>
                @endforeach
            </div>
            <form method="GET" class="flex flex-wrap items-center gap-2" onchange="this.requestSubmit()">
                @if (request('aksi'))<input type="hidden" name="aksi" value="{{ request('aksi') }}">@endif
                <select name="model" aria-label="Filter menu" class="f-input w-auto py-1.5">
                    <option value="">Semua menu</option>
                    @foreach (\App\Models\ActivityLog::LABEL as $class => $label)
                        <option value="{{ $class }}" @selected(request('model') === $class)>{{ $label }}</option>
                    @endforeach
                </select>
                <select name="user_id" aria-label="Filter user" class="f-input w-auto py-1.5">
                    <option value="">Semua user</option>
                    @foreach ($users as $u)
                        <option value="{{ $u->id }}" @selected(request('user_id') == $u->id)>{{ $u->name }}</option>
                    @endforeach
                </select>
                <select name="periode_id" aria-label="Filter periode" class="f-input w-auto py-1.5">
                    <option value="">Semua periode</option>
                    @foreach ($periodes as $p)
                        <option value="{{ $p->id }}" @selected(request('periode_id') == $p->id)>Periode {{ $p->label() }}</option>
                    @endforeach
                </select>
                <noscript><button class="btn-simpan py-1.5">Filter</button></noscript>
            </form>
        </section>

        @forelse ($perHari as $tanggal => $daftar)
            <section class="flex flex-col gap-4" aria-label="Linimasa {{ $tanggal }}">
                <div class="flex items-center justify-between px-1">
                    <h2 class="text-sm font-semibold text-admin-heading">{{ \Carbon\Carbon::parse($tanggal)->locale('id')->isoFormat('dddd, D MMM YYYY') }}</h2>
                    <span class="font-mono text-xs text-slate-500">{{ $daftar->count() }} sesi</span>
                </div>
                <div class="ml-3 flex flex-col gap-4 border-l-2 border-admin-border pl-6">
                    @foreach ($daftar as $s)
                        @php
                            $pertama = $s['items']->first();
                            $n = $s['items']->count();
                            [$badge, $titik, $kata] = $gayaAksi[$s['aksi']] ?? ['bg-slate-100 text-slate-600', 'bg-slate-400', $s['aksi']];
                            $menu = $labelMenu($s['model']);
                        @endphp
                        <article class="relative rounded-2xl border border-admin-border bg-white {{ $n > 1 ? 'p-6' : 'p-4' }}">
                            <span class="absolute -left-[31px] top-6 size-3 rounded-full ring-4 ring-admin-body {{ $n > 1 ? $titik : 'bg-slate-300' }}" aria-hidden="true"></span>
                            <div class="flex flex-wrap items-start justify-between gap-4">
                                <div class="flex min-w-0 items-start gap-4">
                                    <span class="grid size-9 shrink-0 place-items-center rounded-full text-xs font-semibold {{ $pertama->user ? 'bg-ink-50 text-ink-600' : 'bg-ink-800 text-white' }}">{{ $inisial($pertama->user?->name) }}</span>
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="text-sm font-semibold text-admin-heading">{{ $pertama->user?->name ?? 'Sistem/Publik' }}</span>
                                            <span class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ $badge }}">{{ $s['aksi'] }}</span>
                                            <span class="text-[13px] text-slate-500">{{ $kata }} <b class="text-admin-heading">{{ $n > 1 ? $n . ' ' : '' }}{{ $menu }}</b>{{ $n > 1 ? ' sekaligus' : '' }}</span>
                                            @if ($pertama->periode)<span class="text-xs text-slate-400">· Periode {{ $pertama->periode->label() }}</span>@endif
                                        </div>
                                        <div class="mt-2 flex flex-wrap items-center gap-1.5">
                                            @foreach ($s['items']->take(6) as $l)
                                                <span class="rounded-md bg-slate-100 px-2 py-0.5 font-mono text-xs text-admin-heading">{{ $menu }} #{{ $l->model_id }}</span>
                                            @endforeach
                                            @if ($n > 6)<span class="rounded-md bg-slate-100 px-2 py-0.5 font-mono text-xs text-slate-500">+{{ $n - 6 }} lainnya</span>@endif
                                        </div>
                                    </div>
                                </div>
                                <span class="font-mono text-xs tabular-nums text-slate-500">{{ $pertama->created_at->format('H:i') }}</span>
                            </div>
                            <details class="group mt-3">
                                <summary class="w-fit cursor-pointer list-none rounded-[10px] border border-admin-border bg-slate-50 px-3 py-1.5 text-xs font-semibold text-ink-500 hover:bg-ink-50">
                                    Rincian ({{ $n }})
                                </summary>
                                <div class="mt-3 flex flex-col gap-2 border-t border-admin-border pt-3">
                                    @foreach ($s['items'] as $l)
                                        @php
                                            $sebelum = $l->sebelum ?? [];
                                            $sesudah = $l->sesudah ?? [];
                                            $fields = array_keys($l->aksi === 'hapus' ? $sebelum : ($l->aksi === 'tambah' ? $sesudah : $sebelum + $sesudah));
                                        @endphp
                                        <div class="rounded-[10px] bg-slate-50 p-3 text-xs">
                                            <p class="mb-1 flex justify-between font-mono"><span class="font-semibold text-admin-heading">{{ $menu }} #{{ $l->model_id }}</span><span class="text-slate-400">{{ $l->created_at->format('H:i:s') }}</span></p>
                                            @forelse ($fields as $f)
                                                <p class="break-words text-slate-600">
                                                    <span class="font-semibold text-admin-heading">{{ $f }}</span>:
                                                    @if ($l->aksi !== 'tambah') <span class="{{ $l->aksi === 'ubah' ? 'text-danger-600 line-through' : '' }}">{{ $fmt($sebelum[$f] ?? null) }}</span> @endif
                                                    @if ($l->aksi === 'ubah') → @endif
                                                    @if ($l->aksi !== 'hapus') <span class="{{ $l->aksi === 'ubah' ? 'text-success-700' : '' }}">{{ $fmt($sesudah[$f] ?? null) }}</span> @endif
                                                </p>
                                            @empty
                                                <p class="text-slate-400">Tidak ada rincian kolom.</p>
                                            @endforelse
                                        </div>
                                    @endforeach
                                </div>
                            </details>
                        </article>
                    @endforeach
                </div>
            </section>
        @empty
            <div class="flex flex-col items-center gap-3 rounded-2xl border border-dashed border-admin-border bg-white px-6 py-14 text-center">
                <span class="grid size-14 place-items-center rounded-full bg-ink-50 text-ink-500"><span class="material-symbols-outlined text-[28px]!">history</span></span>
                <p class="font-semibold text-admin-heading">Belum ada log</p>
                <p class="text-sm text-slate-500">Aktivitas tambah, ubah, dan hapus data akan tercatat di sini.</p>
            </div>
        @endforelse

        {{ $logs->links() }}
    </div>
@endsection
