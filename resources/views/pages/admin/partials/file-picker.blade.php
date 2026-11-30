{{--
    Pemilih berkas non-foto (PDF/DOCX): kotak putus-putus, nama berkas terpilih tampil langsung.
    Param: $name, $label, $hint, $accept, $required (bool), $ikon (Material Symbols), $warna (kelas ikon), $current (nama berkas lama|null)
--}}
<div class="f-label">
    <span>{{ $label }} @if (!empty($required))<span class="f-wajib">*</span>@endif</span>
    <label class="group flex cursor-pointer items-center justify-between gap-4 rounded-[10px] border-2 border-dashed border-slate-300 bg-slate-50 p-4 transition-colors hover:border-ink-500 hover:bg-ink-50/40">
        <span class="flex min-w-0 items-center gap-3">
            <span class="grid size-10 shrink-0 place-items-center rounded-[10px] {{ $warna ?? 'bg-ink-50 text-ink-500' }}">
                <span class="material-symbols-outlined text-[22px]!">{{ $ikon ?? 'attach_file' }}</span>
            </span>
            <span class="flex min-w-0 flex-col">
                <span class="truncate text-sm font-semibold text-admin-heading" data-file-name>{{ !empty($current) ? basename($current) : 'Klik untuk memilih berkas' }}</span>
                <span class="text-[13px] font-normal text-slate-500">{{ $hint }}</span>
            </span>
        </span>
        <span class="shrink-0 rounded-[10px] border border-admin-border bg-white px-3.5 py-2 text-xs font-semibold text-admin-heading group-hover:text-ink-500">{{ !empty($current) ? 'Ganti' : 'Pilih File' }}</span>
        <input type="file" name="{{ $name }}" accept="{{ $accept ?? '' }}" class="sr-only" @if (!empty($required)) required @endif
            onchange="this.closest('label').querySelector('[data-file-name]').textContent = this.files[0]?.name || 'Klik untuk memilih berkas'">
    </label>
</div>
