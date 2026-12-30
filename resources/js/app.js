import './notif';
// Navbar frontend: solid saat di-scroll atau saat menu mobile dibuka.
const nav = document.querySelector('[data-navbar]');
if (nav) {
    const update = () => nav.toggleAttribute('data-solid', window.scrollY > 0 || nav.hasAttribute('data-open'));
    nav.querySelector('[data-navbar-toggle]')?.addEventListener('click', (e) => {
        e.currentTarget.setAttribute('aria-expanded', nav.toggleAttribute('data-open'));
        update();
    });
    window.addEventListener('scroll', update, { passive: true });
    update();
}

// Sidebar publik (artikel) yang ikut turun saat di-scroll. Geser lewat transform + transition CSS
// supaya geraknya meluncur halus (tidak kaku seperti position: sticky). Dibatasi tinggi elemen induk.
document.querySelectorAll('[data-ikut-scroll]').forEach((el) => {
    const jarakAtas = 96; // di bawah navbar
    const gerak = () => {
        if (window.innerWidth < 768) return (el.style.transform = '');
        const induk = el.parentElement.getBoundingClientRect();
        const maks = Math.max(induk.height - el.offsetHeight, 0);
        const y = Math.min(Math.max(jarakAtas - induk.top, 0), maks);
        el.style.transform = `translateY(${y}px)`;
    };
    window.addEventListener('scroll', gerak, { passive: true });
    window.addEventListener('resize', gerak);
    gerak();
});

// Riwayat kaderisasi (form anggota publik & admin): <div data-kaderisasi> berisi
// <input name="kaderisasi[]" data-kode="LKPD|LKPL|..."> dan <input data-tahun-untuk="ID">.
// Aturan jenjang (sama dengan Pelatihan::SYARAT di server): LKPL → LKPD; LKPA/TOT → LKPD + LKPL.
// Prasyarat otomatis tercentang dan terkunci (tidak bisa dihilangkan) selama jenjang di atasnya dicentang.
const SYARAT_KADER = { LKPL: ['LKPD'], LKPA: ['LKPD', 'LKPL'], TOT: ['LKPD', 'LKPL'] };
document.querySelectorAll('[data-kaderisasi]').forEach((root) => {
    const kotak = [...root.querySelectorAll('input[name="kaderisasi[]"]')];
    const kode = (k) => (k.dataset.kode || '').toUpperCase();
    const belum = kotak.find((k) => kode(k).startsWith('BELUM'));
    const wajib = () => new Set(kotak.filter((k) => k.checked).flatMap((k) => SYARAT_KADER[kode(k)] || []));
    const perbarui = () => {
        const w = wajib();
        kotak.forEach((k) => {
            const kunci = w.has(kode(k));
            if (kunci) k.checked = true;
            k.closest('[data-kaderisasi-item]')?.toggleAttribute('data-terkunci', kunci);
            k.setAttribute('aria-disabled', kunci ? 'true' : 'false'); // bukan disabled: tetap ikut terkirim
            const tahun = root.querySelector(`[data-tahun-untuk="${k.value}"]`);
            if (tahun) tahun.style.display = k.checked && k !== belum ? 'block' : 'none';
        });
    };
    root.addEventListener('change', (e) => {
        const k = e.target;
        if (!kotak.includes(k)) return;
        if (!k.checked && wajib().has(kode(k))) {
            k.checked = true; // prasyarat jenjang di atasnya: tidak boleh dilepas
            const atas = kotak.filter((x) => x.checked && (SYARAT_KADER[kode(x)] || []).includes(kode(k))).map(kode);
            window.notif?.('peringatan', `${kode(k)} wajib karena ${atas.join(' / ')} dicentang. Lepas ${atas.join(' / ')} dulu.`, 'Tidak bisa dilepas');
        } else if (k === belum && k.checked) {
            kotak.forEach((x) => x !== belum && (x.checked = false));
        } else if (k.checked && belum) {
            belum.checked = false;
        }
        perbarui();
    });
    perbarui();
});

