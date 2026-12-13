export function initProjectEditor() {
    const editor = document.querySelector('[data-project-editor]');
    if (!editor) return;

    const source = editor.querySelector('textarea');
    const form = source.form;
    const surface = editor.querySelector('[data-project-editor-surface]');
    const withCaptions = editor.hasAttribute('data-editor-captions');
    const existing = editor.querySelector('[data-editor-existing]');
    const gallery = new Map(Array.from(existing?.options ?? [], option => [option.value, option]));
    const uploads = new Map();
    const markers = (root = surface) => Array.from(root.querySelectorAll('figure[data-project-image]'));
    let insertionPoint;
    let nextUpload = 1;

    function sync() {
        const copy = surface.cloneNode(true);
        const usedKeys = new Set();
        for (const figure of markers(copy)) {
            usedKeys.add(figure.dataset.projectImage);
            const caption = figure.querySelector('[data-editor-caption]')?.value.trim();
            if (caption) figure.dataset.articleCaption = caption;
            else if (withCaptions && figure.querySelector('[data-editor-caption]')) delete figure.dataset.articleCaption;
            figure.removeAttribute('contenteditable');
            figure.replaceChildren();
        }
        for (const [key, upload] of uploads) {
            upload.input.disabled = !usedKeys.has(key);
        }
        source.value = copy.innerHTML;
    }

    function placeCursor() {
        surface.focus();
        const selection = window.getSelection();
        if (!insertionPoint || !surface.contains(insertionPoint.commonAncestorContainer)) {
            insertionPoint = document.createRange();
            insertionPoint.selectNodeContents(surface);
            insertionPoint.collapse(false);
        }
        selection.removeAllRanges();
        selection.addRange(insertionPoint);
    }

    function paintFigure(figure) {
        const key = figure.dataset.projectImage;
        const saved = gallery.get(key);
        const currentUpload = uploads.get(key);
        const src = saved?.dataset.src ?? currentUpload?.src;
        figure.contentEditable = 'false';
        if (src) {
            const image = document.createElement('img');
            image.src = src;
            image.alt = saved?.textContent.trim() ?? currentUpload.input.files[0].name;
            const caption = document.createElement('figcaption');
            if (withCaptions) {
                const label = document.createElement('label');
                label.textContent = 'Chú thích ảnh';
                const field = document.createElement('input');
                field.className = 'form-input';
                field.type = 'text';
                field.maxLength = 255;
                field.value = figure.dataset.articleCaption || '';
                field.setAttribute('data-editor-caption', '');
                field.addEventListener('input', () => { figure.dataset.articleCaption = field.value; });
                label.append(field);
                caption.append(label);
            } else {
                caption.textContent = saved?.dataset.caption || image.alt;
            }
            figure.replaceChildren(image, caption);
        } else {
            const note = document.createElement('figcaption');
            note.textContent = 'Cần chọn lại tệp ảnh cho vị trí này.';
            figure.replaceChildren(note);
            figure.append(makeButton('Chọn lại ảnh', () => chooseFile(figure)));
        }
        figure.append(makeButton('Gỡ ảnh khỏi bài', () => {
            figure.remove();
            sync();
        }));
    }

    function makeButton(label, action) {
        const control = document.createElement('button');
        control.type = 'button';
        control.className = 'btn btn--outline btn--sm';
        control.textContent = label;
        control.addEventListener('click', action);
        return control;
    }

    function insertImage(key) {
        const figure = document.createElement('figure');
        figure.dataset.projectImage = key;
        figure.contentEditable = 'false';
        placeCursor();
        document.execCommand('insertHTML', false, figure.outerHTML + '<p><br></p>');
        const inserted = markers().findLast(marker => marker.dataset.projectImage === key && !marker.hasChildNodes());
        if (inserted) paintFigure(inserted);
        sync();
    }

    function chooseFile(figure = null) {
        let key = figure?.dataset.projectImage;
        if (!key?.startsWith('new-')) {
            do {
                key = 'new-' + nextUpload++;
            } while (markers().some(marker => marker.dataset.projectImage === key));
        }
        const input = document.createElement('input');
        input.type = 'file';
        input.accept = 'image/jpeg,image/png,image/webp';
        input.name = 'article_images[' + key + ']';
        input.hidden = true;
        form.append(input);
        input.addEventListener('cancel', () => input.remove(), { once: true });
        input.addEventListener('change', () => {
            const [file] = input.files;
            if (!file) {
                input.remove();
                return;
            }
            const previous = uploads.get(key);
            if (previous) {
                previous.input.remove();
                URL.revokeObjectURL(previous.src);
            }
            uploads.set(key, { input, src: URL.createObjectURL(file) });
            if (figure) {
                figure.dataset.projectImage = key;
                paintFigure(figure);
                sync();
            } else {
                insertImage(key);
            }
        }, { once: true });
        input.click();
    }

    const initial = editor.querySelector('[data-project-editor-body]');
    surface.replaceChildren(initial.content.cloneNode(true));
    if (!surface.hasChildNodes()) {
        const paragraph = document.createElement('p');
        paragraph.append(document.createElement('br'));
        surface.append(paragraph);
    }
    markers().forEach(paintFigure);
    source.hidden = true;
    editor.querySelector('[data-project-editor-controls]').hidden = false;
    document.addEventListener('selectionchange', () => {
        const selection = window.getSelection();
        if (selection?.rangeCount && surface.contains(selection.anchorNode) && surface.contains(selection.focusNode)) {
            insertionPoint = selection.getRangeAt(0).cloneRange();
        }
    });
    surface.addEventListener('focus', () => {
        document.execCommand('defaultParagraphSeparator', false, 'p');
        document.execCommand('styleWithCSS', false, false);
    });
    surface.addEventListener('paste', event => {
        event.preventDefault();
        document.execCommand('insertText', false, event.clipboardData.getData('text/plain'));
    });
    surface.addEventListener('drop', event => event.preventDefault());
    surface.addEventListener('input', sync);
    form.addEventListener('submit', sync);

    for (const button of editor.querySelectorAll('[data-edit-command]')) {
        button.addEventListener('mousedown', event => event.preventDefault());
        button.addEventListener('click', () => {
            placeCursor();
            document.execCommand(button.dataset.editCommand, false, button.dataset.editValue ?? null);
            sync();
        });
    }
    editor.querySelector('[data-editor-upload]').addEventListener('click', () => chooseFile());
    editor.querySelector('[data-editor-insert]')?.addEventListener('click', () => insertImage(existing.value));
}
