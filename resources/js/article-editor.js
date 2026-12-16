import { Editor, Node } from '@tiptap/core';
import { StarterKit } from '@tiptap/starter-kit';
import { TextStyle, FontFamily, FontSize, Color } from '@tiptap/extension-text-style';
import { NodeSelection } from '@tiptap/pm/state';
import { TableKit } from '@tiptap/extension-table';
import { TextAlign } from '@tiptap/extension-text-align';
import { editorImages, makeButton, pickImageFile } from './editor-images.js';
import { maxImageBytes } from './clipboard-images.js';
import { articlePaste, fontName, hexColor } from './article-paste.js';
import { articleLibrary, uploadLibraryImage } from './image-library.js';
import { postEditorForm } from './editor-request.js';

// Keep the existing private media references in the HTML. Only the editor
// view needs the upload preview, caption input and remove button.
function articleImage(library, chooseLibraryImage, uploadImage) {
    return Node.create({
        name: 'articleImage',
        group: 'block',
        atom: true,
        addAttributes: () => ({
            key: { parseHTML: el => el.dataset.projectImage },
            caption: { default: '', parseHTML: el => el.dataset.articleCaption ?? '' },
        }),
        parseHTML: () => [{ tag: 'figure[data-project-image]' }],
        renderHTML: ({ node }) => ['figure', {
            'data-project-image': node.attrs.key,
            'data-article-caption': node.attrs.caption || null,
        }],
        addNodeView: () => ({ node, getPos, view }) => {
            function updateAttributes(attrs) {
                const pos = getPos();
                if (pos === undefined) return;
                const current = view.state.doc.nodeAt(pos);
                if (current?.type !== node.type || current.attrs.key !== key) return;
                view.dispatch(view.state.tr.setNodeMarkup(pos, null, { ...current.attrs, ...attrs }));
            }
            function deleteNode() {
                const pos = getPos();
                if (pos !== undefined) view.dispatch(view.state.tr.delete(pos, pos + node.nodeSize));
            }
            const { key, caption } = node.attrs;
            const saved = library.gallery.get(key);
            const figure = document.createElement('figure');
            figure.dataset.projectImage = key;
            const field = document.createElement('input');
            const label = document.createElement('label');
            const description = document.createElement('figcaption');
            const preview = document.createElement('div');
            preview.setAttribute('aria-live', 'polite');
            function showMissing(message, loading = false) {
                preview.classList.add('article-missing');
                preview.textContent = message;
                if (loading) return;
                const actions = document.createElement('div');
                actions.className = 'article-image-replacements';
                actions.append(
                    makeButton('Chọn ảnh từ thư viện', () => chooseLibraryImage(newKey => updateAttributes({ key: newKey }))),
                    makeButton('Tải ảnh thay thế', () => uploadImage({
                        onSuccess: newKey => updateAttributes({ key: newKey }),
                        onStart: () => showMissing('Đang tải ảnh thay thế…', true),
                        onError: message => showMissing('Ảnh thay thế chưa dùng được. ' + message),
                    })),
                );
                preview.append(actions);
            }
            function paint() {
                const upload = library.uploads.get(key);
                if (saved || upload) {
                    const image = document.createElement('img');
                    image.src = saved?.dataset.src ?? upload.src;
                    image.alt = saved?.textContent.trim() ?? upload.input.files[0].name;
                    image.addEventListener('error', () => showMissing('Không mở được ảnh tại vị trí này. Chọn ảnh từ thư viện hoặc tải ảnh thay thế.'), { once: true });
                    preview.classList.remove('article-missing');
                    preview.replaceChildren(image);
                    return;
                }
                const message = library.messages.get(key) || 'Chưa có tệp ảnh tại vị trí này. Chọn ảnh từ thư viện hoặc tải ảnh thay thế.';
                showMissing(message, message.startsWith('Đang đọc'));
            }
            paint();
            library.events.addEventListener(key, paint);
            figure.append(preview);
            field.className = 'form-input';
            field.maxLength = 255;
            field.value = caption;
            field.dataset.editorCaption = '';
            field.addEventListener('input', () => updateAttributes({ caption: field.value }));
            field.addEventListener('keydown', e => {
                if (e.key === 'Enter') e.preventDefault();
            });
            label.append('Chú thích ảnh', field);
            description.append(label);
            figure.append(description, makeButton('Gỡ ảnh khỏi bài', deleteNode));
            return {
                dom: figure,
                destroy: () => library.events.removeEventListener(key, paint),
                stopEvent: event => Boolean(event.target.closest('input,button,label')),
                ignoreMutation: () => true,
                update(next) {
                    if (next.type !== node.type || next.attrs.key !== key) return false;
                    if (field.value !== next.attrs.caption) field.value = next.attrs.caption;
                    return true;
                },
            };
        },
    });
}

