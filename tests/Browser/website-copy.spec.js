import { expect, test } from '@playwright/test';
import { openHomeBlock } from './support/homepage.js';

const homeAdmin = '/quan-tri/trang-chu';
const footerAdmin = '/quan-tri/cau-hinh?nhom=chan-trang#chu-chan-trang';

async function login(page, role) {
    await page.goto('/quan-tri/dang-nhap');
    await page.locator('input[name=email]').fill(role + '@bani.test');
    await page.locator('input[name=password]').fill(process.env.BANI_BROWSER_TOKEN);
    await page.getByRole('button', { name: 'Đăng nhập', exact: true }).click();
    await expect(page.getByRole('navigation', { name: 'Điều hướng quản trị' })).toBeVisible();
}

test('Chỉnh chữ Trang chủ và chân trang, giữ đích liên kết và khôi phục mặc định', async ({ page, browser, baseURL }, testInfo) => {
    const origin = new URL(baseURL).origin;
    const site = await browser.newContext({ baseURL, reducedMotion: 'reduce' });
    await site.route('**/*', route => new URL(route.request().url()).origin === origin ? route.continue() : route.abort());
    const guest = await site.newPage();
    const publicBanner = guest.locator('.home-hero');
    const admin = await browser.newPage({ baseURL });
    const productTitle = 'Bê tông khí chưng áp cho công trình bền vững';
    const bannerTitle = 'Bani Group cung cấp vật liệu cho công trình';
    const about = 'Tìm hiểu về doanh nghiệp';
    const footerLine = 'Kiến tạo không gian bền vững';
    const footerLineTwo = 'Cùng công trình Việt vươn xa';
    const longText = 'Ấ'.repeat(48);

    try {
        await login(page, 'editor');
        await page.goto(homeAdmin);
        await openHomeBlock(page, 'Banner đầu trang');
        const banner = page.locator('#sua-banner');
        const products = page.locator('#sua-san-pham');
        const intro = page.locator('#sua-ve-chung-toi');
        const contact = page.locator('#sua-lien-he');
        const bannerField = banner.getByLabel('Tiêu đề trang chủ cho trình đọc màn hình');
        const aboutLabel = intro.getByLabel('Nhãn nút Xem thêm');
        const contactLabel = contact.getByLabel('Nhãn nút báo giá cuối trang');
        await guest.goto('/');
        await expect(bannerField).toHaveValue(await publicBanner.getByRole('heading', { level: 1 }).innerText());
        await bannerField.fill(bannerTitle);
        await banner.getByRole('button', { name: 'Lưu banner' }).click();
        await expect(banner.getByText('Đã lưu banner.', { exact: true })).toBeVisible();
        await openHomeBlock(page, 'Sản phẩm nổi bật');
        await products.getByLabel('Tiêu đề khối sản phẩm').fill(productTitle);
        await products.getByRole('button', { name: 'Lưu chữ hiển thị' }).click();
        await expect(products.getByRole('status')).toBeVisible();
        await openHomeBlock(page, 'Về chúng tôi');
        await aboutLabel.fill(about);
        await intro.getByRole('button', { name: 'Lưu khối Về chúng tôi' }).click();
        await expect(intro.getByRole('status')).toBeVisible();
        await openHomeBlock(page, 'Liên hệ tư vấn báo giá');
        await contact.getByLabel('Tiêu đề khối báo giá').fill('Bạn đang chuẩn bị vật liệu cho công trình?');
        await contact.getByLabel('Đoạn dẫn khối báo giá').fill('Gửi thông tin để nhận tư vấn cho từng hạng mục.');
        await contactLabel.fill(longText);
        await contact.getByRole('button', { name: 'Lưu chữ hiển thị' }).click();
        await expect(contact.getByRole('status')).toBeVisible();

        await page.reload();
        await expect(products.getByLabel('Tiêu đề khối sản phẩm')).toHaveValue(productTitle);
        await expect(bannerField).toHaveValue(bannerTitle);
        expect((await page.goto(footerAdmin)).status()).toBe(403);

        await login(admin, 'admin');
        await admin.goto(footerAdmin);
        const footerForm = admin.locator('#chu-chan-trang');
        const first = footerForm.getByLabel('Slogan chân trang · Dòng 1');
        const second = footerForm.getByLabel('Slogan chân trang · Dòng 2');
        await expect(first).toHaveValue('KIẾN TẠO KHÔNG GIAN');
        await first.fill(footerLine);
        await second.fill(footerLineTwo);
        await footerForm.getByLabel('Nhãn liên kết Giới thiệu').fill('Tìm hiểu Bani Group');
        await footerForm.getByLabel('Nhãn liên kết mở Google Maps').fill('Chỉ đường tới Bani Group');
        await admin.getByLabel('URL fanpage Facebook').fill('https://www.facebook.com/bani-thu');
        await admin.getByRole('button', { name: 'Lưu cấu hình' }).click();
        await expect(admin.getByRole('status')).toHaveText('Đã lưu cấu hình website.');
        await admin.reload();
        await expect(first).toHaveValue(footerLine);

        await guest.goto('/');
        const footer = guest.locator('.company-footer');
        const mainCopy = guest.locator('#lien-he');
        await expect(guest.locator('#home-products-title')).toHaveText(productTitle);
        await expect(publicBanner.getByRole('heading', { level: 1 })).toHaveText(bannerTitle);
        await expect(publicBanner.getByRole('link')).toHaveCount(0);
        await expect(guest.locator('.site-header__actions .btn--gold')).toHaveAttribute('href', origin + '/lien-he');
        await expect(guest.locator('#gioi-thieu').getByRole('link', { name: about })).toHaveAttribute('href', origin + '/gioi-thieu');
        await expect(mainCopy.getByRole('link', { name: longText })).toHaveAttribute('href', origin + '/lien-he');
        await expect(mainCopy.getByText('Gửi thông tin để nhận tư vấn cho từng hạng mục.')).toBeVisible();
        await expect(footer.getByText('85 Âu Cơ, phường Kinh Bắc, thành phố Bắc Ninh', { exact: true })).toHaveCount(1);
        await expect(footer.getByRole('heading', { name: 'Fanpage Facebook' })).toHaveCount(0);
        for (const width of [1280, 390]) {
            await guest.setViewportSize({ width, height: 900 });
            await guest.evaluate(() => document.fonts.ready);
            await expect(footer.getByText(footerLine)).toBeVisible();
            await expect(guest.locator('#header-slogan')).toContainText('KIẾN TẠO KHÔNG GIAN');
            expect(await guest.evaluate(() => document.documentElement.scrollWidth === window.innerWidth)).toBe(true);
            const contactBar = guest.locator('.site-contact-bar:visible');
            await expect(contactBar.getByRole('link', { name: 'Facebook', exact: true })).toHaveAttribute('href', 'https://www.facebook.com/bani-thu');
            const address = await contactBar.locator('.site-contact-bar__address').boundingBox();
            const phone = await contactBar.locator('.site-contact-bar__phone').boundingBox();
            expect(address.x + address.width).toBeLessThan(phone.x);
            expect(address.y + address.height / 2).toBeCloseTo(phone.y + phone.height / 2, 0);
            const image = testInfo.outputPath('trang-chu-chu-tuy-chinh-' + width + '.png');
            await guest.screenshot({ path: image, fullPage: true, animations: 'disabled' });
            await testInfo.attach('Trang chủ ' + width, { path: image, contentType: 'image/png' });
        }

        await expect(footer.getByRole('link', { name: 'Tìm hiểu Bani Group' })).toHaveCount(0);
        await guest.locator('#gioi-thieu').getByRole('link', { name: about }).click();
        await expect(guest).toHaveURL(origin + '/gioi-thieu');
        await expect(footer.getByText(footerLineTwo)).toBeVisible();
        await expect(footer.getByRole('link', { name: 'Chỉ đường tới Bani Group' })).toHaveCount(0);
        await expect(guest.locator('.site-contact-bar:visible').getByRole('link', { name: 'Facebook', exact: true })).toHaveAttribute('href', 'https://www.facebook.com/bani-thu');
        expect(await guest.evaluate(() => document.documentElement.scrollWidth === window.innerWidth)).toBe(true);

        await page.goto(homeAdmin);
        await openHomeBlock(page, 'Banner đầu trang');
        await bannerField.clear();
        await banner.getByRole('button', { name: 'Lưu banner' }).click();
        await expect(banner.getByText('Đã lưu banner.', { exact: true })).toBeVisible();
        await openHomeBlock(page, 'Sản phẩm nổi bật');
        await products.getByLabel('Tiêu đề khối sản phẩm').clear();
        await products.getByRole('button', { name: 'Lưu chữ hiển thị' }).click();
        await expect(products.getByRole('status')).toBeVisible();
        await first.clear();
        await second.clear();
        await footerForm.getByLabel('Nhãn liên kết Giới thiệu').clear();
        await admin.getByRole('button', { name: 'Lưu cấu hình' }).click();
        await expect(admin.getByRole('status')).toBeVisible();
        await guest.goto('/');
        await expect(publicBanner.getByRole('link')).toHaveCount(0);
        await expect(publicBanner.getByRole('heading', { level: 1 })).toHaveText('Bê tông khí chưng áp cho công trình');
        await expect(guest.getByRole('heading', { name: 'Sản phẩm nổi bật', exact: true })).toBeVisible();
        await expect(footer.getByText('KIẾN TẠO KHÔNG GIAN', { exact: true })).toBeVisible();
        await expect(footer.getByRole('link', { name: 'Giới thiệu Bani Group' })).toHaveCount(0);
    } finally {
        await admin.close();
        await site.close();
    }
});