// Pesan kesalahan validasi per isian: kolom diberi bingkai merah + pesan kecil di bawahnya.
// Dipanggil otomatis dari <script data-galat-isian> (includes/notif) dan manual untuk form AJAX:
//   window.tandaiGalat({ field: ['pesan'], 'tahun.4': ['pesan'] }, formEl)
function tandaiGalat(galat, akar = document) {
    akar.querySelectorAll('[data-galat-pesan]').forEach((el) => el.remove());
    akar.querySelectorAll('.galat-isian').forEach((el) => el.classList.remove('galat-isian'));
    akar.querySelectorAll('[aria-invalid="true"][data-galat]').forEach((el) => el.removeAttribute('aria-invalid'));
    let pertama = null;
    Object.entries(galat || {}).forEach(([kunci, pesan]) => {
        const bagian = kunci.split('.');
        const nama = bagian[0] + bagian.slice(1).map((b) => `[${b}]`).join('');
        let el = akar.querySelector(`[name="${CSS.escape(nama)}"]`) || akar.querySelector(`[name="${CSS.escape(nama)}[]"]`);
        // "link_drive.1" → isian link_drive[] ke-2
        if (!el && /^\d+$/.test(bagian.at(-1))) {
            el = akar.querySelectorAll(`[name="${CSS.escape(bagian.slice(0, -1).join('.'))}[]"]`)[+bagian.at(-1)];
        }
        if (!el) return;
        el.setAttribute('aria-invalid', 'true');
        el.dataset.galat = '';
        // Kolom yang tersembunyi (select2, checkbox kustom, pemilih foto) → tandai pembungkus yang terlihat.
        const s2 = el.nextElementSibling?.classList.contains('select2') ? el.nextElementSibling.querySelector('.select2-selection') : null;
        const tampak = s2 || (el.offsetParent === null || el.classList.contains('sr-only') || el.type === 'file'
            ? el.closest('[data-kaderisasi], [data-photo-picker], [data-file-picker], fieldset, label') || el
            : el);
        tampak.classList.add('galat-isian');
        const p = document.createElement('p');
        p.dataset.galatPesan = '';
        p.className = 'galat-pesan';
        p.textContent = [].concat(pesan)[0];
        const wadah = el.closest('.f-label, .pub-label') || (tampak.matches('[data-kaderisasi], [data-photo-picker], [data-file-picker], fieldset') ? tampak : null);
        wadah ? wadah.append(p) : tampak.insertAdjacentElement('afterend', p);
        // Hilangkan tanda begitu isian diperbaiki.
        const bersihkan = () => { tampak.classList.remove('galat-isian'); el.removeAttribute('aria-invalid'); p.remove(); };
        el.addEventListener('input', bersihkan, { once: true });
        el.addEventListener('change', bersihkan, { once: true });
        pertama ??= tampak;
    });
    pertama?.scrollIntoView({ behavior: 'smooth', block: 'center' });
}
window.tandaiGalat = tandaiGalat;
document.querySelectorAll('script[data-galat-isian]').forEach((s) => tandaiGalat(JSON.parse(s.textContent)));

// Sidebar admin di layar kecil: buka/tutup lewat tombol burger / overlay.
document.querySelectorAll('[data-sidebar-toggle]').forEach((btn) =>
    btn.addEventListener('click', () => document.body.toggleAttribute('data-sidebar-open')),
);

// Input nominal rupiah (<input data-rupiah>): tampil "60.000", yang dikirim ke server "60000".
document.querySelectorAll('input[data-rupiah]').forEach((el) => {
    const rapikan = () => {
        const angka = el.value.replace(/\D/g, '').replace(/^0+(?=\d)/, '');
        el.value = angka ? Number(angka).toLocaleString('id-ID') : '';
    };
    rapikan();
    el.addEventListener('input', rapikan);
    el.form?.addEventListener('submit', () => (el.value = el.value.replace(/\D/g, '')));
});

// Pencarian instan di halaman admin berbentuk kartu: <input data-filter="#wadah"> menyaring anak-anak [data-item].
document.querySelectorAll('[data-filter]').forEach((input) => {
    const items = document.querySelectorAll(`${input.dataset.filter} [data-item]`);
    input.addEventListener('input', () => {
        const q = input.value.trim().toLowerCase();
        items.forEach((el) => (el.hidden = !el.textContent.toLowerCase().includes(q)));
    });
});

