@extends('layouts.admin')

@section('title')
    Admin Inventaris
@endsection

@section('content')
    @php
        $kondisi = $inventaris->countBy('keterangan');
    @endphp
    <div class="mx-auto flex w-full max-w-6xl flex-col gap-6">
        <div class="flex items-center gap-4">
            <a href="{{ route('inventaris.index') }}" aria-label="Kembali"
                class="grid size-9 shrink-0 place-items-center rounded-[10px] border border-admin-border bg-white text-slate-500 transition-colors hover:bg-ink-50 hover:text-ink-600">
                <span class="material-symbols-outlined text-[18px]!">arrow_back</span>
            </a>
            <div>
                <p class="text-xs font-medium uppercase tracking-wider text-ink-500">Cetak &amp; Ekspor Aset</p>
                <h1 class="text-2xl font-bold tracking-tight text-admin-heading">Laporan Data Inventaris PPGT JSK</h1>
            </div>
        </div>
        <section class="grid grid-cols-2 gap-4 lg:grid-cols-4">
                <div class="flex flex-col gap-1 rounded-2xl border border-admin-border bg-white p-4">
                    <span class="f-eyebrow">Jenis Barang</span>
                    <p class="text-xl font-bold tabular-nums text-admin-heading">{{ $inventaris->count() }} Item</p>
                </div>
                <div class="flex flex-col gap-1 rounded-2xl border border-admin-border bg-white p-4">
                    <span class="f-eyebrow">Total Unit</span>
                    <p class="text-xl font-bold tabular-nums text-admin-heading">{{ $inventaris->sum('jumlah') }} Unit</p>
                </div>
                <div class="flex flex-col gap-1 rounded-2xl border border-admin-border bg-white p-4">
                    <span class="f-eyebrow">Kondisi Baik</span>
                    <p class="text-xl font-bold tabular-nums text-success-600">{{ $kondisi['Baik'] ?? 0 }} Item</p>
                </div>
                <div class="flex flex-col gap-1 rounded-2xl border border-admin-border bg-white p-4">
                    <span class="f-eyebrow">Rusak / Hilang</span>
                    <p class="text-xl font-bold tabular-nums text-bronze-500">{{ ($kondisi['Rusak'] ?? 0) + ($kondisi['Hilang'] ?? 0) }} Item</p>
                </div>
        </section>
        <div class="overflow-hidden rounded-2xl border border-admin-border bg-white">
            <div class="p-4 md:p-6">
                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-left text-[0.9375rem] [&_td]:border-b [&_td]:border-admin-border [&_td]:px-4 [&_td]:py-3 [&_td]:align-middle [&_th]:border-b [&_th]:border-admin-border [&_th]:px-4 [&_th]:py-3 [&_th]:text-xs [&_th]:font-semibold [&_th]:uppercase [&_th]:tracking-wider [&_th]:text-admin-heading [&_tbody_tr:nth-of-type(odd)]:bg-[#f9fafb]" id="print">
                        <thead>
                            <tr>
                                <th class="w-[10%]">No</th>
                                <th class="w-[20%]">Nama</th>
                                <th class="w-[10%]">Kode</th>
                                <th class="w-[10%]">Jenis Inventaris</th>
                                <th class="w-[10%]">Jumlah</th>
                                <th class="w-[10%]">Keterangan</th>
                                <th class="w-[20%]">Foto</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($inventaris as $item)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ $item->nama }}</td>
                                    <td>{{ $item->kode }}</td>
                                    <td>{{ $item->jenis->nama }}</td>
                                    <td>{{ $item->jumlah }}</td>
                                    <td>{{ $item->keterangan }}</td>
                                    <td>
                                        <img src="{{ $item->photo }}" alt="" width="100px">
                                    </td>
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
                    'copy', 'csv', 'excel', 'print', 'pdf'
                ],

            });
        });
    </script>
@endpush
