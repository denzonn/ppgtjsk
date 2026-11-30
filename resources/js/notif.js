// Notifikasi & konfirmasi kustom untuk seluruh situs (admin & publik).
//   window.notif('sukses' | 'gagal' | 'peringatan' | 'info', pesan, judul?)  → toast
//   await window.konfirmasi({ judul, pesan, ya, jenis: 'bahaya' | 'info' })  → true / false
//   <button data-konfirmasi="pesan" [data-konfirmasi-judul] [data-konfirmasi-ya] [data-konfirmasi-jenis]>
//   Loading otomatis: setiap form yang dikirim → tombolnya berputar & terkunci (data-loading="teks" untuk ganti label,
//   data-tanpa-loading di form untuk mematikan). window.memuat(tombol, true/false) untuk form AJAX.

const IKON = {
    sukses: '<path d="M20 6 9 17l-5-5"/>',
    gagal: '<circle cx="12" cy="12" r="9"/><path d="m15 9-6 6M9 9l6 6"/>',
    peringatan: '<path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/><path d="M12 9v4M12 17h.01"/>',
    info: '<circle cx="12" cy="12" r="9"/><path d="M12 16v-4M12 8h.01"/>',
    bahaya: '<path d="M3 6h18M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2m3 0v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/><path d="M10 11v6M14 11v6"/>',
};
const svg = (k, cls) => `<svg class="${cls}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${IKON[k]}</svg>`;

// [judul bawaan, warna ikon, warna bar]
const NADA = {
    sukses: ['Berhasil', 'bg-emerald-100 text-emerald-600', 'bg-emerald-500'],
    gagal: ['Gagal', 'bg-red-100 text-red-600', 'bg-red-500'],
    peringatan: ['Perhatian', 'bg-amber-100 text-amber-600', 'bg-amber-500'],
    info: ['Info', 'bg-blue-100 text-blue-600', 'bg-blue-500'],
};
const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => `&#${c.charCodeAt(0)};`);

// ---------- Toast ----------
let tumpukan;
export function notif(jenis, pesan, judul) {
    const [jdl, nadaIkon, nadaBar] = NADA[jenis] ?? NADA.info;
    if (!tumpukan) {
        tumpukan = document.createElement('div');
        tumpukan.className = 'pointer-events-none fixed right-4 top-4 z-[10001] flex w-[min(380px,calc(100vw-2rem))] flex-col gap-2 sm:right-6 sm:top-20';
        tumpukan.setAttribute('aria-live', 'polite');
        document.body.append(tumpukan);
    }
    // Pesan panjang (mis. daftar kesalahan validasi) tampil lebih lama.
    const lama = (jenis === 'gagal' ? 7000 : 4500) + Math.min(String(pesan ?? '').split('\n').length - 1, 5) * 1500;
    const el = document.createElement('div');
    el.setAttribute('role', jenis === 'gagal' ? 'alert' : 'status');
    el.className = 'notif-masuk pointer-events-auto relative flex items-start gap-3 overflow-hidden rounded-2xl border border-slate-200 bg-white p-4 pr-10 shadow-xl shadow-slate-900/10';
    el.innerHTML = `
        <span class="grid size-9 shrink-0 place-items-center rounded-full ${nadaIkon}">${svg(jenis in IKON ? jenis : 'info', 'size-5')}</span>
        <div class="min-w-0 pt-0.5">
            <p class="text-sm font-bold text-slate-900">${esc(judul || jdl)}</p>
            <p class="mt-0.5 whitespace-pre-line text-sm leading-snug text-slate-600">${esc(pesan)}</p>
        </div>
        <button type="button" aria-label="Tutup" class="absolute right-2.5 top-2.5 grid size-7 place-items-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-700">${svg('gagal', 'size-4')}</button>
        <span class="notif-bar absolute inset-x-0 bottom-0 h-1 origin-left ${nadaBar}" style="animation-duration:${lama}ms"></span>`;
    const tutup = () => {
        el.style.pointerEvents = 'none';
        el.classList.add('notif-keluar');
        setTimeout(() => el.remove(), 300);
    };
    el.querySelector('button').onclick = tutup;
    el.querySelector('.notif-bar').addEventListener('animationend', tutup);
    tumpukan.append(el);
}

