@extends('layouts.admin')

@section('title')
    Admin Data Anggota
@endsection

@section('content')
    @php
        $jk = $anggota->countBy('jenis_kelamin');
    @endphp
    <div class="mx-auto flex w-full max-w-6xl flex-col gap-6">
        <div class="flex items-center gap-4">
            <a href="{{ route('data-anggota.index') }}" aria-label="Kembali"
                class="grid size-9 shrink-0 place-items-center rounded-[10px] border border-admin-border bg-white text-slate-500 transition-colors hover:bg-ink-50 hover:text-ink-600">
                <span class="material-symbols-outlined text-[18px]!">arrow_back</span>
            </a>
            <div>
                <p class="text-xs font-medium uppercase tracking-wider text-ink-500">Cetak &amp; Ekspor Laporan</p>
                <h1 class="text-2xl font-bold tracking-tight text-admin-heading">Data Anggota PPGT JSK</h1>
            </div>
        </div>
        <section class="grid grid-cols-2 gap-4 lg:grid-cols-4">
                <div class="flex flex-col gap-1 rounded-2xl border border-admin-border bg-white p-4">
                    <span class="f-eyebrow">Total Anggota</span>
                    <p class="text-xl font-bold tabular-nums text-admin-heading">{{ $anggota->count() }}</p>
                </div>
                <div class="flex flex-col gap-1 rounded-2xl border border-admin-border bg-white p-4">
                    <span class="f-eyebrow">Laki-laki / Perempuan</span>
                    <p class="text-xl font-bold tabular-nums text-admin-heading">{{ $jk['Laki-laki'] ?? 0 }} / {{ $jk['Perempuan'] ?? 0 }}</p>
                </div>
                <div class="flex flex-col gap-1 rounded-2xl border border-admin-border bg-white p-4">
                    <span class="f-eyebrow">Gol. Darah Tercatat</span>
                    <p class="text-xl font-bold tabular-nums text-ink-500">{{ $anggota->whereIn('golongan_darah', ['A', 'B', 'AB', 'O'])->count() }}</p>
                </div>
                <div class="flex flex-col gap-1 rounded-2xl border border-admin-border bg-white p-4">
                    <span class="f-eyebrow">Siap Donor</span>
                    <p class="text-xl font-bold tabular-nums text-success-600">{{ $anggota->where('bersedia', 'Ya')->count() }}</p>
                </div>
        </section>
        <div class="overflow-hidden rounded-2xl border border-admin-border bg-white">
            <div class="p-4 md:p-6">
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-left text-[0.9375rem] [&_td]:border-b [&_td]:border-admin-border [&_td]:px-4 [&_td]:py-3 [&_td]:align-middle [&_th]:border-b [&_th]:border-admin-border [&_th]:px-4 [&_th]:py-3 [&_th]:text-xs [&_th]:font-semibold [&_th]:uppercase [&_th]:tracking-wider [&_th]:text-admin-heading [&_tbody_tr:nth-of-type(odd)]:bg-[#f9fafb]" id="print">
                        <thead>
                            <tr>
                                <th>NIK</th>
                                <th>Nama</th>
                                <th>Email</th>
                                <th>No Hp</th>
                                <th>Tempat Lahir</th>
                                <th>Tanggal Lahir</th>
                                <th>Alamat</th>
                                <th>Jenis Kelamin</th>
                                <th>Goldar</th>
                                <th>Rhesus</th>
                                <th>Bersedia</th>
                                <th>Status</th>
                                <th>Keanggotaan</th>
                                <th>LKPD</th>
                                <th>LKPL</th>
                                <th>LKPA</th>
                                <th>TOT</th>
                                <th>Pendidikan</th>
                                <th>Pekerjaan</th>
                                <th>Domisili</th>
                                <th>Nama Ayah</th>
                                <th>Nama Ibu</th>
                                <th>Keterangan Tinggal</th>
                                <th>Wilayah</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($anggota as $item)
                                <tr>
                                    <td>{{ $item->nik }}</td>
                                    <td>{{ $item->nama }}</td>
                                    <td>{{ $item->email }}</td>
                                    <td>{{ $item->no_hp }}</td>
                                    <td>{{ $item->tempat_lahir }}</td>
                                    <td>{{ $item->tanggal_lahir }}</td>
                                    <td>{{ $item->alamat }}</td>
                                    <td>{{ $item->jenis_kelamin }}</td>
                                    <td>{{ $item->golongan_darah }}</td>
                                    <td>{{ $item->rhesus }}</td>
                                    <td>{{ $item->bersedia }}</td>
                                    <td>{{ $item->status }}</td>
                                    <td>{{ $item->keanggotaan }}</td>
                                    <td>
                                        @foreach ($kaderisasi[$loop->index] as $kader)
                                            {{-- Cek apakah dia isinya LKPD --}}
                                            @if ($kader->pelatihan_id === 'LKPD')
                                                <!-- Tampilkan data kaderisasi -->
                                                <span>Tahun {{ $kader->tahun }}</span>
                                            @elseif ($kader->pelatihan_id === 'Belum Pernah Ikut')
                                                <span>-</span>
                                            @endif
                                        @endforeach
                                    </td>
                                    <td>
                                        @foreach ($kaderisasi[$loop->index] as $kader)
                                            {{-- Cek apakah dia isinya LKPD --}}
                                            @if ($kader->pelatihan_id === 'LKPL')
                                                <!-- Tampilkan data kaderisasi -->
                                                <span>Tahun {{ $kader->tahun }}</span>
                                            @elseif ($kader->pelatihan_id === 'Belum Pernah Ikut')
                                                <span>-</span>
                                            @endif
                                        @endforeach
                                    </td>
                                    <td>
                                        @foreach ($kaderisasi[$loop->index] as $kader)
                                            {{-- Cek apakah dia isinya LKPD --}}
                                            @if ($kader->pelatihan_id === 'LKPA')
                                                <!-- Tampilkan data kaderisasi -->
                                                <span>Tahun {{ $kader->tahun }}</span>
                                            @elseif ($kader->pelatihan_id === 'Belum Pernah Ikut')
                                                <span>-</span>
                                            @endif
                                        @endforeach
                                    </td>
                                    <td>
                                        @foreach ($kaderisasi[$loop->index] as $kader)
                                            {{-- Cek apakah dia isinya LKPD --}}
                                            @if ($kader->pelatihan_id === 'TOT')
                                                <!-- Tampilkan data kaderisasi -->
                                                <span>Tahun {{ $kader->tahun }}</span>
                                            @elseif ($kader->pelatihan_id === 'Belum Pernah Ikut')
                                                <span>-</span>
                                            @endif
                                        @endforeach
                                    </td>
                                    <td>{{ $item->pendidikan }}</td>
                                    <td>{{ $item->pekerjaan }}</td>
                                    <td>{{ $item->domisili }}</td>
                                    <td>{{ $item->nama_ayah }}</td>
                                    <td>{{ $item->nama_ibu }}</td>
                                    <td>{{ $item->keterangan_tinggal }}</td>
                                    <td>{{ $item->wilayah }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('addon-script')
    <script src="{{ asset('datatable/Buttons-2.3.6/js/dataTables.buttons.min.js') }}"></script>
    <script src="{{ asset('datatable/JSZip-2.5.0/jszip.min.js') }}"></script>
    <script src="{{ asset('datatable/pdfmake-0.2.7/pdfmake.min.js') }}"></script>
    <script src="{{ asset('datatable/pdfmake-0.2.7/vfs_fonts.js') }}"></script>
    <script src="{{ asset('datatable/Buttons-2.3.6/js/buttons.html5.min.js') }}"></script>
    <script src="{{ asset('datatable/Buttons-2.3.6/js/buttons.print.min.js') }}"></script>

    <script>
        $(document).ready(function() {
            $('#print').DataTable({
                searching: true,
                searchDelay: 500,
                search: {
                    smart: true
                },
                dom: 'Bfrtip',
                buttons: [
                    'copy', 'csv', 'excel', 'print'
                ],

            });
        });
    </script>
@endpush
