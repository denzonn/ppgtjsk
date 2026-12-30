{{--
    CKEditor + unggah gambar ke server + sinkron ke pratinjau langsung.
    Pakai: @include('pages.admin.partials.editor', ['pilih' => '#isi'])
--}}
<script>
    (() => {
        class Unggah {
            constructor(loader) { this.loader = loader; }
            upload() {
                return this.loader.file.then((file) => new Promise((resolve, reject) => {
                    const xhr = (this.xhr = new XMLHttpRequest());
                    xhr.open('POST', '{{ route('ckeditor.upload') }}', true);
                    xhr.setRequestHeader('x-csrf-token', '{{ csrf_token() }}');
                    xhr.setRequestHeader('Accept', 'application/json');
                    xhr.responseType = 'json';
                    const gagal = `Gagal mengunggah ${file.name}.`;
                    xhr.addEventListener('error', () => reject(gagal));
                    xhr.addEventListener('abort', () => reject());
                    xhr.addEventListener('load', () => {
                        const res = xhr.response;
                        if (!res?.url) return reject(res?.message ?? gagal);
                        resolve({ default: res.url });
                    });
                    xhr.upload?.addEventListener('progress', (e) => {
                        if (e.lengthComputable) Object.assign(this.loader, { uploadTotal: e.total, uploaded: e.loaded });
                    });
                    const data = new FormData();
                    data.append('upload', file);
                    xhr.send(data);
                }));
            }
            abort() { this.xhr?.abort(); }
        }
        ClassicEditor.create(document.querySelector(@json($pilih)), {
            // Plugin CKEditor harus fungsi biasa (dipanggil dengan new), bukan arrow function.
            extraPlugins: [function (editor) { editor.plugins.get('FileRepository').createUploadAdapter = (loader) => new Unggah(loader); }],
        }).then((editor) => {
            const el = editor.sourceElement;
            editor.model.document.on('change:data', () => { el.value = editor.getData(); el.dispatchEvent(new Event('input')); });
        }).catch(console.error);
    })();
</script>
