{{-- Foto kosong / gagal dimuat → foto default. Dipasang di <head> supaya gambar yang gagal sebelum JS utama siap tetap tertangkap.
     <img data-default="orang"> memakai siluet orang; selainnya gambar umum. --}}
<script>
    (function () {
        var umum = @js(asset('images/default-foto.svg')), orang = @js(asset('images/default-orang.svg'));
        function ganti(img) {
            if (img.dataset.fotoDefault) return;
            img.dataset.fotoDefault = '1';
            img.removeAttribute('srcset');
            img.src = img.dataset.default === 'orang' ? orang : umum;
        }
        document.addEventListener('error', function (e) { if (e.target.tagName === 'IMG') ganti(e.target); }, true);
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('img').forEach(function (img) {
                if (!img.getAttribute('src') || (img.complete && img.naturalWidth === 0)) ganti(img);
            });
        });
    })();
</script>
