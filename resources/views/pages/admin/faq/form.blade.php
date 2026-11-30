{{-- Form tambah/ubah FAQ. $faq = null saat tambah. --}}
<x-admin.form :kembali="route('faq.index')" :label="$faq ? 'Ubah Data FAQ' : 'Tanya Jawab Jemaat'"
    :judul="$faq ? 'Edit Pertanyaan FAQ' : 'Tambah Pertanyaan FAQ'">
    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
        <form action="{{ $faq ? route('faq.update', $faq->id) : route('faq.store') }}" method="POST" class="f-kartu lg:col-span-7">
            @csrf
            @if ($faq) @method('put') @endif
            @unless ($faq)
                <div class="flex flex-col gap-2">
                    <span class="f-eyebrow">Template Cepat</span>
                    <div class="flex flex-wrap gap-2">
                        @foreach ([
                            'Bagaimana cara mendaftar sebagai anggota baru PPGT?',
                            'Berapa iuran bulanan anggota?',
                            'Kapan ibadah mingguan PPGT dilaksanakan?',
                        ] as $saran)
                            <button type="button" class="f-chip" data-isi="#pertanyaan" data-nilai="{{ $saran }}">{{ $saran }}</button>
                        @endforeach
                    </div>
                </div>
            @endunless
            <label class="f-label">
                <span class="flex justify-between">Pertanyaan <span class="f-wajib">*</span></span>
                <input type="text" name="pertanyaan" id="pertanyaan" class="f-input" placeholder="mis. Bagaimana cara membayar iuran bulanan?"
                    value="{{ old('pertanyaan', $faq?->pertanyaan) }}" data-pratinjau="tanya" required>
            </label>
            <div class="f-label">
                <span>Jawaban <span class="f-wajib">*</span></span>
                <textarea name="jawaban" id="jawaban" rows="6" class="f-input" data-pratinjau="jawab">{!! old('jawaban', $faq?->jawaban) !!}</textarea>
            </div>
            <div class="f-aksi">
                <a href="{{ route('faq.index') }}" class="btn-batal">Batal</a>
                <button type="submit" class="btn-simpan"><span class="material-symbols-outlined text-[18px]!">check_circle</span>{{ $faq ? 'Simpan Perubahan' : 'Simpan FAQ' }}</button>
            </div>
        </form>

        <aside class="f-kartu-sm lg:col-span-5">
            <span class="f-eyebrow text-ink-500!">Pratinjau Accordion</span>
            <div class="flex flex-col gap-2 rounded-2xl border border-admin-border bg-slate-50 p-4">
                <div class="flex items-start gap-3">
                    <span class="grid size-8 shrink-0 place-items-center rounded-[10px] bg-ink-50 text-ink-500"><span class="material-symbols-outlined text-[18px]!">help</span></span>
                    <h2 class="text-sm font-semibold text-admin-heading" data-pratinjau-isi="tanya" data-kosong="Judul pertanyaan FAQ"></h2>
                </div>
                <p class="border-t border-admin-border pt-2 pl-11 text-[13px] leading-relaxed text-slate-500" data-pratinjau-isi="jawab" data-format="potong"
                    data-kosong="Jawaban yang ditulis akan muncul di isi accordion halaman Tanya Jawab."></p>
            </div>
            <div class="flex items-start gap-3 rounded-[10px] bg-ink-50 p-4 text-[13px] text-ink-700">
                <span class="material-symbols-outlined text-[18px]!">tips_and_updates</span>
                <p>Gunakan kalimat tanya yang sering ditanyakan anggota baru agar mudah ditemukan.</p>
            </div>
        </aside>
    </div>
</x-admin.form>

@push('addon-script')
    <script>
        ClassicEditor.create(document.querySelector('#jawaban')).then((editor) => {
            const el = editor.sourceElement;
            editor.model.document.on('change:data', () => { el.value = editor.getData(); el.dispatchEvent(new Event('input')); });
        }).catch(console.error);
    </script>
@endpush
