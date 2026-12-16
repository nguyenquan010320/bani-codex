import { expect } from '@playwright/test';
import { test } from './support/article.js';
import { openHomeBlock } from './support/homepage.js';

test('Trang chủ quản trị mở riêng từng khối và giữ đúng biểu mẫu khi chuyển mục', async ({ page }, info) => {
    const settings = '/quan-tri/trang-chu';
    const blocks = page.getByRole('list', { name: 'Các khối trên trang chủ' });
    const toggle = name => blocks.getByRole('button', { name, exact: true });
    const banner = toggle('Banner đầu trang');
    const intro = toggle('Về chúng tôi');
    const recruitment = toggle('Tuyển dụng');
    const bannerTitle = page.getByLabel('Tiêu đề trang chủ cho trình đọc màn hình');
    const selected = blocks.locator('[data-home-block-toggle][aria-expanded="true"]');

    for (const width of [375, 390, 768, 1024, 1280, 1440, 1920]) {
        await page.setViewportSize({ width, height: 900 });
        await page.goto(settings);
        await expect(banner).toBeEnabled();
        await expect(selected).toHaveCount(0);
        await expect(bannerTitle).toBeHidden();
        await expect(recruitment).toBeVisible();
        expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBe(width);
        if ([390, 1280].includes(width)) {
            await page.screenshot({ path: info.outputPath('cac-khoi-' + width + '.png'), animations: 'disabled' });
        }
        await banner.press('Enter');
        await expect(banner).toHaveAttribute('aria-expanded', 'true');
        await expect(bannerTitle).toBeVisible();
        expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBe(width);
        if ([390, 1280].includes(width)) {
            await page.screenshot({ path: info.outputPath('mo-banner-' + width + '.png'), animations: 'disabled' });
        }
    }

    await bannerTitle.fill('Nội dung soạn thử chưa lưu');
    await openHomeBlock(page, 'Về chúng tôi');
    await expect(bannerTitle).toBeHidden();
    await expect(selected).toHaveCount(1);
    await expect(intro).toHaveAttribute('aria-expanded', 'true');
    await intro.press('Space');
    await expect(selected).toHaveCount(0);
    await openHomeBlock(page, 'Banner đầu trang');
    await expect(bannerTitle).toHaveValue('Nội dung soạn thử chưa lưu');

    await page.goto(settings + '#noi-bat-tin-tuc');
    await expect(toggle('Tin tức nổi bật')).toHaveAttribute('aria-expanded', 'true');
    await expect(page.locator('#noi-bat-tin-tuc')).toBeVisible();
    await openHomeBlock(page, 'Tuyển dụng');
    await expect(blocks.getByRole('link', { name: 'Chỉnh sửa Tuyển dụng' })).toHaveAttribute('href', /\/quan-tri\/tuyen-dung$/);
});
