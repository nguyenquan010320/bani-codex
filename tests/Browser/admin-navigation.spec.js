import { expect, test } from '@playwright/test';
import { openHomeBlock } from './support/homepage.js';
import { articleField, typeArticle } from './support/article.js';
import { fileURLToPath } from 'node:url';

const administration = 'Điều hướng quản trị';
const membersLink = 'Xem mục Đối tác chiến lược trên trang chủ';
const testLogo = fileURLToPath(new URL('../../public/brand/bani-group.jpg', import.meta.url));

test.use({ viewport: { width: 390, height: 844 } });

test.beforeEach(async ({ context, baseURL }) => {
    await context.route('**/*', route => new URL(route.request().url()).origin === new URL(baseURL).origin
        ? route.continue() : route.abort());
});

async function login(page, role) {
    await page.goto('/quan-tri/dang-nhap');
    await page.locator('input[name="email"]').fill(role + '@bani.test');
    await page.locator('input[name="password"]').fill(process.env.BANI_BROWSER_TOKEN);
    await page.getByRole('button', { name: 'Đăng nhập', exact: true }).click();
    await page.getByRole('navigation', { name: administration }).getByRole('link', { name: 'Tổng quan' }).click();
    await expect(page.getByRole('heading', { name: 'Tổng quan', exact: true })).toBeVisible();
}

async function linkInNewTab(page, link) {
    const popup = page.waitForEvent('popup');
    await link.click();
    return popup;
}

async function screenshot(page, testInfo, name) {
    await page.evaluate(() => document.fonts.ready);
    const path = testInfo.outputPath(name + '.png');
    await page.screenshot({ path, fullPage: true });
    await testInfo.attach(name, { path, contentType: 'image/png' });
}

