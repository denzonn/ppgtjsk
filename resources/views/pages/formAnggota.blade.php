@extends('layouts.app')

@section('title')
    Form Database Anggota — PPGT Jemaat Satria Kasih
@endsection

@php
    $star = 'text-danger-500';
    $bagian = 'pub-kartu flex flex-col gap-4 p-6 lg:p-8';
    $judulBagian = 'font-display text-xl font-semibold';
    $selects = [
        'Informasi Kesehatan & Status' => [
            'jenis_kelamin' => ['Jenis Kelamin', ['Laki-laki', 'Perempuan']],
            'golongan_darah' => ['Golongan Darah', ['A', 'B', 'AB', 'O', 'Tidak Tahu']],
            'rhesus' => ['Rhesus', ['+', '-', 'Tidak Tahu']],
            'bersedia' => ['Bersedia Donor Darah?', ['Ya', 'Tidak']],
            'status' => ['Status Pernikahan', ['Belum Menikah', 'Menikah']],
            'keanggotaan' => ['Keanggotaan', ['SIDI' => 'SIDI', 'BAPTIS' => 'BAPTIS', 'BAPTIS DEWASA' => 'BAPTIS DEWASA', 'BELUM' => 'Belum']],
        ],
        'Pendidikan & Keluarga' => [
            'pendidikan' => ['Pendidikan Terakhir', ['SD / Sederajat', 'SMP / Sederajat', 'SMA / Sederajat', 'D3 (Diploma)', 'S1 (Sarjana)', 'S2 (Magister)', 'S3 (Doktor)']],
            'pekerjaan' => ['Pekerjaan', ['Pelajar', 'Mahasiswa', 'PNS', 'Wiraswasta', 'Wirausaha', 'Lainnya']],
            'domisili' => ['Keterangan Domisili', ['Di Dalam Wilayah Pelayanan', 'Di Luar Wilayah Pelayanan']],
        ],
    ];
    $teks = [
        ['nama', 'Nama Lengkap', 'text', 'Masukkan nama lengkap'],
        ['email', 'Alamat Email', 'email', 'nama@email.com'],
        ['no_hp', 'No. HP / WhatsApp', 'tel', '08xxxxxxxxxx (tanpa tanda -)'],
        ['tempat_lahir', 'Tempat Lahir', 'text', 'Kota / Kabupaten'],
    ];
    $pilihanKelompok = \App\Models\Kelompok::pilihan();
@endphp

