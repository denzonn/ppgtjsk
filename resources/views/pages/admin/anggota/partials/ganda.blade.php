{{-- Panel kemungkinan data ganda (DataAnggota::kemungkinanGanda). Dicek admin dulu, baru digabung. --}}
@if ($ganda)
    @php
        $kolom = [
            'NIK' => fn ($a) => $a->nik,
            'Tgl lahir' => fn ($a) => $a->tanggal_lahir ? \Carbon\Carbon::parse($a->tanggal_lahir)->locale('id')->isoFormat('D MMM YYYY') : null,
            'Tempat lahir' => fn ($a) => $a->tempat_lahir,
            'No HP' => fn ($a) => $a->no_hp,
            'Kelompok' => fn ($a) => $a->wilayah,
        ];
        // Data paling lengkap jadi pilihan default untuk dipertahankan.
        $kelengkapan = fn ($a) => collect($a->getFillable())->filter(fn ($k) => filled($a->$k))->count();
        $nadaAlasan = fn ($t) => str_contains($t, 'beda') ? 'bg-white text-amber-700 ring-amber-300' : 'bg-amber-500 text-white ring-amber-500';
    @endphp

    <section class="mb-6 overflow-hidden rounded-xl border border-amber-300 bg-linear-to-b from-amber-50 to-white" data-ganda>
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-amber-200 px-5 py-4">
            <div class="flex items-center gap-3">
                <span class="grid size-10 place-items-center rounded-xl bg-amber-500 text-white shadow-sm shadow-amber-500/40">
                    <span class="material-symbols-outlined text-[22px]!" aria-hidden="true">group_work</span>
                </span>
                <div>
                    <h2 class="text-base font-bold text-amber-950">Kemungkinan data ganda</h2>
                    <p class="text-sm text-amber-800/80">{{ count($ganda) }} kelompok nama terlihat seperti orang yang sama. Cek dulu datanya, lalu gabungkan bila memang sama.</p>
                </div>
            </div>
            <span class="flex items-center gap-3 text-[11px] text-amber-900/70">
                <span class="flex items-center gap-1"><span class="size-2.5 rounded-sm bg-amber-200"></span> isian berbeda</span>
                <span class="flex items-center gap-1"><span class="size-2.5 rounded-sm bg-emerald-100 ring-1 ring-emerald-300"></span> dipertahankan</span>
            </span>
        </div>

        <div class="flex flex-col gap-3 p-4">
            @foreach ($ganda as $g)
                @php
                    $formId = 'gabung-' . $loop->index;
                    $default = $g['anggota']->sortByDesc($kelengkapan)->first()->id;
                    // Kolom yang isinya berbeda antar data (diabaikan bila kosong)
                    $beda = collect($kolom)->map(fn ($f) => $g['anggota']->map($f)->filter()->unique()->count() > 1);
                @endphp
                @if ($loop->index === 5)
                    <details class="group/lagi flex flex-col gap-3">
                        <summary class="cursor-pointer list-none rounded-lg border border-dashed border-amber-300 py-2 text-center text-sm font-semibold text-amber-800 hover:bg-amber-50 group-open/lagi:mb-3 [&::-webkit-details-marker]:hidden">
                            Tampilkan {{ count($ganda) - 5 }} kelompok lainnya
                        </summary>
                        <div class="flex flex-col gap-3">
                @endif

                <article class="overflow-hidden rounded-xl border border-amber-200 bg-white shadow-sm">
                    <div class="flex flex-wrap items-center gap-1.5 border-b border-amber-100 bg-amber-50/60 px-4 py-2">
                        @foreach ($g['alasan'] as $al)
                            <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold ring-1 {{ $nadaAlasan($al) }}">{{ $al }}</span>
                        @endforeach
                        <span class="ml-auto text-[11px] text-admin-text">{{ $g['anggota']->count() }} data</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="text-[11px] uppercase tracking-wide text-admin-text">
                                <tr>
                                    <th class="w-24 px-4 py-2 font-semibold">Pertahankan</th>
                                    <th class="px-3 py-2 font-semibold">Nama</th>
                                    @foreach (array_keys($kolom) as $judul)
                                        <th class="px-3 py-2 font-semibold">{{ $judul }}</th>
                                    @endforeach
                                    <th class="px-3 py-2 font-semibold">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-amber-100">
                                @foreach ($g['anggota'] as $a)
                                    <tr class="transition-colors has-checked:bg-emerald-50/70">
                                        <td class="px-4 py-2.5">
                                            <input type="radio" name="pertahankan" value="{{ $a->id }}" form="{{ $formId }}" @checked($a->id === $default)
                                                class="size-4 accent-emerald-600" aria-label="Pertahankan {{ $a->nama }}">
                                            <input type="hidden" name="ids[]" value="{{ $a->id }}" form="{{ $formId }}">
                                        </td>
                                        <td class="px-3 py-2.5">
                                            <a href="{{ route('data-anggota.edit', $a->id) }}" class="font-semibold text-admin-heading hover:text-admin hover:underline">{{ $a->nama }}</a>
                                            <span class="block text-[11px] text-admin-text">{{ $kelengkapan($a) }} kolom terisi · ditambahkan {{ $a->created_at?->locale('id')->diffForHumans() ?? '-' }}</span>
                                        </td>
                                        @foreach ($kolom as $judul => $f)
                                            @php $v = $f($a); @endphp
                                            <td class="px-3 py-2.5 text-xs {{ $v && $beda[$judul] ? 'bg-amber-100/70 font-semibold text-amber-900' : 'text-admin-text' }}">{{ $v ?: '—' }}</td>
                                        @endforeach
                                        <td class="px-3 py-2.5">
                                            <span class="whitespace-nowrap rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $a->status_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">{{ $a->status_active ? 'Anggota' : 'Menunggu ACC' }}</span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <form id="{{ $formId }}" action="{{ route('data-anggota.gabung') }}" method="POST"
                        class="flex flex-wrap items-center justify-between gap-2 border-t border-amber-100 px-4 py-2.5">
                        @csrf
                        <p class="text-xs text-admin-text">Data terpilih dipertahankan; kolomnya yang kosong diisi dari data lain, lalu data lain dihapus.</p>
                        <span class="flex gap-2">
                            <button type="submit" formaction="{{ route('data-anggota.bukan-ganda') }}"
                                class="rounded-lg border border-admin-border bg-white px-3 py-1.5 text-xs font-semibold text-admin-text hover:bg-admin-body hover:text-admin-heading">Bukan orang yang sama</button>
                            <button type="submit" data-konfirmasi-judul="Gabungkan data ini?" data-konfirmasi="Data yang dipilih dipertahankan dan dilengkapi; data lainnya dihapus." data-konfirmasi-ya="Ya, gabungkan" data-loading="Menggabungkan…"
                                class="inline-flex items-center gap-1 rounded-lg bg-amber-500 px-3 py-1.5 text-xs font-semibold text-white hover:bg-amber-600">
                                <span class="material-symbols-outlined text-[15px]!" aria-hidden="true">merge</span> Gabungkan
                            </button>
                        </span>
                    </form>
                </article>

                @if ($loop->last && $loop->count > 5)
                        </div>
                    </details>
                @endif
            @endforeach
        </div>
    </section>
@endif