test('Admin đi từ Trang chủ vào sửa Giới thiệu và từ Liên hệ và chân trang vào sửa hotline', async ({ page, browser, baseURL }, testInfo) => {
    await page.setViewportSize({ width: 1280, height: 900 });
    await login(page, 'admin');
    const main = page.getByRole('main');
    await expect(main.getByRole('heading', { name: 'Nội dung website' })).toBeVisible();
    await expect(main.getByRole('heading', { name: 'Vận hành' })).toBeVisible();
    await expect(main.getByRole('link', { name: 'Nhóm sản phẩm', exact: true })).toBeVisible();
    await expect(page.getByRole('navigation', { name: administration }).getByRole('link', { name: 'Tổng quan' }))
        .toHaveAttribute('aria-current', 'page');
    await screenshot(page, testInfo, 'tong-quan-1280');
    await main.getByRole('link', { name: 'Trang chủ', exact: true }).click();
    await expect(main.getByRole('heading', { level: 2 })).toHaveText([
        'Banner đầu trang', 'Về chúng tôi', 'Lĩnh vực kinh doanh', 'Ba lợi ích', 'Dự án tiêu biểu',
        'Sản phẩm nổi bật', 'Khách hàng nói về chúng tôi', 'Tin tức nổi bật', 'Tuyển dụng', 'Liên hệ tư vấn báo giá', 'Công ty thành viên', 'Đối tác chiến lược', 'Chân trang',
    ]);
    await openHomeBlock(page, 'Tin tức nổi bật');
    await expect(main.getByRole('link', { name: /Xem trên website: Tin tức/ })).toHaveAttribute('href', baseURL + '/tin-tuc');
    await screenshot(page, testInfo, 'trang-chu-quan-tri-1280');
    await openHomeBlock(page, 'Về chúng tôi');
    await main.getByRole('link', { name: 'Chỉnh sửa Giới thiệu', exact: true }).click();
    const aboutDraft = 'Bani Group giới thiệu nội dung kiểm thử trước khi xuất bản.';
    const aboutPublished = 'Bani Group kiểm thử cập nhật nội dung từ mục Trang chủ.';
    const body = articleField(page);
    await page.getByLabel('Tiêu đề').fill('Giới thiệu Bani Group kiểm thử');
    await typeArticle(page, aboutDraft);
    await page.getByRole('button', { name: 'Lưu nháp' }).click();
    await expect(page.getByRole('link', { name: 'Xem trước', exact: true })).toBeVisible();
    await expect(main.getByRole('link', { name: 'Xem trên website', exact: true })).toHaveCount(0);
    const guest = await browser.newContext({ baseURL });
    await guest.route('**/*', route => new URL(route.request().url()).origin === new URL(baseURL).origin ? route.continue() : route.abort());
    const publicPage = await guest.newPage();
    try {
        await publicPage.goto('/gioi-thieu');
        await expect(publicPage.getByText(aboutDraft, { exact: true })).toHaveCount(0);
        await page.getByRole('button', { name: 'Xuất bản', exact: true }).click();
        const adminNav = page.getByRole('navigation', { name: administration });
        await adminNav.getByText('Nội dung website', { exact: true }).click();
        await expect(adminNav.getByRole('link', { name: 'Giới thiệu', exact: true })).toHaveAttribute('aria-current', 'page');
        await page.keyboard.press('Escape');
        const publicAbout = await linkInNewTab(page, main.getByRole('link', { name: 'Xem trên website', exact: true }));
        await expect(publicAbout.getByRole('heading', { name: 'Giới thiệu Bani Group kiểm thử', exact: true })).toBeVisible();
        await publicAbout.close();
        await adminNav.getByText('Nội dung website', { exact: true }).click();
        await adminNav.getByRole('link', { name: 'Trang chủ', exact: true }).click();
        await openHomeBlock(page, 'Về chúng tôi');
        await main.getByRole('link', { name: 'Chỉnh sửa Giới thiệu', exact: true }).click();
        await expect(body).toHaveText(aboutDraft);
        await typeArticle(page, aboutPublished);
        await page.getByRole('button', { name: 'Lưu thay đổi' }).click();
        await publicPage.goto('/gioi-thieu');
        await expect(publicPage.getByText(aboutPublished, { exact: true })).toBeVisible();
        await publicPage.goto('/');
        await expect(publicPage.locator('#gioi-thieu')).toContainText(aboutPublished);

        await adminNav.getByText('Nội dung website', { exact: true }).click();
        await adminNav.getByRole('link', { name: 'Liên hệ và chân trang', exact: true }).click();
        await expect(page).toHaveURL(/\/quan-tri\/cau-hinh\?nhom=lien-he#lien-he-cong-khai$/);
        await page.getByLabel('Hotline 1', { exact: true }).fill('0987 654 321');
        await page.getByRole('button', { name: 'Lưu cấu hình' }).click();
        await expect(page.getByRole('status')).toHaveText('Đã lưu cấu hình website.');
        await expect(page).toHaveURL(/#lien-he-cong-khai$/);
        await publicPage.goto('/');
        await expect(publicPage.locator('footer a[href="tel:0987654321"]')).toHaveText('0987 654 321');
        await publicPage.goto('/lien-he');
        await expect(publicPage.locator('main a[href="tel:0987654321"]')).toHaveText('0987 654 321');

        await page.evaluate(() => window.scrollTo({ top: 0, behavior: 'instant' }));
        await adminNav.getByText('Vận hành', { exact: true }).click();
        await adminNav.getByRole('link', { name: 'Email nhận thông báo' }).click();
        await expect(page).toHaveURL(/\/quan-tri\/cau-hinh\?nhom=email#thong-bao-noi-bo$/);
        await expect(page.getByRole('group', { name: 'Thông báo nội bộ' })).toBeVisible();
    } finally {
        await guest.close();
    }
});

test('Editor sửa quy cách từ Tổng quan và thấy lựa chọn trên báo giá, quyền được áp dụng cả qua URL', async ({ page }) => {
    await login(page, 'editor');
    const menu = page.getByRole('navigation', { name: administration });
    const main = page.getByRole('main');
    await expect(menu.getByText('Vận hành', { exact: true })).toHaveCount(0);
    await expect(main.getByRole('heading', { name: 'Đối tác chiến lược' })).toHaveCount(0);
    await expect(main.getByRole('link', { name: 'Nhóm sản phẩm', exact: true })).toHaveCount(0);
    await menu.getByText('Nội dung website', { exact: true }).click();
    await expect(menu.getByRole('link', { name: 'Sản phẩm', exact: true })).toBeVisible();
    await page.keyboard.press('Escape');
    await main.getByRole('link', { name: 'Sản phẩm', exact: true }).click();
    await main.getByRole('link', { name: 'Gạch bê tông khí chưng áp AAC', exact: true }).click();
    const name = 'Quy cách sau khi cập nhật';
    const labels = page.locator('#variants input[name$="[label]"]');
    const second = labels.and(page.locator('input[value="Quy cách minh họa B"]'));
    await second.fill(name);
    await page.getByRole('button', { name: 'Lưu thay đổi' }).click();
    await expect(page.getByRole('status')).toHaveText('Đã lưu sản phẩm.');
    const publicProduct = await linkInNewTab(page, main.getByRole('link', { name: 'Xem trên website', exact: true }));
    const variant = publicProduct.locator('select[name="product_variant_id"]');
    const [variantId] = await variant.selectOption({ label: name });
    await publicProduct.locator('#product-quote').getByRole('button', { name: 'Nhận báo giá', exact: true }).click();
    await expect(publicProduct).toHaveURL(/\/bao-gia\?/);
    await expect(publicProduct.locator('select[name="product_variant_id"]')).toHaveValue(variantId);
    await expect(publicProduct.locator('select[name="product_variant_id"] option:checked')).toHaveText(name + ' (viên)');
    await publicProduct.close();

    for (const path of ['/nhom-san-pham', '/thanh-vien', '/doi-tac-chien-luoc', '/cong-ty-thanh-vien', '/cau-hinh?nhom=email', '/yeu-cau', '/nguoi-dung']) {
        expect((await page.goto('/quan-tri' + path)).status(), path).toBe(403);
    }
});

test('Sales chỉ thấy Hộp yêu cầu và không mở được các URL chỉnh sửa website', async ({ page }) => {
    await login(page, 'sales');
    const menu = page.getByRole('navigation', { name: administration });
    const main = page.getByRole('main');
    await expect(menu.getByText('Nội dung website', { exact: true })).toHaveCount(0);
    await expect(main.getByRole('heading', { level: 3 })).toHaveText(['Hộp yêu cầu']);
    await menu.getByText('Vận hành', { exact: true }).click();
    await expect(menu.getByRole('link', { name: 'Hộp yêu cầu' })).toBeVisible();
    await menu.getByRole('link', { name: 'Hộp yêu cầu' }).click();
    await expect(page).toHaveURL(/\/quan-tri\/yeu-cau$/);
    for (const path of ['/trang-chu', '/trang-noi-dung/tao', '/san-pham', '/linh-vuc', '/du-an', '/tin-tuc',
        '/nhom-san-pham', '/thanh-vien', '/doi-tac-chien-luoc', '/cong-ty-thanh-vien', '/cau-hinh?nhom=lien-he', '/cau-hinh?nhom=email', '/nguoi-dung']) {
        expect((await page.goto('/quan-tri' + path)).status(), path).toBe(403);
    }
});

test('Đối tác chiến lược mở đúng neo ở tab mới và hiển thị logo theo thứ tự đã lưu', async ({ page, baseURL }, testInfo) => {
    await login(page, 'admin');
    await screenshot(page, testInfo, 'tong-quan-390');
    const menu = page.getByRole('navigation', { name: administration });
    await menu.getByText('Nội dung website', { exact: true }).click();
    await expect(menu.getByRole('link', { name: 'Trang chủ', exact: true })).toBeVisible();
    expect(await page.evaluate(() => document.documentElement.scrollWidth === window.innerWidth)).toBe(true);
    await screenshot(page, testInfo, 'menu-390');
    await page.keyboard.press('Escape');
    await expect(menu.getByRole('link', { name: 'Trang chủ', exact: true })).toBeHidden();
    const main = page.getByRole('main');
    await main.getByRole('link', { name: 'Trang chủ', exact: true }).click();
    expect(await page.evaluate(() => document.documentElement.scrollWidth === window.innerWidth)).toBe(true);
    await screenshot(page, testInfo, 'trang-chu-quan-tri-390');
    await menu.getByText('Nội dung website', { exact: true }).click();
    await menu.getByRole('link', { name: 'Đối tác chiến lược', exact: true }).click();
    await expect(main.getByText(/Đang ẩn trên website công khai/)).toBeVisible();
    const sample = await linkInNewTab(page, main.getByRole('link', { name: membersLink }));
    await expect(sample).toHaveURL(baseURL + '/#cong-ty-thanh-vien');
    await expect(sample.locator('#cong-ty-thanh-vien')).toContainText('Bố cục minh họa');
    await sample.close();

    for (const name of ['Công ty thử A', 'Công ty thử B', 'Công ty thử C']) {
        await main.getByRole('link', { name: 'Thêm đối tác' }).click();
        await main.getByLabel('Tên đối tác').fill(name);
        await main.getByLabel('Logo (tùy chọn)').setInputFiles(testLogo);
        await main.getByLabel('Hiển thị trên trang chủ').selectOption('1');
        await main.getByRole('button', { name: 'Thêm đối tác' }).click();
        await expect(main.getByRole('status')).toHaveText('Đã thêm đối tác.');
    }
    await main.getByRole('button', { name: 'Lên một vị trí cho Công ty thử C' }).click();
    await expect(main.getByRole('status')).toHaveText('Đã cập nhật thứ tự đối tác.');
    await expect(main.getByText(/Đang ẩn trên website công khai/)).toHaveCount(0);
    await main.getByRole('link', { name: membersLink }).scrollIntoViewIfNeeded();
    await screenshot(page, testInfo, 'cong-ty-thanh-vien-390');

    const dashboard = page.getByRole('navigation', { name: administration }).getByRole('link', { name: 'Tổng quan' });
    const expected = ['Logo Công ty thử A', 'Logo Công ty thử C', 'Logo Công ty thử B'];
    for (const source of ['list', 'dashboard']) {
        if (source === 'dashboard') await dashboard.click();
        const publicHome = await linkInNewTab(page, main.getByRole('link', { name: membersLink }));
        await expect(publicHome).toHaveURL(baseURL + '/#cong-ty-thanh-vien');
        expect(publicHome.viewportSize().width).toBe(390);
        await publicHome.bringToFront();
        await publicHome.waitForLoadState('load');
        const loader = publicHome.locator('[data-page-loader]');
        await expect(loader).toHaveCSS('opacity', '0');
        await expect(loader).toBeHidden();
        const strip = publicHome.locator('#cong-ty-thanh-vien').getByRole('region', { name: 'Đối tác chiến lược' });
        await expect(strip.getByRole('heading')).toBeInViewport();
        expect(await strip.locator('img').evaluateAll(images => images.map(image => image.alt))).toEqual(expected);
        await expect.poll(() => strip.locator('img').evaluateAll(images =>
            images.every(image => image.complete && image.naturalWidth > 0))).toBe(true);
        if (source === 'list') {
            const proof = testInfo.outputPath('thu-tu-logo-trang-chu-390.png');
            await strip.screenshot({ path: proof, animations: 'disabled' });
            await testInfo.attach('Thứ tự logo trên trang chủ', { path: proof, contentType: 'image/png' });
        }
        await publicHome.close();
    }
});

test('Công ty thành viên và Đối tác chiến lược lưu và hiển thị độc lập', async ({ page, browser, baseURL }, testInfo) => {
    await login(page, 'admin');
    const main = page.getByRole('main');
    const menu = page.getByRole('navigation', { name: administration });
    const companies = ['Công ty thành viên minh họa A', 'Công ty thành viên minh họa B'];
    const partner = 'Đối tác chiến lược minh họa A';

    await menu.getByText('Nội dung website', { exact: true }).click();
    await expect(menu.getByRole('link', { name: 'Công ty thành viên', exact: true })).toBeVisible();
    await menu.getByRole('link', { name: 'Đối tác chiến lược', exact: true }).click();
    await expect(page).toHaveURL('/quan-tri/doi-tac-chien-luoc');
    const existingPartners = await main.locator('.member-admin-identity div > a:first-child').allTextContents();
    const partnerNames = [...existingPartners, partner];

    async function add(itemName, label) {
        await main.getByRole('link', { name: 'Thêm ' + itemName, exact: true }).click();
        await main.getByLabel('Tên ' + itemName, { exact: true }).fill(label);
        await main.getByLabel('Logo (tùy chọn)').setInputFiles(testLogo);
        await main.getByLabel('Website (tùy chọn)').fill('https://example.test/');
        await main.getByLabel('Hiển thị trên trang chủ').selectOption('1');
        await main.getByRole('button', { name: 'Thêm ' + itemName, exact: true }).click();
        await expect(main.getByRole('status')).toHaveText('Đã thêm ' + itemName + '.');
    }

    await add('đối tác', partner);
    await menu.getByText('Nội dung website', { exact: true }).click();
    await menu.getByRole('link', { name: 'Công ty thành viên', exact: true }).click();
    await expect(page).toHaveURL('/quan-tri/thanh-vien');
    await expect(main.getByText('Đang ẩn trên website công khai.', { exact: false })).toBeVisible();
    for (const company of companies) await add('công ty thành viên', company);
    await main.getByRole('button', { name: 'Lên một vị trí cho ' + companies[1] }).click();
    await page.reload();
    const adminNames = main.locator('.member-admin-identity div > a:first-child');
    const expected = [companies[1], companies[0]];
    await expect(adminNames).toHaveText(expected);

    const guest = await browser.newContext({ baseURL, viewport: { width: 390, height: 844 } });
    await guest.route('**/*', route => new URL(route.request().url()).origin === new URL(baseURL).origin
        ? route.continue() : route.abort());
    try {
        const home = await guest.newPage();
        const strip = home.locator('#cong-ty-thanh-vien');
        const memberStrip = strip.getByRole('region', { name: 'Công ty thành viên', exact: true });
        const partnerStrip = strip.getByRole('region', { name: 'Đối tác chiến lược', exact: true });
        const memberRow = main.locator('.member-admin-row').filter({ has: page.getByRole('link', { name: companies[1], exact: true }) });

        await memberRow.getByRole('button', { name: 'Ẩn khỏi trang chủ' }).click();
        await home.goto('/#cong-ty-thanh-vien');
        await expect(memberStrip.getByRole('listitem')).toHaveText([companies[0]]);
        await expect(partnerStrip.getByRole('listitem')).toHaveText(partnerNames);
        await memberRow.getByRole('button', { name: 'Hiển thị trên trang chủ' }).click();
        await page.reload();
        await expect(adminNames).toHaveText(expected);
        await expect(main.getByRole('link', { name: 'Xem mục Công ty thành viên trên trang chủ' }))
            .toHaveAttribute('href', baseURL + '/#cong-ty-thanh-vien');
        await screenshot(page, testInfo, 'quan-tri-cong-ty-thanh-vien-390');

        for (const width of [1280, 390]) {
            await home.setViewportSize({ width, height: 844 });
            await home.reload();
            await expect(home.locator('[data-page-loader]')).toBeHidden();
            await expect(memberStrip.getByRole('listitem')).toHaveText(expected);
            await expect(partnerStrip.getByRole('listitem')).toHaveText(partnerNames);
            await expect(strip.getByText('Bố cục minh họa')).toHaveCount(0);
            await expect(memberStrip.getByRole('link', { name: companies[0] })).toHaveAttribute('href', 'https://example.test/');
            await strip.scrollIntoViewIfNeeded();
            await expect.poll(() => strip.locator('img').evaluateAll(images => images.length >= 3 &&
                images.every(image => image.complete && image.naturalWidth > 0))).toBe(true);
            expect(await home.evaluate(() => document.documentElement.scrollWidth)).toBe(width);
            const path = testInfo.outputPath('hai-dai-logo-' + width + '.png');
            await strip.screenshot({ path, animations: 'disabled' });
            await testInfo.attach('Hai dải logo ở ' + width + ' px', { path, contentType: 'image/png' });
        }
    } finally {
        await guest.close();
    }

    await page.goto('/quan-tri/cong-ty-thanh-vien');
    await expect(main.locator('.member-admin-identity div > a:first-child')).toHaveText(partnerNames);
});
