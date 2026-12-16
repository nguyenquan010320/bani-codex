import { expect } from '@playwright/test';
import { readFileSync } from 'node:fs';
import { test, articleField } from './support/article.js';

const jpeg = 'public/illustrations/stitch-aac-closeup.jpg';
const webp = readFileSync('public/brand/banners/interior-840.webp');

async function draft(page, section, suffix) {
    await page.goto('/quan-tri/' + section + '/tao');
    const form = page.locator('form.editor-form');
    await form.locator('[name=name]').fill('Nội dung thử ảnh ' + suffix);
    await form.locator('[name=slug]').fill('thu-anh-' + suffix);
    await form.locator('[name=summary]').fill('Mô tả dành cho kiểm thử.');
    if (section === 'san-pham') await form.locator('[name=category_id]').selectOption({ index: 1 });
    return { form, editor: articleField(page), save: form.getByRole('button', { name: 'Lưu nháp', exact: true }) };
}

async function pasteImages(editor, count) {
    await editor.evaluate((el, { count, jpg }) => {
        const clipboard = new DataTransfer();
        clipboard.setData('text/html', Array.from({ length: count }, (_, i) =>
            '<p>Đoạn ' + (i + 1) + '</p><figure><img src="data:image/jpeg;base64,' + jpg
                + '"><figcaption>Chú thích ' + (i + 1) + '</figcaption></figure>'
        ).join('') + '<p>Đoạn cuối giữ nguyên.</p>');
        el.dispatchEvent(new ClipboardEvent('paste', { clipboardData: clipboard, bubbles: true, cancelable: true }));
    }, { count, jpg: readFileSync(jpeg).toString('base64') });
    await expect(editor.locator('figure img')).toHaveCount(Math.min(count, 20));
}

async function addImage(page, form, file) {
    const chooser = page.waitForEvent('filechooser');
    await form.getByRole('button', { name: 'Chèn ảnh mới', exact: true }).click();
    await (await chooser).setFiles(file);
}

for (const count of [8, 9, 20]) {
    test('Lưu ' + count + ' ảnh trong bài và giữ đúng thứ tự sau khi mở lại', async ({ page }) => {
        const { editor, save } = await draft(page, 'linh-vuc', 'so-' + count);
        await pasteImages(editor, count);
        await save.click();
        await expect(page.getByRole('status')).toContainText('Đã lưu');
        await page.reload();
        await expect(editor.locator('figure img')).toHaveCount(count);
        expect(await editor.getByLabel('Chú thích ảnh').evaluateAll(nodes => nodes.map(n => n.value)))
            .toEqual(Array.from({ length: count }, (_, i) => 'Chú thích ' + (i + 1)));
        await expect(editor.locator('p').last()).toHaveText('Đoạn cuối giữ nguyên.');
    });
}

test('Vượt 20 ảnh vẫn giữ đoạn văn và 20 ảnh đã dán', async ({ page }) => {
    const { editor, save } = await draft(page, 'linh-vuc', 'so-21');
    await pasteImages(editor, 21);
    const last = editor.locator('figure').last();
    await expect(last).toContainText('Tối đa 20 ảnh mới mỗi lần lưu.');
    await save.click();
    await expect(editor.locator('figure img')).toHaveCount(20);
    await expect(editor.locator('p').last()).toHaveText('Đoạn cuối giữ nguyên.');
    await last.getByRole('button', { name: 'Gỡ ảnh khỏi bài' }).click();
    await save.click();
    await expect(page.getByRole('status')).toContainText('Đã lưu');
    await expect(editor.locator('figure img')).toHaveCount(20);
});

test('Nhận WebP khi tên có đuôi JPG hoặc PNG, báo lỗi ảnh trên 5 MB', async ({ page }) => {
    const { editor, form, save } = await draft(page, 'san-pham', 'webp');
    await editor.fill('Nội dung đang soạn.');
    for (const [extension, mimeType] of [['jpg', 'image/jpeg'], ['png', 'image/png']]) {
        await addImage(page, form, { name: 'anh-'+extension+'.'+extension, mimeType, buffer: webp });
        await expect(editor.locator('figure img').last()).toHaveAttribute('alt', 'anh-'+extension+'.webp');
    }
    const large = Buffer.concat([webp, Buffer.alloc(5 * 1024 * 1024)]);
    await addImage(page, form, { name: 'anh-lon.webp', mimeType: 'image/webp', buffer: large });
    await expect(form.getByRole('alert')).toContainText('anh-lon.webp — Ảnh vượt quá 5 MB');
    await expect(editor).toContainText('Nội dung đang soạn.');
    await expect(editor.locator('figure img')).toHaveCount(2);
    const cover = form.locator('input[name=cover]');
    await cover.setInputFiles({ name: 'anh-bia-lon.jpg', mimeType: 'image/jpeg', buffer: large });
    await save.click();
    await expect(form.getByRole('alert')).toContainText('Ảnh đại diện có dung lượng tối đa 5 MB');
    await expect(editor).toContainText('Nội dung đang soạn.');
    await expect(editor.locator('figure img')).toHaveCount(2);
    await cover.setInputFiles([]);
    await save.click();
    await expect(page.getByRole('status')).toContainText('Đã lưu');
    for (const image of await editor.locator('figure img').all()) {
        const asset = await page.request.get(await image.getAttribute('src'));
        expect(asset.headers()['content-type']).toBe('image/webp');
        expect(await asset.body()).toEqual(webp);
    }
});

test('20 ảnh và ảnh bìa vượt giới hạn PHP nhưng vẫn giữ nội dung và các tệp đang chọn', async ({ page }) => {
    const { editor, form, save } = await draft(page, 'san-pham', 'anh-bia');
    const cover = form.locator('input[name=cover]');
    await cover.setInputFiles(jpeg);
    await pasteImages(editor, 20);
    await save.click();
    await expect(page.getByRole('alert').filter({ hasText: '20 tệp' })).toContainText('ảnh đại diện');
    await expect(editor).toContainText('Đoạn cuối giữ nguyên.');
    await expect(editor.locator('figure img')).toHaveCount(20);
    expect(await cover.evaluate(n => n.files.length)).toBe(1);
    await editor.locator('figure').last().getByRole('button', { name: 'Gỡ ảnh khỏi bài' }).click();
    await save.click();
    await expect(page.getByRole('status')).toContainText('Đã lưu');
    await expect(editor.locator('figure img')).toHaveCount(19);
    await expect(form.getByText('stitch-aac-closeup.jpg', { exact: true }).first()).toBeVisible();
});