// ---------- Konfirmasi ----------
export function konfirmasi({ judul = 'Lanjutkan?', pesan = '', ya = 'Ya, lanjutkan', batal = 'Batal', jenis = 'info' } = {}) {
    return new Promise((selesai) => {
        const bahaya = jenis === 'bahaya';
        const kembali = document.activeElement;
        const root = document.createElement('div');
        root.className = 'fixed inset-0 z-[10002] grid place-items-center bg-slate-900/50 p-4 backdrop-blur-sm notif-latar';
        root.innerHTML = `
            <div role="alertdialog" aria-modal="true" aria-labelledby="konfirmasi-judul" aria-describedby="konfirmasi-pesan"
                class="notif-dialog w-full max-w-sm rounded-3xl bg-white p-6 text-center shadow-2xl">
                <span class="mx-auto grid size-14 place-items-center rounded-full ${bahaya ? 'bg-red-50 text-red-600 ring-8 ring-red-50/50' : 'bg-blue-50 text-blue-600 ring-8 ring-blue-50/50'}">
                    ${svg(bahaya ? 'bahaya' : 'info', 'size-7')}
                </span>
                <h2 id="konfirmasi-judul" class="mt-4 text-lg font-bold text-slate-900">${esc(judul)}</h2>
                <p id="konfirmasi-pesan" class="mt-1.5 text-sm leading-relaxed text-slate-600">${esc(pesan)}</p>
                <div class="mt-6 grid grid-cols-2 gap-2">
                    <button type="button" data-batal class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">${esc(batal)}</button>
                    <button type="button" data-ya class="rounded-xl px-4 py-2.5 text-sm font-semibold text-white shadow-md ${bahaya ? 'bg-red-600 shadow-red-600/30 hover:bg-red-700' : 'bg-blue-700 shadow-blue-700/30 hover:bg-blue-800'}">${esc(ya)}</button>
                </div>
            </div>`;
        const akhiri = (hasil) => {
            if (root.dataset.tutup) return; // Esc + klik bersamaan
            root.dataset.tutup = '1';
            document.removeEventListener('keydown', tombol, true);
            // Lapisan langsung tembus klik & dihapus lewat timer (tidak bergantung pada animationend,
            // yang tidak terpicu bila animasi dimatikan) supaya halaman tidak pernah terkunci.
            root.style.pointerEvents = 'none';
            root.classList.replace('notif-latar', 'notif-latar-keluar');
            setTimeout(() => root.remove(), 200);
            kembali?.focus?.();
            selesai(hasil);
        };
        const tombol = (e) => {
            if (e.key === 'Escape') { e.preventDefault(); akhiri(false); }
            if (e.key === 'Tab') {
                // fokus tetap di dalam dialog
                const [a, b] = root.querySelectorAll('button');
                if (document.activeElement === (e.shiftKey ? a : b)) { e.preventDefault(); (e.shiftKey ? b : a).focus(); }
            }
        };
        root.querySelector('[data-batal]').onclick = () => akhiri(false);
        root.querySelector('[data-ya]').onclick = () => akhiri(true);
        root.addEventListener('click', (e) => e.target === root && akhiri(false));
        document.addEventListener('keydown', tombol, true);
        document.body.append(root);
        // Aksi berbahaya: fokus awal di Batal supaya Enter tidak langsung menghapus.
        root.querySelector(bahaya ? '[data-batal]' : '[data-ya]').focus();
    });
}

// ---------- Loading tombol ----------
const SPINNER = '<svg class="size-4 shrink-0 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" opacity=".25"/><path d="M22 12a10 10 0 0 0-10-10" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>';

