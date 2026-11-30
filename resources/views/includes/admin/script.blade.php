<script src="https://cdn.ckeditor.com/ckeditor5/38.0.1/classic/ckeditor.js"></script>

<script src="{{ asset('datatable/DataTables-1.13.4/js/jquery.dataTables.min.js') }}"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
    /*
     * Dropdown bisa dicari untuk semua <select data-cari> di admin.
     *   data-cari="Placeholder"  → teks saat kosong (bawaan: teks opsi kosong pertama)
     *   <option data-sub="...">  → baris kedua kecil di bawah nama (ikut dicari)
     * Opsi yang disembunyikan script halaman (option.hidden) tidak ditampilkan.
     * Memilih/mengosongkan memicu event "change" asli, jadi script halaman (pratinjau, saring, dll.) tetap jalan.
     */
    document.querySelectorAll('select[data-cari]').forEach((el) => {
        const kosong = [...el.options].find((o) => o.value === '');
        const baris = (o) => {
            if (!o.id || !o.element?.dataset.sub) return o.text;
            const $b = $('<span class="s2-baris"><span class="s2-nama"></span><span class="s2-sub"></span></span>');
            $b.find('.s2-nama').text(o.text);
            $b.find('.s2-sub').text(o.element.dataset.sub);
            return $b;
        };
        $(el).select2({
            width: '100%',
            placeholder: el.dataset.cari || kosong?.text || 'Pilih…',
            allowClear: !!kosong && !el.required,
            templateResult: baris,
            matcher: (params, o) => {
                if (o.element?.hidden) return null;
                const q = (params.term || '').trim().toLowerCase();
                if (!q || !o.id) return o;
                return (o.text + ' ' + (o.element?.dataset.sub || '')).toLowerCase().includes(q) ? o : null;
            },
            language: { noResults: () => 'Tidak ditemukan', searching: () => 'Mencari…' },
        });
        $(el).on('select2:select select2:clear', () => el.dispatchEvent(new Event('change', { bubbles: true })));
    });
</script>

<script>
    $(document).ready(function() {
        $('#datatable').DataTable({
            searching: true,
            searchDelay: 500,
            search: {
                smart: true,
                // Kata kunci dari kolom "Cari data anggota" di topbar (?q=...)
                search: new URLSearchParams(location.search).get('q') || '',
            },
        });
    });

    // ⌘K / Ctrl+K: fokus ke kolom cari di topbar
    document.addEventListener('keydown', (e) => {
        if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
            const input = document.querySelector('[data-command-search]');
            if (input && input.offsetParent) {
                e.preventDefault();
                input.focus();
            }
        }
    });
</script>
