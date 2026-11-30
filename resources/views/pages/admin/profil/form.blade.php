{{-- Form tambah/ubah profil periode. $profil = null saat tambah; $periodes = daftar periode. --}}
<x-admin.form :kembali="route('profil-ppgt.index')" :label="$profil ? 'Ubah Sejarah Periode' : 'Sejarah & Arsip Organisasi'"
    :judul="$profil ? 'Edit Profil Kepengurusan' : 'Tambah Profil Periode'">
    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
        <form action="{{ $profil ? route('profil-ppgt.update', $profil->id) : route('profil-ppgt.store') }}" method="POST" enctype="multipart/form-data" class="f-kartu lg:col-span-7">
            @csrf
            @if ($profil) @method('PUT') @endif
            <label class="f-label">
                <span>Periode Kepengurusan <span class="f-wajib">*</span></span>
                <select name="periode_id" id="periode_id" class="f-input" data-pratinjau="periode" required>
                    @foreach ($periodes as $periode)
                        <option value="{{ $periode->id }}" @selected(old('periode_id', $profil?->periode_id) == $periode->id)>{{ $periode->label() }}</option>
                    @endforeach
                </select>
            </label>
            <div class="f-label">
                <span>Sejarah Kepengurusan</span>
                <textarea name="content" id="content" rows="8" class="f-input" data-pratinjau="sejarah">{!! old('content', $profil?->content) !!}</textarea>
            </div>
            @include('pages.admin.partials.photo-picker', [
                'name' => 'photo', 'label' => $profil ? 'Ganti Foto Kepengurusan (opsional)' : 'Foto Kepengurusan', 'required' => !$profil, 'shape' => 'wide',
                'kelas' => '', 'pratinjau' => 'foto', 'current' => $profil?->photo,
                'hint' => $profil ? 'Tidak perlu unggah bila tidak ingin mengganti foto.' : 'Foto bersama pengurus, disarankan landscape 16:9.',
            ])
            <div class="f-aksi">
                <a href="{{ route('profil-ppgt.index') }}" class="btn-batal">Batal</a>
                <button type="submit" class="btn-simpan"><span class="material-symbols-outlined text-[18px]!">save</span>{{ $profil ? 'Simpan Perubahan' : 'Simpan Profil' }}</button>
            </div>
        </form>

        <aside class="f-kartu-sm lg:col-span-5">
            <span class="f-eyebrow text-ink-500!">Pratinjau Timeline Profil</span>
            <div class="overflow-hidden rounded-2xl border border-admin-border bg-slate-50">
                <div class="relative grid h-36 place-items-center bg-ink-800 text-white">
                    <img data-pratinjau-gambar="foto" @if ($profil?->photo) src="{{ $profil->photo }}" @endif alt="" class="absolute inset-0 size-full object-cover {{ $profil?->photo ? '' : 'hidden' }}">
                    <span data-pratinjau-kosong class="material-symbols-outlined text-[32px]! {{ $profil?->photo ? 'hidden' : '' }}">groups</span>
                </div>
                <div class="flex flex-col gap-1.5 p-4">
                    <span class="f-eyebrow text-ink-500!">Periode</span>
                    <h2 class="text-base font-bold text-admin-heading" data-pratinjau-isi="periode"></h2>
                    <p class="text-[13px] text-slate-500" data-pratinjau-isi="sejarah" data-format="potong" data-kosong="Ringkasan sejarah kepengurusan periode ini akan tampil di halaman Sejarah & Profil."></p>
                </div>
            </div>
        </aside>
    </div>
</x-admin.form>

@push('addon-script')
    @include('pages.admin.partials.editor', ['pilih' => '#content'])
@endpush
