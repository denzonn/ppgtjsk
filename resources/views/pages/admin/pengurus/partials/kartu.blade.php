{{--
    Kartu satu pengurus (bidang maupun kelompok) di menu Pengurus. Parameter: $item (AnggotaBidang aktif).
    Masa koreksi (≤ 2 hari): Ubah & Hapus bebas. Lewat itu: Hapus = buka Pergantian (PAW / akhiri), riwayat tetap ada.
--}}
@php
    $jab = $item->namaJabatan();
    $pimpinan = str_contains(strtolower($jab), 'ketua') || $item->peran_kelompok === 'koordinator';
    $koreksi = $item->bolehDiubah();
@endphp
<article data-item class="group relative flex flex-col items-center gap-3 rounded-2xl border p-5 text-center transition-colors {{ $pimpinan ? 'border-ink-200 bg-ink-50/50' : 'border-admin-border bg-white hover:border-ink-200' }}">
    <div class="absolute right-2 top-2 flex gap-0.5 opacity-0 transition-opacity group-hover:opacity-100 focus-within:opacity-100">
        <a href="{{ route('pengurus.perubahan', $item->id) }}" title="Pergantian ({{ $item->diKelompok() ? 'PAW' : 'PAW / Reshuffle' }})"
            class="grid size-7 place-items-center rounded-lg bg-white text-slate-500 ring-1 ring-admin-border hover:text-bronze-600">
            <span class="material-symbols-outlined text-[15px]!">swap_horiz</span></a>
        <a href="{{ route('pengurus.edit', $item->id) }}" title="{{ $koreksi ? 'Ubah (masa koreksi)' : 'Ubah foto' }}"
            class="grid size-7 place-items-center rounded-lg bg-white text-slate-500 ring-1 ring-admin-border hover:text-ink-600">
            <span class="material-symbols-outlined text-[15px]!">{{ $koreksi ? 'edit' : 'photo_camera' }}</span></a>
        @if ($koreksi)
            <form action="{{ route('pengurus.destroy', $item->id) }}" method="POST">
                @csrf
                @method('DELETE')
                <button type="submit" title="Hapus (masih masa koreksi)" data-konfirmasi-judul="Hapus {{ $item->nama_anggota }}?"
                    data-konfirmasi="Masih dalam masa koreksi {{ \App\Models\AnggotaBidang::BATAS_UBAH_HARI }} hari, data dihapus permanen."
                    class="grid size-7 place-items-center rounded-lg bg-white text-slate-500 ring-1 ring-admin-border hover:text-danger-500">
                    <span class="material-symbols-outlined text-[15px]!">delete</span></button>
            </form>
        @else
            <a href="{{ route('pengurus.perubahan', $item->id) }}" title="Lewat masa koreksi: hapus = PAW / akhiri masa tugas (riwayat tetap ada)"
                class="grid size-7 place-items-center rounded-lg bg-white text-slate-500 ring-1 ring-admin-border hover:text-danger-500">
                <span class="material-symbols-outlined text-[15px]!">person_remove</span></a>
        @endif
    </div>
    <img data-default="orang" src="{{ $item->foto }}" alt="{{ $item->nama_anggota }}"
        class="size-20 rounded-full object-cover ring-4 {{ $pimpinan ? 'ring-ink-100' : 'ring-slate-100' }}">
    <div class="min-w-0 w-full">
        <h3 class="truncate text-sm font-semibold text-admin-heading">{{ $item->nama_anggota }}</h3>
        <span class="mt-1.5 inline-flex max-w-full items-center gap-1 truncate rounded-full px-2.5 py-0.5 text-xs font-medium {{ $pimpinan ? 'bg-ink-500 text-white' : 'bg-slate-100 text-slate-600' }}">
            @if ($pimpinan)<span class="material-symbols-outlined text-[13px]!">military_tech</span>@endif
            {{ $jab }}
        </span>
        @if ($item->jenis !== 'awal' && $item->sebelumnya)
            <p class="mt-1.5 text-[11px] leading-4 text-bronze-600">
                {{ $item->jenis === 'paw' ? 'PAW, menggantikan ' . $item->sebelumnya->nama_anggota : 'Reshuffle dari ' . ($item->sebelumnya->jabatan->nama_jabatan ?? '-') }}
                · {{ $item->mulai?->locale('id')->isoFormat('D MMM YYYY') }}
            </p>
        @endif
        @if ($koreksi)
            <p class="mt-1.5 text-[11px] leading-4 text-ink-500" title="Setelah itu ganti orang lewat PAW">
                Masa koreksi s.d. {{ $item->created_at?->addDays(\App\Models\AnggotaBidang::BATAS_UBAH_HARI)->locale('id')->isoFormat('D MMM, HH:mm') }}</p>
        @endif
    </div>
</article>