// Pemilih foto di form admin (partials/photo-picker): pratinjau langsung + seret & lepas.
document.querySelectorAll('[data-photo-picker]').forEach((picker) => {
    const input = picker.querySelector('input[type=file]');
    const zone = input.closest('label');
    const show = () => {
        const file = input.files[0];
        if (!file) return;
        const grid = picker.querySelector('[data-photo-grid]');
        if (grid) {
            // Mode banyak foto: grid thumbnail (maks 8) + jumlah & total ukuran
            const files = [...input.files];
            const thumbs = files.slice(0, 8).map((f) => {
                const img = Object.assign(document.createElement('img'), { src: window.URL.createObjectURL(f), alt: '' });
                img.className = 'aspect-square w-full rounded-lg object-cover ring-1 ring-admin-border';
                return img;
            });
            if (files.length > 8) {
                const more = Object.assign(document.createElement('span'), { textContent: `+${files.length - 8}` });
                more.className = 'grid aspect-square place-items-center rounded-lg bg-admin text-xs font-semibold text-white';
                thumbs[7] = more;
            }
            grid.replaceChildren(...thumbs);
            const kb = Math.round(files.reduce((s, f) => s + f.size, 0) / 1024);
            picker.querySelector('[data-photo-name]').textContent = `${files.length} foto · ${kb} KB`;
            return;
        }
        const img = picker.querySelector('[data-photo-preview]');
        img.src = window.URL.createObjectURL(file);
        img.classList.remove('hidden');
        picker.querySelector('[data-photo-empty]')?.classList.add('hidden');
        picker.querySelector('[data-photo-name]').textContent = `${file.name} · ${Math.round(file.size / 1024)} KB`;
    };
    input.addEventListener('change', show);
    zone.addEventListener('dragover', (e) => {
        e.preventDefault();
        zone.setAttribute('data-dragover', '');
    });
    zone.addEventListener('dragleave', () => zone.removeAttribute('data-dragover'));
    zone.addEventListener('drop', (e) => {
        e.preventDefault();
        zone.removeAttribute('data-dragover');
        if (e.dataTransfer.files.length) {
            input.files = e.dataTransfer.files;
            show();
        }
    });
});

import './panduan';

// Pratinjau langsung di form admin: <input data-pratinjau="judul"> mengisi [data-pratinjau-isi="judul"].
// Opsi di elemen tujuan: data-kosong (teks bila kosong), data-format = tanggal | rupiah | inisial | host | potong.
const formatPratinjau = {
    tanggal: (v) => (v ? new Date(`${v}T00:00:00`).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }) : ''),
    rupiah: (v) => `Rp ${Number(String(v).replace(/\D/g, '') || 0).toLocaleString('id-ID')}`,
    inisial: (v) => v.replace(/\(.*?\)/g, '').split(/\s+/).filter(Boolean).slice(0, 2).map((k) => k[0]).join('').toUpperCase(),
    host: (v) => {
        try { return new URL(/^https?:/.test(v) ? v : `https://${v}`).hostname; } catch { return v; }
    },
    orang: (v) => `Maks. ${v} orang`,
    potong: (v) => (v.length > 110 ? `${v.slice(0, 110)}…` : v),
};
document.querySelectorAll('[data-pratinjau]').forEach((input) => {
    const tujuan = document.querySelectorAll(`[data-pratinjau-isi="${input.dataset.pratinjau}"]`);
    const ambil = () => {
        if (input.type === 'radio') return document.querySelector(`input[name="${input.name}"]:checked`)?.value ?? '';
        if (input.tagName === 'SELECT') return input.value === '' ? '' : (input.selectedOptions[0]?.textContent.trim() ?? '');
        if (input.tagName === 'TEXTAREA' || input.isContentEditable) {
            // Isi CKEditor berupa HTML: buang tag, lalu ubah entitas (&amp;, &nbsp;) jadi teks biasa.
            const polos = (input.value ?? input.textContent).replace(/<[^>]+>/g, ' ');
            return new DOMParser().parseFromString(polos, 'text/html').body.textContent.replace(/\s+/g, ' ').trim();
        }
        return input.value.trim();
    };
    const isi = () => {
        const v = ambil();
        tujuan.forEach((el) => {
            const f = formatPratinjau[el.dataset.format];
            el.textContent = (v && f ? f(v) : v) || el.dataset.kosong || '';
        });
    };
    input.addEventListener('input', isi);
    input.addEventListener('change', isi);
    isi();
});
// Tombol isian cepat: <button data-isi="#target" data-nilai="..."> menulis nilai ke input lalu memicu pratinjau.
document.querySelectorAll('[data-isi]').forEach((btn) =>
    btn.addEventListener('click', () => {
        const el = document.querySelector(btn.dataset.isi);
        if (!el) return;
        el.value = btn.dataset.nilai;
        el.dispatchEvent(new Event('input', { bubbles: true }));
    }),
);
// Foto di kartu pratinjau: <input type=file data-pratinjau-foto="x"> → <img data-pratinjau-gambar="x">.
document.querySelectorAll('input[data-pratinjau-foto]').forEach((input) =>
    input.addEventListener('change', () => {
        if (!input.files[0]) return;
        document.querySelectorAll(`[data-pratinjau-gambar="${input.dataset.pratinjauFoto}"]`).forEach((img) => {
            img.src = window.URL.createObjectURL(input.files[0]);
            img.classList.remove('hidden');
            img.nextElementSibling?.matches('[data-pratinjau-kosong]') && img.nextElementSibling.classList.add('hidden');
        });
    }),
);