function initToolbar(root, editor, limits) {
    const font = root.querySelector('[data-font]');
    const size = root.querySelector('[data-size]');
    const paletteButton = root.querySelector('[data-palette]');
    const palette = root.querySelector('#article-palette');
    const swatches = palette.querySelectorAll('[data-color]');
    const actions = {
        bold: ['bold', chain => chain.toggleBold()],
        italic: ['italic', chain => chain.toggleItalic()],
        underline: ['underline', chain => chain.toggleUnderline()],
        h2: ['heading', chain => chain.setHeading({ level: 2 })],
        p: ['paragraph', chain => chain.setParagraph()],
        insertOrderedList: ['orderedList', chain => chain.toggleOrderedList()],
        insertUnorderedList: ['bulletList', chain => chain.toggleBulletList()],
    };
    const alignButtons = root.querySelectorAll('[data-align]');
    const insertTable = root.querySelector('[data-table-insert]');
    const tableTools = root.querySelector('[data-table-tools]');
    const tableButtons = tableTools.querySelectorAll('[data-table-action]');
    for (const button of alignButtons) {
        button.addEventListener('click', () => editor.chain().focus().setTextAlign(button.dataset.align).run());
    }
    insertTable.addEventListener('click', () => editor.chain().focus().insertTable({ rows: 3, cols: 3, withHeaderRow: true }).run());
    for (const button of tableButtons) {
        button.addEventListener('click', () => editor.chain().focus()[button.dataset.tableAction]().run());
    }
    const controls = new Map();
    for (const button of root.querySelectorAll('[data-edit-command]')) {
        const [mark, action] = actions[button.dataset.editValue ?? button.dataset.editCommand];
        controls.set(button, mark);
        button.addEventListener('click', () => action(editor.chain().focus()).run());
    }

    function refresh() {
        const style = editor.getAttributes('textStyle');
        font.value = fontName(style.fontFamily) || '';
        if (document.activeElement !== size) size.value = parseInt(style.fontSize, 10) || 12;
        const color = hexColor(style.color) || '';
        paletteButton.style.setProperty('--ink', color || 'currentColor');
        for (const swatch of swatches) swatch.setAttribute('aria-pressed', String(color === swatch.dataset.color));
        for (const [control, mark] of controls) control.setAttribute('aria-pressed', String(editor.isActive(mark)));
        for (const button of alignButtons) {
            const align = button.dataset.align;
            const active = editor.isActive({ textAlign: align }) || (align === 'left' && editor.isActive({ textAlign: null }));
            button.setAttribute('aria-pressed', String(active));
        }
        tableTools.hidden = !editor.isActive('table');
        insertTable.disabled = !tableTools.hidden;
        if (!tableTools.hidden) {
            for (const button of tableButtons) button.disabled = !editor.can()[button.dataset.tableAction]();
        }
        for (const step of root.querySelectorAll('[data-step]')) {
            step.disabled = Number(step.dataset.step) < 0 ? +size.value <= limits.min : +size.value >= limits.max;
        }
    }

    function setSize(value, focus) {
        const n = /^\d+$/.test(value) ? Math.min(limits.max, Math.max(limits.min, +value)) : parseInt(editor.getAttributes('textStyle').fontSize, 10) || 12;
        size.value = n;
        const chain = editor.chain();
        if (focus) chain.focus();
        chain.setFontSize(n + 'pt').run();
    }

    function openPalette(visible) {
        palette.hidden = !visible;
        paletteButton.setAttribute('aria-expanded', String(visible));
    }

    for (const button of root.querySelectorAll('button')) {
        button.addEventListener('mousedown', e => e.preventDefault());
    }
    font.addEventListener('change', () => {
        const chain = editor.chain().focus();
        (font.value ? chain.setFontFamily(font.value) : chain.unsetFontFamily()).run();
    });
    size.addEventListener('focus', () => size.select());
    size.addEventListener('change', () => setSize(size.value, false));
    size.addEventListener('keydown', event => {
        if (event.key === 'Enter') {
            event.preventDefault();
            setSize(size.value, true);
        }
    });
    for (const step of root.querySelectorAll('[data-step]')) {
        step.addEventListener('click', () => setSize(Number(size.value) + Number(step.dataset.step), true));
    }
    paletteButton.addEventListener('click', () => {
        openPalette(palette.hidden);
        if (!palette.hidden) palette.querySelector('[aria-pressed="true"]').focus({ preventScroll: true });
    });
    for (const button of swatches) {
        button.addEventListener('click', () => {
            const chain = editor.chain().focus();
            const value = button.dataset.color;
            (value ? chain.setColor(value) : chain.unsetColor()).run();
            openPalette(false);
        });
    }
    document.addEventListener('pointerdown', event => {
        if (!event.target.closest('.article-colors')) openPalette(false);
    });
    root.addEventListener('keydown', event => {
        if (event.key === 'Escape' && !palette.hidden) {
            openPalette(false);
            paletteButton.focus();
        }
    });
    editor.on('transaction', refresh);
    refresh();
}

