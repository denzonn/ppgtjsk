# CLAUDE.md — Aplikasi Mobile PPGT Jemaat Satria Kasih

Aplikasi mobile untuk pengurus PPGT: mencatat **iuran**, mendata **anggota**, dan mengisi **kegiatan mingguan**.
Aplikasi ini hanya klien API. Backend, panel admin web, dan database ada di repo `../ppgtjsk` (Laravel 12).

- Balas dan tulis teks UI dalam **Bahasa Indonesia** sederhana.
- Berkas ini salinan dari `../ppgtjsk/docs/mobile/CLAUDE.md`. Kontrak API di bawah adalah sumber kebenaran; kodenya di `../ppgtjsk/app/Http/Controllers/Api/MobileController.php`. Kalau butuh endpoint baru, ubah di repo backend dulu, lalu salin ulang.

## Ruang lingkup

Ada di mobile: login, daftar + tambah untuk tiga menu di bawah, daftar ulang tahun anggota (ikut akses `data-anggota`), dan keluar.
**Tidak ada** di mobile: ubah dan hapus data, membuat akun, mengatur akses, dan menu lain. Semua itu lewat panel web. Jangan membuat tombol untuk fitur yang endpoint-nya tidak ada.

## API

**Base URL (produksi):** `https://ppgt-satriakasih.org/api`. Belum ada server uji.

> **Ini data sungguhan milik jemaat.** Saat mengembangkan, GET boleh dicoba. **Jangan mengirim POST data uji ke produksi** (iuran, anggota, kegiatan) tanpa izin pemilik proyek: datanya langsung tampil di web dan hanya bisa dihapus dari panel admin. Uji alur simpan dengan respons tiruan (mock).
> Untuk backend lokal: `php artisan serve --host=0.0.0.0` di `../ppgtjsk`, lalu ganti base URL lewat konfigurasi build, bukan dengan mengubah kode.

Header untuk semua permintaan:

```
Accept: application/json
Authorization: Bearer <token>     (kecuali login)
```

### Bentuk jawaban

Berhasil (selalu HTTP 200, termasuk saat menambah data):

```json
{ "success": true, "message": "Berhasil", "data": { } }
```

Semua daftar memakai halaman. Kirim `?page=2&per_halaman=25` (`per_halaman` maksimal 100):

```json
{ "success": true, "message": "Berhasil", "data": { "items": [], "halaman": 1, "halaman_terakhir": 4, "total": 92 } }
```

| Status | Arti | Yang dilakukan aplikasi |
|---|---|---|
| 401 | Token tidak ada, tidak berlaku, atau akunnya dihapus | Hapus token, kembali ke login |
| 403 | Tidak punya akses menu ini, periode kepengurusan berakhir, atau akun hanya boleh melihat | Tampilkan `message`, lalu panggil ulang `GET /mobile/saya` |
| 404 | Data tidak ditemukan (**khusus login: email/password salah**) | Tampilkan pesan yang sesuai |
| 422 | Isian ditolak: `{ "message": "...", "errors": { "nama_kolom": ["pesan"] } }` | Tampilkan pesan di bawah kolomnya |
| 429 | Terlalu sering (60 permintaan per menit) | Minta pengguna menunggu |
| 5xx | Gangguan server | Pesan umum + tombol coba lagi |

Pesan validasi dari server sudah berbahasa Indonesia; tampilkan apa adanya.

### Akun

#### `POST /login`

Body: `email`, `password`.

```json
{ "success": true, "message": "User login successfully.", "data": { "token": "eyJ...", "id": 5, "role": "ADMIN", "email": "ani@contoh.id" } }
```

- Email/password salah → **404** dengan `message: "Unauthorised."`. Tampilkan "Email atau password salah".
- Isian kosong → **400**. Periode akun berakhir → **403**. Lima kali gagal dalam semenit → **429**.
- Tidak ada pendaftaran maupun lupa password: akun dibuat pengurus di panel web, menu **Akun**.

#### `GET /mobile/saya`

Panggil setelah login dan setiap aplikasi dibuka. Ini penentu menu yang tampil.

```json
{ "data": {
  "id": 5, "nama": "Ani", "email": "ani@contoh.id", "periode": "2026-2028", "hanya_lihat": false,
  "menu": [ { "kunci": "iuran", "label": "Iuran Anggota" }, { "kunci": "kegiatan-mingguan", "label": "Kegiatan Mingguan" } ]
} }
```

- `menu[].kunci`: `iuran`, `data-anggota`, `kegiatan-mingguan`. Tampilkan hanya yang ada di daftar.
- `menu` kosong → layar "Akun Anda belum diberi akses aplikasi mobile. Hubungi pengurus." + tombol Keluar.
- `hanya_lihat: true` → sembunyikan semua tombol tambah.
- `periode` bisa `null`.

#### `POST /mobile/logout`

Mencabut token di server. Hapus token di HP walaupun permintaan ini gagal.

### Iuran (`kunci: iuran`)

