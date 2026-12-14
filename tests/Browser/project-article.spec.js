import { expect, test } from '@playwright/test';

test('Editor viết bài dự án, chèn ảnh, xem trước, công bố và ẩn', async ({ page, browser, baseURL }, testInfo) => {
    const title = 'Bố trí vật liệu cho vách ngăn · Nội dung minh họa';
    const slug = 'minh-hoa-vach-ngan-kiem-thu';
    const publicURL = '/du-an/' + slug;
    const guest = await browser.newContext({ baseURL, reducedMotion: 'reduce' });
    const publicPage = await guest.newPage();
    try {
        await page.goto('/quan-tri/dang-nhap');
        await page.locator('input[name=email]').fill('editor@bani.test');
        await page.locator('input[name=password]').fill(process.env.BANI_BROWSER_TOKEN);
        await page.getByRole('button', { name: 'Đăng nhập', exact: true }).click();
        await page.goto('/quan-tri/du-an');
        await page.getByRole('link', { name: 'Viết bài dự án' }).click();
        await page.getByLabel('Tiêu đề', { exact: true }).fill(title);
        await page.getByLabel('Đường dẫn', { exact: true }).fill(slug);
        await page.getByLabel('Mô tả ngắn', { exact: true }).fill('Ví dụ trình bày hồ sơ dự án trên website.');
        await page.getByLabel('Bê tông khí chưng áp ·', { exact: false }).check();
        await page.getByLabel('Tải ảnh bìa', { exact: true }).setInputFiles('public/illustrations/stitch-aac-closeup.jpg');
        const content = page.getByRole('textbox', { name: 'Nội dung chi tiết' });
        await content.fill('Bố trí vách ngăn');
        await page.getByRole('button', { name: 'Tiêu đề phụ', exact: true }).click();
        await expect(content.locator('h2')).toHaveText('Bố trí vách ngăn');
        await content.press('End');
        await content.press('Enter');
        const [picker] = await Promise.all([
            page.waitForEvent('filechooser'),
            page.getByRole('button', { name: 'Chèn ảnh mới' }).click(),
        ]);
        await picker.setFiles('public/illustrations/stitch-aac-installation.jpg');
        await expect(content.locator('figure img')).toBeVisible();
        await content.press('Control+End');
        await page.getByRole('button', { name: 'Danh sách gạch đầu dòng', exact: true }).click();
        await page.keyboard.insertText('Xác định vị trí vách ngăn');
        await content.press('Enter');
        await page.keyboard.insertText('Ghi nhận các điểm tiếp giáp');
        await expect(content.locator('li')).toHaveText(['Xác định vị trí vách ngăn', 'Ghi nhận các điểm tiếp giáp']);
        await page.getByRole('button', { name: 'Lưu nháp' }).click();
        await expect(page.getByRole('status')).toHaveText('Đã lưu nội dung.');
        const edit = page.url();
        await page.getByRole('link', { name: 'Xem trước' }).click();
        await expect(page.getByRole('heading', { name: title })).toBeVisible();
        const privateImage = page.locator('.prose figure img');
        await expect(privateImage).toHaveAttribute('src', /\/quan-tri\/du-an\/\d+\/anh\/\d+$/);
        await expect.poll(() => privateImage.evaluate(img => img.complete && img.naturalWidth > 0)).toBe(true);
        expect((await publicPage.goto(publicURL)).status()).toBe(404);
        expect((await publicPage.request.get(await privateImage.getAttribute('src'), { maxRedirects: 0 })).status()).toBe(302);
        await page.goto(edit);
        await page.getByRole('button', { name: 'Xuất bản' }).click();
        await expect(page.getByRole('status')).toHaveText('Đã xuất bản.');

        for (const width of [1280, 390]) {
            await publicPage.setViewportSize({ width, height: 844 });
            for (const path of ['/du-an?linh_vuc=be-tong-khi-chung-ap', '/']) {
                await publicPage.goto(path);
                const card = publicPage.locator('article').filter({ has: publicPage.getByRole('link', { name: title, exact: true }) });
                await expect(card.getByRole('link', { name: title, exact: true })).toHaveAttribute('href', baseURL + publicURL);
                await card.locator(path === '/' ? '.home-project-card__link img' : '.card-image-link img').click();
                await expect(publicPage).toHaveURL(baseURL + publicURL);
            }
            const body = publicPage.locator('article .prose');
            await expect(body.locator('h2, figure, ul')).toHaveCount(3);
            expect(await body.locator('h2, figure, ul').evaluateAll(elements => elements.map(el => el.tagName)))
                .toEqual(['H2', 'FIGURE', 'UL']);
            await expect(body.locator('figure img')).toHaveAttribute('src', /\/du-an\/minh-hoa-vach-ngan-kiem-thu\/anh\/\d+$/);
            await body.locator('figure img').scrollIntoViewIfNeeded();
            await expect.poll(() => body.locator('figure img').evaluate(img => img.complete && img.naturalWidth > 0)).toBe(true);
            await expect(body.locator('li')).toHaveText(['Xác định vị trí vách ngăn', 'Ghi nhận các điểm tiếp giáp']);
            expect(await publicPage.evaluate(() => document.documentElement.scrollWidth)).toBe(width);
            await publicPage.screenshot({ path: testInfo.outputPath('bai-du-an-' + width + '.png'), fullPage: true });
        }

        const media = await publicPage.locator('.prose figure img').getAttribute('src');
        await page.getByLabel('Tiêu đề', { exact: true }).fill(title + ' · Cập nhật');
        await page.getByRole('button', { name: 'Lưu thay đổi' }).click();
        await expect(page.getByRole('status')).toHaveText('Đã lưu nội dung.');
        await publicPage.reload();
        await expect(publicPage.getByRole('heading', { name: title + ' · Cập nhật', exact: true })).toBeVisible();
        await expect(publicPage.locator('.prose figure img')).toHaveAttribute('src', media);
        await page.getByRole('button', { name: 'Ẩn nội dung' }).click();
        await expect(page.getByRole('status')).toHaveText('Đã ẩn nội dung.');
        expect((await publicPage.goto(publicURL)).status()).toBe(404);
        expect((await publicPage.request.get(media)).status()).toBe(404);
        for (const path of ['/', '/du-an']) {
            await publicPage.goto(path);
            await expect(publicPage.getByRole('link', { name: title + ' · Cập nhật', exact: true })).toHaveCount(0);
        }
    } finally {
        await guest.close();
    }
});
