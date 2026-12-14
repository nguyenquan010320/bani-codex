import { expect } from '@playwright/test';
import { test, articleField } from './support/article.js';

test('Viết, xem trước, xuất bản, chỉnh sửa và ẩn bài tuyển dụng', async ({ page, browser, baseURL }, info) => {
    test.setTimeout(60_000);
    const title = 'Nhân viên hỗ trợ kỹ thuật kiểm thử';
    const slug = 'nhan-vien-ho-tro-kiem-thu';
    const url = '/tuyen-dung/' + slug;
    const button = name => page.getByRole('button', { name, exact: true });
    const image = 'public/illustrations/stitch-aac-closeup.jpg';
    await page.goto('/quan-tri');
    await page.getByRole('main').getByRole('link', { name: 'Tuyển dụng', exact: true }).click();
    await page.getByRole('link', { name: 'Viết bài tuyển dụng' }).click();
    await page.getByLabel('Tiêu đề', { exact: true }).fill(title);
    await page.getByLabel('Đường dẫn', { exact: true }).fill(slug);
    await page.getByLabel('Mô tả ngắn').fill('Nội dung thử cho vị trí hỗ trợ kỹ thuật.');
    await page.getByLabel('Tải ảnh đại diện', { exact: true }).setInputFiles(image);
    const editor = articleField(page);
    await editor.fill('Mô tả công việc');
    await button('Tiêu đề phụ').click();
    await editor.press('End');
    await editor.press('Enter');
    await page.keyboard.insertText('Trao đổi với khách hàng về quy cách vật liệu.');
    const chooser = page.waitForEvent('filechooser');
    await button('Chèn ảnh mới').click();
    await (await chooser).setFiles(image);
    await editor.getByLabel('Chú thích ảnh').fill('Ảnh dùng trong nội dung bài tuyển dụng');
    await button('Lưu nháp').click();
    await expect(page.getByRole('status')).toContainText('Đã lưu');
    const edit = page.url();
    await page.reload();
    await expect(editor.getByRole('heading', { name: 'Mô tả công việc' })).toBeVisible();
    await page.getByRole('link', { name: 'Xem trước', exact: true }).click();
    await expect(page.getByRole('heading', { name: title, exact: true })).toBeVisible();
    await expect(page.locator('.article-prose figcaption')).toHaveText('Ảnh dùng trong nội dung bài tuyển dụng');
    const guest = await browser.newPage({ baseURL, reducedMotion: 'reduce' });
    try {
        expect((await guest.request.get(url)).status()).toBe(404);
        await page.goto(edit);
        await button('Xuất bản').click();
        await expect(page.getByRole('status')).toContainText('Đã xuất bản');
        for (const width of [1280, 390]) {
            await guest.setViewportSize({ width, height: 844 });
            await guest.goto('/');
            const box = guest.getByRole('complementary', { name: 'Tuyển dụng' });
            const card = box.getByRole('link', { name: title, exact: true });
            await expect(card).toHaveAttribute('href', baseURL + url);
            await expect(guest.locator('.home-news__list')).not.toContainText(title);
            await card.locator('img').click();
            await expect(guest).toHaveURL(url);
            await expect(guest.getByRole('heading', { name: title, exact: true })).toBeVisible();
            await expect(guest.locator('.article-prose figcaption')).toHaveText('Ảnh dùng trong nội dung bài tuyển dụng');
            await expect.poll(() => guest.locator('.article-prose img').evaluate(img => img.naturalWidth)).toBeGreaterThan(0);
            expect(await guest.evaluate(() => document.documentElement.scrollWidth)).toBe(width);
            await guest.locator('.editorial-article').screenshot({ path: info.outputPath('tuyen-dung-' + width + '.png') });
        }
        await page.getByLabel('Tiêu đề', { exact: true }).fill(title + ' đã cập nhật');
        await button('Lưu thay đổi').click();
        await expect(page.getByRole('status')).toContainText('Đã lưu');
        await guest.reload();
        await expect(guest.getByRole('heading', { name: title + ' đã cập nhật', exact: true })).toBeVisible();
        await button('Ẩn nội dung').click();
        await expect(page.getByRole('status')).toContainText('Đã ẩn');
        expect((await guest.request.get(url)).status()).toBe(404);
        await guest.goto('/');
        await expect(guest.getByRole('link', { name: title + ' đã cập nhật', exact: true })).toHaveCount(0);
    } finally {
        await guest.close();
    }
});
