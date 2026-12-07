import { expect, test } from '@playwright/test';

const menus = [
    {
        name: 'Sản phẩm', key: 'san-pham', parent: '/san-pham', prefix: '/san-pham/nhom/',
        items: [
            ['Gạch AAC', 'gach-aac'], ['Tấm panel ALC', 'tam-panel-alc'],
            ['Vật tư phụ bê tông khí chưng áp', 'vat-tu-phu-be-tong-khi-chung-ap'],
            ['Nội thất', 'noi-that'], ['Tranh sơn mài', 'tranh-son-mai'], ['Phù điêu', 'phu-dieu'],
            ['Tượng', 'tuong'], ['Bất động sản', 'bat-dong-san'],
        ],
    },
    {
        name: 'Lĩnh vực', key: 'linh-vuc', parent: '/linh-vuc', prefix: '/linh-vuc/',
        items: [
            ['Bê tông khí chưng áp', 'be-tong-khi-chung-ap'],
            ['Nội thất & kiến trúc', 'noi-that-kien-truc'],
            ['Mỹ thuật', 'my-thuat'], ['Bất động sản', 'bat-dong-san'],
        ],
    },
];

for (const { mode, width, height, mobile } of [
    { mode: 'desktop', width: 1280, height: 900, mobile: false },
    { mode: 'mobile', width: 390, height: 844, mobile: true },
]) {
    test.describe(mode, () => {
        test.use({ viewport: { width, height }, hasTouch: mobile });

        test('hai menu con mở đúng 12 trang, đúng thứ tự và không tràn ngang', async ({ page, baseURL }, testInfo) => {
            const nav = page.getByRole('navigation', { name: mobile ? 'Điều hướng di động' : 'Điều hướng chính', exact: true });
            const drawer = page.getByRole('button', { name: 'Mở menu điều hướng', exact: true });
            const open = async (menu) => {
                await page.goto('/');
                if (mobile) await drawer.tap();
                const button = nav.getByRole('button', { name: 'Menu con ' + menu.name, exact: true });
                if (mobile) await button.tap(); else await button.click();
                await expect(button).toHaveAttribute('aria-expanded', 'true');
                return button;
            };
            for (const menu of menus) {
                const button = await open(menu);
                const submenu = nav.locator('#' + await button.getAttribute('aria-controls'));
                const links = submenu.getByRole('link');
                await expect(links).toHaveText(menu.items.map(item => item[0]));
                await expect(links.last()).toBeInViewport({ ratio: 1 });
                expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(width);
                await expect(page.locator('[data-page-loader]')).toBeHidden();
                await page.screenshot({ path: testInfo.outputPath(mode + '-' + menu.key + '.png') });
                for (const [name, slug] of menu.items) {
                    await open(menu);
                    const url = new URL(menu.prefix + slug, baseURL).href;
                    const link = submenu.getByRole('link', { name, exact: true });
                    await expect(link).toHaveAttribute('href', url);
                    const response = page.waitForResponse(res => res.url() === url && res.request().isNavigationRequest());
                    if (mobile) await link.tap(); else await link.click();
                    expect((await response).status()).toBe(200);
                    await expect(page.getByRole('heading', { level: 1, exact: true, name })).toBeVisible();
                    expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(width);
                }
                await open(menu);
                const parent = nav.getByRole('link', { name: menu.name, exact: true });
                await expect(parent).toHaveAttribute('href', new URL(menu.parent, baseURL).href);
                await parent.click();
                await expect(page).toHaveURL(new URL(menu.parent, baseURL).href);
            }

            await page.goto('/');
            if (mobile) await drawer.tap();
            const toggle = nav.getByRole('button', { name: 'Menu con Sản phẩm', exact: true });
            await toggle.focus();
            await page.keyboard.press('Enter');
            await expect(toggle).toHaveAttribute('aria-expanded', 'true');
            await page.keyboard.press('Tab');
            await expect(nav.getByRole('link', { name: 'Gạch AAC', exact: true })).toBeFocused();
            await page.keyboard.press('Escape');
            await expect(toggle).toBeFocused();
            await expect(toggle).toHaveAttribute('aria-expanded', 'false');
            if (mobile) {
                await expect(nav).toBeVisible();
                await page.keyboard.press('Escape');
                await expect(drawer).toBeFocused();
                await expect(nav).toBeHidden();
            }
        });

        test('Google Maps nhỏ tự tải khi cuộn tới chân trang', async ({ page }) => {
            await page.route('https://www.google.com/maps/embed?**', route => route.fulfill({ body: 'Google Maps fixture' }));
            for (const path of ['/', '/lien-he']) {
                await page.goto(path);
                const map = page.locator('#footer-map');
                const link = page.getByRole('contentinfo').getByRole('link', { name: 'Mở trong Google Maps', exact: true });
                await expect(link).toHaveAttribute('href', 'https://maps.app.goo.gl/HwCVCSU2NeFNGJm38');
                await expect(page.getByRole('contentinfo').getByRole('button', { name: 'Xem bản đồ' })).toHaveCount(0);
                if (path === '/') {
                    await expect(map).not.toBeInViewport();
                    await expect(map.locator('iframe')).toHaveCount(0);
                }
                await map.scrollIntoViewIfNeeded();
                await expect(map.locator('iframe')).toBeVisible();
                await expect(map.locator('iframe')).toHaveCSS('height', '144px');
            }
        });
    });
}
