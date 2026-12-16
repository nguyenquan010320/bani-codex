import { expect } from '@playwright/test';
import { readFileSync } from 'node:fs';
import { test, articleField } from './support/article.js';

const libraryURL = '/quan-tri/thu-vien-anh';
const jpeg = 'public/illustrations/stitch-aac-closeup.jpg';
const webp = readFileSync('public/brand/banners/interior-840.webp');
const button = (root, name) => root.getByRole('button', { name, exact: true });

async function prepare(page, slug, section = 'linh-vuc') {
    await page.goto('/quan-tri/' + section + '/tao');
    const form = page.locator('form.editor-form');
    await form.locator('[name=slug]').fill(slug);
    await form.locator('[name=name]').fill(slug);
    await form.locator('[name=summary]').fill('Kiểm thử thư viện ảnh');
    if (section === 'san-pham') await form.locator('[name=category_id]').selectOption({ index: 1 });
    const body = articleField(page);
    await expect(body).toBeVisible();
    return { form, body };
}

async function upload(page, name, buffer = webp) {
    const token = await page.locator('form.editor-form [name=_token]').inputValue();
    const response = await page.request.post(libraryURL + '/tai-len', {
        headers: { Accept: 'application/json' },
        multipart: { _token: token, image: { name, mimeType: 'image/jpeg', buffer } },
    });
    expect(response.status()).toBe(201);
    return response.json();
}

async function paste(page, body, html) {
    await body.click();
    await page.context().grantPermissions(['clipboard-read', 'clipboard-write']);
    await page.evaluate(async text => {
        await navigator.clipboard.write([new ClipboardItem({ 'text/html': new Blob([text], { type: 'text/html' }) })]);
    }, html);
    await page.keyboard.press('Control+v');
}

async function choose(page, trigger, item) {
    await trigger.click();
    const dialog = page.getByRole('dialog', { name: 'Thư viện ảnh' });
    await expect(dialog).toBeVisible();
    await expect(dialog.locator('[data-library-files]')).toBeHidden();
    expect(await dialog.evaluate(node => node.scrollWidth - node.clientWidth)).toBeLessThanOrEqual(1);
    await dialog.getByRole('searchbox', { name: 'Tìm theo tên ảnh' }).fill(item.name);
    await button(dialog, 'Tìm').click();
    await button(dialog, 'Chọn ảnh ' + item.name).click();
    await expect(dialog).toBeHidden();
}

async function save(page, form) {
    await form.getByRole('button', { name: /Lưu nháp|Lưu thay đổi/ }).click();
    await expect(page.getByRole('status').filter({ hasText: 'Đã lưu' })).toBeVisible();
}

test('Tải nhiều ảnh có kết quả riêng và thử lại ngay trong Thư viện ảnh', async ({ page }) => {
    await page.goto(libraryURL);
    await expect(page.getByRole('heading', { name: 'Thư viện ảnh', exact: true })).toBeVisible();
    let failOnce = true;
    await page.route('**/thu-vien-anh/tai-len', async route => {
        if (failOnce) {
            failOnce = false;
            await route.fulfill({ status: 503, json: {} });
        } else await route.continue();
    });
    await page.locator('[data-library-files]').setInputFiles([
        { name: 'thu-lai.jpg', mimeType: 'image/jpeg', buffer: webp },
        { name: 'luu-ngay.png', mimeType: 'image/png', buffer: webp },
        { name: 'sai.jpg', mimeType: 'image/jpeg', buffer: Buffer.from('plain text') },
        { name: 'lon.webp', mimeType: 'image/webp', buffer: Buffer.alloc(5 * 1024 * 1024 + 1) },
    ]);
    const rows = page.getByRole('list', { name: 'Kết quả tải ảnh' }).getByRole('listitem');
    await expect(rows).toHaveCount(4);
    await expect(rows.nth(0)).toContainText('Không lưu được ảnh');
    await expect(rows.nth(1)).toContainText('Đã tải: luu-ngay.webp');
    await expect(rows.nth(2)).toContainText('không phải ảnh JPEG, PNG hoặc WebP hợp lệ');
    await expect(rows.nth(3)).toContainText('Ảnh vượt quá 5 MB');
    await button(page, 'Thử lại thu-lai.jpg').click();
    await expect(rows.nth(0)).toContainText('Đã tải: thu-lai.webp');
    await page.getByRole('searchbox', { name: 'Tìm theo tên ảnh' }).fill('thu-lai');
    await button(page, 'Tìm').click();
    await expect(page.locator('[data-library-grid] figcaption')).toHaveText(['thu-lai.webp']);
    await expect.poll(() => page.locator('[data-library-grid] img').evaluate(img => img.naturalWidth)).toBeGreaterThan(0);
});