export function memuat(btn, aktif, teks) {
    if (!btn) return;
    if (aktif) {
        if (btn.dataset.asli !== undefined) return;
        btn.dataset.asli = btn.innerHTML;
        btn.style.minWidth = `${btn.offsetWidth}px`;
        const kecil = btn.offsetWidth < 48; // tombol ikon saja
        btn.innerHTML = kecil ? SPINNER : `<span class="inline-flex items-center justify-center gap-2">${SPINNER}<span>${esc(teks)}</span></span>`;
        btn.disabled = true;
        btn.setAttribute('aria-busy', 'true');
    } else if (btn.dataset.asli !== undefined) {
        btn.innerHTML = btn.dataset.asli;
        delete btn.dataset.asli;
        btn.disabled = false;
        btn.removeAttribute('aria-busy');
        btn.style.minWidth = '';
    }
}

let garis;
const garisMuat = (aktif) => {
    if (!garis) {
        garis = document.createElement('div');
        garis.className = 'pointer-events-none fixed inset-x-0 top-0 z-[10003] h-[3px] overflow-hidden';
        garis.innerHTML = '<div class="notif-garis h-full w-1/3 rounded-full bg-linear-to-r from-blue-500 via-sky-400 to-blue-500"></div>';
        document.body.append(garis);
    }
    garis.hidden = !aktif;
};

// ---------- Penghubung deklaratif ----------
window.notif = notif;
window.konfirmasi = konfirmasi;
window.memuat = memuat;

// data-konfirmasi pada tombol submit / link
document.addEventListener('click', async (e) => {
    const el = e.target.closest('[data-konfirmasi]');
    if (!el || el.dataset.disetujui) return;
    e.preventDefault();
    e.stopImmediatePropagation();
    const form = el.form ?? el.closest('form');
    const hapus = /delete/i.test(form?.querySelector('input[name=_method]')?.value ?? '');
    const ok = await konfirmasi({
        judul: el.dataset.konfirmasiJudul ?? (hapus ? 'Hapus data ini?' : 'Lanjutkan?'),
        pesan: el.dataset.konfirmasi,
        ya: el.dataset.konfirmasiYa ?? (hapus ? 'Ya, hapus' : 'Ya, lanjutkan'),
        jenis: el.dataset.konfirmasiJenis ?? (hapus ? 'bahaya' : 'info'),
    });
    if (!ok) return;
    el.dataset.disetujui = '1';
    if (el.tagName === 'A') location.href = el.href;
    else if (form) form.requestSubmit(el.type === 'submit' ? el : undefined);
    else el.click();
    delete el.dataset.disetujui;
}, true);

// Loading saat form dikirim (setelah handler lain; form AJAX yang preventDefault dilewati).
document.addEventListener('submit', (e) => {
    const form = e.target;
    if (e.defaultPrevented || form.hasAttribute('data-tanpa-loading') || form.target === '_blank') return;
    const metode = (form.querySelector('input[name=_method]')?.value || form.method || 'get').toUpperCase();
    const btn = e.submitter ?? form.querySelector('[type=submit]');
    const teks = btn?.dataset.loading ?? { DELETE: 'Menghapus…', GET: 'Memuat…' }[metode] ?? 'Menyimpan…';
    // Ditunda satu tick: tombol yang di-disable sebelum data form terkumpul akan hilang dari kiriman.
    setTimeout(() => {
        memuat(btn, true, teks);
        form.querySelectorAll('[type=submit]').forEach((b) => b !== btn && (b.disabled = true));
        if (metode !== 'GET') garisMuat(true);
    });
});

// Kembali lewat tombol Back (bfcache): pulihkan tombol.
window.addEventListener('pageshow', (e) => {
    if (!e.persisted) return;
    document.querySelectorAll('[data-asli]').forEach((b) => memuat(b, false));
    document.querySelectorAll('form [type=submit]:disabled').forEach((b) => (b.disabled = false));
    garisMuat(false);
});

// Flash dari server: <script type="application/json" data-notif>[["sukses","pesan"], ...]</script>
document.querySelectorAll('script[data-notif]').forEach((s) => JSON.parse(s.textContent).forEach(([j, p, t]) => notif(j, p, t)));
