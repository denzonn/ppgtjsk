{{--
    Tab tahun dalam masa periode. Param: $periode, $tahun (null = semua), $perTahun (collection tahun => jumlah), $route, $satuan.
--}}
@if ($periode)
    <nav class="flex flex-wrap items-center gap-1.5 rounded-2xl border border-admin-border bg-white p-2" aria-label="Pilih tahun">
        @foreach ($periode->daftarTahun() as $t)
            @php $aktif = $tahun === $t; @endphp
            <a href="{{ route($route, ['tahun' => $t]) }}" @if ($aktif) aria-current="page" @endif
                class="inline-flex items-center gap-2 rounded-xl px-4 py-2 text-sm font-semibold transition-colors {{ $aktif ? 'bg-ink-500 text-white' : 'text-slate-600 hover:bg-ink-50 hover:text-ink-700' }}">
                {{ $t }}
                @if ($t === now()->year)
                    <span class="rounded-full px-1.5 py-px text-[10px] font-bold uppercase {{ $aktif ? 'bg-white/20' : 'bg-success-50 text-success-700' }}">Berjalan</span>
                @endif
                <span class="rounded-full px-1.5 font-mono text-[11px] {{ $aktif ? 'bg-ink-700' : 'bg-slate-100 text-slate-500' }}">{{ $perTahun[$t] ?? 0 }}</span>
            </a>
        @endforeach
        <span class="mx-1 h-6 w-px bg-admin-border"></span>
        <a href="{{ route($route, ['tahun' => 'semua']) }}"
            class="rounded-xl px-4 py-2 text-sm font-semibold transition-colors {{ $tahun === null ? 'bg-ink-500 text-white' : 'text-slate-600 hover:bg-ink-50 hover:text-ink-700' }}">
            Semua tahun <span class="font-mono text-[11px] opacity-70">{{ $perTahun->sum() }}</span>
        </a>
        <span class="ml-auto hidden px-2 text-xs text-slate-500 md:inline">Periode {{ $periode->label() }} · {{ $satuan ?? 'data' }} dicatat per tahun</span>
    </nav>
@endif