@section('content')
    <div class="font-beranda text-pub-ink antialiased">
        <section class="bg-pub-bg pt-16">
            <div class="mx-auto flex max-w-4xl flex-col gap-8 px-4 py-8 sm:px-6 lg:py-12">
                <div class="flex flex-col gap-1 text-center">
                    <h1 class="pub-h1">Form Pengisian Database Anggota</h1>
                    <p class="pub-desk">Silakan mengisi data diri Anda dengan lengkap untuk pendataan anggota PPGT Jemaat Satria Kasih.</p>
                </div>

                @if ($errors->any())
                    <div class="rounded-xl bg-danger-50 p-4 text-sm text-danger-600">
                        <ul class="list-disc pl-5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('form-anggota-store') }}" method="POST" id="formDocument" class="flex flex-col gap-6">
                    @csrf

                    <!-- 1. Data Pribadi -->
                    <section class="{{ $bagian }}">
                        <h2 class="{{ $judulBagian }}">1. Data Pribadi</h2>

                        <label class="pub-label">
                            <span>NIK <span class="{{ $star }}">*</span></span>
                            <input type="text" name="nik" id="nik" inputmode="numeric" class="pub-input" placeholder="Masukkan 16 digit NIK Anda" required>
                        </label>

                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            @foreach ($teks as [$name, $text, $type, $ph])
                                <label class="pub-label">
                                    <span>{{ $text }} <span class="{{ $star }}">*</span></span>
                                    <input type="{{ $type }}" name="{{ $name }}" id="{{ $name }}" class="pub-input" placeholder="{{ $ph }}" required
                                        @if ($type === 'tel') inputmode="numeric" pattern="[0-9]*" @endif>
                                </label>
                            @endforeach
                        </div>

                        <label class="pub-label">
                            <span>Tanggal Lahir <span class="{{ $star }}">*</span></span>
                            <input type="date" name="tanggal_lahir" id="tanggal_lahir" class="pub-input" required>
                        </label>

                        <label class="pub-label">
                            <span>Alamat Lengkap <span class="{{ $star }}">*</span></span>
                            <textarea name="alamat" id="alamat" rows="3" class="pub-input" placeholder="Masukkan alamat domisili saat ini" required></textarea>
                        </label>
                    </section>

                    @foreach ($selects as $judul => $fields)
                        <!-- {{ $loop->iteration + 1 }}. {{ $judul }} -->
                        <section class="{{ $bagian }}">
                            <h2 class="{{ $judulBagian }}">{{ $loop->iteration + 1 }}. {{ $judul }}</h2>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                                @foreach ($fields as $name => [$text, $options])
                                    <label class="pub-label">
                                        <span>{{ $text }} <span class="{{ $star }}">*</span></span>
                                        <select name="{{ $name }}" id="{{ $name }}" class="pub-input">
                                            @foreach ($options as $value => $option)
                                                <option value="{{ is_int($value) ? $option : $value }}">{{ $option }}</option>
                                            @endforeach
                                        </select>
                                    </label>
                                @endforeach

                                @if ($loop->last)
                                    <label class="pub-label">
                                        <span>Nama Ayah <span class="{{ $star }}">*</span></span>
                                        <input type="text" name="nama_ayah" id="nama_ayah" class="pub-input" placeholder="Masukkan nama ayah" required>
                                    </label>
                                    <label class="pub-label">
                                        <span>Nama Ibu <span class="{{ $star }}">*</span></span>
                                        <input type="text" name="nama_ibu" id="nama_ibu" class="pub-input" placeholder="Masukkan nama ibu" required>
                                    </label>
                                    <label class="pub-label">
                                        <span>Keterangan Tinggal <span class="{{ $star }}">*</span></span>
                                        <select name="keterangan_tinggal" id="keterangan_tinggal" class="pub-input">
                                            @foreach (['Bersama Orang Tua', 'Rumah Keluarga', 'Kos-kosan', 'Asrama'] as $option)
                                                <option value="{{ $option }}">{{ $option }}</option>
                                            @endforeach
                                        </select>
                                    </label>
                                @endif
                            </div>
                        </section>
                    @endforeach

                    <!-- 4. Kelompok Pelayanan & Kaderisasi -->
                    <section class="{{ $bagian }}">
                        <h2 class="{{ $judulBagian }}">4. Kelompok Pelayanan &amp; Kaderisasi</h2>

                        <div class="flex flex-col gap-2">
                            <label class="pub-label">
                                <span>Wilayah Kelompok <span class="{{ $star }}">*</span></span>
                                <select name="wilayah" id="wilayah" class="pub-input" required>
                                    @forelse ($pilihanKelompok as $k)
                                        <option value="{{ $k->nama }}" @selected(old('wilayah') == $k->nama)>{{ $k->nama }}</option>
                                    @empty
                                        <option value="">Belum ada data kelompok — hubungi pengurus</option>
                                    @endforelse
                                </select>
                            </label>
                            @if ($pilihanKelompok->contains(fn ($k) => $k->keterangan))
                                <ul class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                    @foreach ($pilihanKelompok as $k)
                                        <li class="flex gap-2 rounded-xl bg-pub-bg px-3 py-2.5 text-[13px] leading-5 text-pub-muted">
                                            <span class="material-symbols-outlined shrink-0 text-[18px]! text-pub" aria-hidden="true">location_on</span>
                                            <span><span class="font-semibold text-pub-ink">{{ $k->nama }}</span>{{ $k->keterangan ? ' — ' . $k->keterangan : '' }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>

                        {{-- Kotak pilihan kaderisasi; id & name tetap (dipakai script aturan centang di bawah) --}}
                        <fieldset class="flex flex-col gap-2 border-t border-pub-line/60 pt-4" aria-label="Riwayat Kaderisasi">
                            <div>
                                <p class="text-[13px] font-medium">Riwayat Kaderisasi <span class="{{ $star }}">*</span></p>
                                <p class="text-[12px] text-pub-muted">Centang pelatihan yang pernah diikuti, lalu isi tahunnya. LKPL otomatis termasuk LKPD; LKPA/TOT otomatis termasuk LKPD &amp; LKPL.</p>
                            </div>
                            <div id="checkbox-error" class="rounded-lg bg-danger-50 px-3 py-2 text-[13px] text-danger-600" style="display: none">Pilih minimal satu riwayat kaderisasi.</div>
                            <div class="grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-5" data-kaderisasi>
                                @foreach ($pelatihan as $item)
                                    <div class="group/kader flex flex-col gap-2 rounded-xl border border-pub-line bg-white p-3 transition-colors has-checked:border-pub has-checked:bg-pub-soft/40" data-kaderisasi-item>
                                        <label class="flex cursor-pointer items-center gap-2.5 text-[13px] font-medium">
                                            <input type="checkbox" name="kaderisasi[]" id="{{ $item->id }}" value="{{ $item->id }}"
                                                data-kode="{{ strtoupper($item->nama_pelatihan) }}" class="peer sr-only" @if ($loop->first) checked @endif>
                                            <span class="grid size-5 shrink-0 place-items-center rounded-md border-2 border-pub-line bg-white text-white transition-colors peer-checked:border-pub peer-checked:bg-pub peer-focus-visible:ring-2 peer-focus-visible:ring-pub/30" aria-hidden="true">
                                                <span class="material-symbols-outlined hidden text-[16px]! leading-none [.peer:checked~*_&]:block">check</span>
                                            </span>
                                            {{ $item->nama_pelatihan }}
                                            <span class="material-symbols-outlined ml-auto hidden text-[16px]! text-pub group-data-terkunci/kader:inline-block" title="Wajib karena jenjang di atasnya dicentang" aria-hidden="true">lock</span>
                                        </label>
                                        <input type="number" name="tahun[{{ $item->id }}]" id="tahun_{{ $item->id }}" data-tahun-untuk="{{ $item->id }}" min="1990" max="{{ now()->year }}" inputmode="numeric"
                                            class="w-full rounded-lg border border-pub-line bg-white px-2.5 py-1.5 text-[13px] placeholder:text-[#747683] focus:border-pub focus:outline-none focus:ring-2 focus:ring-pub/20"
                                            style="display: none" placeholder="Tahun ikut" aria-label="Tahun mengikuti {{ $item->nama_pelatihan }}">
                                    </div>
                                @endforeach
                            </div>
                        </fieldset>

                        <input type="hidden" name="keterangan_anggota" id="keterangan_anggota" value="Aktif">
                        <button type="submit" class="pub-tombol w-full">Simpan Data Anggota</button>
                    </section>
                </form>
            </div>
        </section>
    </div>
@endsection

@push('addon-script')


    <script>
        const checkboxes = document.querySelectorAll('input[name="kaderisasi[]"]');
        const checkboxError = document.getElementById('checkbox-error');

        function validateCheckboxes() {
            let checkedCount = 0;
            checkboxes.forEach((checkbox) => {
                if (checkbox.checked) {
                    checkedCount++;
                }
            });

            if (checkedCount === 0) {
                checkboxError.style.display = 'block';
                return false;
            } else {
                checkboxError.style.display = 'none';
                return true;
            }
        }

        // Mendaftarkan event listener pada setiap checkbox
        checkboxes.forEach((checkbox) => {
            checkbox.addEventListener('change', validateCheckboxes);
        });

        // Validasi saat mengirimkan formulir
        document.getElementById('formDocument').addEventListener('submit', (e) => {
            if (!validateCheckboxes()) {
                e.preventDefault(); // Menghentikan pengiriman formulir jika validasi gagal
            }
        });
    </script>
    <script>
        $('#formDocument').submit(function(e) {
            e.preventDefault();
            if (e.isDefaultPrevented() && !validateCheckboxes()) {
                return notif('peringatan', 'Pilih minimal satu riwayat kaderisasi.', 'Kaderisasi belum dipilih');
            }
            var form = $(this);
            var tombol = e.originalEvent?.submitter || form.find('[type=submit]')[0];
            memuat(tombol, true, 'Mengirim…');

            $.ajax({
                url: form.attr('action'),
                method: form.attr('method'),
                data: new FormData(form[0]),
                contentType: false,
                processData: false,
                success: function() {
                    notif('sukses', 'Data Anda sudah terkirim dan menunggu persetujuan pengurus.', 'Pendaftaran berhasil');
                    setTimeout(() => {
                        window.location.href = "{{ route('home') }}";
                    }, 2500);
                },
                error: function(xhr) {
                    memuat(tombol, false);
                    var errors = xhr.responseJSON?.errors;
                    if (errors) {
                        // Tandai tiap kolom yang salah + ringkasan di toast (maks. 5 pesan).
                        window.tandaiGalat?.(errors, form[0]);
                        var semua = [...new Set(Object.values(errors).flat())];
                        notif('gagal', semua.length > 1 ? semua.slice(0, 5).map((p) => '• ' + p).join('\n') + (semua.length > 5 ? '\n…dan ' + (semua.length - 5) + ' lainnya' : '') : semua[0],
                            semua.length > 1 ? 'Ada ' + semua.length + ' isian yang perlu diperbaiki' : 'Periksa kembali isian');
                    } else {
                        notif('gagal', xhr.status === 419 ? 'Sesi halaman sudah habis. Muat ulang halaman lalu kirim lagi.' : (xhr.responseJSON?.message || 'Terjadi kesalahan, silakan coba lagi.'), 'Pendaftaran gagal');
                    }
                }
            });
        });
    </script>
@endpush
