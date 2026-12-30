@extends('layouts.admin')

@section('title')
    Iuran Anggota
@endsection

@section('content')
    @php
        $namaBulan = \App\Models\Iuran::BULAN[$acuan];
        $jumlah = $baris->countBy('status');
        // [label, badge, warna kartu, ikon]
        $status = [
            'lunas' => ['Sudah bayar ' . $namaBulan, 'bg-emerald-100 text-emerald-700 ring-emerald-600/20', 'bg-emerald-50 text-emerald-900 ring-emerald-200', 'check_circle'],
            'tunggak' => ['Belum bayar ' . $namaBulan, 'bg-amber-100 text-amber-800 ring-amber-600/20', 'bg-amber-50 text-amber-900 ring-amber-200', 'schedule'],
            'belum' => ['Belum bayar sama sekali', 'bg-red-100 text-red-700 ring-red-600/20', 'bg-red-50 text-red-900 ring-red-200', 'cancel'],
        ];
        $terkumpul = $iuran->sum(fn ($i) => nominal($i->jumlah));
        // Kelompok dari menu Kelompok + kelompok lain yang masih dipakai anggota/iuran lama.
        $kelompok = \App\Models\Kelompok::pilihan()->pluck('nama')->merge($baris->pluck('kelompok'))->filter(fn ($k) => filled($k) && $k !== '-')->unique()->sort()->values();
    @endphp

    <div class="mx-auto flex w-full max-w-6xl flex-col gap-6" data-iuran>
        {{-- Ringkasan --}}
        <header class="overflow-hidden rounded-2xl bg-admin-ink text-white">
            <div class="flex flex-wrap items-center justify-between gap-4 p-6">
                <div class="flex items-center gap-4">
                    <span class="grid size-12 place-items-center rounded-xl bg-white/10 text-[#aec7f7]">
                        <span class="material-symbols-outlined text-[26px]!" aria-hidden="true">savings</span>
                    </span>
                    <div>
                        <h1 class="text-xl font-bold tracking-tight">Iuran Anggota {{ $tahun }}</h1>
                        <p class="text-sm text-slate-400">Status dihitung sampai bulan <b class="text-white">{{ $namaBulan }}</b> · terkumpul <b class="text-white">{{ rupiah($terkumpul) }}</b></p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <form method="GET" data-tanpa-loading>
                        <select name="tahun" onchange="this.form.submit()" aria-label="Tahun"
                            class="rounded-lg border-0 bg-white/10 px-3 py-2 text-sm font-semibold text-white ring-1 ring-white/20 [&>option]:text-admin-ink">
                            @foreach ($daftarTahun as $t)
                                <option value="{{ $t }}" @selected($t === $tahun)>{{ $t }}</option>
                            @endforeach
                        </select>
                    </form>
                    <a href="{{ route('iuran.create', ['tahun' => $tahun]) }}"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-white px-4 py-2 text-sm font-semibold text-admin-ink hover:bg-[#aec7f7]">
                        <span class="material-symbols-outlined text-[18px]!" aria-hidden="true">add_card</span> Catat iuran
                    </a>
                </div>
            </div>
            <div class="grid grid-cols-1 gap-px bg-white/10 sm:grid-cols-3">
                @foreach ($status as $k => [$label, , $kartu, $ik])
                    <button type="button" data-saring-status="{{ $k }}"
                        class="flex items-center gap-3 bg-admin-ink px-6 py-4 text-left transition-colors hover:bg-white/5 data-[pilih]:bg-white/10">
                        <span class="grid size-10 place-items-center rounded-xl ring-1 {{ $kartu }}">
                            <span class="material-symbols-outlined text-[22px]! [font-variation-settings:'FILL'_1]" aria-hidden="true">{{ $ik }}</span>
                        </span>
                        <span>
                            <span class="block text-2xl font-bold leading-none tabular-nums">{{ $jumlah[$k] ?? 0 }}</span>
                            <span class="mt-1 block text-xs text-slate-400">{{ $label }}</span>
                        </span>
                    </button>
                @endforeach
            </div>
        </header>

        {{-- Filter --}}
        <div class="flex flex-wrap items-center gap-2">
            <label class="flex flex-1 items-center gap-2 rounded-xl border border-admin-border bg-white px-4 py-2.5 focus-within:border-admin">
                <span class="material-symbols-outlined text-[18px]! text-admin-text" aria-hidden="true">search</span>
                <input type="search" data-cari placeholder="Cari nama anggota…" class="w-full bg-transparent text-sm outline-none">
            </label>
            <select data-kelompok class="rounded-xl border border-admin-border bg-white px-3 py-2.5 text-sm" aria-label="Kelompok">
                <option value="">Semua kelompok</option>
                @foreach ($kelompok as $k)
                    <option>{{ $k }}</option>
                @endforeach
            </select>
            <button type="button" data-saring-status="" class="rounded-xl border border-admin-border bg-white px-3 py-2.5 text-sm font-semibold text-admin-text hover:text-admin-heading">Tampilkan semua</button>
        </div>

        {{-- Daftar --}}
        <div class="overflow-hidden rounded-2xl border border-admin-border bg-white">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-admin-body/70 text-[11px] uppercase tracking-wide text-admin-text">
                        <tr>
                            <th class="px-4 py-3 font-semibold">Anggota</th>
                            <th class="px-2 py-3 font-semibold">Bulan dibayar</th>
                            <th class="px-3 py-3 font-semibold">Status</th>
                            <th class="px-3 py-3 text-right font-semibold">Nominal</th>
                            <th class="w-24 px-3 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-admin-border">
                        @forelse ($baris as $b)
                            @php [$label, $badge] = $status[$b->status]; @endphp
                            <tr class="transition-colors hover:bg-admin-body/40" data-baris data-status="{{ $b->status }}" data-kelompok="{{ $b->kelompok }}" data-nama="{{ mb_strtolower($b->nama) }}">
                                <td class="px-4 py-3">
                                    <span class="flex items-center gap-3">
                                        <span class="grid size-9 shrink-0 place-items-center rounded-full text-xs font-bold {{ ['lunas' => 'bg-emerald-100 text-emerald-700', 'tunggak' => 'bg-amber-100 text-amber-800', 'belum' => 'bg-red-100 text-red-700'][$b->status] }}">
                                            {{ mb_strtoupper(mb_substr($b->nama, 0, 1)) }}
                                        </span>
                                        <span class="min-w-0">
                                            <span class="block truncate font-semibold text-admin-heading">{{ $b->nama }}</span>
                                            <span class="block text-xs text-admin-text">
                                                {{ $b->kelompok ?: 'Tanpa kelompok' }}
                                                @unless ($b->anggota || $b->iuran->data_anggota_id)
                                                    · <span class="text-amber-700">belum tertaut ke data anggota</span>
                                                @endunless
                                            </span>
                                        </span>
                                    </span>
                                </td>
                                <td class="px-2 py-3">
                                    <span class="grid w-max grid-cols-12 gap-0.5" aria-label="{{ \App\Models\Iuran::ringkas($b->bulan) }}">
                                        @foreach (\App\Models\Iuran::BULAN as $no => $nm)
                                            @php $bayar = in_array($no, $b->bulan); @endphp
                                            <span title="{{ $nm }} {{ $tahun }}: {{ $bayar ? 'sudah bayar' : 'belum' }}"
                                                class="grid size-6 place-items-center rounded text-[10px] font-bold
                                                {{ $bayar ? 'bg-emerald-500 text-white' : ($no <= $acuan ? 'bg-red-50 text-red-400 ring-1 ring-inset ring-red-200' : 'bg-admin-body text-slate-400') }}
                                                {{ $no === $acuan ? 'outline-2 outline-offset-1 outline-admin' : '' }} tabular-nums">{{ $no }}</span>
                                        @endforeach
                                    </span>
                                </td>
                                <td class="px-3 py-3">
                                    <span class="inline-flex items-center whitespace-nowrap rounded-full px-2.5 py-1 text-[11px] font-semibold ring-1 {{ $badge }}">
                                        {{ $b->status === 'lunas' ? 'Sudah bayar' : ($b->status === 'tunggak' ? 'Nunggak ' . $b->tunggakan . ' bln' : 'Belum sama sekali') }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-3 py-3 text-right font-semibold tabular-nums">
                                    {{ $b->iuran ? rupiah($b->iuran->jumlah) : '—' }}
                                    @if ($foto = $b->iuran?->daftarBukti())
                                        <a href="{{ end($foto) }}" target="_blank" rel="noopener" title="Lihat bukti terakhir ({{ count($foto) }} foto)"
                                            class="mt-0.5 flex items-center justify-end gap-1 text-[11px] font-semibold text-admin hover:underline">
                                            <span class="material-symbols-outlined text-[14px]!" aria-hidden="true">receipt_long</span>{{ count($foto) }} bukti
                                        </a>
                                    @elseif ($b->bulan)
                                        <span class="mt-0.5 block text-[11px] font-medium text-amber-700">Belum ada bukti</span>
                                    @endif
                                </td>
                                <td class="px-3 py-3 text-right">
                                    <a href="{{ $b->iuran ? route('iuran.edit', $b->iuran->id) : route('iuran.create', ['anggota' => $b->anggota->id, 'tahun' => $tahun]) }}"
                                        class="inline-flex items-center gap-1 whitespace-nowrap rounded-lg px-2.5 py-1.5 text-xs font-semibold {{ $b->iuran ? 'text-admin hover:bg-admin-light' : 'bg-admin text-white hover:bg-admin-dark' }}">
                                        <span class="material-symbols-outlined text-[15px]!" aria-hidden="true">{{ $b->iuran ? 'edit_calendar' : 'add' }}</span>
                                        {{ $b->iuran ? 'Ubah' : 'Catat' }}
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-12 text-center text-admin-text">Belum ada anggota.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <p data-kosong hidden class="px-4 py-10 text-center text-sm text-admin-text">Tidak ada anggota yang cocok dengan filter.</p>
            <div data-lagi hidden class="flex items-center justify-between gap-3 border-t border-admin-border bg-admin-body/40 px-4 py-3 text-sm">
                <span class="text-admin-text" data-lagi-info></span>
                <button type="button" class="rounded-lg bg-white px-3 py-1.5 font-semibold text-admin ring-1 ring-admin-border hover:bg-admin-light">Tampilkan 50 lagi</button>
            </div>
        </div>

        <p class="flex flex-wrap items-center gap-4 text-xs text-admin-text">
            <span class="flex items-center gap-1.5"><span class="size-3 rounded bg-emerald-500"></span> sudah dibayar</span>
            <span class="flex items-center gap-1.5"><span class="size-3 rounded bg-red-50 ring-1 ring-inset ring-red-200"></span> belum dibayar (sudah lewat)</span>
            <span class="flex items-center gap-1.5"><span class="size-3 rounded bg-admin-body"></span> bulan mendatang</span>
            <span class="flex items-center gap-1.5"><span class="size-3 rounded outline-2 outline-admin"></span> bulan acuan</span>
        </p>
    </div>
@endsection

@push('addon-script')
    <script>
        (() => {
            const root = document.querySelector('[data-iuran]');
            const cari = root.querySelector('[data-cari]');
            const kelompok = root.querySelector('[data-kelompok]');
            let status = '';
            // ponytail: semua baris dirender server, ditampilkan bertahap 50-an di browser; pindah ke paginasi server kalau anggota ribuan.
            const PER = 50;
            let batas = PER;
            const lagi = root.querySelector('[data-lagi]');
            lagi.querySelector('button').addEventListener('click', () => { batas += PER; saring(false); });
            const saring = (ulang = true) => {
                if (ulang) batas = PER;
                const q = cari.value.trim().toLowerCase();
                let cocok = 0;
                root.querySelectorAll('[data-baris]').forEach((tr) => {
                    const ok = (!status || tr.dataset.status === status) && (!kelompok.value || tr.dataset.kelompok === kelompok.value) && tr.dataset.nama.includes(q);
                    tr.hidden = !ok || cocok >= batas;
                    cocok += ok;
                });
                root.querySelector('[data-kosong]').hidden = cocok > 0;
                lagi.hidden = cocok <= batas;
                root.querySelector('[data-lagi-info]').textContent = `Menampilkan ${Math.min(batas, cocok)} dari ${cocok} anggota`;
                root.querySelectorAll('[data-saring-status]').forEach((b) => b.toggleAttribute('data-pilih', !!status && b.dataset.saringStatus === status));
            };
            root.querySelectorAll('[data-saring-status]').forEach((b) => b.addEventListener('click', () => {
                status = status === b.dataset.saringStatus ? '' : b.dataset.saringStatus;
                saring();
            }));
            cari.addEventListener('input', () => saring());
            kelompok.addEventListener('change', () => saring());
            saring();
        })();
    </script>
@endpush
