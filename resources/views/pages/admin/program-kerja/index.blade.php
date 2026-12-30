@extends('layouts.admin')

@section('title', 'Program Kerja')

@section('content')
    @php
        $perBidang = $program->groupBy(fn ($p) => $p->bidang->nama_bidang ?? 'Tanpa Bidang');
        $denganKegiatan = $program->where('kegiatan_count', '>', 0)->count();
        $warna = ['bg-ink-500', 'bg-bronze-500', 'bg-success-500', 'bg-danger-400', 'bg-ink-300', 'bg-bronze-300'];
    @endphp

    <div class="mx-auto flex w-full max-w-6xl flex-col gap-6">
        <section class="relative overflow-hidden rounded-2xl bg-ink-800 text-white">
            <span class="material-symbols-outlined pointer-events-none absolute -right-6 -top-8 text-[180px]! text-white/5" aria-hidden="true">checklist</span>
            <div class="relative flex flex-wrap items-start justify-between gap-6 p-6 md:p-8">
                <div class="flex items-start gap-4">
                    <span class="grid size-12 shrink-0 place-items-center rounded-xl bg-ink-500"><span class="material-symbols-outlined text-[24px]!">checklist</span></span>
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wider text-slate-400">Papan Kerja · {{ $tahun ? 'Tahun ' . $tahun : 'Semua tahun' }}</p>
                        <h1 class="text-2xl font-bold tracking-tight md:text-3xl">Program Kerja</h1>
                        <p class="mt-1 max-w-md text-[13px] text-slate-400">Rencana kerja tiap bidang per tahun. Kegiatan yang dilaksanakan dicatat di bawah program kerjanya; tandai bintang untuk menampilkannya di beranda (maksimal 6).</p>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('program-kerja.create', ['tahun' => $tahun]) }}" class="inline-flex items-center gap-2 rounded-[10px] bg-white px-4 py-2.5 text-[13px] font-semibold text-ink-800 transition-colors hover:bg-ink-50">
                        <span class="material-symbols-outlined text-[18px]!">add_task</span>Tambah Program
                    </a>
                </div>
            </div>
            <dl class="relative grid grid-cols-3 border-t border-ink-700">
                @foreach ([['checklist', $program->count(), 'Program kerja'], ['layers', $perBidang->count(), 'Bidang terlibat'], ['event_available', $denganKegiatan . '/' . $program->count(), 'Terlaksana']] as [$ikon, $n, $l])
                    <div class="flex items-center gap-3 px-6 py-4 md:px-8 not-first:border-l not-first:border-ink-700">
                        <span class="material-symbols-outlined text-[20px]! text-slate-400">{{ $ikon }}</span>
                        <div><dd class="text-xl font-bold tabular-nums">{{ $n }}</dd><dt class="text-xs text-slate-400">{{ $l }}</dt></div>
                    </div>
                @endforeach
            </dl>
        </section>

        @include('pages.admin.partials.tab-tahun', ['route' => 'program-kerja.index', 'satuan' => 'program kerja'])

        @if ($program->isEmpty())
            <div class="flex flex-col items-center gap-3 rounded-2xl border border-dashed border-admin-border bg-white px-6 py-14 text-center">
                <span class="grid size-14 place-items-center rounded-full bg-ink-50 text-ink-500"><span class="material-symbols-outlined text-[28px]!">checklist</span></span>
                <p class="font-semibold text-admin-heading">Belum ada program kerja {{ $tahun ? 'tahun ' . $tahun : '' }}</p>
                <p class="text-sm text-slate-500">Tambahkan rencana kerja tiap bidang untuk tahun ini.</p>
                <a href="{{ route('program-kerja.create', ['tahun' => $tahun]) }}" class="btn-simpan mt-2"><span class="material-symbols-outlined text-[18px]!">add_task</span>Tambah Program</a>
            </div>
        @else
            <div class="flex flex-wrap items-center gap-2" data-saring>
                <label class="relative w-full sm:w-80">
                    <span class="material-symbols-outlined pointer-events-none absolute left-3 top-2.5 text-[18px]! text-slate-400" aria-hidden="true">search</span>
                    <input type="search" data-saring-teks placeholder="Cari program kerja atau kegiatan…" class="f-input bg-white py-2 pl-9">
                </label>
                <select data-saring-bidang aria-label="Saring bidang" class="f-input w-full bg-white py-2 sm:w-64">
                    <option value="">Semua bidang</option>
                    @foreach ($perBidang->keys() as $bidang)
                        <option>{{ $bidang }}</option>
                    @endforeach
                </select>
                <select data-saring-status aria-label="Saring status" class="f-input w-full bg-white py-2 sm:w-44">
                    <option value="">Semua status</option>
                    <option value="1">Terlaksana</option>
                    <option value="0">Belum terlaksana</option>
                </select>
            </div>

            <div id="papan" class="flex flex-col gap-5">
                @foreach ($perBidang as $bidang => $items)
                    @php $w = $warna[$loop->index % count($warna)]; @endphp
                    <section data-bidang="{{ $bidang }}" class="overflow-hidden rounded-2xl border border-admin-border bg-white">
                        <header class="flex flex-wrap items-center gap-3 px-5 py-4">
                            <span class="h-8 w-1.5 shrink-0 rounded-full {{ $w }}"></span>
                            <div class="min-w-0 flex-1">
                                <h2 class="text-[15px] font-semibold text-admin-heading">{{ $bidang }}</h2>
                                <p class="text-xs text-slate-500">{{ $items->count() }} program · {{ $items->where('kegiatan_count', '>', 0)->count() }} terlaksana</p>
                            </div>
                            <a href="{{ route('program-kerja.create', ['tahun' => $tahun, 'bidang' => $items->first()->bidang_id]) }}"
                                class="inline-flex items-center gap-1 rounded-lg border border-admin-border px-3 py-1.5 text-xs font-semibold text-slate-600 transition-colors hover:border-ink-200 hover:bg-ink-50 hover:text-ink-700">
                                <span class="material-symbols-outlined text-[16px]!" aria-hidden="true">add</span>Tambah program
                            </a>
                        </header>
                        <div class="overflow-x-auto">
                            {{-- Lebar kolom dikunci supaya tabel semua bidang sejajar. --}}
                            <table class="w-full min-w-[640px] table-fixed text-left text-sm">
                                <thead class="border-y border-admin-border bg-slate-50 text-[11px] uppercase tracking-wide text-slate-500">
                                    <tr>
                                        <th class="px-5 py-2.5 font-semibold">Program kerja</th>
                                        @if (! $tahun)
                                            <th class="w-20 px-3 py-2.5 font-semibold">Tahun</th>
                                        @endif
                                        <th class="w-40 px-3 py-2.5 font-semibold">Status</th>
                                        <th class="w-24 px-3 py-2.5 text-center font-semibold">Kegiatan</th>
                                        <th class="w-52 px-5 py-2.5 text-right font-semibold">Aksi</th>
                                    </tr>
                                </thead>
                                @foreach ($items as $item)
                                    @php $buka = (int) request('program') === $item->id; @endphp
                                    <tbody data-item data-status="{{ $item->kegiatan_count ? 1 : 0 }}" id="program-{{ $item->id }}" class="scroll-mt-24 border-b border-admin-border last:border-b-0">
                                        <tr data-baris class="cursor-pointer transition-colors hover:bg-slate-50">
                                            <td class="px-5 py-3">
                                                <button type="button" data-buka aria-expanded="{{ $buka ? 'true' : 'false' }}" aria-controls="isi-{{ $item->id }}" class="group/buka flex w-full items-center gap-2 text-left">
                                                    <span class="material-symbols-outlined shrink-0 text-[20px]! text-slate-400 transition-transform group-aria-expanded/buka:rotate-90" aria-hidden="true">chevron_right</span>
                                                    <span class="min-w-0">
                                                        <span class="block font-semibold text-admin-heading">{{ $item->name }}</span>
                                                        @if (filled(strip_tags($item->description)))
                                                            <span class="block truncate text-xs text-slate-500">{{ strip_tags($item->description) }}</span>
                                                        @endif
                                                    </span>
                                                </button>
                                            </td>
                                            @if (! $tahun)
                                                <td class="px-3 py-3 font-mono text-xs text-slate-600">{{ $item->tahun ?? '—' }}</td>
                                            @endif
                                            <td class="px-3 py-3">
                                                @if ($item->kegiatan_count)
                                                    <span class="inline-flex items-center gap-1 whitespace-nowrap rounded-full bg-success-50 px-2.5 py-1 text-xs font-medium text-success-700">
                                                        <span class="material-symbols-outlined text-[14px]!" aria-hidden="true">check_circle</span>Terlaksana
                                                    </span>
                                                @else
                                                    <span class="inline-flex items-center gap-1 whitespace-nowrap rounded-full bg-bronze-50 px-2.5 py-1 text-xs font-medium text-bronze-700">
                                                        <span class="material-symbols-outlined text-[14px]!" aria-hidden="true">schedule</span>Belum terlaksana
                                                    </span>
                                                @endif
                                            </td>
                                            <td class="px-3 py-3 text-center font-semibold tabular-nums {{ $item->kegiatan_count ? 'text-admin-heading' : 'text-slate-300' }}">{{ $item->kegiatan_count }}</td>
                                            <td class="px-5 py-3">
                                                <div class="flex items-center justify-end gap-1">
                                                    <a href="{{ route('kegiatan.create', ['program' => $item->id]) }}" class="mr-1 inline-flex items-center gap-1 whitespace-nowrap rounded-lg bg-ink-50 px-2.5 py-1.5 text-xs font-semibold text-ink-700 hover:bg-ink-100">
                                                        <span class="material-symbols-outlined text-[15px]!" aria-hidden="true">add</span>Kegiatan
                                                    </a>
                                                    <a href="{{ route('program-kerja.edit', $item->id) }}" title="Ubah program"
                                                        class="grid size-8 place-items-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-ink-600"><span class="material-symbols-outlined text-[17px]!">edit</span></a>
                                                    <form action="{{ route('program-kerja.destroy', $item->id) }}" method="POST">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" title="Hapus program" data-konfirmasi-judul="Hapus {{ $item->name }}?" data-konfirmasi="{{ $item->kegiatan_count ? $item->kegiatan_count . ' kegiatan beserta foto galerinya ikut terhapus. ' : '' }}Data yang dihapus tidak bisa dikembalikan."
                                                            class="grid size-8 place-items-center rounded-lg text-slate-500 hover:bg-danger-50 hover:text-danger-600"><span class="material-symbols-outlined text-[17px]!">delete</span></button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                        <tr id="isi-{{ $item->id }}" @if (! $buka) hidden @endif>
                                            <td colspan="{{ $tahun ? 4 : 5 }}" class="bg-slate-50 px-5 pb-5 pt-3">
                                                @if (filled(strip_tags($item->description)))
                                                    <p class="mb-3 max-w-3xl text-[13px] text-slate-600">{{ strip_tags($item->description) }}</p>
                                                @endif
                                                @if ($item->kegiatan_count)
                                                    <ul class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                                                        @foreach ($item->kegiatan as $k)
                                                            @include('pages.admin.program-kerja.kegiatan', ['k' => $k])
                                                        @endforeach
                                                    </ul>
                                                @else
                                                    <p class="text-[13px] text-slate-500">Belum ada kegiatan yang dicatat untuk program ini.</p>
                                                @endif
                                            </td>
                                        </tr>
                                    </tbody>
                                @endforeach
                            </table>
                        </div>
                    </section>
                @endforeach
                <p data-kosong hidden class="rounded-2xl border border-dashed border-admin-border bg-white px-6 py-10 text-center text-sm text-slate-500">Tidak ada program kerja yang cocok.</p>
            </div>

            {{-- Bilah simpan unggulan --}}
            <div class="sticky bottom-6 z-20 mx-auto flex w-fit items-center gap-3 rounded-full bg-ink-800 py-1.5 pl-5 pr-1.5 text-white shadow-lg shadow-black/20">
                <span class="flex items-center gap-1 text-xs"><span class="material-symbols-outlined text-[15px]! text-bronze-300 [font-variation-settings:'FILL'_1]">star</span>
                    Unggulan beranda: <b data-checked-count class="font-mono">0</b><span class="text-slate-400">/6</span></span>
                <button type="button" id="checkedActivity"
                    class="rounded-full bg-white px-4 py-1.5 text-xs font-semibold text-ink-800 transition-colors hover:bg-ink-50">Simpan pilihan</button>
            </div>
        @endif
    </div>

    <form action="{{ route('checked-activity') }}" method="POST" id="formUnggulan" class="hidden">
        @csrf
        @method('DELETE')
        <input type="hidden" name="selectedIdsToDelete">
    </form>
