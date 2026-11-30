{{--
    Pengurus kelompok di menu Pengurus — tampilan sama dengan grup bidang (satu grup per kelompok, kartu yang sama).
    Datanya satu tabel dengan pengurus bidang, jadi PAW, riwayat & aturan masa koreksi berlaku sama. Parameter: $kelompok.
--}}
@forelse ($kelompok as $k)
    @php
        $urus = $k->pengurus->keyBy('peran_kelompok');
        $peran = \App\Models\AnggotaBidang::PERAN_KELOMPOK;
    @endphp
    <section id="kelompok-{{ $k->id }}" data-grup="kelompok" class="scroll-mt-40 overflow-hidden rounded-2xl border border-admin-border bg-white">
        <header class="flex flex-wrap items-center justify-between gap-3 border-b border-admin-border bg-slate-50 px-6 py-4">
            <div class="flex min-w-0 items-center gap-3">
                <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-bronze-500 text-lg font-bold text-white">
                    {{ preg_match('/\d+/', $k->nama, $m) ? $m[0] : mb_substr($k->nama, 0, 1) }}</span>
                <div class="min-w-0">
                    <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Pengurus Kelompok</p>
                    <h2 class="truncate text-base font-semibold text-admin-heading">{{ $k->nama }}</h2>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <span class="rounded-full px-2.5 py-1 font-mono text-xs {{ $urus->count() === count($peran) ? 'bg-white text-slate-600 ring-1 ring-admin-border' : 'bg-bronze-100 text-bronze-700' }}">
                    {{ $urus->count() }} / {{ count($peran) }} orang</span>
                <a href="{{ route('kelompok.index') }}" title="Ubah kelompok"
                    class="grid size-8 place-items-center rounded-[10px] border border-admin-border bg-white text-slate-500 hover:bg-ink-50 hover:text-ink-600">
                    <span class="material-symbols-outlined text-[16px]!">edit</span>
                </a>
            </div>
        </header>

        <div class="grid grid-cols-1 gap-4 p-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            @foreach ($peran as $kunci => $label)
                @if ($item = $urus[$kunci] ?? null)
                    @include('pages.admin.pengurus.partials.kartu')
                @else
                    {{-- Posisi kosong: tambah dari data keanggotaan --}}
                    <a data-item href="{{ route('pengurus.create', ['kelompok' => $k->id, 'peran' => $kunci]) }}"
                        class="flex flex-col items-center justify-center gap-2 rounded-2xl border-2 border-dashed border-admin-border p-5 text-center text-slate-400 transition-colors hover:border-ink-300 hover:bg-ink-50/40 hover:text-ink-600">
                        <span class="grid size-20 place-items-center rounded-full bg-slate-50"><span class="material-symbols-outlined text-[30px]!">person_add</span></span>
                        <span class="text-sm font-semibold">Tambah {{ $label }}</span>
                        <span class="text-[11px]">{{ $k->nama }}</span>
                    </a>
                @endif
            @endforeach
        </div>
    </section>
@empty
    <section data-grup="kelompok" class="rounded-2xl border border-dashed border-admin-border bg-white p-6 text-sm text-slate-500">
        Belum ada kelompok di periode ini — tambahkan dulu di <a href="{{ route('kelompok.index') }}" class="font-semibold text-ink-600 underline">menu Kelompok</a>,
        lalu Koordinator & Wakil-nya bisa diisi di sini.
    </section>
@endforelse