export function initArticleEditor(root) {
    const source = root.querySelector('textarea');
    const mount = root.querySelector('[data-article-mount]');
    const size = root.querySelector('[data-size]');
    const maxNewImages = Number(root.dataset.maxNewImages);
    const maxFileUploads = Number(root.dataset.maxFileUploads);
    const serverFileBytes = Number(root.dataset.serverFileBytes);
    const library = editorImages(root);
    const form = source.form;
    const error = root.querySelector('[data-image-error]');
    const libraryDialog = root.querySelector('[data-editor-library-dialog]');
    const libraryPanel = libraryDialog.querySelector('[data-image-library]');
    const openLibrary = articleLibrary(libraryDialog);
    let uploadsInFlight = 0;

    function registerImage(item) {
        const option = new Option(item.name, String(item.id));
        option.dataset.src = item.url;
        library.gallery.set(option.value, option);
        return option.value;
    }
    const chooseLibraryImage = callback => openLibrary(item => callback(registerImage(item)));

    function uploadImage({ onSuccess, onStart, onError, onCancel }) {
        pickImageFile(form, async file => {
            uploadsInFlight++;
            onStart?.();
            try {
                onSuccess(registerImage(await uploadLibraryImage(libraryPanel, file)));
            } catch (failure) {
                onError(file.name + ' — ' + failure.message);
            } finally {
                uploadsInFlight--;
            }
        }, onCancel);
    }
    const limits = {
        min: +size.dataset.min, max: +size.dataset.max,
        colors: Array.from(root.querySelectorAll('[data-color]'), el => el.dataset.color),
        maxNewImages,
        fonts: Array.from(root.querySelector('[data-font]').options, el => el.value),
        alignments: Array.from(root.querySelectorAll('[data-align]'), el => el.dataset.align),
    };

    const editor = new Editor({
        element: mount,
        content: source.value,
        extensions: [
            StarterKit.configure({
                code: false, codeBlock: false, horizontalRule: false, strike: false,
                link: { openOnClick: false, autolink: false, linkOnPaste: false, HTMLAttributes: { rel: null, target: null } },
            }),
            TextStyle, FontFamily, FontSize, Color,
            TextAlign.configure({ types: ['paragraph', 'heading'], alignments: limits.alignments }),
            TableKit.configure({ table: { renderWrapper: true } }),
            articleImage(library, chooseLibraryImage, uploadImage),
        ],
        enablePasteRules: false,
        editorProps: {
            attributes: {
                class: 'project-editor__surface prose article-prose',
                role: 'textbox', 'aria-multiline': 'true', 'aria-labelledby': 'project-body-label',
                'aria-describedby': 'project-body-hint' + (mount.hasAttribute('data-invalid') ? ' project-body-error' : ''),
                'aria-invalid': String(mount.hasAttribute('data-invalid')),
                'data-project-editor-surface': '',
            },
            handleDOMEvents: {
                paste: articlePaste(limits, library),
                drop: (_, event) => { event.preventDefault(); return true; },
            },
        },
    });
    initToolbar(root, editor, limits);
    function insert(key, selection = editor.state.selection) {
        const image = { type: 'articleImage', attrs: { key } };
        const chain = editor.chain().focus();
        if (selection instanceof NodeSelection && selection.node.type.name === 'articleImage') {
            chain.insertContentAt(selection.to, image).run();
        } else {
            chain.command(({ tr }) => {
                tr.setSelection(selection);
                return true;
            }).insertContent(image).run();
        }
    }
    const uploadButton = root.querySelector('[data-editor-upload]');
    uploadButton.addEventListener('click', () => {
        let position = editor.state.selection.getBookmark();
        const track = ({ transaction }) => { position = position.map(transaction.mapping); };
        const finish = () => {
            editor.off('transaction', track);
            uploadButton.disabled = false;
        };
        editor.on('transaction', track);
        uploadButton.disabled = true;
        uploadImage({
            onSuccess: key => {
                finish();
                insert(key, position.resolve(editor.state.doc));
            },
            onError: message => {
                finish();
                error.hidden = false;
                error.textContent = message;
            },
            onCancel: finish,
        });
    });
    root.querySelector('[data-editor-library]').addEventListener('click', () => chooseLibraryImage(insert));
    root.querySelector('[data-editor-insert]')?.addEventListener('click', () => insert(library.existing.value));

    function sync() {
        const keys = new Set();
        editor.state.doc.descendants(node => {
            if (node.type.name === 'articleImage') keys.add(node.attrs.key);
        });
        library.keep(keys);
        source.value = editor.isEmpty && !keys.size ? '' : editor.getHTML();
    }

    let saving = false;
    editor.on('update', () => { error.hidden = true; });
    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (saving) return;
        sync();
        const figures = Array.from(mount.querySelectorAll('figure[data-project-image]'));
        const pending = figures.filter(figure => !figure.querySelector('img'));
        const fresh = figures.filter(figure => figure.dataset.projectImage.startsWith('new-'));
        const files = [...source.form.elements]
            .filter(input => input.type === 'file' && !input.disabled)
            .flatMap(input => [...input.files].map(file => ({ input, file })));
        const oversize = files.find(({ input, file }) => ['cover', 'gallery_images[]'].includes(input.name) && file.size > maxImageBytes);
        const beyondServerLimit = serverFileBytes > 0 && files.some(({ file }) => file.size > serverFileBytes);
        let message, target;
        if (uploadsInFlight > 0) {
            message = 'Ảnh đang được tải vào thư viện. Hãy đợi tải xong rồi lưu bài.';
        } else if (fresh.length > maxNewImages) {
            message = 'Mỗi lần lưu chỉ nhận tối đa ' + maxNewImages + ' ảnh mới trong bài. Hãy gỡ bớt ảnh, lưu rồi chèn tiếp.';
            target = fresh[maxNewImages];
        } else if (pending.length) {
            const positions = pending.map(figure => figures.indexOf(figure) + 1).join(', ');
            message = 'Ảnh còn thiếu ở vị trí ' + positions + '. Nếu ảnh đang đọc, hãy đợi. Nếu ảnh lỗi, chọn ảnh từ thư viện, tải ảnh thay thế hoặc gỡ ảnh khỏi bài.';
            target = pending[0];
        } else if (maxFileUploads > 0 && files.length > maxFileUploads) {
            message = 'Máy chủ chỉ nhận tối đa ' + maxFileUploads + ' tệp mỗi lần lưu, tính cả ảnh đại diện, bộ ảnh và catalogue. Hãy gỡ bớt ảnh mới hoặc bỏ chọn tệp đính kèm, lưu rồi chèn tiếp.';
        } else if (oversize) {
            message = 'Mỗi ảnh có dung lượng tối đa 5 MB. Hãy giảm dung lượng hoặc chọn ảnh khác rồi lưu lại.';
            target = oversize.input;
        } else if (beyondServerLimit) {
            const limit = new Intl.NumberFormat('vi-VN').format(serverFileBytes / (1024 * 1024));
            message = 'Máy chủ chỉ nhận tệp tối đa ' + limit + ' MB. Hãy giảm dung lượng hoặc chọn tệp khác rồi lưu lại.';
        }
        if (message) {
            error.hidden = false;
            error.textContent = message;
            (target ?? error).scrollIntoView({ block: 'center' });
            return;
        }

        const payload = new FormData(form);
        const button = event.submitter;
        const oldLabel = button?.textContent;
        saving = true;
        form.inert = true;
        error.hidden = true;
        if (button) button.textContent = 'Đang lưu…';
        try {
            const result = await postEditorForm(form.action, payload, 'Chưa lưu được bài. Hãy thử lại.', field => {
                if (!field.startsWith('article_images.')) return field === 'cover' ? 'Ảnh đại diện' : '';
                const key = field.slice('article_images.'.length);
                const position = figures.findIndex(figure => figure.dataset.projectImage === key);
                return position === -1 ? '' : 'Ảnh ở vị trí ' + (position + 1);
            });
            if (!result.redirect) throw new Error('Không nhận được xác nhận lưu bài. Kiểm tra lại kết nối rồi thử lại.');
            window.location.assign(result.redirect);
        } catch (failure) {
            form.inert = false;
            saving = false;
            if (button) button.textContent = oldLabel;
            error.hidden = false;
            error.textContent = failure.message;
            error.scrollIntoView({ block: 'center' });
        }
    }, true);
    source.hidden = true;
    root.querySelector('[data-project-editor-controls]').hidden = false;
    root.querySelector('#project-body-label').addEventListener('click', event => {
        event.preventDefault();
        editor.commands.focus();
    });
}
