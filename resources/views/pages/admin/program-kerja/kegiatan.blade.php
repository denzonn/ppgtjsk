{{-- Satu baris kegiatan di bawah program kerjanya. $k = Kegiatan (dengan galeri_count). --}}
<li class="flex items-center gap-3 rounded-xl border border-admin-border bg-white p-2 has-[.checkbox:checked]:border-bronze-300">
    <span class="relative grid size-16 shrink-0 place-items-center overflow-hidden rounded-lg bg-slate-100 text-slate-400">
        <span class="material-symbols-outlined text-[18px]!" aria-hidden="true">event</span>
        <img src="{{ $k->photo }}" alt="" loading="lazy" onerror="this.hidden=true" class="absolute inset-0 size-full object-cover">
    </span>
    <span class="flex min-w-0 flex-1 flex-col">
        <span data-nama-kegiatan class="line-clamp-2 text-[13px] font-semibold leading-snug text-admin-heading">{{ $k->name }}</span>
        <a href="{{ route('gallery-kegiatan.create', ['kegiatan' => $k->id]) }}" title="Tambah foto galeri"
            class="inline-flex w-fit items-center gap-1 text-[11px] text-slate-500 hover:text-ink-600">
            <span class="material-symbols-outlined text-[13px]!" aria-hidden="true">photo_library</span>{{ $k->galeri_count }} foto
        </a>
    </span>
    <span class="flex shrink-0 items-center">
        <label title="Unggulan beranda"
            class="grid size-7 cursor-pointer place-items-center rounded-lg text-slate-400 transition-colors hover:text-bronze-500 has-[:checked]:text-bronze-500">
            <input type="checkbox" value="{{ $k->id }}" aria-label="Unggulan beranda: {{ $k->name }}" class="checkbox peer sr-only" @checked($k->checked)>
            <span class="material-symbols-outlined text-[18px]! peer-checked:[font-variation-settings:'FILL'_1]" aria-hidden="true">star</span>
        </label>
        <a href="{{ route('kegiatan.edit', $k->id) }}" title="Ubah kegiatan"
            class="grid size-7 place-items-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-ink-600"><span class="material-symbols-outlined text-[16px]!">edit</span></a>
        <form action="{{ route('kegiatan.destroy', $k->id) }}" method="POST">
            @csrf
            @method('DELETE')
            <button type="submit" title="Hapus kegiatan" data-konfirmasi-judul="Hapus {{ $k->name }}?" data-konfirmasi="{{ $k->galeri_count ? $k->galeri_count . ' foto galeri ikut terhapus. ' : '' }}Data yang dihapus tidak bisa dikembalikan."
                class="grid size-7 place-items-center rounded-lg text-slate-500 hover:bg-danger-50 hover:text-danger-600"><span class="material-symbols-outlined text-[16px]!">delete</span></button>
        </form>
    </span>
</li>
