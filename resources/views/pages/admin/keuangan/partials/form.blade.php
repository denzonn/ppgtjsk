{{--
    Form tambah/ubah pemasukan, pengeluaran & piutang (bentuknya sama).
    Param: $jenis = pemasukan|pengeluaran|piutang, $data = model|null (null saat tambah).
--}}
@php
    $cfg = [
        'pemasukan' => ['warna' => 'success', 'judul' => 'Pemasukan', 'label' => 'Kas Masuk PPGT', 'tanda' => '+', 'ikon' => 'savings', 'bukti' => 'receipt_long',
            'model' => \App\Models\PemasukanKeuangan::class, 'contoh' => 'mis. Persembahan Ibadah Minggu atau Donasi Kegiatan', 'cepat' => [100000, 250000, 500000, 1000000]],
        'pengeluaran' => ['warna' => 'danger', 'judul' => 'Pengeluaran', 'label' => 'Kas Keluar PPGT', 'tanda' => '-', 'ikon' => 'outbox', 'bukti' => 'receipt',
            'model' => \App\Models\PengeluaranKeuangan::class, 'contoh' => 'mis. Konsumsi Rapat Pengurus atau Perlengkapan Ibadah', 'cepat' => [50000, 150000, 300000, 500000]],
        'piutang' => ['warna' => 'bronze', 'judul' => 'Piutang', 'label' => 'Catatan Tagihan', 'tanda' => '', 'ikon' => 'assignment_add', 'bukti' => 'description',
            'model' => \App\Models\PiutangKeuangan::class, 'contoh' => 'mis. Kasbon Panitia Natal (nama pengutang)', 'cepat' => [100000, 250000, 500000, 1000000]],
    ][$jenis];
    $w = $cfg['warna'];
    // Kelas ditulis utuh supaya terbaca Tailwind.
    $k = [
        'success' => ['teks' => 'text-success-600', 'bg' => 'bg-success-500', 'hover' => 'hover:bg-success-700', 'muda' => 'bg-success-50 text-success-700', 'fokus' => 'focus:border-success-400! focus:ring-success-100!'],
        'danger' => ['teks' => 'text-danger-500', 'bg' => 'bg-danger-500', 'hover' => 'hover:bg-danger-700', 'muda' => 'bg-danger-50 text-danger-700', 'fokus' => 'focus:border-danger-400! focus:ring-danger-100!'],
        'bronze' => ['teks' => 'text-bronze-500', 'bg' => 'bg-bronze-500', 'hover' => 'hover:bg-bronze-700', 'muda' => 'bg-bronze-50 text-bronze-700', 'fokus' => 'focus:border-bronze-400! focus:ring-bronze-100!'],
    ][$w];
    $q = $cfg['model']::query();
    if ($jenis === 'piutang') $q->where('status', '!=', 'Lunas');
    $total = $q->get()->sum(fn ($r) => nominal($r->jumlah));
    $foto = $data && !str_contains((string) $data->photo, 'nodata') ? $data->photo : null;
