@extends('layouts.admin')

@section('title', 'Admin Renungan Harian')

@section('content')
    <x-admin.form :kembali="route('renungan-harian.index')" label="Ubah Santapan Rohani" judul="Edit Renungan Harian">
        <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
            <form action="{{ route('renungan-harian.update', $renungan->id) }}" method="POST" class="f-kartu lg:col-span-7">
                @csrf
                @method('PUT')
                @php $otomatis = (bool) (session()->hasOldInput() ? old('youtube_otomatis') : $renungan->youtube_otomatis); @endphp
                {{-- Isian manual: disembunyikan saat mode otomatis (semuanya diambil dari video) --}}
                <div class="flex flex-col gap-5" data-yt-manual @if ($otomatis) hidden @endif>
                    <label class="f-label">
                        <span>Judul Renungan</span>
                        <input type="text" name="judul" id="judul" class="f-input" value="{{ old('judul', $renungan->judul) }}" data-pratinjau="judul">
                    </label>
                    <label class="f-label">
                        <span>Ayat Bacaan</span>
                        <input type="text" name="ayat" id="ayat" class="f-input" placeholder="mis. Roma 11 : 33–36" value="{{ old('ayat', $renungan->ayat) }}" data-pratinjau="ayat">
                    </label>
                    <div class="f-label">
                        <span>Isi Renungan</span>
                        <textarea name="isi" id="isi" rows="6" class="f-input" data-pratinjau="isi">{{ old('isi', $renungan->isi) }}</textarea>
                    </div>
                </div>
                {{-- Mode otomatis: video, judul, ayat & isi diambil dari video terbaru channel (feed RSS YouTube) --}}
                <div class="flex flex-col gap-4 rounded-xl border border-admin-border bg-slate-50/70 p-4">
                    <label class="flex cursor-pointer items-start justify-between gap-4">
                        <span>
                            <span class="flex items-center gap-1.5 text-sm font-semibold text-admin-heading">
                                <span class="material-symbols-outlined text-[20px]! text-danger-500">smart_display</span>Video Otomatis dari YouTube</span>
                            <span class="mt-0.5 block text-[13px] text-slate-500">Video, judul, ayat bacaan, dan isi diambil dari video terbaru channel di bawah (judul &amp; deskripsi video). Dicek tiap jam, dan langsung saat disimpan.</span>
                        </span>
                        <input type="checkbox" name="youtube_otomatis" value="1" @checked($otomatis) class="peer sr-only" data-yt-toggle>
                        <span class="relative mt-1 h-5 w-9 shrink-0 rounded-full bg-slate-300 transition-colors peer-checked:bg-ink-500 after:absolute after:left-0.5 after:top-0.5 after:size-4 after:rounded-full after:bg-white after:transition-transform peer-checked:after:translate-x-4"></span>
                    </label>

                    <div class="flex flex-col gap-4" data-yt-otomatis @unless ($otomatis) hidden @endunless>
                        <label class="f-label">
                            <span>Channel YouTube <span class="f-wajib">*</span></span>
                            <input type="text" name="youtube_channel" class="f-input f-mono" placeholder="https://www.youtube.com/@NamaChannel"
                                value="{{ old('youtube_channel', $renungan->youtube_channel) }}">
                            <span class="font-normal text-slate-500">Tempel link channel, @handle, atau ID channel (UC…).</span>
                        </label>
                        <label class="f-label">
                            <span>Kata Kunci Judul <span class="font-normal text-slate-400">(opsional)</span></span>
                            <input type="text" name="youtube_kata_kunci" class="f-input" placeholder="mis. Renungan, Saat Teduh"
                                value="{{ old('youtube_kata_kunci', $renungan->youtube_kata_kunci) }}">
                            <span class="font-normal text-slate-500">Hanya video yang judulnya memuat salah satu kata ini (pisahkan dengan koma). Video Shorts selalu dilewati.</span>
                        </label>
                        @if ($renungan->youtube_dicek_at)
                            <p class="flex items-start gap-1.5 rounded-lg bg-white px-3 py-2 text-[12px] {{ str_starts_with((string) $renungan->youtube_status, 'Gagal') ? 'text-danger-600' : 'text-slate-600' }}">
                                <span class="material-symbols-outlined text-[16px]!">history</span>
                                <span>Dicek {{ $renungan->youtube_dicek_at->timezone('Asia/Makassar')->locale('id')->diffForHumans() }} — {{ $renungan->youtube_status }}</span>
                            </p>
                        @endif
                    </div>
                </div>

                <label class="f-label" data-yt-manual @if ($otomatis) hidden @endif>
                    <span>URL Video YouTube</span>
                    <input type="text" name="url_youtube" id="url_youtube" class="f-input f-mono" placeholder="https://www.youtube.com/embed/..." value="{{ old('url_youtube', $renungan->url_youtube) }}">
                </label>
                <div class="f-aksi">
                    <button type="submit" formaction="{{ route('renungan-harian.cek-youtube', $renungan->id) }}" data-yt-otomatis @unless ($otomatis) hidden @endunless
                        class="btn-batal inline-flex items-center gap-1.5"><span class="material-symbols-outlined text-[18px]!">sync</span>Simpan &amp; Cek Sekarang</button>
                    <a href="{{ route('renungan-harian.index') }}" class="btn-batal">Batal</a>
                    <button type="submit" class="btn-simpan"><span class="material-symbols-outlined text-[18px]!">save</span>Simpan Renungan</button>
                </div>
            </form>

            <aside class="overflow-hidden rounded-2xl border border-admin-border bg-white lg:col-span-5">
                <div class="grid h-36 place-items-center bg-ink-800 text-white">
                    @if ($renungan->url_youtube)
                        <iframe src="{{ $renungan->url_youtube }}" class="size-full" title="Video renungan" allowfullscreen loading="lazy"></iframe>
                    @else
                        <span class="flex flex-col items-center gap-1.5"><span class="material-symbols-outlined text-[36px]!">play_circle</span><span class="text-xs">Belum ada video</span></span>
                    @endif
                </div>
                <div class="flex flex-col gap-2 p-4">
                    <span class="w-fit rounded-full bg-ink-50 px-2.5 py-0.5 text-xs font-medium text-ink-600" data-pratinjau-isi="ayat" data-kosong="Ayat Bacaan"></span>
                    <h2 class="text-sm font-semibold text-admin-heading" data-pratinjau-isi="judul" data-kosong="Renungan Harian"></h2>
                    <p class="text-[13px] text-slate-500" data-pratinjau-isi="isi" data-format="potong"></p>
                </div>
            </aside>
        </div>
    </x-admin.form>
@endsection

@push('addon-script')
    @include('pages.admin.partials.editor', ['pilih' => '#isi'])
    <script>
        // Otomatis aktif → tampilkan pengaturan channel, sembunyikan isian URL manual.
        document.querySelector('[data-yt-toggle]')?.addEventListener('change', (e) => {
            document.querySelectorAll('[data-yt-otomatis]').forEach((el) => (el.hidden = !e.target.checked));
            document.querySelectorAll('[data-yt-manual]').forEach((el) => (el.hidden = e.target.checked));
        });
    </script>
@endpush
