import { expect, test } from '@playwright/test';
import { fileURLToPath } from 'node:url';

const adminPath = '/quan-tri/trang-chu';
const defaultTitle = 'Bê tông khí chưng áp cho công trình';
const bannerTitle = 'Bê tông khí chưng áp cho dự án của bạn';
const imagePath = name => fileURLToPath(new URL('../../public/illustrations/' + name, import.meta.url));

test.beforeEach(async ({ context, baseURL }) => {
    await isolateRequests(context, baseURL);
});

async function isolateRequests(context, baseURL) {
    const origin = new URL(baseURL).origin;
    await context.route('**/*', route => {
        const url = new URL(route.request().url());
        if (url.origin === origin) return route.continue();
        if (url.origin === 'https://www.youtube-nocookie.com' && url.pathname === '/embed/M7lc1UVf-VE') {
            return route.fulfill({ contentType: 'text/html; charset=utf-8',
                body: '<body style="display:grid;place-content:center;height:95vh;margin:0;background:#132d21;color:#fff;font:16px system-ui">Khung video thử</body>' });
        }
        return route.abort();
    });
}

async function login(page, role) {
    await page.goto('/quan-tri/dang-nhap');
    await page.locator('input[name=email]').fill(role + '@bani.test');
    await page.locator('input[name=password]').fill(process.env.BANI_BROWSER_TOKEN);
    await page.getByRole('button', { name: 'Đăng nhập', exact: true }).click();
    await expect(page.getByRole('navigation', { name: 'Điều hướng quản trị' })).toBeVisible();
}

async function guestPage(browser, baseURL) {
    const context = await browser.newContext({ baseURL, reducedMotion: 'reduce' });
    await isolateRequests(context, baseURL);
    return context.newPage();
}

async function capture(page, locator, testInfo, name) {
    await page.bringToFront();
    await page.evaluate(() => document.fonts.ready);
    const path = testInfo.outputPath(name + '.png');
    await locator.screenshot({ path, animations: 'disabled' });
    await testInfo.attach(name, { path, contentType: 'image/png' });
}

