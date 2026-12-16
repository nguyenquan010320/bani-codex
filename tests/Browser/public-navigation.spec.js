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

function menuToggle(nav, menu, mobile) {
    const name = mobile ? menu.name : 'Menu con ' + menu.name;
    return nav.getByRole('button', { name, exact: true });
}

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
                const button = menuToggle(nav, menu, mobile);
                if (mobile) await button.tap(); else await button.hover();
                await expect(button).toHaveAttribute('aria-expanded', 'true');
                return button;
            };
            for (const menu of menus) {
                const button = await open(menu);
                const submenu = nav.locator('#' + await button.getAttribute('aria-controls'));
                const links = submenu.getByRole('link');
                const hasCatalogueLink = mobile && menu.key === 'san-pham';
                const itemNames = menu.items.map(item => item[0]);
                if (hasCatalogueLink) itemNames.unshift('Tất cả sản phẩm');
                await expect(links).toHaveText(itemNames);
                await expect(links.last()).toBeInViewport({ ratio: 1 });

                const panel = await submenu.boundingBox();
                const buttonBox = await button.boundingBox();
                const arrow = await button.locator('span').boundingBox();
                const available = await page.evaluate(() => document.documentElement.clientWidth);
                expect(panel.x).toBeGreaterThanOrEqual(0);
                expect(panel.x + panel.width).toBeLessThanOrEqual(available);
                if (mobile) expect(buttonBox.width).toBeGreaterThan(44);
                else expect(buttonBox.width).toBe(32);
                expect(buttonBox.height).toBeGreaterThanOrEqual(44);
                expect(arrow.width).toBeGreaterThanOrEqual(9);
                expect(arrow.width).toBeLessThanOrEqual(10);
                if (mobile) {
                    expect(panel.x).toBeCloseTo(buttonBox.x, 1);
                    expect(panel.width).toBeCloseTo(buttonBox.width, 1);
                    expect(panel.y - buttonBox.y - buttonBox.height).toBeCloseTo(4, 1);
                    const rows = await links.evaluateAll(items => items.map(item => {
                        const { top, bottom, height } = item.getBoundingClientRect();
                        return { top, bottom, height };
                    }));
                    for (const [index, row] of rows.entries()) {
                        expect(row.height).toBeGreaterThanOrEqual(44);
                        if (index) expect(row.top - rows[index - 1].bottom).toBeCloseTo(0, 1);
                    }
                } else {
                    const parentLink = nav.getByRole('link', { name: menu.name, exact: true });
                    expect(panel.x).toBeCloseTo((await parentLink.boundingBox()).x, 1);
                    expect(panel.y).toBeCloseTo(buttonBox.y + buttonBox.height, 1);
                }

                const longest = menu.items.reduce((a, b) => a[0].length >= b[0].length ? a : b)[0];
                const longestLink = submenu.getByRole('link', { name: longest, exact: true });
                const text = await longestLink.evaluate(link => {
                    const range = document.createRange();
                    range.selectNodeContents(link);
                    const { left, right } = range.getBoundingClientRect();
                    return { left, right, lines: range.getClientRects().length };
                });
                expect(text.right).toBeLessThanOrEqual(panel.x + panel.width);
                if (mobile) {
                    const parentInset = await button.evaluate(element => parseFloat(getComputedStyle(element).paddingInlineStart));
                    expect(Math.round(text.left - buttonBox.x - parentInset)).toBe(12);
                } else {
                    expect(text.lines).toBe(1);
                }

                expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(width);
                await expect(page.locator('[data-page-loader]')).toBeHidden();
                await page.screenshot({ path: testInfo.outputPath(mode + '-' + menu.key + '.png') });
                if (mobile) {
                    const wrapped = await longestLink.evaluate(link => {
                        link.textContent = (link.textContent.trim() + ' ').repeat(4).trim();
                        const range = document.createRange();
                        range.selectNodeContents(link);
                        return { lines: range.getClientRects().length, right: range.getBoundingClientRect().right };
                    });
                    expect(wrapped.lines).toBeGreaterThan(1);
                    expect(wrapped.right).toBeLessThanOrEqual(panel.x + panel.width);
                }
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
                if (mobile && !hasCatalogueLink) {
                    await drawer.tap();
                    await expect(menuToggle(nav, menu, mobile)).toHaveAttribute('aria-current', 'page');
                    continue;
                }

                await open(menu);
                const parent = nav.getByRole('link', { name: hasCatalogueLink ? 'Tất cả sản phẩm' : menu.name, exact: true });
                const destination = new URL(menu.parent, baseURL).href;
                await expect(parent).toHaveAttribute('href', destination);
                if (mobile) await parent.tap(); else await parent.click();
                await expect(page).toHaveURL(destination);
                if (mobile) await drawer.tap();
                await expect(mobile ? menuToggle(nav, menu, mobile) : parent).toHaveAttribute('aria-current', 'page');
            }

            await page.goto('/');
            if (mobile) await drawer.tap();
            const toggle = menuToggle(nav, menus[0], mobile);
            await toggle.focus();
            await page.keyboard.press('Enter');
            await expect(toggle).toHaveAttribute('aria-expanded', 'true');
            await page.keyboard.press('Tab');
            await expect(nav.getByRole('link', { name: mobile ? 'Tất cả sản phẩm' : 'Gạch AAC', exact: true })).toBeFocused();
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

        test('focus không tự mở, Enter và Space đổi trạng thái', async ({ page }) => {
            const nav = page.getByRole('navigation', { name: mobile ? 'Điều hướng di động' : 'Điều hướng chính', exact: true });
            const drawer = page.getByRole('button', { name: 'Mở menu điều hướng', exact: true });

            for (const menu of menus) {
                await page.goto('/');
                if (mobile) await drawer.tap();
                await expect(page.locator('[data-page-loader]')).toBeHidden();

                const current = nav.getByRole('link', { name: 'Trang chủ', exact: true });
                const previousItem = mobile
                    ? (menu.key === 'san-pham' ? nav.getByRole('link', { name: 'Giới thiệu', exact: true }) : menuToggle(nav, menus[0], true))
                    : nav.getByRole('link', { name: menu.name, exact: true });
                const toggle = menuToggle(nav, menu, mobile);
                const submenu = nav.locator('#' + await toggle.getAttribute('aria-controls'));

                await expect(current).toHaveAttribute('aria-current', 'page');
                await expect(current).toHaveCSS('box-shadow', /inset/);
                await expect(toggle).toHaveAttribute('aria-expanded', 'false');
                await expect(submenu).toBeHidden();

                await previousItem.focus();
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

            }
        });

        if (mobile) {
            test('chạm chữ hoặc mũi tên để mở hai menu, Liên hệ mở thẳng trang', async ({ page, baseURL }, testInfo) => {
                const nav = page.getByRole('navigation', { name: 'Điều hướng di động', exact: true });
                const drawer = page.getByRole('button', { name: 'Mở menu điều hướng' });
                await page.goto('/');
                await drawer.tap();

                for (const menu of menus) {
                    const toggle = menuToggle(nav, menu, true);
                    const arrow = toggle.locator('span');
                    const list = nav.locator('#' + await toggle.getAttribute('aria-controls'));
                    await toggle.tap({ position: { x: 25, y: 22 } });
                    await expect(list).toBeVisible();
                    await arrow.tap();
                    await expect(list).toBeHidden();
                    await arrow.tap();
                    const names = menu.items.map(([name]) => name);
                    if (menu.key === 'san-pham') names.unshift('Tất cả sản phẩm');
                    await expect(list.getByRole('link')).toHaveText(names);
                    if (menu.key === 'linh-vuc') {
                        await expect(page.locator('[data-page-loader]')).toBeHidden();
                        await page.screenshot({ path: testInfo.outputPath('mobile-linh-vuc-open.png') });
                    }
                    await toggle.tap({ position: { x: 25, y: 22 } });
                    await expect(list).toBeHidden();
                }

                const contact = nav.getByRole('link', { name: 'Liên hệ', exact: true });
                await expect(nav.getByRole('button', { name: /Liên hệ/ })).toHaveCount(0);
                await expect(contact).toHaveAttribute('href', new URL('/lien-he', baseURL).href);
                await contact.tap();
                await expect(page).toHaveURL(new URL('/lien-he', baseURL).href);
                await expect(nav).toBeHidden();
                await expect(page.getByRole('heading', { level: 1, name: 'Thông tin liên hệ' })).toBeVisible();
            });

            test('chạm ngoài đóng menu mobile và cho phép mở lại', async ({ page, baseURL }) => {
                const nav = page.getByRole('navigation', { name: 'Điều hướng di động', exact: true });
                const drawer = page.getByRole('button', { name: 'Mở menu điều hướng', exact: true });
                const areas = menuToggle(nav, menus[1], true);

                await page.goto('/');
                await drawer.tap();
                await areas.tap();
                await expect(areas).toHaveAttribute('aria-expanded', 'true');

                const bounds = await nav.boundingBox();
                const bannerY = Math.ceil(bounds.y + bounds.height) + 28;
                expect(await page.evaluate(y => Boolean(document.elementFromPoint(24, y)?.closest('.home-hero')), bannerY)).toBe(true);
                await page.touchscreen.tap(24, bannerY);
                await expect(drawer).toHaveAttribute('aria-expanded', 'false');
                await expect(nav).toBeHidden();

                await drawer.tap();
                await expect(areas).toHaveAttribute('aria-expanded', 'false');
                await drawer.tap();
                await expect(drawer).toHaveAttribute('aria-expanded', 'false');
                await expect(nav).toBeHidden();

                await drawer.tap();
                await areas.tap();
                await nav.getByRole('link', { name: 'Bê tông khí chưng áp', exact: true }).tap();
                await expect(page).toHaveURL(new URL('/linh-vuc/be-tong-khi-chung-ap', baseURL).href);
                await expect(drawer).toHaveAttribute('aria-expanded', 'false');
                await expect(nav).toBeHidden();
            });

            test('Thanh liên hệ mobile nằm trên header và chỉ còn Về đầu trang khi cuộn', async ({ page }, testInfo) => {
                await page.goto('/');
                await expect(page.locator('[data-page-loader]')).toBeHidden();
                await page.evaluate(() => document.fonts.ready);
                const header = page.locator('.site-header');
                const hero = page.locator('[data-home-hero]');
                const dock = page.locator('[data-floating-controls]');
                const top = dock.getByRole('button', { name: 'Về đầu trang', exact: true });
                const bar = page.locator('.site-contact-bar--mobile');
                const links = bar.getByRole('link');
                await expect(bar).toBeVisible();
                await expect(page.locator('.site-contact-bar--desktop')).toBeHidden();
                await expect(dock.locator('.contact-dock__channels')).toBeHidden();
                await expect(links).toHaveCount(3);
                await expect(bar.getByText('Chưa cấu hình', { exact: true })).toHaveCount(0);
                await expect(bar.getByRole('link', { name: /Messenger/ })).toHaveCount(0);
                await expect(links.nth(0)).toHaveAccessibleName('Facebook — Chưa cấu hình');
                await expect(links.nth(1)).toHaveAccessibleName('Zalo — Chưa cấu hình');
                const primaryHotline = page.getByRole('contentinfo').locator('a[href^="tel:"]').first();
                await expect(primaryHotline).toHaveAttribute('href', /^tel:\+?\d{7,15}$/);
                await expect(links.nth(2)).toHaveAttribute('href', await primaryHotline.getAttribute('href'));
                for (const icon of (await links.all()).slice(0, 2)) {
                    await expect(icon).toHaveAttribute('aria-disabled', 'true');
                    await expect(icon).not.toHaveAttribute('href');
                    await expect(icon.locator('img')).toHaveCSS('opacity', '0.65');
                }
                const items = await Promise.all((await links.all()).map(link => link.boundingBox()));
                for (const [index, item] of items.entries()) {
                    expect(item.y).toBe(items[0].y);
                    expect(item.width).toBeGreaterThanOrEqual(44);
                    expect(item.height).toBeGreaterThanOrEqual(44);
                    if (index) expect(item.x).toBeGreaterThan(items[index - 1].x);
                }
                await expect(header.locator('[data-back-to-top], [data-contact-dock]')).toHaveCount(0);
                await expect(top).toBeHidden();
                const initial = await header.boundingBox();
                const barBounds = await bar.boundingBox();
                expect(barBounds.y).toBe(0);
                expect(initial.y).toBeCloseTo(barBounds.height, 0);
                expect((await hero.boundingBox()).y).toBeCloseTo(initial.y + initial.height, 0);
                await page.screenshot({ path: testInfo.outputPath('trang-chu-390.png') });

                const menu = header.getByRole('button', { name: 'Mở menu điều hướng' });
                await menu.tap();
                await expect(header.getByRole('navigation', { name: 'Điều hướng di động' })).toBeVisible();
                await links.nth(2).tap({ trial: true });
                await page.screenshot({ path: testInfo.outputPath('menu-trang-chu-390.png') });
                await menu.tap();
                expect(await page.locator('#loi-ich .home-benefit').first().evaluate(card => card.offsetWidth)).toBe(358);
                expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBe(390);

                for (const selector of ['#loi-ich .home-benefit__copy', '#khach-hang .home-testimonial']) {
                    const cards = await page.locator(selector).all();
                    expect(cards.length).toBeGreaterThan(0);
                    for (const card of cards) {
                        const distance = await card.evaluate(element => Math.round(element.getBoundingClientRect().top - 260));
                        await page.mouse.move(46, 320);
                        await page.mouse.wheel(0, distance);
                        await expect.poll(async () => (await card.boundingBox()).y).toBeCloseTo(260, -1);
                        await expect(top).toBeInViewport();
                        await expect(bar).not.toBeInViewport();
                        await expect(dock.locator('.contact-dock__channels')).toBeHidden();
                        const button = await top.boundingBox();
                        expect(button.x + button.width).toBeCloseTo(378, 0);
                        expect(button.width).toBeGreaterThanOrEqual(44);
                        expect(button.height).toBeGreaterThanOrEqual(44);
                        expect(button.y + button.height).toBeCloseTo(height - 12, 0);
                        await expect(top).toHaveCSS('background-color', /0\.5\)$/);
                    }

                    await page.screenshot({
                        path: testInfo.outputPath(selector.split(' ')[0].slice(1) + '-390.png'),
                    });
                }
                await top.tap();
                await expect.poll(() => page.evaluate(() => window.scrollY)).toBe(0);
                await expect(top).toBeHidden();
            });

            test('trang Liên hệ cân lề, chữ dài xuống dòng và nút gửi bấm được', async ({ page }, testInfo) => {
                await page.goto('/lien-he');
                await expect(page.locator('[data-page-loader]')).toBeHidden();
                const blocks = page.locator('.contact-summary > .quote-summary__heading, .contact-summary__card, .editorial-contact-link, .contact-map, .contact-panel');
                const boxes = await blocks.evaluateAll(elements => elements.map(element => {
                    const r = element.getBoundingClientRect();
                    return { left: r.left, right: document.documentElement.clientWidth - r.right, top: r.top, bottom: r.bottom };
                }));
                expect(boxes).toHaveLength(5);
                for (const [index, box] of boxes.entries()) {
                    expect(box.left).toBe(16);
                    expect(box.right).toBe(16);
                    if (index) expect(box.top).toBeGreaterThan(boxes[index - 1].bottom);
                }
                const map = page.locator('#contact-map');
                await map.scrollIntoViewIfNeeded();
                await expect(map.locator('iframe')).toHaveAttribute('src', /^https:\/\/www\.google\.com\/maps\/embed/);
                await expect(page.locator('.contact-summary__map')).toHaveCount(0);
                await page.locator('.contact-section').screenshot({ path: testInfo.outputPath('mobile-lien-he.png') });
                await page.locator('.contact-summary__company, .contact-summary .company-contact__wide dd').evaluateAll(elements => {
                    for (const element of elements) element.textContent = 'Thông-tin-kiểm-thử-rất-dài-'.repeat(7);
                });
                expect(await page.locator('.contact-summary__card').evaluate(card => card.scrollWidth <= card.clientWidth)).toBe(true);
                const catalogue = page.getByRole('link', { name: 'Xem sản phẩm để yêu cầu báo giá' });
                await catalogue.evaluate(link => {
                    const { top } = link.getBoundingClientRect();
                    window.scrollTo({ top: window.scrollY + top - window.innerHeight + 96, behavior: 'instant' });
                });
                await catalogue.tap({ trial: true });

                const form = page.locator('#inquiry-form');
                const usableControls = form.locator('input:not([type="hidden"]), select, textarea, button[type="submit"]');
                for (const control of await usableControls.all()) {
                    await control.tap({ trial: true });
                }

                const note = 'Kiểm thử bố cục và biểu mẫu Liên hệ';
                const area = form.locator('#field-business-area');
                await form.locator('#field-name').fill('Khách kiểm thử bố cục');
                await area.selectOption({ index: 1 });
                const selection = await area.inputValue();
                await form.locator('#field-message').fill(note);
                const send = form.getByRole('button', { name: 'Gửi liên hệ', exact: true });
                await send.tap();
                await expect(form.locator('#error-contact')).toBeVisible();
                await expect(form.locator('#field-message')).toHaveValue(note);
                await expect(area).toHaveValue(selection);
                await form.locator('#field-contact').fill('lien-he-layout@example.test');
                await send.tap();
                await expect(page.locator('.editorial-code strong')).toHaveText(/^BG-\d+$/);
            });
        } else {
            test('rê vào chữ hoặc mũi tên, di xuống chọn mục vàng và rời vùng để đóng', async ({ page, baseURL }, testInfo) => {
                const nav = page.getByRole('navigation', { name: 'Điều hướng chính', exact: true });
                const gold = 'rgb(253, 190, 88)';

                for (const menu of menus) {
                    await page.mouse.move(8, 110);
                    await page.goto('/');
                    await expect(page.locator('[data-page-loader]')).toBeHidden();

                    const parent = nav.getByRole('link', { name: menu.name, exact: true });
                    const toggle = menuToggle(nav, menu, mobile);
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


        test('chân trang đặt Maps sau thông tin liên hệ, tải bản đồ khi cuộn và giữ nút Về đầu trang', async ({ page }, testInfo) => {
            await page.route('https://www.google.com/maps/embed?**', route => route.fulfill({ body: 'Google Maps fixture' }));
            for (const path of ['/', '/lien-he']) {
                await page.goto(path);
                await expect(page.locator('[data-page-loader]')).toBeHidden();
                const footer = page.getByRole('contentinfo');
                const map = footer.locator('#footer-map');
                const contactGroup = footer.getByRole('heading', { name: 'Thông tin liên hệ', exact: true }).locator('..');
                await expect(footer.getByRole('heading', { level: 2 })).toHaveText(['Thông tin liên hệ', 'Google Maps']);
                const mapsGroup = footer.getByRole('heading', { name: 'Google Maps', exact: true }).locator('..');
                const [contactBox, mapsBox] = await Promise.all([contactGroup.boundingBox(), mapsGroup.boundingBox()]);
                if (mobile) {
                    expect(mapsBox.y).toBeGreaterThan(contactBox.y + contactBox.height);
                } else {
                    expect(contactBox.x + contactBox.width).toBeLessThan(mapsBox.x);
                    expect(contactBox.y).toBeCloseTo(mapsBox.y, 1);
                }
                const phones = await contactGroup.locator('a[href^="tel:"]').evaluateAll(links => links.map(link => {
                    const { color, fontSize, fontWeight } = getComputedStyle(link);
                    return { color, fontSize, fontWeight };
                }));
                expect(phones).toHaveLength(2);
                expect(phones[0]).toEqual(phones[1]);
                await expect(page.getByRole('link', { name: 'Mở trong Google Maps', exact: true })).toHaveCount(0);
                await expect(footer.getByRole('link', { name: 'Giới thiệu Bani Group', exact: true })).toHaveCount(0);
                await expect(page.getByRole('contentinfo').getByRole('button', { name: 'Xem bản đồ' })).toHaveCount(0);
                if (path === '/') {
                    await expect(map).not.toBeInViewport();
                    await expect(map.locator('iframe')).toHaveCount(0);
                }
                const dock = page.locator('[data-floating-controls]');
                const top = page.getByRole('button', { name: 'Về đầu trang', exact: true });
                const controls = mobile ? top : dock.locator('.contact-dock__icon, [data-back-to-top]');
                const contactBar = page.locator(mobile ? '.site-contact-bar--mobile' : '.site-contact-bar--desktop');
                if (mobile) {
                    await expect(contactBar).toBeVisible();
                    await expect(dock.locator('.contact-dock__channels')).toBeHidden();
                } else {
                    await expect(contactBar).toBeVisible();
                    await expect(contactBar.locator('a[href^="tel:"]')).toBeVisible();
                    if (path === '/') await page.screenshot({ path: testInfo.outputPath('trang-chu-1280.png') });
                }
                const points = await page.evaluate(() => {
                    const max = document.documentElement.scrollHeight - innerHeight;
                    const middle = Math.ceil(max / 2);
                    return [...new Set([middle, Math.max(middle, max - 250), Math.max(middle, max - 100), max])];
                });
                for (const point of mobile ? points.slice(1) : points) {
                    await page.evaluate(y => window.scrollTo({ top: y, behavior: 'instant' }), point);
                    await expect(top).toBeInViewport();
                    await expect.poll(() => controls.evaluateAll(elements => elements.every(element => {
                        const box = element.getBoundingClientRect();
                        const front = document.elementFromPoint(box.x + box.width / 2, box.y + box.height / 2);
                        return element.contains(front);
                    }))).toBe(true);
                }
                await expect(map.locator('iframe')).toBeVisible();
                const mapBox = await map.boundingBox();
                const mapFrameBox = await map.locator('iframe').boundingBox();
                expect(mapFrameBox.height).toBeCloseTo(mapBox.height, 1);
                if (mobile) {
                    const button = await top.boundingBox();
                    expect(button.x).toBeGreaterThanOrEqual(mapBox.x + mapBox.width);
                    expect(button.y + button.height).toBeCloseTo(height - 12, 0);
                    expect(await map.locator('iframe').evaluate(frame => {
                        const box = frame.getBoundingClientRect();
                        return frame === document.elementFromPoint(box.x + box.width / 2, box.y + box.height / 2);
                    })).toBe(true);
                    for (const link of await footer.locator('a[href^="tel:"], a[href^="mailto:"]').all()) {
                        await link.tap({ trial: true });
                    }
                } else {
                    expect(mapBox.x + mapBox.width).toBeLessThanOrEqual((await dock.boundingBox()).x);
                }
                if (mobile && path === '/') {
                    await page.mouse.wheel(0, 1800);
                    await page.screenshot({ path: testInfo.outputPath('chan-trang-390.png') });
                }
                if (mobile) await top.tap(); else await top.click();
                await expect.poll(() => page.evaluate(() => window.scrollY)).toBe(0);
            }
        });
    });
}