@endphp
<x-admin.form :kembali="route($jenis . '.index')" :label="$data ? 'Ubah ' . $cfg['label'] : $cfg['label']"
    :judul="($data ? 'Edit ' : 'Catat ') . $cfg['judul'] . ($data ? ' PPGT' : ' Baru')" :warna="$w">
    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
        <form action="{{ $data ? route($jenis . '.update', $data->id) : route($jenis . '.store') }}" method="POST" enctype="multipart/form-data" class="f-kartu lg:col-span-7">
            @csrf
            @if ($data) @method('put') @endif
            <label class="f-label">
                <span>Keterangan {{ $cfg['judul'] }} <span class="f-wajib">*</span></span>
                <input type="text" name="keterangan" id="keterangan" class="f-input {{ $k['fokus'] }}" placeholder="{{ $cfg['contoh'] }}"
                    value="{{ old('keterangan', $data?->keterangan) }}" data-pratinjau="ket" required>
            </label>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <label class="f-label">
                    <span>Nominal <span class="f-wajib">*</span></span>
                    <span class="relative">
                        <span class="absolute left-3.5 top-1/2 -translate-y-1/2 font-mono text-[13px] text-slate-500">Rp</span>
                        <input type="text" inputmode="numeric" data-rupiah name="jumlah" id="jumlah" class="f-input f-mono pl-10 {{ $k['fokus'] }}" placeholder="0"
                            value="{{ old('jumlah', $data ? nominal($data->jumlah) : '') }}" data-pratinjau="nom" required>
                    </span>
                </label>
                @if ($jenis === 'piutang')
                    @if ($data)
                        <label class="f-label">
                            <span>Status Piutang <span class="f-wajib">*</span></span>
                            @if ($data->status === 'Lunas')
                                <span class="f-input bg-success-50! text-success-700">Telah Lunas</span>
                            @else
                                <select name="status" class="f-input {{ $k['fokus'] }}" data-pratinjau="status">
                                    <option value="Belum Lunas" selected>Belum Lunas</option>
                                    <option value="Lunas">Lunas</option>
                                </select>
                            @endif
                        </label>
                    @endif
                @else
                    <label class="f-label">
                        <span>Tanggal Transaksi <span class="f-wajib">*</span></span>
                        <input type="date" name="tanggal" id="tanggal" max="{{ now()->format('Y-m-d') }}" class="f-input f-mono {{ $k['fokus'] }}"
                            value="{{ old('tanggal', $data?->tanggal ?? now()->format('Y-m-d')) }}" data-pratinjau="tgl" required>
                    </label>
                @endif
            </div>
            <div class="flex flex-col gap-1.5">
                <span class="f-eyebrow">Nominal Cepat</span>
                <div class="flex flex-wrap gap-2">
                    @foreach ($cfg['cepat'] as $n)
                        <button type="button" class="f-chip font-mono" data-isi="#jumlah" data-nilai="{{ $n }}">{{ rupiah($n) }}</button>
                    @endforeach
                </div>
            </div>
            <div class="f-label">
                <span>Catatan (opsional)</span>
                <textarea name="catatan" id="catatan" rows="3" class="f-input" data-pratinjau="cat">{!! old('catatan', $data?->catatan) !!}</textarea>
            </div>
            @include('pages.admin.partials.photo-picker', [
                'name' => 'photo', 'label' => $data ? 'Ganti Foto Slip (opsional)' : 'Bukti / Foto Slip', 'shape' => 'wide', 'kelas' => '', 'current' => $foto,
                'hint' => $data ? 'Biarkan kosong jika slip tidak berubah.' : 'Foto bukti transfer, kwitansi, atau nota (JPG/PNG).',
            ])
            <div class="f-aksi">
                <a href="{{ route($jenis . '.index') }}" class="btn-batal">Batal</a>
                <button type="submit" class="btn-simpan {{ $k['bg'] }} hover:bg-ink-800"><span class="material-symbols-outlined text-[18px]!">{{ $data ? 'save' : $cfg['ikon'] }}</span>{{ $data ? 'Simpan Perubahan' : 'Simpan ' . $cfg['judul'] }}</button>
            </div>
        </form>

        <aside class="flex flex-col gap-4 lg:col-span-5">
            <div class="flex flex-col gap-2 rounded-2xl {{ $k['bg'] }} p-6 text-white">
                <span class="text-xs font-medium uppercase tracking-wider opacity-90">{{ $jenis === 'piutang' ? 'Total Piutang Belum Lunas' : 'Total ' . $cfg['judul'] . ' Periode Ini' }}</span>
                <p class="text-2xl font-bold tabular-nums">{{ rupiah($total) }}</p>
                <p class="text-[13px] opacity-90">Angka ini sudah termasuk semua catatan yang tersimpan, belum termasuk isian di form.</p>
            </div>
            <div class="f-kartu-sm">
                <span class="f-eyebrow">Pratinjau Baris Transaksi</span>
                <div class="flex items-center justify-between gap-3 rounded-[10px] border border-admin-border bg-slate-50 p-4">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold text-admin-heading" data-pratinjau-isi="ket" data-kosong="{{ $cfg['judul'] }} Baru PPGT"></p>
                        <p class="truncate font-mono text-xs text-slate-500">
                            @if ($jenis === 'piutang')
                                <span data-pratinjau-isi="status" data-kosong="{{ $data?->status ?? 'Belum Lunas' }}"></span>
                            @else
                                <span data-pratinjau-isi="tgl" data-format="tanggal"></span>
                            @endif
                        </p>
                    </div>
                    <span class="shrink-0 rounded-full px-2.5 py-1 font-mono text-xs tabular-nums {{ $k['muda'] }}">{{ $cfg['tanda'] }}<span data-pratinjau-isi="nom" data-format="rupiah" data-kosong="Rp 0"></span></span>
                </div>
                <p class="text-[13px] text-slate-500" data-pratinjau-isi="cat" data-format="potong" data-kosong="Belum ada catatan tambahan."></p>
            </div>
        </aside>
    </div>
</x-admin.form>

@push('addon-script')
    <script>
        ClassicEditor.create(document.querySelector('#catatan')).then((editor) => {
            const el = editor.sourceElement;
            editor.model.document.on('change:data', () => { el.value = editor.getData(); el.dispatchEvent(new Event('input')); });
        }).catch(console.error);
    </script>
@endpush
