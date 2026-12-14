import { postEditorForm } from './editor-request.js';
import { makeButton, pickImageFile } from './editor-images.js';

export async function uploadLibraryImage(root, file) {
    const bytes = Number(root.dataset.fileLimit);
    if (file.size > bytes) {
        const mb = new Intl.NumberFormat('vi-VN').format(bytes / (1024 * 1024));
        throw new Error('Ảnh vượt quá ' + mb + ' MB. Hãy giảm dung lượng hoặc chọn tệp khác.');
    }
    const form = new FormData();
    form.append('_token', root.dataset.csrf);
    form.append('image', file);
    return postEditorForm(root.dataset.uploadUrl, form, 'Không lưu được ảnh. Hãy thử lại.');
}

function thumbnail(item) {
    const figure = document.createElement('figure');
    const image = document.createElement('img');
    image.src = item.thumbnailUrl;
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
    const actionStatus = root.querySelector('[data-library-action-status]');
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
            if (page > result.lastPage) return load(result.lastPage);
            grid.replaceChildren(...result.items.map(item => {
                const card = thumbnail(item);
                if (!chooseImage) return manage(item, card);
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

    function manage(item, figure) {
        const card = document.createElement('div');
        card.className = 'image-library__card';
        const usage = document.createElement('p');
        usage.className = 'form-hint image-library__usage';
        usage.textContent = item.uses ? 'Đang dùng trong ' + item.uses + ' bài' : 'Chưa dùng trong bài';
        const remove = makeButton('Xóa ảnh', async () => {
            if (!window.confirm('Xóa vĩnh viễn ảnh “' + item.name + '” khỏi thư viện?')) return;
            remove.disabled = true;
            actionStatus.textContent = '';
            const payload = new FormData();
            payload.append('_token', root.dataset.csrf);
            try {
                const result = await postEditorForm(item.deleteUrl, payload, 'Chưa xóa được ảnh. Hãy tải lại danh sách rồi thử lại.');
                actionStatus.textContent = result.message;
            } catch (error) {
                actionStatus.textContent = error.message;
            }
            await load(activePage);
        });
        remove.setAttribute('aria-label', 'Xóa ảnh ' + item.name);
        remove.disabled = item.uses > 0;
        card.append(figure, usage, remove);
        return card;
    }

    async function upload(file, row) {
        const name = document.createElement('strong');
        name.textContent = file.name;
        const state = document.createElement('span');
        state.textContent = 'Đang tải…';
        row.replaceChildren(name, state);
        try {
            const item = await uploadLibraryImage(root, file);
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
                pickImageFile(row, async other => {
                    if (await upload(other, row)) load();
                });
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
