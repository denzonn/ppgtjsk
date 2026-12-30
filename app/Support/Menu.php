<?php

namespace App\Support;

/**
 * Daftar modul admin untuk hak akses per akun (users.akses). Kunci modul = awalan nama route,
 * mis. route "pemasukan.create" termasuk modul "keuangan"; nama segmen API yang berbeda ikut didaftarkan (mis. "dokument"). Dashboard & utilitas selalu boleh.
 */
class Menu
{
    /** grup => [kunci => [label, ikon, [awalan route]]] */
    const MODUL = [
        'Beranda' => [
            'site-image' => ['Gambar Situs', 'wallpaper', ['site-image']],
            'renungan-harian' => ['Renungan', 'auto_stories', ['renungan-harian', 'renungan']],
            'kegiatan-mingguan' => ['Kegiatan Mingguan', 'date_range', ['kegiatan-mingguan', 'jadwal-kegiatan']],
            'faq' => ['FAQ', 'quiz', ['faq']],
            'sekilas-anggota' => ['Sekilas Anggota', 'campaign', ['sekilas-anggota']],
            'link-terkait' => ['Link Terkait', 'link', ['link-terkait']],
            'pundi-kasih' => ['Pundi Kasih', 'volunteer_activism', ['pundi-kasih']],
            'kontak-situs' => ['Alamat & Kontak', 'contact_phone', ['kontak-situs']],
        ],
        'Organisasi' => [
            'pengurus' => ['Pengurus, Bidang & Jabatan', 'account_tree', ['pengurus', 'bidang', 'jabatan']],
            'foto-ksb' => ['Foto KSB', 'photo_camera', ['foto-ksb']],
            'kelompok' => ['Kelompok', 'diversity_3', ['kelompok']],
            'program-kerja' => ['Program Kerja & Kegiatan', 'task_alt', ['program-kerja', 'kegiatan', 'checked-activity']],
            'notulensi-rapat' => ['Notulensi Rapat', 'description', ['notulensi-rapat']],
            'data-anggota' => ['Keanggotaan', 'group', ['data-anggota']],
            'profil-ppgt' => ['Profil', 'badge', ['profil-ppgt', 'profil']],
            'document' => ['Dokumen', 'folder', ['document', 'dokument']],
        ],
        'Konten' => [
            'artikel' => ['Artikel', 'article', ['artikel']],
            'gallery-kegiatan' => ['Galeri Kegiatan', 'photo_library', ['gallery-kegiatan', 'gallery']],
        ],
        'Aset & Keuangan' => [
            'inventaris' => ['Inventaris', 'inventory_2', ['inventaris', 'jenis-inventaris']],
            'keuangan' => ['Data Keuangan', 'account_balance_wallet', ['keuangan', 'pemasukan', 'pengeluaran', 'piutang']],
            'iuran' => ['Iuran Anggota', 'savings', ['iuran']],
            'unit-usaha' => ['Unit Usaha', 'storefront', ['unit-usaha']],
            'saran' => ['Saran', 'chat_bubble_outline', ['saran']],
        ],
        'Sistem' => [
            'periode' => ['Periode', 'calendar_month', ['periode']],
            'akun' => ['Akun', 'manage_accounts', ['akun']],
            'log' => ['Log Aktivitas', 'history', ['log']],
            'notifikasi' => ['Notifikasi Ulang Tahun', 'notifications_active', ['notifikasi']],
        ],
    ];

    /** Modul yang tersedia di aplikasi mobile (users.akses_mobile, endpoint /api/mobile). */
    const MOBILE = ['iuran', 'data-anggota', 'kegiatan-mingguan'];

    /** Route yang selalu boleh dibuka siapa pun yang login admin. */
    const SELALU = ['dashboard', 'panduan', 'ckeditor', 'periode.pilih'];

    public static function semua(): array
    {
        return array_merge(...array_values(array_map('array_keys', self::MODUL)));
    }

    /** Kunci modul → [label, ikon]. */
    public static function info(string $kunci): array
    {
        return array_slice(array_merge(...array_values(self::MODUL))[$kunci], 0, 2);
    }

    /** Nama route → kunci modul (null = selalu boleh / tidak termasuk modul mana pun). */
    public static function modulDari(?string $route): ?string
    {
        if ($route === null || in_array($route, self::SELALU, true) || in_array(strtok($route, '.'), self::SELALU, true)) {
            return null;
        }
        $awalan = strtok($route, '.');
        foreach (self::MODUL as $isi) {
            foreach ($isi as $kunci => [, , $daftar]) {
                if (in_array($awalan, $daftar, true)) {
                    return $kunci;
                }
            }
        }

        return null;
    }
}
