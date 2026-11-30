@extends('layouts.admin')

@section('title', 'Pengurus')

@section('content')
    @php
        $perBidang = $pengurus->groupBy(fn ($p) => $p->bidang->nama_bidang ?? 'Tanpa Bidang');
        $jumlahJabatan = $pengurus->pluck('jabatans_id')->unique()->count();
        $tanpaFoto = $pengurus->filter(fn ($p) => blank($p->getRawOriginal('foto')))->count();
    @endphp

    <div class="mx-auto flex w-full max-w-6xl flex-col gap-6">
        {{-- Ringkasan + aksi --}}
        @php
            $ketua = $pengurus->filter(fn ($p) => str_contains(strtolower($p->jabatan->nama_jabatan ?? ''), 'ketua'));
            $penuh = $perBidang->filter(fn ($a) => ($m = $a->first()->bidang?->maksimal_orang) && $a->count() >= $m)->count();
        @endphp
        <section class="relative overflow-hidden rounded-2xl bg-ink-800 text-white">
            <span class="material-symbols-outlined pointer-events-none absolute -right-6 -top-8 text-[180px]! text-white/5" aria-hidden="true">account_tree</span>
            <div class="relative flex flex-wrap items-start justify-between gap-6 p-6 md:p-8">
                <div class="flex items-start gap-4">
                    <span class="grid size-12 shrink-0 place-items-center rounded-xl bg-ink-500"><span class="material-symbols-outlined text-[24px]!">account_tree</span></span>
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Organisasi · Periode {{ \App\Models\Periode::aktif()?->label() }}</p>
                        <h1 class="text-2xl font-bold tracking-tight md:text-3xl">Struktur Pengurus</h1>
                        <p class="mt-1 max-w-md text-[13px] text-slate-400">Susunan pengurus periode ini, dikelompokkan per bidang pelayanan.</p>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('jabatan.index') }}" class="inline-flex items-center gap-2 rounded-[10px] bg-ink-700 px-4 py-2.5 text-[13px] font-semibold transition-colors hover:bg-ink-600">
                        <span class="material-symbols-outlined text-[18px]! text-bronze-300">military_tech</span>Kelola Jabatan
                    </a>
                    <a href="{{ route('bidang.index') }}" class="inline-flex items-center gap-2 rounded-[10px] bg-ink-700 px-4 py-2.5 text-[13px] font-semibold transition-colors hover:bg-ink-600">
                        <span class="material-symbols-outlined text-[18px]! text-ink-300">layers</span>Kelola Bidang
                    </a>
                    <a href="{{ route('pengurus.create') }}" class="inline-flex items-center gap-2 rounded-[10px] bg-white px-4 py-2.5 text-[13px] font-semibold text-ink-800 transition-colors hover:bg-ink-50">
                        <span class="material-symbols-outlined text-[18px]!">person_add</span>Tambah Pengurus
                    </a>
                </div>
            </div>
            <dl class="relative grid grid-cols-2 border-t border-ink-700 sm:grid-cols-4">
                @foreach ([
                    ['groups', $pengurus->count() + $kelompok->sum(fn ($k) => $k->pengurus->count()), 'Pengurus (bidang + kelompok)'],
                    ['layers', $perBidang->count(), 'Bidang' . ($penuh ? " · {$penuh} penuh" : '')],
                    ['military_tech', $ketua->count(), 'Ketua & Ketua Bidang'],
                    ['badge', $jumlahJabatan, 'Jabatan terpakai'],
                ] as [$ikon, $n, $l])
                    <div class="flex items-center gap-3 px-6 py-4 md:px-8 [&:not(:first-child)]:border-l [&:not(:first-child)]:border-ink-700 max-sm:[&:nth-child(3)]:border-l-0 max-sm:[&:nth-child(n+3)]:border-t">
                        <span class="material-symbols-outlined text-[20px]! text-slate-400">{{ $ikon }}</span>
                        <div>
                            <dd class="text-xl font-bold tabular-nums">{{ $n }}</dd>
                            <dt class="text-xs text-slate-400">{{ $l }}</dt>
                        </div>
                    </div>
                @endforeach
            </dl>
        </section>

        @if ($pengurus->isEmpty())
            <div class="flex flex-col items-center gap-3 rounded-2xl border border-dashed border-admin-border bg-white px-6 py-14 text-center">
                <span class="grid size-14 place-items-center rounded-full bg-ink-50 text-ink-500"><span class="material-symbols-outlined text-[28px]!">groups</span></span>
                <p class="font-semibold text-admin-heading">Belum ada pengurus</p>
                <p class="text-sm text-slate-500">Mulai dengan menambahkan bidang & jabatan, lalu masukkan pengurusnya.</p>
                <a href="{{ route('pengurus.create') }}" class="btn-simpan mt-2"><span class="material-symbols-outlined text-[18px]!">person_add</span>Tambah Pengurus</a>
            </div>
        @else
            {{-- Filter bidang + cari --}}
            <section class="sticky top-16 z-10 flex flex-col gap-3 rounded-2xl border border-admin-border bg-white/95 p-4 backdrop-blur" data-pengurus-alat>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <label class="relative min-w-0 flex-1 sm:max-w-sm">
                        <span class="material-symbols-outlined pointer-events-none absolute left-3 top-2.5 text-[18px]! text-slate-400">search</span>
                        <input type="search" data-pengurus-cari placeholder="Cari nama atau jabatan…" class="f-input py-2 pl-9">
                    </label>
                    <span class="font-mono text-xs text-slate-500"><b class="text-admin-heading" data-pengurus-jumlah>{{ $pengurus->count() + $kelompok->count() * 2 }}</b> dari {{ $pengurus->count() + $kelompok->count() * 2 }} kartu</span>
                </div>
                <div class="-mx-1 flex gap-1.5 overflow-x-auto px-1 pb-0.5 [scrollbar-width:thin]">
                    <button type="button" data-bidang="" data-aktif
                        class="inline-flex shrink-0 items-center gap-1.5 rounded-full border border-admin-border bg-white px-3.5 py-1.5 text-xs font-semibold text-slate-600 transition-colors hover:bg-ink-50 data-aktif:border-ink-500 data-aktif:bg-ink-500 data-aktif:text-white">
                        <span class="material-symbols-outlined text-[15px]!">apps</span>Semua
                    </button>
                    @foreach ($perBidang as $bidang => $anggota)
                        <button type="button" data-bidang="{{ $loop->index }}"
                            class="group inline-flex shrink-0 items-center gap-1.5 rounded-full border border-admin-border bg-white px-3.5 py-1.5 text-xs font-semibold whitespace-nowrap text-slate-600 transition-colors hover:bg-ink-50 data-aktif:border-ink-500 data-aktif:bg-ink-500 data-aktif:text-white">
                            {{ $bidang }}
                            <span class="rounded-full bg-slate-100 px-1.5 font-mono text-[11px] text-slate-500 group-data-aktif:bg-ink-700 group-data-aktif:text-white">{{ $anggota->count() }}</span>
                        </button>
                    @endforeach
                    <button type="button" data-bidang="kelompok"
                        class="group inline-flex shrink-0 items-center gap-1.5 rounded-full border border-bronze-200 bg-bronze-50 px-3.5 py-1.5 text-xs font-semibold whitespace-nowrap text-bronze-700 transition-colors hover:bg-bronze-100 data-aktif:border-bronze-500 data-aktif:bg-bronze-500 data-aktif:text-white">
                        <span class="material-symbols-outlined text-[15px]!">diversity_3</span>Pengurus Kelompok
                        <span class="rounded-full bg-white px-1.5 font-mono text-[11px] text-bronze-600 group-data-aktif:bg-bronze-600 group-data-aktif:text-white">{{ $kelompok->sum(fn ($k) => $k->pengurus->count()) }}</span>
                    </button>
                </div>
            </section>

            @if ($tanpaFoto)
                <div class="flex items-center gap-2.5 rounded-[10px] border border-bronze-200 bg-bronze-50 px-4 py-3 text-[13px] text-bronze-700">
                    <span class="material-symbols-outlined text-[18px]!">photo_camera</span>
                    {{ $tanpaFoto }} pengurus belum punya foto — buka "Ubah" pada kartunya untuk menambahkan.
                </div>
            @endif

            {{-- Per bidang --}}
            <div id="struktur" class="flex flex-col gap-6">
                @foreach ($perBidang as $bidang => $anggota)
                    @php
                        $b = $anggota->first()->bidang;
                        $maks = $b?->maksimal_orang;
                    @endphp
                    <section data-grup="{{ $loop->index }}" class="overflow-hidden rounded-2xl border border-admin-border bg-white">
                        <header class="flex flex-wrap items-center justify-between gap-3 border-b border-admin-border bg-slate-50 px-6 py-4">
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="relative size-11 shrink-0 overflow-hidden rounded-xl bg-ink-800">
                                    @if ($b?->foto_bidang)
                                        <img src="{{ $b->foto_bidang }}" alt="" class="size-full object-cover">
                                    @else
                                        <span class="material-symbols-outlined absolute inset-0 m-auto text-[20px]! text-white">layers</span>
                                    @endif
                                </span>
                                <div class="min-w-0">
                                    <p class="text-xs font-medium uppercase tracking-wider text-slate-500">Bidang {{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</p>
                                    <h2 class="truncate text-base font-semibold text-admin-heading">{{ $bidang }}</h2>
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="rounded-full px-2.5 py-1 font-mono text-xs {{ $maks && $anggota->count() >= $maks ? 'bg-bronze-100 text-bronze-700' : 'bg-white text-slate-600 ring-1 ring-admin-border' }}">
                                    {{ $anggota->count() }}{{ $maks ? ' / ' . $maks : '' }} orang
                                </span>
                                @if ($b)
                                    <a href="{{ route('bidang.edit', $b->id) }}" title="Ubah bidang"
                                        class="grid size-8 place-items-center rounded-[10px] border border-admin-border bg-white text-slate-500 hover:bg-ink-50 hover:text-ink-600">
                                        <span class="material-symbols-outlined text-[16px]!">edit</span>
                                    </a>
                                @endif
                            </div>
                        </header>

                        <div class="grid grid-cols-1 gap-4 p-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                            @foreach ($anggota as $item)
                                @include('pages.admin.pengurus.partials.kartu')
                            @endforeach
                        </div>
                    </section>
                @endforeach
                {{-- Pengurus kelompok: grup tersendiri (bukan bidang), ikut cari & filter --}}
                @include('pages.admin.pengurus.partials.grup-kelompok')
                <p class="hidden rounded-2xl border border-dashed border-admin-border bg-white p-8 text-center text-sm text-slate-500" data-pengurus-kosong>Tidak ada pengurus yang cocok.</p>
            </div>
        @endif
        @if ($pengurus->isEmpty())
            @include('pages.admin.pengurus.partials.grup-kelompok')
        @endif

        {{-- Riwayat Reshuffle & PAW: masa tugas yang sudah ditutup (tidak pernah dihapus) --}}
        @if ($riwayat->isNotEmpty())
            <section class="overflow-hidden rounded-2xl border border-admin-border bg-white">
                <div class="flex items-center justify-between gap-2 border-b border-admin-border px-6 py-4">
                    <div>
                        <h2 class="text-base font-semibold text-admin-heading">Riwayat Perubahan Pengurus</h2>
                        <p class="text-[13px] text-slate-500">Reshuffle, PAW, dan masa tugas yang diakhiri pada periode ini.</p>
                    </div>
                    <span class="rounded-full bg-slate-100 px-2.5 py-1 font-mono text-xs text-slate-600">{{ $riwayat->count() }}</span>
                </div>
                <ol class="divide-y divide-admin-border">
                    @foreach ($riwayat as $r)
                        @php
                            $lanjut = $r->penerus;
                            [$ikon, $warna, $judul] = match (true) {
                                $r->alasan_selesai === 'Reshuffle' => ['shuffle', 'bg-ink-50 text-ink-600', 'Reshuffle'],
                                $lanjut !== null => ['swap_horiz', 'bg-bronze-50 text-bronze-600', 'PAW'],
                                default => ['person_off', 'bg-slate-100 text-slate-500', 'Diakhiri'],
                            };
                        @endphp
                        <li class="flex gap-4 px-6 py-4">
                            <span class="grid size-9 shrink-0 place-items-center rounded-xl {{ $warna }}"><span class="material-symbols-outlined text-[18px]!">{{ $ikon }}</span></span>
                            <div class="min-w-0 flex-1 text-sm">
                                <p class="text-admin-heading">
                                    <span class="font-semibold">{{ $judul }}</span> ·
                                    @if ($r->alasan_selesai === 'Reshuffle' && $lanjut)
                                        <b>{{ $r->nama_anggota }}</b> pindah dari {{ $r->namaJabatan() }} ({{ $r->namaTempat() }})
                                        ke {{ $lanjut->namaJabatan() }} ({{ $lanjut->namaTempat() }})
                                    @elseif ($lanjut)
                                        <b>{{ $lanjut->nama_anggota }}</b> menggantikan <b>{{ $r->nama_anggota }}</b> sebagai {{ $r->namaJabatan() }} ({{ $r->namaTempat() }})
                                    @else
                                        Masa tugas <b>{{ $r->nama_anggota }}</b> sebagai {{ $r->namaJabatan() }} ({{ $r->namaTempat() }}) diakhiri
                                    @endif
                                </p>
                                <p class="mt-0.5 text-xs text-slate-500">
                                    {{ $r->selesai->locale('id')->isoFormat('dddd, D MMMM YYYY') }}
                                    @if ($r->alasan_selesai !== 'Reshuffle') · Alasan: {{ $r->alasan_selesai }} @endif
                                    @if ($r->catatan) · {{ $r->catatan }} @endif
                                </p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </section>
        @endif
    </div>
@endsection

@push('addon-script')
    <script>
        (() => {
            const alat = document.querySelector('[data-pengurus-alat]');
            if (!alat) return;
            const cari = alat.querySelector('[data-pengurus-cari]');
            let bidang = '';
            const terapkan = () => {
                const q = cari.value.trim().toLowerCase();
                let total = 0;
                document.querySelectorAll('#struktur [data-grup]').forEach((grup) => {
                    let tampil = 0;
                    grup.querySelectorAll('[data-item]').forEach((el) => {
                        el.hidden = !el.textContent.toLowerCase().includes(q);
                        tampil += !el.hidden;
                    });
                    grup.hidden = (bidang !== '' && grup.dataset.grup !== bidang) || tampil === 0;
                    total += grup.hidden ? 0 : tampil;
                });
                document.querySelector('[data-pengurus-kosong]').classList.toggle('hidden', total > 0);
                alat.querySelector('[data-pengurus-jumlah]').textContent = total;
            };
            alat.querySelectorAll('[data-bidang]').forEach((b) => b.addEventListener('click', () => {
                alat.querySelectorAll('[data-bidang]').forEach((x) => x.toggleAttribute('data-aktif', x === b));
                bidang = b.dataset.bidang;
                terapkan();
            }));
            cari.addEventListener('input', terapkan);
        })();
    </script>
@endpush
