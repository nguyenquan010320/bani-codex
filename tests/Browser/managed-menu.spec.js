import { expect, test } from '@playwright/test';

const path = '/quan-tri/menu';
const contactLabel = 'Liên hệ và tư vấn';

test('Admin quản lý hai cấp, khách thấy thay đổi trên desktop và mobile', async ({ page, browser, baseURL }, testInfo) => {
    test.setTimeout(90_000);
    await page.route('**/*', route => new URL(route.request().url()).origin === new URL(baseURL).origin ? route.continue() : route.abort());
    await page.goto('/admin');
    await page.locator('[name=email]').fill('admin@bani.test');
    await page.locator('[name=password]').fill(process.env.BANI_BROWSER_TOKEN);
    await page.getByRole('button', { name: 'Đăng nhập' }).click();
    await page.getByRole('navigation', { name: 'Điều hướng quản trị' }).getByText('Nội dung website', { exact: true }).click();
    await page.getByRole('navigation', { name: 'Điều hướng quản trị' }).getByRole('link', { name: 'Quản lý menu' }).click();
    await expect(page).toHaveURL(baseURL + path);

    const contactRow = page.locator('#muc-contact');
    const newsRow = page.locator('#muc-posts');
    const childList = page.locator('#muc-catalogue + ol');
    async function capture(view, name) {
        const file = testInfo.outputPath(name + '.png');
        await view.screenshot({ path: file, animations: 'disabled' });
        await testInfo.attach(name, { path: file, contentType: 'image/png' });
    }

    async function rename(value) {
        await contactRow.locator('a[href$="/sua"]').click();
        await page.locator('[name=label]').fill(value);
        await expect(page.locator('[name=target]')).toHaveValue('page:contact');
        await page.getByRole('button', { name: 'Lưu mục menu' }).click();
        await expect(page.getByRole('status')).toContainText('Đã lưu mục menu');
    }
    await rename(contactLabel);
    await page.setViewportSize({ width: 390, height: 844 });
    await childList.getByRole('button', { name: 'Lên một vị trí cho Tấm panel ALC' }).press('Enter');
    await expect(page.getByRole('status')).toContainText('Đã cập nhật thứ tự');
    await newsRow.getByRole('button', { name: 'Ẩn Tin tức' }).click();
    await expect(page.getByRole('status')).toContainText('Đã cập nhật hiển thị');
    await page.reload();
    await expect(contactRow.locator('a[href$="/sua"]')).toHaveText(contactLabel);
    await expect(childList.locator('article > div:first-child > a').first()).toHaveText('Tấm panel ALC');
    await expect(newsRow).toContainText('Đang ẩn');
    expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBe(390);
    const visitors = [];

    try {
        for (const width of [1280, 390]) {
            const mobile = width === 390;
            const guest = await browser.newPage({ baseURL, viewport: { width, height: mobile ? 844 : 900 }, isMobile: mobile, hasTouch: mobile, reducedMotion: 'reduce' });
            visitors.push({ guest, mobile });
            await guest.route('**/*', route => new URL(route.request().url()).origin === new URL(baseURL).origin ? route.continue() : route.abort());
            await guest.goto('/');
            const menu = guest.getByRole('navigation', { name: mobile ? 'Điều hướng di động' : 'Điều hướng chính', exact: true });
            const drawer = guest.getByRole('button', { name: 'Mở menu điều hướng', exact: true });
            if (mobile) await drawer.tap();
            await expect(menu.getByRole('link', { name: 'Tin tức', exact: true })).toHaveCount(0);
            await expect(menu.getByRole('link', { name: contactLabel, exact: true })).toHaveAttribute('href', baseURL + '/lien-he');
            const toggle = menu.getByRole('button', { name: mobile ? 'Sản phẩm' : 'Menu con Sản phẩm', exact: true });
            if (mobile) await toggle.tap(); else await menu.getByRole('link', { name: 'Sản phẩm', exact: true }).hover();
            await expect(toggle).toHaveAttribute('aria-expanded', 'true');
            const panel = menu.locator('#' + await toggle.getAttribute('aria-controls'));
            await expect(panel.getByRole('link').nth(mobile ? 1 : 0)).toHaveText('Tấm panel ALC');
            await expect(panel.getByRole('link', { name: 'Gạch AAC', exact: true })).toHaveAttribute('href', baseURL + '/san-pham/nhom/gach-aac');
            if (!mobile) {
                await panel.getByRole('link', { name: 'Tấm panel ALC', exact: true }).hover();
                await expect(guest.locator('.site-header__actions').getByRole('link', { name: 'Nhận báo giá' })).toHaveAttribute('href', baseURL + '/lien-he');
            }
            expect(await guest.evaluate(() => document.documentElement.scrollWidth)).toBe(width);
            await capture(guest, 'menu-cong-khai-' + width);
            if (mobile) {
                await guest.getByRole('button', { name: 'Mở menu điều hướng', exact: true }).tap();
                await drawer.tap();
                await toggle.tap();
                const contactBar = guest.locator('.site-contact-bar--mobile');
                await contactBar.tap({ position: { x: 8, y: 12 } });
                await expect(drawer).toHaveAttribute('aria-expanded', 'false');
                await drawer.tap();
            }
            await menu.getByRole('link', { name: contactLabel, exact: true }).click();
            await expect(guest).toHaveURL(baseURL + '/lien-he');
        }

        await page.setViewportSize({ width: 1280, height: 900 });
        await page.goto(path);
        await capture(page, 'quan-ly-menu-1280');
        await page.setViewportSize({ width: 390, height: 844 });
        await capture(page, 'quan-ly-menu-390');
        await newsRow.getByRole('button', { name: 'Hiện Tin tức' }).click();
        await expect(newsRow).toContainText('Đang hiển thị');
        for (const { guest, mobile } of visitors) {
            await guest.goto('/');
            if (mobile) await guest.getByRole('button', { name: 'Mở menu điều hướng', exact: true }).tap();
            const menu = guest.getByRole('navigation', { name: mobile ? 'Điều hướng di động' : 'Điều hướng chính', exact: true });
            await expect(menu.getByRole('link', { name: 'Tin tức', exact: true })).toHaveAttribute('href', baseURL + '/tin-tuc');
        }
    } finally {
        await Promise.all(visitors.map(({ guest }) => guest.close()));
        await page.goto(path);
        if (await newsRow.getByRole('button', { name: 'Hiện Tin tức' }).count()) {
            await newsRow.getByRole('button', { name: 'Hiện Tin tức' }).click();
        }
        await childList.getByRole('button', { name: 'Xuống một vị trí cho Tấm panel ALC' }).click();
        await rename('');
    }
});
