import { expect } from '@playwright/test';
import { test, articleField } from './support/article.js';

for (const section of ['linh-vuc', 'san-pham']) {
    test('Căn lề, lưu bảng và xóa bài ' + section, async ({ page, browser, baseURL }, info) => {
        test.setTimeout(60_000);
        const admin = '/quan-tri/' + section;
        const url = '/' + section + '/bai-thu-bang';
        const button = name => page.getByRole('button', { name, exact: true });
        await page.goto(admin + '/tao');
        const form = page.locator('form.editor-form');
        await form.locator('[name=name]').fill('Bài thử căn lề và bảng');
        await form.locator('[name=slug]').fill('bai-thu-bang');
        await form.locator('[name=summary]').fill('Mô tả bài thử căn lề và bảng.');
        if (section === 'san-pham') await form.locator('[name=category_id]').selectOption({ index: 1 });

        const editor = articleField(page);
        const paragraph = editor.getByText('Đoạn văn cần căn lề', { exact: true });
        await editor.fill('Đoạn văn cần căn lề');
        for (const [label, value] of [
            ['Căn phải', 'right'], ['Căn đều', 'justify'], ['Căn trái', 'left'], ['Căn giữa', 'center'],
        ]) {
            await button(label).click();
            await expect(paragraph).toHaveCSS('text-align', value);
            await expect(button(label)).toHaveAttribute('aria-pressed', 'true');
        }
        await editor.press('End');
        await editor.press('Enter');
        await button('Chèn bảng').click();
        const table = editor.getByRole('table');
        await expect(table.getByRole('row')).toHaveCount(3);
        await table.locator('th p').first().click();
        await page.keyboard.insertText('Cột thông tin');
        await table.locator('td p').first().click();
        await page.keyboard.insertText('Nội dung ô');
        await button('Thêm hàng').click();
        await expect(table.getByRole('row')).toHaveCount(4);
        await button('Thêm cột').click();
        await expect(table.getByRole('row').first().locator('th, td')).toHaveCount(4);

        await button('Lưu nháp').click();
        await expect(page.getByRole('status')).toContainText('Đã lưu');
        const edit = page.url();
        await page.reload();
        await expect(paragraph).toHaveCSS('text-align', 'center');
        await expect(table).toContainText('Nội dung ô');
        await expect(table.getByRole('row')).toHaveCount(4);
        await expect(table.getByRole('columnheader').first()).toHaveText('Cột thông tin');
        await page.getByRole('link', { name: 'Xem trước', exact: true }).click();
        await expect(page.locator('.article-prose table')).toContainText('Nội dung ô');
        await expect(page.getByText('Đoạn văn cần căn lề', { exact: true })).toHaveCSS('text-align', 'center');
        await page.goto(edit);
        await button('Xuất bản').click();
        await expect(page.getByRole('status')).toContainText('Đã xuất bản');

        const guest = await browser.newPage({ baseURL, reducedMotion: 'reduce' });
        try {
            for (const width of [1280, 390]) {
                await page.setViewportSize({ width, height: 844 });
                await guest.setViewportSize({ width, height: 844 });
                expect((await guest.goto(url)).status()).toBe(200);
                const body = guest.locator('.article-prose');
                await expect(body.getByText('Đoạn văn cần căn lề', { exact: true })).toHaveCSS('text-align', 'center');
                await expect(body.getByRole('row')).toHaveCount(4);
                await expect(body.getByRole('cell', { name: 'Nội dung ô' })).toBeVisible();
                expect(await guest.evaluate(() => document.documentElement.scrollWidth)).toBe(width);
                expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBe(width);
                await body.screenshot({ path: info.outputPath('bai-co-bang-' + width + '.png') });
            }

            await button(section === 'linh-vuc' ? 'Xóa bài lĩnh vực' : 'Xóa sản phẩm').click();
            const dialog = page.getByRole('dialog', { name: 'Xác nhận thao tác' });
            await expect(dialog).toContainText('Bài thử căn lề và bảng');
            await dialog.getByRole('button', { name: 'Hủy', exact: true }).click();
            await expect(page).toHaveURL(edit);
            expect((await guest.request.get(url)).status()).toBe(200);

            await button(section === 'linh-vuc' ? 'Xóa bài lĩnh vực' : 'Xóa sản phẩm').click();
            await dialog.getByRole('button', { name: 'Xóa vĩnh viễn', exact: true }).click();
            await expect(page).toHaveURL(admin);
            await expect(page.getByRole('status')).toContainText('Đã xóa');
            expect((await guest.request.get(url)).status()).toBe(404);
            expect((await page.request.get(edit)).status()).toBe(404);
        } finally {
            await guest.close();
        }
    });
}
