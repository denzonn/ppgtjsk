@extends('layouts.admin')

@section('title', 'Tambah Periode')

@section('content')
    @php
        $sebelum = auth()->user()->periode ?? \App\Models\Periode::orderByDesc('tahun_selesai')->first();
        $awal = old('tahun_mulai', $mulai);
    @endphp
    <x-admin.form :kembali="route('periode.index')" label="Perencanaan Kepengurusan" judul="Tambah Periode Baru">
        <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
            <form action="{{ route('periode.store') }}" method="POST" class="f-kartu lg:col-span-7">
                @csrf
                <div>
                    <h2 class="text-base font-semibold text-admin-heading">Rentang Tahun Jabatan</h2>
                    <p class="mt-1 text-[13px] text-slate-500">Pilih durasi cepat atau tentukan tahun selesai secara manual.</p>
                </div>
                <div class="flex flex-col gap-1.5">
                    <span class="text-xs font-semibold text-admin-heading">Durasi Cepat</span>
                    <div class="grid grid-cols-3 gap-2" data-durasi>
                        @foreach ([2, 3, 5] as $n)
                            <button type="button" data-tahun="{{ $n }}"
                                class="rounded-[10px] border border-admin-border bg-slate-50 px-3 py-2.5 text-xs font-semibold text-slate-600 transition-colors hover:bg-ink-50 data-aktif:border-ink-500 data-aktif:bg-ink-50 data-aktif:text-ink-700">{{ $n }} Tahun</button>
                        @endforeach
                    </div>
                </div>
                <div class="grid grid-cols-1 items-end gap-4 sm:grid-cols-2">
                    <label class="f-label">
                        <span>Tahun Mulai <span class="f-wajib">*</span></span>
                        <input type="number" name="tahun_mulai" id="tahun_mulai" min="2000" max="2100" placeholder="{{ now()->year }}" value="{{ $awal }}" @readonly($mulai)
                            class="f-input f-mono tabular-nums read-only:cursor-not-allowed read-only:bg-slate-100" data-pratinjau="mulai" required>
                    </label>
                    <label class="f-label">
                        <span>Tahun Selesai <span class="f-wajib">*</span></span>
                        <input type="number" name="tahun_selesai" id="tahun_selesai" min="2000" max="2100" placeholder="{{ now()->year + 2 }}" value="{{ old('tahun_selesai') }}"
                            class="f-input f-mono tabular-nums" data-pratinjau="selesai" required>
                    </label>
                </div>
                <div class="f-info">
                    <span class="material-symbols-outlined text-[18px]! text-ink-500">info</span>
                    <div class="flex flex-col gap-1">
                        <p>Akun periode hanya bisa dipakai selama tahun berjalan masih di dalam rentang ini.</p>
                        @if ($mulai)
                            <p>Tahun mulai otomatis melanjutkan akhir periode terakhir (<b class="font-mono text-admin-heading">{{ $mulai }}</b>); maksimal <b class="text-admin-heading">5 tahun</b>.</p>
                        @endif
                    </div>
                </div>
                <div class="f-aksi">
                    <a href="{{ route('periode.index') }}" class="btn-batal">Batal</a>
                    <button type="submit" class="btn-simpan"><span class="material-symbols-outlined text-[18px]!">check</span>Simpan Periode</button>
                </div>
            </form>

            <aside class="flex flex-col gap-4 rounded-2xl bg-ink-800 p-6 text-white lg:col-span-5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium uppercase tracking-wider text-slate-400">Pratinjau Linimasa</span>
                    <span class="rounded-full bg-ink-500 px-2.5 py-0.5 text-xs font-medium">Durasi <span data-lama>–</span> Tahun</span>
                </div>
                <div>
                    <p class="text-[13px] text-slate-400">Periode yang akan dibuat</p>
                    <p class="mt-1 text-4xl font-bold tabular-nums">
                        <span data-pratinjau-isi="mulai" data-kosong="____"></span> – <span data-pratinjau-isi="selesai" data-kosong="____"></span>
                    </p>
                </div>
                <div class="flex flex-col gap-2 border-t border-ink-700 pt-3">
                    @if ($sebelum)
                        <div class="flex items-center justify-between rounded-[10px] bg-ink-700 p-3">
                            <div>
                                <p class="text-xs font-semibold">{{ $sebelum->label() }}</p>
                                <p class="text-[13px] text-slate-400">Periode sebelumnya</p>
                            </div>
                            <span class="rounded-full bg-success-100 px-2 py-0.5 text-xs font-medium text-success-800">{{ $sebelum->status() }}</span>
                        </div>
                        <span class="material-symbols-outlined self-center text-[20px]! text-slate-400">arrow_downward</span>
                    @endif
                    <div class="flex items-center justify-between rounded-[10px] border border-ink-400 bg-ink-50 p-3 text-ink-900">
                        <div>
                            <p class="text-[13px] font-semibold"><span data-pratinjau-isi="mulai" data-kosong="____"></span> – <span data-pratinjau-isi="selesai" data-kosong="____"></span></p>
                            <p class="text-[13px]">Siap untuk pembuatan akun baru</p>
                        </div>
                        <span class="rounded-full bg-ink-500 px-2 py-0.5 text-xs font-medium text-white">Baru</span>
                    </div>
                </div>
            </aside>
        </div>
    </x-admin.form>
@endsection

@push('addon-script')
    <script>
        (() => {
            const mulai = document.getElementById('tahun_mulai');
            const selesai = document.getElementById('tahun_selesai');
            const tombol = document.querySelectorAll('[data-durasi] [data-tahun]');
            const hitung = () => {
                const lama = selesai.value - mulai.value;
                document.querySelector('[data-lama]').textContent = mulai.value && selesai.value && lama > 0 ? lama : '–';
                tombol.forEach((b) => b.toggleAttribute('data-aktif', +b.dataset.tahun === lama));
            };
            tombol.forEach((b) => b.addEventListener('click', () => {
                if (!mulai.value) mulai.value = new Date().getFullYear();
                selesai.value = +mulai.value + +b.dataset.tahun;
                [mulai, selesai].forEach((el) => el.dispatchEvent(new Event('input')));
            }));
            [mulai, selesai].forEach((el) => el.addEventListener('input', hitung));
            hitung();
        })();
    </script>
@endpush