test('Thay ảnh clipboard bằng ảnh thư viện, giữ chỗ và chú thích qua lưu, xem trước và xuất bản', async ({ page, browser, baseURL }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    const { form, body } = await prepare(page, 'thu-thay-anh-thu-vien');
    const item = await upload(page, 'cong-trinh.jpg');
    await paste(page, body, '<p>Đoạn trước ảnh</p><figure><img src="https://docs.google.com/temporary.jpg"><figcaption>Chú thích vị trí đầu</figcaption></figure><p>Đoạn sau ảnh</p>');
    const figure = body.locator('figure');
    await expect(figure).toContainText('Clipboard chỉ có đường dẫn, thiếu dữ liệu ảnh.');
    await form.getByRole('button', { name: 'Lưu nháp' }).click();
    await expect(form.getByRole('alert')).toContainText('Ảnh còn thiếu ở vị trí 1');
    await choose(page, button(figure, 'Chọn ảnh từ thư viện'), item);
    await expect(figure.locator('img')).toHaveAttribute('src', item.url);
    await expect(figure.getByLabel('Chú thích ảnh')).toHaveValue('Chú thích vị trí đầu');

    // A failed save or validation keeps the still-open editor and its attachments.
    await page.route('**/quan-tri/linh-vuc', route => route.request().method() === 'POST'
        ? route.fulfill({ status: 422, json: { errors: { summary: ['Mô tả thử chưa hợp lệ.'] } } })
        : route.continue(), { times: 1 });
    await form.getByRole('button', { name: 'Lưu nháp' }).click();
    await expect(form.getByRole('alert')).toContainText('Mô tả thử chưa hợp lệ.');
    await expect(body).toContainText('Đoạn sau ảnh');
    await expect(figure.getByLabel('Chú thích ảnh')).toHaveValue('Chú thích vị trí đầu');

    await save(page, form);
    const edit = page.url();
    await page.reload();
    await expect(figure.getByLabel('Chú thích ảnh')).toHaveValue('Chú thích vị trí đầu');
    await page.getByRole('link', { name: 'Xem trước', exact: true }).click();
    await expect(page.locator('.article-prose figcaption')).toHaveText('Chú thích vị trí đầu');
    const path = '/linh-vuc/thu-thay-anh-thu-vien';
    const publicImage = path + '/anh-noi-dung/' + item.id;
    const guest = await browser.newContext({ baseURL, reducedMotion: 'reduce' });
    try {
        expect((await guest.request.get(item.url, { maxRedirects: 0 })).status()).toBe(302);
        expect((await guest.request.get(publicImage)).status()).toBe(404);
        await page.goto(edit);
        await button(page, 'Xuất bản').click();
        await expect(page.getByRole('status').filter({ hasText: 'Đã xuất bản' })).toBeVisible();
        expect((await guest.request.get(publicImage)).headers()['content-type']).toBe('image/webp');
        expect((await guest.request.get(publicImage)).status()).toBe(200);
    } finally {
        await guest.close();
    }
});