Satu anggota punya satu catatan per tahun, berisi daftar bulan yang sudah dibayar. Tarif bawaan Rp5.000 per bulan; ambil dari `data.tarif`, jangan ditulis tetap di kode.

#### `GET /mobile/iuran`

Parameter (semua opsional): `tahun` (bawaan tahun ini), `cari` (nama), `kelompok`, `status` (`lunas` | `tunggak` | `belum`), `page`, `per_halaman`.

```json
{ "data": {
  "tahun": 2026, "bulan_acuan": 12, "tarif": 5000,
  "items": [ {
    "anggota_id": 12, "nama": "Ani", "kelompok": "Kelompok 1",
    "status": "tunggak", "tunggakan": 9,
    "iuran_id": 40, "bulan": [1, 2, 3], "keterangan": "Januari-Maret", "jumlah": 15000,
    "catatan": null, "bukti": ["https://.../bukti-iuran-2026-abc.jpg"]
  } ],
  "halaman": 1, "halaman_terakhir": 4, "total": 92
} }
```

- Semua anggota aktif muncul, termasuk yang belum pernah bayar (`iuran_id: null`, `bulan: []`).
- `status`: `lunas` = bulan acuan sudah dibayar, `tunggak` = pernah bayar tapi bulan acuan belum, `belum` = belum bayar sama sekali. `tunggakan` = jumlah bulan yang belum dibayar sampai bulan acuan (bisa lebih dari 0 walaupun `lunas`, kalau ada bulan yang terlewat).
- `anggota_id: null` = catatan lama yang tidak tertaut ke anggota: tampilkan, tapi tanpa tombol bayar.

#### `POST /mobile/iuran` (multipart/form-data)

| Kolom | Wajib | Keterangan |
|---|---|---|
| `anggota_id` | ya | dari daftar iuran |
| `tahun` | ya | mis. 2026 |
| `bulan[]` | ya | angka 1–12, **hanya bulan yang dibayar sekarang**; server menambahkannya ke bulan yang sudah ada |
| `bukti` | ya | satu foto bukti bayar, JPG/PNG/WebP, maksimal 5 MB |
| `jumlah` | tidak | angka rupiah tanpa titik untuk pembayaran ini; kosong = jumlah bulan × tarif |
| `catatan` | tidak | maksimal 255 karakter; bila diisi, mengganti catatan lama |

- Balasan berisi `anggota_id`, `nama`, `tahun`, `iuran_id`, `bulan`, `keterangan`, `jumlah` (total setahun), `catatan`, `bukti`.
- Bulan yang sudah dibayar ditolak 422 di kolom `bulan`. Di formulir, bulan itu tampil tercentang dan terkunci.
- Kalau koneksi putus saat menyimpan, muat ulang data anggota itu dulu sebelum mengirim lagi: mungkin sudah tersimpan.
- Foto dari kamera wajib dikecilkan/dikompres, dan HEIC (iPhone) diubah ke JPG sebelum dikirim.

### Data anggota (`kunci: data-anggota`)

#### `GET /mobile/data-anggota`

Parameter opsional: `cari` (nama), `kelompok`, `page`, `per_halaman`. Hanya anggota aktif.
Isi `items`: `id`, `nama`, `kelompok`, `jenis_kelamin`, `no_hp`, `domisili`. Selain `id` dan `nama`, semuanya bisa `null`.

#### `GET /mobile/data-anggota/{id}`

Data lengkap: `id`, semua kolom formulir di bawah (kelompok bernama `wilayah`), dan `kaderisasi: [{ "pelatihan_id": 2, "nama": "LKPD", "tahun": 2020 }]` (`tahun` bisa `null`). Kolom lain juga bisa `null`, karena banyak anggota hasil impor belum lengkap.

#### `GET /mobile/data-anggota/pilihan`

Isi semua dropdown formulir. Jangan menulis pilihan ini di kode.

```json
{ "data": {
  "jenis_kelamin": ["Laki-laki", "Perempuan"], "golongan_darah": ["A", "B", "AB", "O", "Tidak Tahu"], "rhesus": ["+", "-", "Tidak Tahu"],
  "bersedia": [], "status": [], "keanggotaan": [], "pendidikan": [], "pekerjaan": [], "domisili": [], "keterangan_tinggal": [], "keterangan_anggota": [],
  "wilayah": ["Kelompok 1"], "kaderisasi": [ { "id": 1, "nama": "Belum Pernah Ikut" }, { "id": 2, "nama": "LKPD" } ]
} }
```

#### `GET /mobile/data-anggota/ulang-tahun`

Anggota aktif yang berulang tahun, urut tanggal. Tanpa halaman. Parameter opsional, pilih salah satu:

- `hari` (0–31, bawaan 7): dari hari ini sampai sekian hari ke depan. `hari=0` = hari ini saja.
- `bulan` (1–12): sepanjang bulan itu di tahun berjalan, termasuk yang sudah lewat. Kalau keduanya dikirim, `bulan` yang dipakai.