@endsection

@push('addon-script')
    <script>
        (() => {
            const tombol = document.getElementById('checkedActivity');
            if (!tombol) return;
            const lain = @json($unggulanLain);
            const kotak = () => [...document.querySelectorAll('input.checkbox')];
            const hitung = () => (document.querySelector('[data-checked-count]').textContent = kotak().filter((k) => k.checked).length + lain.length);
            kotak().forEach((k) => k.addEventListener('change', hitung));
            hitung();

            tombol.addEventListener('click', async () => {
                const ids = [...kotak().filter((k) => k.checked).map((k) => k.value), ...lain];
                if (ids.length > 6) return notif('peringatan', 'Maksimal 6 kegiatan unggulan untuk beranda.', 'Terlalu banyak dipilih');
                const ok = await konfirmasi({
                    judul: 'Simpan kegiatan unggulan?',
                    pesan: ids.length ? `${ids.length} kegiatan akan tampil di beranda.` : 'Tidak ada kegiatan unggulan yang tampil di beranda.',
                    ya: 'Ya, simpan',
                });
                if (!ok) return;
                document.querySelector('#formUnggulan [name="selectedIdsToDelete"]').value = ids.join(',');
                memuat(tombol, true, 'Menyimpan…');
                document.getElementById('formUnggulan').requestSubmit();
            });
            // Buka-tutup kegiatan: klik di mana saja pada baris program, kecuali tombol aksinya.
            const papan = document.getElementById('papan');
            const buka = (item, ya) => {
                item.querySelector('[data-buka]').setAttribute('aria-expanded', ya);
                item.rows[1].hidden = !ya;
            };
            papan.addEventListener('click', (e) => {
                const baris = e.target.closest('[data-baris]');
                if (!baris || e.target.closest('a, form')) return;
                const item = baris.parentElement;
                buka(item, item.rows[1].hidden);
            });

            // Saringan: kata kunci + bidang + status. Kata kunci yang cocok dengan kegiatan membuka daftarnya.
            const [teks, bidang, status] = ['teks', 'bidang', 'status'].map((n) => document.querySelector(`[data-saring-${n}]`));
            const saring = (e) => {
                const q = teks.value.trim().toLowerCase();
                let ada = 0;
                papan.querySelectorAll('[data-bidang]').forEach((s) => {
                    let n = 0;
                    s.querySelectorAll('[data-item]').forEach((item) => {
                        const kegiatan = [...item.querySelectorAll('[data-nama-kegiatan]')].some((k) => k.textContent.toLowerCase().includes(q));
                        const cocok = (!bidang.value || s.dataset.bidang === bidang.value) && (!status.value || item.dataset.status === status.value)
                            && (kegiatan || item.querySelector('[data-buka]').textContent.toLowerCase().includes(q));
                        item.hidden = !cocok;
                        n += cocok;
                        if (e.target === teks) buka(item, !!q && kegiatan);
                    });
                    s.hidden = !n;
                    ada += n;
                });
                papan.querySelector('[data-kosong]').hidden = ada > 0;
            };
            teks.addEventListener('input', saring);
            [bidang, status].forEach((el) => el.addEventListener('change', saring));
        })();
    </script>
@endpush
