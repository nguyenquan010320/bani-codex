import { editorImages, makeButton } from './editor-images.js';

export function initProjectEditor() {
    const editor = document.querySelector('[data-project-editor]');
    if (!editor) return;

    const source = editor.querySelector('textarea');
    const form = source.form;
    const surface = editor.querySelector('[data-project-editor-surface]');
    const { existing, gallery, uploads, chooseFile, keep } = editorImages(editor);
    const markers = (root = surface) => Array.from(root.querySelectorAll('figure[data-project-image]'));
    let insertionPoint;

    function sync() {
        const copy = surface.cloneNode(true);
        const usedKeys = new Set();
        for (const figure of markers(copy)) {
            usedKeys.add(figure.dataset.projectImage);
            figure.removeAttribute('contenteditable');
            figure.replaceChildren();
        }
        keep(usedKeys);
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
            caption.textContent = saved?.dataset.caption || image.alt;
            figure.replaceChildren(image, caption);
        } else {
            const note = document.createElement('figcaption');
            note.textContent = 'Cần chọn lại tệp ảnh cho vị trí này.';
            figure.replaceChildren(note);
            figure.append(makeButton('Chọn lại ảnh', () => chooseFile(newKey => {
                figure.dataset.projectImage = newKey;
                paintFigure(figure);
                sync();
            }, key)));
        }
        figure.append(makeButton('Gỡ ảnh khỏi bài', () => {
            figure.remove();
            sync();
        }));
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
    editor.querySelector('[data-editor-upload]').addEventListener('click', () => chooseFile(insertImage));
    editor.querySelector('[data-editor-insert]')?.addEventListener('click', () => insertImage(existing.value));
}