```json
{ "data": { "items": [ {
  "id": 12, "nama": "Ani", "kelompok": "Kelompok 1", "tanggal": "2026-12-30", "hari_lagi": 0, "umur": 25,
  "no_hp": "081234567890", "whatsapp": "6281234567890"
} ], "total": 1 } }
```

- `tanggal` = tanggal ulang tahunnya (bukan tanggal lahir); `umur` = umur pada tanggal itu. Kelahiran 29 Februari jatuh pada 28 Februari di tahun bukan kabisat.
- `hari_lagi`: 0 = hari ini, 1 = besok, negatif = sudah lewat (hanya saat memakai `bulan`).
- `whatsapp` siap dipakai untuk tombol ucapan: `https://wa.me/<whatsapp>?text=<ucapan>`. `null` = nomornya tidak ada atau tidak lengkap; sembunyikan tombolnya.
- Anggota tanpa tanggal lahir tidak muncul.

#### `POST /mobile/data-anggota` (JSON)

- **Wajib:** `nama`, `jenis_kelamin`, `golongan_darah`, `rhesus`, `bersedia` (bersedia mendonor darah), `status` (pernikahan), `keanggotaan`, `pendidikan`, `pekerjaan`, `domisili`, `keterangan_tinggal`, `wilayah` (kelompok), `kaderisasi` (daftar id pelatihan, minimal satu).
- **Boleh kosong:** `nik` (16 angka), `email`, `no_hp` (10–14 angka tanpa spasi atau tanda hubung), `tempat_lahir`, `tanggal_lahir` (`YYYY-MM-DD`, sebelum hari ini), `alamat`, `nama_ayah`, `nama_ibu`, `keterangan_anggota` (bawaan "Aktif"), `tahun`. NIK, email, dan nomor HP tidak boleh sama dengan anggota lain.
- `tahun` = tahun kaderisasi per id pelatihan, berupa objek: `{ "kaderisasi": [2, 3], "tahun": { "2": 2020, "3": 2021 } }`.
- "Belum Pernah Ikut" berdiri sendiri: kalau dipilih, kosongkan pilihan lain. Prasyarat ditambahkan server (memilih LKPL otomatis menyertakan LKPD).
- Anggota langsung aktif, tanpa persetujuan. Yang dipakai dari balasan cukup `data.id`.

### Kegiatan mingguan (`kunci: kegiatan-mingguan`)

#### `GET /mobile/kegiatan-mingguan`

Parameter opsional: `dari`, `sampai` (`YYYY-MM-DD`), `page`, `per_halaman`. Urut dari tanggal terbaru.

```json
{ "id": 7, "kegiatan_id": 3, "kegiatan": "Ibadah Pemuda", "tanggal": "2026-12-30", "waktu": "18:30", "tempat": "Rumah Kel. Budi", "maps": null }
```

#### `GET /mobile/kegiatan-mingguan/pilihan`

Kegiatan yang bisa dipilih: `[{ "id": 3, "nama": "Ibadah Pemuda" }]`. Kosong berarti kegiatannya belum dibuat di panel web (menu Program Kerja); beri tahu pengguna.

#### `POST /mobile/kegiatan-mingguan` (JSON)

`kegiatan_id` (dari pilihan), `tanggal` (`YYYY-MM-DD`), `waktu` (`HH:MM`, 24 jam), `tempat` (teks biasa, maksimal 255), dan `maps` (opsional, tautan `http(s)://`, maksimal 500). Balasannya berbentuk sama dengan isi daftar. Langsung tampil di beranda situs.

## Aturan aplikasi

- **Server yang memutuskan.** Akses, tarif, status iuran, dan pilihan dropdown selalu dari API. Menyembunyikan menu hanya untuk kenyamanan; penolakan tetap dari server.
- **Token** disimpan di penyimpanan aman (`flutter_secure_storage` atau setara), bukan di `shared_preferences`, dan tidak boleh masuk log.
- **Data anggota bersifat pribadi** (NIK, alamat, nomor HP, orang tua): jangan disimpan permanen di HP, dicetak ke log, atau dikirim ke layanan lain seperti analytics dan crash report. Jangan memakai data asli untuk tes atau screenshot.
- Tombol simpan dinonaktifkan selama permintaan berjalan.
- Zona waktu server **WITA (Asia/Makassar)**. Tanggal dan jam dikirim apa adanya, tanpa konversi ke UTC.
- Uang ditulis `Rp 15.000`; tanggal `30 Desember 2026`.
- Setiap layar daftar punya keadaan memuat, kosong, dan gagal (dengan tombol coba lagi).

## Stack

Ikuti proyek mobile lain milik pemilik (`../POSMobile`): Flutter, `flutter_riverpod`, `dio` (satu klien dengan interceptor token dan 401), `flutter_secure_storage`, `intl` (`id_ID`), ditambah `image_picker` untuk foto bukti. Satu folder per fitur, tanpa lapisan repository/usecase. Jangan menambah paket kalau yang ada cukup.

Sebelum selesai: `flutter analyze` bersih dan `flutter test` lulus.
