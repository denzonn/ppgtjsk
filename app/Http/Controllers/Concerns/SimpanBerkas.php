<?php

namespace App\Http\Controllers\Concerns;

use App\Casts\PublicUrl;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

trait SimpanBerkas
{
    /**
     * Simpan unggahan ke disk public. Nama dibuat unik (judul sama tidak saling menimpa) dan aman untuk URL;
     * ekstensi diambil dari isi berkas, bukan dari nama kiriman pengguna.
     */
    private function simpanBerkas(UploadedFile $berkas, string $folder, string $awalan, string $judul): string
    {
        $nama = Str::limit(Str::slug("$awalan $judul"), 80, '') . '-' . Str::lower(Str::random(10)) . '.' . $berkas->extension();

        return $berkas->storeAs($folder, $nama, 'public')
            ?: throw ValidationException::withMessages(['file' => 'Berkas gagal disimpan. Coba lagi.']);
    }

    /** Panggil setelah update/delete: hapus berkas lama kecuali masih dipakai baris mana pun (nama lama bisa kembar). */
    private function hapusBerkas(Model $model, string $kolom, ?string $lama): void
    {
        if ($lama && ! $model->newQueryWithoutScopes()->where($kolom, $lama)->exists()) {
            Storage::disk('public')->delete(PublicUrl::toPath($lama));
        }
    }
}
