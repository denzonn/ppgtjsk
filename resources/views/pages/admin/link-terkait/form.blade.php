{{-- Form tambah/ubah link terkait. $data = null saat tambah. --}}
<x-admin.form :kembali="route('link-terkait.index')" :label="$data ? 'Ubah Tautan Portal' : 'Footer Situs Publik'"
    :judul="$data ? 'Edit Link Terkait' : 'Tambah Link Terkait'">
    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
        <form action="{{ $data ? route('link-terkait.update', $data->id) : route('link-terkait.store') }}" method="POST" class="f-kartu lg:col-span-7">
            @csrf
            @if ($data) @method('put') @endif
            <label class="f-label">
                <span>Label Tautan <span class="f-wajib">*</span></span>
                <input type="text" name="label" id="label" class="f-input" placeholder="mis. Gereja Toraja"
                    value="{{ old('label', $data?->label) }}" data-pratinjau="label" required>
            </label>
            <label class="f-label">
                <span>URL Tujuan <span class="f-wajib">*</span></span>
                <span class="relative flex items-center">
                    <span class="material-symbols-outlined pointer-events-none absolute left-3 text-[18px]! text-slate-400">link</span>
                    <input type="text" name="link" id="link" class="f-input f-mono pl-10" placeholder="https://gerejatoraja.org"
                        value="{{ old('link', $data?->link) }}" data-pratinjau="link" required>
                </span>
            </label>
            <div class="f-aksi">
                <a href="{{ route('link-terkait.index') }}" class="btn-batal">Batal</a>
                <button type="submit" class="btn-simpan"><span class="material-symbols-outlined text-[18px]!">add_link</span>Simpan Link</button>
            </div>
        </form>

        <aside class="overflow-hidden rounded-2xl border border-admin-border bg-white lg:col-span-5">
            <div class="flex items-center gap-2 border-b border-admin-border bg-slate-50 px-4 py-2.5">
                <span class="size-2.5 rounded-full bg-slate-300"></span><span class="size-2.5 rounded-full bg-slate-300"></span><span class="size-2.5 rounded-full bg-slate-300"></span>
                <span class="ml-2 font-mono text-xs text-slate-500">footer / link-terkait</span>
            </div>
            <div class="flex flex-col gap-4 p-6">
                <p class="f-eyebrow">Pratinjau Kartu Tautan</p>
                <div class="flex items-center justify-between gap-4 rounded-xl border border-admin-border bg-slate-50 p-4">
                    <div class="flex min-w-0 items-center gap-3">
                        <span class="grid size-10 shrink-0 place-items-center rounded-[10px] bg-ink-50 font-bold text-ink-500" data-pratinjau-isi="label" data-format="inisial" data-kosong="L"></span>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-admin-heading" data-pratinjau-isi="label" data-kosong="Nama Tautan Baru"></p>
                            <p class="truncate font-mono text-xs text-slate-500" data-pratinjau-isi="link" data-format="host" data-kosong="contoh-domain.org"></p>
                        </div>
                    </div>
                    <span class="material-symbols-outlined text-[18px]! text-slate-400">open_in_new</span>
                </div>
            </div>
        </aside>
    </div>
</x-admin.form>
