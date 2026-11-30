@extends('layouts.admin')

@section('title', 'Admin Pundi Kasih')

@section('content')
    <x-admin.form :kembali="route('pundi-kasih.index')" label="Rekening Persembahan Digital" judul="Edit Rekening Pundi Kasih">
        <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
            <form action="{{ route('pundi-kasih.update', $data->id) }}" method="POST" class="f-kartu lg:col-span-7">
                @csrf
                @method('put')
                <div class="flex items-center justify-between gap-3 rounded-[10px] bg-slate-50 p-4">
                    <div class="flex items-center gap-3">
                        <span class="grid size-10 place-items-center rounded-[10px] bg-ink-50 text-ink-500"><span class="material-symbols-outlined text-[20px]!">account_balance</span></span>
                        <div>
                            <p class="f-eyebrow">Bank Terpilih</p>
                            <p class="text-sm font-bold text-admin-heading">{{ $data->bank->name }}</p>
                        </div>
                    </div>
                    <span class="rounded-full bg-ink-50 px-2.5 py-1 text-xs font-medium text-ink-600">Tampil di Beranda</span>
                </div>
                <label class="f-label">
                    <span>Nomor Rekening <span class="f-wajib">*</span></span>
                    <input type="text" name="no_rek" id="no_rek" class="f-input f-mono" placeholder="mis. 1520012345678" value="{{ old('no_rek', $data->no_rek) }}" data-pratinjau="rek" required>
                </label>
                <label class="f-label">
                    <span>Atas Nama <span class="f-wajib">*</span></span>
                    <input type="text" name="atas_nama" id="atas_nama" class="f-input" placeholder="mis. PPGT Jemaat Satria Kasih" value="{{ old('atas_nama', $data->atas_nama) }}" data-pratinjau="an" required>
                </label>
                <div class="f-aksi">
                    <a href="{{ route('pundi-kasih.index') }}" class="btn-batal">Batal</a>
                    <button type="submit" class="btn-simpan"><span class="material-symbols-outlined text-[18px]!">save</span>Simpan Rekening</button>
                </div>
            </form>

            <aside class="flex flex-col gap-4 rounded-2xl bg-ink-800 p-6 text-white lg:col-span-5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium uppercase tracking-wider">Kartu Pundi Kasih</span>
                    <span class="material-symbols-outlined text-[22px]!">credit_card</span>
                </div>
                <div>
                    <p class="text-xs text-slate-400">{{ $data->bank->name }}</p>
                    <p class="mt-1 break-all font-mono text-xl tracking-wider" data-pratinjau-isi="rek" data-kosong="0000 0000 0000"></p>
                </div>
                <div class="flex items-center justify-between border-t border-ink-700 pt-2">
                    <span class="truncate text-sm font-semibold" data-pratinjau-isi="an" data-kosong="Atas nama"></span>
                    <span class="text-xs text-slate-400">Salin</span>
                </div>
            </aside>
        </div>
    </x-admin.form>
@endsection
