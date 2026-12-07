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
            test.slow();
            const nav = page.getByRole('navigation', { name: mobile ? 'Điều hướng di động' : 'Điều hướng chính', exact: true });
            const drawer = page.getByRole('button', { name: 'Mở menu điều hướng', exact: true });
            const open = async (menu) => {
                if (!mobile) await page.mouse.move(8, 110);
                await page.goto('/');
                if (mobile) await drawer.tap();
                const button = nav.getByRole('button', { name: 'Menu con ' + menu.name, exact: true });
                if (mobile) await button.tap(); else await button.hover();
                await expect(button).toHaveAttribute('aria-expanded', 'true');
                return button;
            };
            for (const menu of menus) {
                const button = await open(menu);
                const submenu = nav.locator('#' + await button.getAttribute('aria-controls'));
                const links = submenu.getByRole('link');
                await expect(links).toHaveText(menu.items.map(item => item[0]));
                await expect(links.last()).toBeInViewport({ ratio: 1 });

                const parentLink = nav.getByRole('link', { name: menu.name, exact: true });
                const panel = await submenu.boundingBox();
                const parentBox = await parentLink.boundingBox();
                const buttonBox = await button.boundingBox();
                const arrow = await button.locator('span').boundingBox();
                const available = await page.evaluate(() => document.documentElement.clientWidth);
                expect(panel.x).toBeGreaterThanOrEqual(0);
                expect(panel.x + panel.width).toBeLessThanOrEqual(available);
                expect(buttonBox.width).toBe(mobile ? 44 : 32);
                expect(buttonBox.height).toBe(44);
                expect(arrow.width).toBeGreaterThanOrEqual(9);
                expect(arrow.width).toBeLessThanOrEqual(10);
                if (mobile) {
                    expect(panel.y).toBeGreaterThanOrEqual(buttonBox.y + buttonBox.height);
                } else {
                    expect(panel.x).toBeCloseTo(parentBox.x, 1);
                    expect(panel.y).toBeCloseTo(buttonBox.y + buttonBox.height, 1);
                }

                const longest = menu.items.reduce((a, b) => a[0].length >= b[0].length ? a : b)[0];
                const text = await submenu.getByRole('link', { name: longest, exact: true }).evaluate(link => {
                    const range = document.createRange();
                    range.selectNodeContents(link);
                    return { right: range.getBoundingClientRect().right, lines: range.getClientRects().length };
                });
                expect(text.right).toBeLessThanOrEqual(panel.x + panel.width);
                if (!mobile) expect(text.lines).toBe(1);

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

        test('chữ và mũi tên hoạt động riêng, focus không tự mở', async ({ page }) => {
            const nav = page.getByRole('navigation', { name: mobile ? 'Điều hướng di động' : 'Điều hướng chính', exact: true });
            const drawer = page.getByRole('button', { name: 'Mở menu điều hướng', exact: true });

            for (const menu of menus) {
                await page.goto('/');
                if (mobile) await drawer.tap();
                await expect(page.locator('[data-page-loader]')).toBeHidden();

                const current = nav.getByRole('link', { name: 'Trang chủ', exact: true });
                const parent = nav.getByRole('link', { name: menu.name, exact: true });
                const toggle = nav.getByRole('button', { name: 'Menu con ' + menu.name, exact: true });
                const submenu = nav.locator('#' + await toggle.getAttribute('aria-controls'));

                await expect(current).toHaveAttribute('aria-current', 'page');
                await expect(current).toHaveCSS('box-shadow', /inset/);
                await expect(toggle).toHaveAttribute('aria-expanded', 'false');
                await expect(submenu).toBeHidden();

                await parent.focus();
                await page.keyboard.press('Tab');
                await expect(toggle).toBeFocused();
                await expect(toggle).toHaveCSS('outline-style', 'solid');
                await expect(toggle).toHaveCSS('outline-width', '2px');
                await expect(submenu).toBeHidden();
                await page.keyboard.press('Enter');
                await expect(toggle).toHaveAttribute('aria-expanded', 'true');

                await page.keyboard.press('Space');
                await expect(submenu).toBeHidden();
                await page.keyboard.press('Space');
                await expect(submenu).toBeVisible();
                await page.keyboard.press('Enter');
                await expect(submenu).toBeHidden();

                if (mobile) {
                    await toggle.tap();
                    await expect(submenu).toBeVisible();
                    await toggle.tap();
                    await expect(submenu).toBeHidden();
                    await parent.tap();
                } else {
                    await parent.click();
                }
                await expect(page).toHaveURL(new RegExp(menu.parent + '$'));
                if (mobile) await drawer.tap();
                await expect(parent).toHaveAttribute('aria-current', 'page');
            }
        });

        if (!mobile) {
            test('rê vào chữ hoặc mũi tên, di xuống chọn mục vàng và rời vùng để đóng', async ({ page, baseURL }, testInfo) => {
                const nav = page.getByRole('navigation', { name: 'Điều hướng chính', exact: true });
                const gold = 'rgb(253, 190, 88)';

                for (const menu of menus) {
                    await page.mouse.move(8, 110);
                    await page.goto('/');
                    await expect(page.locator('[data-page-loader]')).toBeHidden();

                    const parent = nav.getByRole('link', { name: menu.name, exact: true });
                    const toggle = nav.getByRole('button', { name: 'Menu con ' + menu.name, exact: true });
                    const submenu = nav.locator('#' + await toggle.getAttribute('aria-controls'));
                    const [name, slug] = menu.items[0];
                    const child = submenu.getByRole('link', { name, exact: true });

                    await expect(submenu).toBeHidden();
                    await parent.hover();
                    await expect(parent).toHaveCSS('color', gold);
                    await expect(parent).toHaveCSS('text-decoration-line', 'none');
                    await expect(toggle).toHaveAttribute('aria-expanded', 'true');
                    await expect(toggle).toHaveCSS('background-color', 'rgba(0, 0, 0, 0)');

                    const row = await child.boundingBox();
                    await page.mouse.move(row.x + 16, row.y + row.height / 2, { steps: 10 });
                    await expect(toggle).toHaveAttribute('aria-expanded', 'true');
                    await expect(child).toHaveCSS('color', gold);
                    await expect(child).toHaveCSS('text-decoration-line', 'none');
                    await page.screenshot({ path: testInfo.outputPath('desktop-' + menu.key + '-hover.png') });

                    await page.mouse.move(8, 110);
                    await expect(submenu).toBeHidden();
                    await expect(toggle).toHaveAttribute('aria-expanded', 'false');
                    await toggle.hover();
                    await expect(submenu).toBeVisible();
                    await expect(parent).toHaveCSS('color', gold);
                    await expect(toggle).toHaveCSS('color', gold);
                    await expect(toggle).toHaveCSS('background-color', 'rgba(0, 0, 0, 0)');
                    await expect(toggle).toHaveCSS('box-shadow', 'none');

                    await page.keyboard.press('Escape');
                    await expect(submenu).toBeHidden();
                    await page.mouse.move(8, 110);
                    await toggle.hover();
                    await child.click();
                    await expect(page).toHaveURL(new URL(menu.prefix + slug, baseURL).href);
                }

                const contactLink = nav.getByRole('link', { name: 'Liên hệ', exact: true });
                await contactLink.hover();
                await expect(contactLink).toHaveCSS('color', gold);
                await expect(contactLink).toHaveCSS('text-decoration-line', 'none');
            });
        }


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