test('Editor chỉnh banner, kiểm tra mặc định, tải lại, thay ảnh và gỡ ảnh', async ({ page, browser, baseURL }, testInfo) => {
    const guest = await guestPage(browser, baseURL);
    try {
        const hero = guest.locator('.home-hero');
        const intro = guest.locator('#gioi-thieu');
        await guest.goto('/');
        await expect(hero.getByRole('heading')).toHaveText(defaultTitle);
        await expect(hero.locator('figure img')).toHaveAttribute('src', /\/illustrations\/stitch-aac-closeup\.jpg$/);
        await expect(hero.getByText('Ảnh minh họa')).toBeVisible();
        await expect(intro.getByRole('img', { name: 'Logo Bani Group' })).toBeVisible();
        await expect(hero.getByRole('link', { name: 'Nhận báo giá' })).toHaveAttribute('href', baseURL + '/lien-he');
        await expect(hero.getByRole('link', { name: 'Xem sản phẩm' })).toHaveAttribute('href', '#san-pham');
        await capture(guest, hero, testInfo, 'banner-mac-dinh-1280');
        await guest.setViewportSize({ width: 390, height: 844 });
        await capture(guest, hero, testInfo, 'banner-mac-dinh-390');
        await login(page, 'editor');
        await page.goto(adminPath);
        const banner = page.locator('#sua-banner');
        await expect(banner.getByText('Đang dùng tiêu đề mặc định.')).toBeVisible();
        await banner.getByLabel('Tiêu đề banner', { exact: true }).fill(bannerTitle);
        await banner.getByLabel('Mô tả banner', { exact: true }).fill('Giải pháp vật liệu cho công trình. Nội dung kiểm thử.');
        await banner.getByLabel('Tải ảnh banner', { exact: true }).setInputFiles(imagePath('stitch-aac-closeup.jpg'));
        await banner.getByLabel('Mô tả ảnh banner').fill('Bề mặt gạch bê tông khí chưng áp');
        await banner.getByRole('button', { name: 'Lưu banner' }).click();
        await expect(banner.getByRole('status')).toHaveText('Đã lưu banner.');
        await page.reload();
        await expect(banner.getByLabel('Tiêu đề banner', { exact: true })).toHaveValue(bannerTitle);
        await expect(banner.getByText('stitch-aac-closeup.jpg', { exact: true })).toBeVisible();
        await guest.reload();
        await expect(hero.getByRole('heading')).toHaveText(bannerTitle);
        const image = hero.getByRole('img', { name: 'Bề mặt gạch bê tông khí chưng áp' });
        const src = await image.getAttribute('src');
        expect(src).toMatch(/\/trang-chu\/anh\/banner\/\d+$/);
        expect(await image.evaluate(img => img.complete && img.naturalWidth > 0)).toBe(true);
        for (const width of [1280, 390]) {
            await page.setViewportSize({ width, height: 900 });
            await guest.setViewportSize({ width, height: 900 });
            await capture(page, page.getByRole('listitem').filter({ has: page.getByRole('heading', { name: 'Banner đầu trang' }) }),
                testInfo, 'admin-banner-' + width);
            await capture(guest, hero, testInfo, 'website-banner-' + width);
            expect(await guest.evaluate(() => document.documentElement.scrollWidth === window.innerWidth)).toBe(true);
        }

        await banner.getByLabel('Tiêu đề banner', { exact: true }).fill('Bản thử chưa được lưu');
        await banner.getByLabel('Tải ảnh banner thay thế').setInputFiles({
            name: 'khong-phai-anh.txt', mimeType: 'text/plain', buffer: Buffer.from('fixture'),
        });
        await banner.getByRole('button', { name: 'Lưu banner' }).click();
        await expect(banner.getByText('Chọn ảnh JPG, PNG hoặc WebP.')).toBeVisible();
        await expect(banner.getByLabel('Tiêu đề banner', { exact: true })).toHaveValue('Bản thử chưa được lưu');
        await guest.reload();
        await expect(hero.getByRole('heading')).toHaveText(bannerTitle);
        await expect(image).toHaveAttribute('src', src);

        await banner.getByLabel('Tiêu đề banner', { exact: true }).fill(bannerTitle);
        await banner.getByLabel('Tải ảnh banner thay thế').setInputFiles(imagePath('stitch-aac-installation.jpg'));
        await banner.getByRole('button', { name: 'Lưu banner' }).click();
        await expect(banner.getByRole('status')).toBeVisible();
        await guest.reload();
        await expect(image).not.toHaveAttribute('src', src);
        expect((await guest.request.get(src)).status()).toBe(404);

        await banner.getByLabel('Gỡ ảnh đã tải và trở về ảnh mặc định').check();
        await banner.getByLabel('Tiêu đề banner', { exact: true }).clear();
        await banner.getByLabel('Mô tả banner', { exact: true }).clear();
        await banner.getByRole('button', { name: 'Lưu banner' }).click();
        await expect(banner.getByRole('status')).toBeVisible();
        await guest.reload();
        await expect(hero.getByRole('heading')).toHaveText(defaultTitle);
        await expect(hero.getByText('Ảnh minh họa')).toBeVisible();
    } finally {
        await guest.context().close();
    }
});

