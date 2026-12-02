import { expect, test } from '@playwright/test';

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
    const admin = await browser.newPage({ baseURL });
    const productTitle = 'Bê tông khí chưng áp cho công trình bền vững';
    const quote = 'Gửi yêu cầu tư vấn vật liệu';
    const about = 'Tìm hiểu về doanh nghiệp';
    const footerLine = 'Kiến tạo không gian bền vững';
    const footerLineTwo = 'Cùng công trình Việt vươn xa';
    const longText = 'Ấ'.repeat(48);

    try {
        await login(page, 'editor');
        await page.goto(homeAdmin);
        const banner = page.locator('#sua-banner');
        const products = page.locator('#sua-san-pham');
        const intro = page.locator('#sua-ve-chung-toi');
        const contact = page.locator('#sua-lien-he');
        const bannerLabel = banner.getByLabel('Nhãn nút báo giá trên banner');
        const aboutLabel = intro.getByLabel('Nhãn nút Xem thêm');
        const contactLabel = contact.getByLabel('Nhãn nút báo giá cuối trang');
        await expect(bannerLabel).toHaveValue('Nhận báo giá');
        await bannerLabel.fill(quote);
        await banner.getByRole('button', { name: 'Lưu banner' }).click();
        await expect(banner.getByRole('status')).toBeVisible();
        await products.getByLabel('Tiêu đề khối sản phẩm').fill(productTitle);
        await products.getByRole('button', { name: 'Lưu chữ hiển thị' }).click();
        await expect(products.getByRole('status')).toBeVisible();
        await aboutLabel.fill(about);
        await intro.getByRole('button', { name: 'Lưu khối Về chúng tôi' }).click();
        await expect(intro.getByRole('status')).toBeVisible();
        await contact.getByLabel('Tiêu đề khối báo giá').fill('Bạn đang chuẩn bị vật liệu cho công trình?');
        await contact.getByLabel('Đoạn dẫn khối báo giá').fill('Gửi thông tin để nhận tư vấn cho từng hạng mục.');
        await contactLabel.fill(longText);
        await contact.getByRole('button', { name: 'Lưu chữ hiển thị' }).click();
        await expect(contact.getByRole('status')).toBeVisible();

        await page.reload();
        await expect(products.getByLabel('Tiêu đề khối sản phẩm')).toHaveValue(productTitle);
        await expect(bannerLabel).toHaveValue(quote);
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
        await footerForm.getByLabel('Nhãn liên kết mở Facebook').fill('Theo dõi Bani Group');
        await admin.getByLabel('URL fanpage Facebook').fill('https://www.facebook.com/bani-thu');
        await admin.getByRole('button', { name: 'Lưu cấu hình' }).click();
        await expect(admin.getByRole('status')).toHaveText('Đã lưu cấu hình website.');
        await admin.reload();
        await expect(first).toHaveValue(footerLine);

        await guest.goto('/');
        const footer = guest.locator('.company-footer');
        const publicBanner = guest.locator('.home-hero');
        const mainCopy = guest.locator('#lien-he');
        await expect(guest.locator('#home-products-title')).toHaveText(productTitle);
        await expect(publicBanner.getByRole('link', { name: quote })).toHaveAttribute('href', origin + '/lien-he');
        await expect(publicBanner.getByRole('link', { name: 'Xem sản phẩm' })).toHaveAttribute('href', '#san-pham');
        await expect(guest.locator('#gioi-thieu').getByRole('link', { name: about })).toHaveAttribute('href', origin + '/gioi-thieu');
        await expect(mainCopy.getByRole('link', { name: longText })).toHaveAttribute('href', origin + '/lien-he');
        await expect(mainCopy.getByText('Gửi thông tin để nhận tư vấn cho từng hạng mục.')).toBeVisible();
        for (const width of [1280, 390]) {
            await guest.setViewportSize({ width, height: 900 });
            await guest.evaluate(() => document.fonts.ready);
            await expect(footer.getByText(footerLine)).toBeVisible();
            await expect(guest.locator('#header-slogan')).toContainText('KIẾN TẠO KHÔNG GIAN');
            expect(await guest.evaluate(() => document.documentElement.scrollWidth === window.innerWidth)).toBe(true);
            const image = testInfo.outputPath('trang-chu-chu-tuy-chinh-' + width + '.png');
            await guest.screenshot({ path: image, fullPage: true, animations: 'disabled' });
            await testInfo.attach('Trang chủ ' + width, { path: image, contentType: 'image/png' });
        }

        await footer.getByRole('link', { name: 'Tìm hiểu Bani Group' }).click();
        await expect(guest).toHaveURL(origin + '/gioi-thieu');
        await expect(footer.getByText(footerLineTwo)).toBeVisible();
        await expect(footer.getByRole('link', { name: 'Chỉ đường tới Bani Group' })).toHaveAttribute('href', 'https://maps.app.goo.gl/HwCVCSU2NeFNGJm38');
        await expect(footer.getByRole('link', { name: 'Theo dõi Bani Group' })).toHaveAttribute('href', 'https://www.facebook.com/bani-thu');
        expect(await guest.evaluate(() => document.documentElement.scrollWidth === window.innerWidth)).toBe(true);

        await page.goto(homeAdmin);
        await bannerLabel.clear();
        await banner.getByRole('button', { name: 'Lưu banner' }).click();
        await expect(banner.getByRole('status')).toBeVisible();
        await products.getByLabel('Tiêu đề khối sản phẩm').clear();
        await products.getByRole('button', { name: 'Lưu chữ hiển thị' }).click();
        await expect(products.getByRole('status')).toBeVisible();
        await first.clear();
        await second.clear();
        await footerForm.getByLabel('Nhãn liên kết Giới thiệu').clear();
        await admin.getByRole('button', { name: 'Lưu cấu hình' }).click();
        await expect(admin.getByRole('status')).toBeVisible();
        await guest.goto('/');
        await expect(publicBanner.getByRole('link', { name: 'Nhận báo giá' })).toBeVisible();
        await expect(guest.getByRole('heading', { name: 'Sản phẩm bê tông khí', exact: true })).toBeVisible();
        await expect(footer.getByText('KIẾN TẠO KHÔNG GIAN', { exact: true })).toBeVisible();
        await expect(footer.getByRole('link', { name: 'Giới thiệu Bani Group' })).toBeVisible();
    } finally {
        await admin.close();
        await site.close();
    }
});
