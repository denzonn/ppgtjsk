@extends('layouts.admin')

@section('title')
    Data Anggota
@endsection

@section('content')
    {{-- Header: strip statistik --}}
    <header class="mb-6 rounded-xl bg-white p-6 border border-admin-border md:p-8">
        <div class="flex flex-wrap items-center gap-4">
            <div class="flex-1">
                <h1 class="text-2xl font-semibold text-admin-heading md:text-3xl">Data Anggota</h1>
                <p class="text-slate-500">Anggota terdaftar PPGT Jemaat Satria Kasih.</p>
            </div>
            <a href="{{ route('data-anggota.approval') }}" class="inline-flex items-center gap-2 rounded-lg bg-ink-50 px-4 py-2.5 text-sm font-semibold text-ink-700 hover:bg-ink-100"><i class="bx bx-user-check"></i> Approval</a>
            <a href="{{ route('data-anggota.print') }}" class="inline-flex items-center gap-2 rounded-lg bg-ink-50 px-4 py-2.5 text-sm font-semibold text-ink-700 hover:bg-ink-100"><i class="bx bx-printer"></i> Cetak</a>
            @unless (Auth::user()->isAdminUtama())
                <a href="{{ route('data-anggota.import') }}" class="inline-flex items-center gap-2 rounded-lg bg-emerald-50 px-4 py-2.5 text-sm font-semibold text-emerald-700 ring-1 ring-emerald-200 hover:bg-emerald-100"><i class="bx bx-import"></i> Import</a>
            @endunless
            <a href="{{ route('data-anggota.create') }}" class="inline-flex items-center gap-2 rounded-lg bg-ink-600 px-4 py-2.5 text-sm font-bold text-white hover:bg-ink-700"><i class="bx bx-user-plus"></i> Tambah Anggota</a>
        </div>
        <dl class="mt-6 grid grid-cols-2 gap-px overflow-hidden rounded-xl bg-admin-border md:grid-cols-4">
            @foreach ([['Total', $anggota->count(), 'text-ink-600'], ['Laki-laki', $anggota->where('jenis_kelamin', 'Laki-laki')->count(), 'text-ink-600'], ['Perempuan', $anggota->where('jenis_kelamin', 'Perempuan')->count(), 'text-ink-600'], ['Bersedia donor', $anggota->where('bersedia', 'Ya')->count(), 'text-danger-600']] as [$label, $value, $tone])
                <div class="bg-white p-4">
                    <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">{{ $label }}</dt>
                    <dd class="text-3xl font-semibold {{ $tone }}">{{ $value }}</dd>
                </div>
            @endforeach
        </dl>
    </header>

    @include('pages.admin.anggota.partials.ganda')

    <section class="rounded-xl bg-white p-6 border border-admin-border">
        <div class="overflow-x-auto">
            <table id="datatable" class="w-full text-left text-sm [&_td]:border-b [&_td]:border-admin-border [&_td]:px-3 [&_td]:py-3 [&_th]:bg-ink-50 [&_th]:px-3 [&_th]:py-3 [&_th]:text-xs [&_th]:font-bold [&_th]:uppercase [&_th]:tracking-wider [&_th]:text-ink-800 [&_th:first-child]:rounded-l-lg [&_th:last-child]:rounded-r-lg">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>NIK</th>
                        <th>No HP</th>
                        <th>Jenis Kelamin</th>
                        <th>Gol. Darah</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($anggota as $item)
                        @php($female = $item->jenis_kelamin === 'Perempuan')
                        <tr class="hover:bg-ink-50/50">
                            <td>
                                <span class="flex items-center gap-3">
                                    <span class="grid size-9 shrink-0 place-items-center rounded-full text-sm font-bold text-white {{ $female ? 'bg-ink-400' : 'bg-ink-500' }}">{{ strtoupper(mb_substr($item->nama, 0, 1)) }}</span>
                                    <span class="font-semibold text-admin-heading">{{ $item->nama }}</span>
                                </span>
                            </td>
                            <td class="font-mono text-slate-500">{{ $item->nik ?: '—' }}</td>
                            <td>{{ $item->no_hp ?: '—' }}</td>
                            <td><span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $female ? 'bg-ink-50 text-ink-700' : 'bg-ink-50 text-ink-700' }}">{{ $item->jenis_kelamin }}</span></td>
                            <td>@if ($item->golongan_darah)<span class="inline-grid min-w-8 place-items-center rounded-xl bg-danger-50 px-2 py-1 text-xs font-semibold text-danger-600">{{ $item->golongan_darah }}</span>@else<span class="text-slate-300">—</span>@endif</td>
                            <td>
                                <div class="flex justify-center gap-1">
                                    <a href="{{ route('data-anggota.edit', $item->id) }}" title="Ubah"
                                        class="grid size-8 place-items-center rounded-xl text-slate-500 hover:bg-ink-100 hover:text-ink-700"><i class="bx bx-edit-alt"></i></a>
                                    <form action="{{ route('data-anggota.destroy', $item->id) }}" method="POST">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" title="Hapus" data-konfirmasi="Data yang dihapus tidak bisa dikembalikan."
                                            class="grid size-8 place-items-center rounded-xl text-slate-500 hover:bg-danger-100 hover:text-danger-600"><i class="bx bx-trash"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endsection