test('Chèn hai ảnh xen giữa các đoạn và dùng lại ảnh trong Sản phẩm', async ({ page, browser, baseURL }, info) => {
    const { form, body } = await prepare(page, 'thu-hai-anh-thu-vien');
    const first = await upload(page, 'hanh-lang.png');
    const second = await upload(page, 'gach-aac.jpg', readFileSync(jpeg));
    await paste(page, body, '<p>Đoạn một</p><p>Đoạn hai</p><p>Đoạn ba</p>');
    const insert = button(form, 'Chèn ảnh từ thư viện');
    for (const [text, item, caption] of [['Đoạn một', first, 'Ảnh thứ nhất'], ['Đoạn hai', second, 'Ảnh thứ hai']]) {
        await body.getByText(text, { exact: true }).click();
        await page.keyboard.press('End');
        await choose(page, insert, item);
        await body.locator('figure').filter({ has: page.locator('img[src="'+item.url+'"]') })
            .getByLabel('Chú thích ảnh').fill(caption);
    }

    await save(page, form);
    const areaEdit = page.url();
    await button(page, 'Xuất bản').click();
    await expect(page.getByRole('status').filter({ hasText: 'Đã xuất bản' })).toBeVisible();
    const guest = await browser.newPage({ baseURL, reducedMotion: 'reduce' });
    const path = '/linh-vuc/thu-hai-anh-thu-vien';
    try {
        for (const width of [1280, 390]) {
            await guest.setViewportSize({ width, height: 850 });
            await guest.goto(path);
            const article = guest.locator('.article-prose');
            expect(await article.evaluate(el => [...el.children].map(child => child.textContent.trim())))
                .toEqual(['Đoạn một', 'Ảnh thứ nhất', 'Đoạn hai', 'Ảnh thứ hai', 'Đoạn ba']);
            await expect(article.locator('img')).toHaveCount(2);
            await article.screenshot({ path: info.outputPath('hai-anh-' + width + '.png') });
        }

        const product = await prepare(page, 'thu-dung-lai-anh', 'san-pham');
        await product.body.fill('Ảnh đã dùng ở Lĩnh vực.');
        await choose(page, button(product.form, 'Chèn ảnh từ thư viện'), first);
        await save(page, product.form);
        await button(page, 'Xuất bản').click();
        await expect(page.getByRole('status').filter({ hasText: 'Đã xuất bản' })).toBeVisible();
        const productImage = '/san-pham/thu-dung-lai-anh/anh-noi-dung/' + first.id;
        expect((await guest.request.get(productImage)).status()).toBe(200);

        await page.goto(areaEdit);
        await button(body.locator('figure').first(), 'Gỡ ảnh khỏi bài').click();
        await save(page, form);
        expect((await guest.request.get(path + '/anh-noi-dung/' + first.id)).status()).toBe(404);
        expect((await guest.request.get(productImage)).status()).toBe(200);
    } finally {
        await guest.close();
    }
});

test('Lưu ảnh trước khi lưu bài, bảo vệ ảnh đang dùng và xóa được ảnh đã gỡ', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    const { form, body } = await prepare(page, 'thu-quan-ly-anh-khi-soan');
    await body.fill('Bản đang soạn');
    const chooser = page.waitForEvent('filechooser');
    await button(form, 'Chèn ảnh mới').click();
    await (await chooser).setFiles({ name: 'anh-tu-trinh-soan.webp', mimeType: 'image/webp', buffer: webp });
    const image = body.locator('figure img');
    await expect(image).toHaveAttribute('src', /\/thu-vien-anh\/anh\/\d+$/);
    const asset = await image.getAttribute('src');
    await button(form, 'Chèn ảnh từ thư viện').click();
    const picker = page.getByRole('dialog', { name: 'Thư viện ảnh' });
    const popup = page.waitForEvent('popup');
    await picker.getByRole('link', { name: 'Quản lý thư viện ảnh (mở tab mới)' }).click();
    const library = await popup;
    try {
        await expect(library).toHaveURL(url => url.pathname === libraryURL);
        const remove = button(library, 'Xóa ảnh anh-tu-trinh-soan.webp');
        await expect(remove).toBeEnabled();
        library.once('dialog', dialog => dialog.dismiss());
        await remove.click();
        await expect(remove).toBeEnabled();

        await button(picker, 'Đóng').click();
        await save(page, form);
        await library.reload();
        await expect(remove).toBeDisabled();
        await expect(library.locator('[data-library-grid]')).toContainText('Đang dùng trong 1 bài');
        await button(body.locator('figure'), 'Gỡ ảnh khỏi bài').click();
        await save(page, form);

        await library.reload();
        await expect(remove).toBeEnabled();
        library.once('dialog', dialog => dialog.accept());
        await remove.click();
        await expect(library.locator('[data-library-action-status]')).toHaveText('Đã xóa ảnh anh-tu-trinh-soan.webp khỏi thư viện.');
        await expect(remove).toHaveCount(0);
        expect((await library.request.get(asset)).status()).toBe(404);
        await expect(body).toContainText('Bản đang soạn');
    } finally {
        await library.close();
    }
});
