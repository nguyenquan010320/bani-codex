import { postEditorForm } from './editor-request.js';
import { makeButton } from './editor-images.js';

function thumbnail(item) {
    const figure = document.createElement('figure');
    const image = document.createElement('img');
    image.src = item.url;
    image.alt = '';
    image.loading = 'lazy';
    const caption = document.createElement('figcaption');
    caption.textContent = item.name;
    figure.append(image, caption);
    return figure;
}

export function initImageLibrary(root, chooseImage) {
    const field = root.querySelector('[data-library-search]');
    const grid = root.querySelector('[data-library-grid]');
    const listing = root.querySelector('[data-library-message]');
    const pageNav = root.querySelector('[data-library-pages]');
    const previous = root.querySelector('[data-library-prev]');
    const next = root.querySelector('[data-library-next]');
    const picker = root.querySelector('[data-library-files]');
    const uploadButton = root.querySelector('[data-library-upload]');
    const uploads = root.querySelector('[data-library-uploads]');
    const uploadStatus = root.querySelector('[data-library-upload-status]');
    let activePage = 1;
    let latestList = 0;

    async function load(page = 1) {
        const request = ++latestList;
        activePage = page;
        const url = new URL(root.dataset.itemsUrl);
        url.searchParams.set('q', field.value.trim());
        url.searchParams.set('page', String(page));
        listing.textContent = 'Đang tải danh sách ảnh…';
        pageNav.hidden = true;
        try {
            const response = await fetch(url, { headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error();
            const result = await response.json();
            if (request !== latestList) return;
            grid.replaceChildren(...result.items.map(item => {
                const card = thumbnail(item);
                if (!chooseImage) return card;
                const button = makeButton('Chọn ảnh ' + item.name, () => chooseImage(item));
                button.replaceChildren(card);
                button.setAttribute('aria-label', 'Chọn ảnh ' + item.name);
                button.classList.add('image-library__choose');
                return button;
            }));
            listing.textContent = result.items.length ? '' : 'Không tìm thấy ảnh. Hãy đổi từ khóa hoặc tải ảnh lên.';
            pageNav.hidden = result.lastPage <= 1;
            root.querySelector('[data-library-page]').textContent = 'Trang ' + result.page + '/' + result.lastPage;
            previous.disabled = result.page <= 1;
            next.disabled = result.page >= result.lastPage;
        } catch {
            if (request !== latestList) return;
            listing.textContent = 'Chưa tải được danh sách ảnh. Kiểm tra kết nối hoặc đăng nhập lại rồi bấm Tìm.';
        }
    }

    async function upload(file, row) {
        const name = document.createElement('strong');
        name.textContent = file.name;
        const state = document.createElement('span');
        state.textContent = 'Đang tải…';
        row.replaceChildren(name, state);
        try {
            const bytes = Number(root.dataset.fileLimit);
            if (file.size > bytes) {
                const mb = new Intl.NumberFormat('vi-VN').format(bytes / (1024 * 1024));
                throw new Error('Ảnh vượt quá ' + mb + ' MB. Hãy giảm dung lượng hoặc chọn tệp khác.');
            }
            const form = new FormData();
            form.append('_token', root.dataset.csrf);
            form.append('image', file);
            const item = await postEditorForm(root.dataset.uploadUrl, form, 'Không lưu được ảnh. Hãy thử lại.');
            state.textContent = 'Đã tải: ' + item.name;
            if (chooseImage) row.append(makeButton('Chọn ảnh ' + item.name, () => chooseImage(item)));
            return true;
        } catch (error) {
            state.textContent = error.message;
            const retry = makeButton('Thử lại', async () => {
                if (await upload(file, row)) load();
            });
            retry.setAttribute('aria-label', 'Thử lại ' + file.name);
            const replace = makeButton('Chọn tệp khác', () => {
                const fileInput = document.createElement('input');
                fileInput.type = 'file';
                fileInput.accept = picker.accept;
                fileInput.hidden = true;
                row.append(fileInput);
                fileInput.addEventListener('cancel', () => fileInput.remove(), { once: true });
                fileInput.addEventListener('change', async () => {
                    const [other] = fileInput.files;
                    fileInput.remove();
                    if (other && await upload(other, row)) load();
                }, { once: true });
                fileInput.click();
            });
            replace.setAttribute('aria-label', 'Chọn tệp khác cho ' + file.name);
            row.append(retry, replace);
            return false;
        }
    }

    field.addEventListener('keydown', event => {
        if (event.key !== 'Enter') return;
        event.preventDefault();
        load();
    });
    root.querySelector('[data-library-find]').addEventListener('click', () => load());
    previous.addEventListener('click', () => load(activePage - 1));
    next.addEventListener('click', () => load(activePage + 1));
    uploadButton.addEventListener('click', () => picker.click());
    picker.addEventListener('change', async () => {
        const files = [...picker.files];
        picker.value = '';
        const max = Number(root.dataset.maxFiles);
        if (files.length > max) {
            uploadStatus.textContent = 'Chọn tối đa ' + max + ' ảnh mỗi lượt rồi thử lại.';
            return;
        }
        if (!files.length) return;
        uploadButton.disabled = true;
        uploadStatus.textContent = 'Đang tải ' + files.length + ' tệp…';
        let success = 0;
        try {
            for (const file of files) {
                const row = document.createElement('li');
                uploads.append(row);
                if (await upload(file, row)) success++;
            }
            uploadStatus.textContent = 'Đã tải ' + success + '/' + files.length + ' tệp.';
            if (success) await load();
        } finally {
            uploadButton.disabled = false;
        }
    });

    return { load, focus: () => field.focus() };
}

export function articleLibrary(dialog) {
    let onChoose;
    const picker = initImageLibrary(dialog.querySelector('[data-image-library]'), item => {
        dialog.close();
        onChoose?.(item);
    });
    dialog.querySelector('[data-library-close]').addEventListener('click', () => dialog.close());
    return callback => {
        onChoose = callback;
        dialog.showModal();
        picker.focus();
        picker.load();
    };
}
