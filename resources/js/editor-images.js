export function makeButton(label, action) {
    const control = document.createElement('button');
    control.type = 'button';
    control.className = 'btn btn--outline btn--sm';
    control.textContent = label;
    control.addEventListener('click', action);
    return control;
}

export function editorImages(editor, readFile) {
    const form = editor.querySelector('textarea').form;
    const existing = editor.querySelector('[data-editor-existing]');
    const gallery = new Map(Array.from(existing?.options ?? [], option => [option.value, option]));
    const uploads = new Map();
    const messages = new Map();
    const events = new EventTarget();
    const reserved = new Set(Array.from(editor.querySelector('template').content.querySelectorAll('[data-project-image]'), el => el.dataset.projectImage));
    let used = new Set();
    let nextUpload = 1;

    function reserve() {
        let key;
        do {
            key = 'new-' + nextUpload++;
        } while (reserved.has(key));
        reserved.add(key);
        return key;
    }

    function report(key, message) {
        messages.set(key, message);
        events.dispatchEvent(new Event(key));
    }

    function attach(key, file) {
        const previous = uploads.get(key);
        if (previous) {
            previous.input.remove();
            URL.revokeObjectURL(previous.src);
        }
        const transfer = new DataTransfer();
        transfer.items.add(file);
        const input = document.createElement('input');
        input.type = 'file';
        input.name = 'article_images[' + key + ']';
        input.files = transfer.files;
        input.hidden = true;
        input.disabled = !used.has(key);
        form.append(input);
        uploads.set(key, { input, src: URL.createObjectURL(file) });
        report(key, '');
        const error = editor.querySelector('[data-image-error]');
        if (error) error.hidden = true;
    }

    function chooseFile(callback, key, onError) {
        const picker = document.createElement('input');
        picker.type = 'file';
        picker.accept = 'image/jpeg,image/png,image/webp';
        picker.hidden = true;
        form.append(picker);
        picker.addEventListener('cancel', () => picker.remove(), { once: true });
        picker.addEventListener('change', async () => {
            let [file] = picker.files;
            picker.remove();
            if (!file) return;
            if (readFile) file = await readFile(file).catch(() => null);
            if (!file) {
                const message = 'Không đọc được ảnh. Vui lòng chọn JPG, PNG hoặc WebP tối đa 5 MB.';
                if (onError) {
                    onError(message);
                    return;
                }
                const error = editor.querySelector('[data-image-error]');
                error.hidden = false;
                error.textContent = message;
                error.scrollIntoView({ block: 'center' });
                return;
            }
            if (!key?.startsWith('new-')) key = reserve();
            attach(key, file);
            callback(key);
        }, { once: true });
        picker.click();
    }

    function keep(usedKeys) {
        used = usedKeys;
        for (const [key, upload] of uploads) upload.input.disabled = !usedKeys.has(key);
    }

    return { existing, gallery, uploads, chooseFile, keep, reserve, attach, messages, events, report };
}