test('Admin chuyển Về chúng tôi qua ảnh, video hợp lệ và logo; sales không có quyền lưu', async ({ page, browser, baseURL }, testInfo) => {
    const guest = await guestPage(browser, baseURL);
    try {
        await login(page, 'admin');
        await page.goto(adminPath);
        const about = page.locator('#sua-ve-chung-toi');
        const aboutBlock = page.getByRole('listitem').filter({ has: page.getByRole('heading', { name: 'Về chúng tôi', exact: true }) });
        const publicAbout = guest.locator('#gioi-thieu');
        await expect(aboutBlock.getByRole('link', { name: 'Chỉnh sửa Giới thiệu' })).toHaveAttribute('href', /\/quan-tri\/trang-noi-dung\//);
        await guest.goto('/');
        const summary = await publicAbout.locator('.home-about__summary').innerText();
        await about.getByLabel('Hiển thị bên phải').selectOption('image');
        await about.getByLabel('Tải ảnh giới thiệu', { exact: true }).setInputFiles(imagePath('stitch-alc-panels.jpg'));
        await about.getByLabel('Mô tả ảnh giới thiệu').fill('Tấm bê tông khí chưng áp');
        await about.getByRole('button', { name: 'Lưu khối Về chúng tôi' }).click();
        await expect(about.getByRole('status')).toBeVisible();
        await guest.reload();
        const image = publicAbout.getByRole('img', { name: 'Tấm bê tông khí chưng áp' });
        await expect(image).toBeVisible();
        const photo = await image.getAttribute('src');
        await expect(publicAbout.getByRole('link', { name: 'Xem thêm' })).toHaveAttribute('href', baseURL + '/gioi-thieu');
        await expect(publicAbout.locator('.home-about__summary')).toHaveText(summary);

        await about.getByLabel('Hiển thị bên phải').selectOption('youtube');
        await about.getByLabel('URL video YouTube').fill('https://youtube.com.example.test/watch?v=M7lc1UVf-VE');
        await about.getByRole('button', { name: 'Lưu khối Về chúng tôi' }).click();
        await expect(about.getByText('Nhập đường dẫn tới một video YouTube hợp lệ qua HTTPS.')).toBeVisible();
        await guest.reload();
        await expect(image).toHaveAttribute('src', photo);
        await about.getByLabel('URL video YouTube').fill('https://youtu.be/M7lc1UVf-VE?si=example');
        await about.getByRole('button', { name: 'Lưu khối Về chúng tôi' }).click();
        await expect(about.getByRole('status')).toBeVisible();
        await page.reload();
        await expect(about.getByLabel('Hiển thị bên phải')).toHaveValue('youtube');
        await guest.reload();
        await expect(publicAbout.locator('iframe')).toHaveAttribute('src', 'https://www.youtube-nocookie.com/embed/M7lc1UVf-VE');
        await expect(publicAbout.getByRole('link', { name: 'Mở trên YouTube' })).toHaveAttribute('href', 'https://www.youtube.com/watch?v=M7lc1UVf-VE');
        for (const width of [1280, 390]) {
            await page.setViewportSize({ width, height: 900 });
            await guest.setViewportSize({ width, height: 900 });
            await capture(page, aboutBlock, testInfo, 'admin-video-' + width);
            await expect(publicAbout.frameLocator('iframe').getByText('Khung video thử')).toBeVisible();
            await capture(guest, publicAbout, testInfo, 'website-video-' + width);
            expect(await page.evaluate(() => document.documentElement.scrollWidth === window.innerWidth)).toBe(true);
            expect(await guest.evaluate(() => document.documentElement.scrollWidth === window.innerWidth)).toBe(true);
        }

        await about.getByLabel('Hiển thị bên phải').selectOption('logo');
        await about.getByRole('button', { name: 'Lưu khối Về chúng tôi' }).click();
        await expect(about.getByRole('status')).toBeVisible();
        await guest.reload();
        await expect(publicAbout.getByRole('img', { name: 'Logo Bani Group' })).toBeVisible();
        expect((await guest.request.get(photo)).status()).toBe(404);
        await about.getByLabel('Hiển thị bên phải').selectOption('image');
        await about.getByRole('button', { name: 'Lưu khối Về chúng tôi' }).click();
        await expect(about.getByRole('status')).toBeVisible();
        await guest.reload();
        await expect(image).toHaveAttribute('src', photo);

        await page.getByRole('button', { name: 'Đăng xuất' }).click();
        await login(page, 'sales');
        const csrf = await page.locator('form[action$="/dang-xuat"] input[name="_token"]').getAttribute('value');
        expect((await page.goto(adminPath)).status()).toBe(403);
        for (const action of ['banner', 've-chung-toi']) {
            const response = await page.request.post(adminPath + '/' + action, { form: { _token: csrf } });
            expect(response.status()).toBe(403);
        }
    } finally {
        await guest.context().close();
    }
});
