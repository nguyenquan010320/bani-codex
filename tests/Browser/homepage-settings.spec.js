import { expect, test } from '@playwright/test';
import { openHomeBlock } from './support/homepage.js';
import { fileURLToPath } from 'node:url';

const adminPath = '/quan-tri/trang-chu';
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

test('Editor quản lý đủ ba slide, ảnh theo thiết bị, thứ tự và vòng lặp banner', async ({ page, browser, baseURL }, testInfo) => {
    test.setTimeout(100_000);
    const stableContext = await browser.newContext({ baseURL, reducedMotion: 'reduce' });
    const stable = await stableContext.newPage();
    const initialOrder = ['aac', 'interior', 'art'];
    const newOrder = ['art', 'aac', 'interior'];
    const bannerTitle = 'Bê tông khí chưng áp · Tiêu đề trình đọc màn hình';
    const exampleAlt = 'Ảnh thử nội thất có hai phiên bản';
    const snapshot = async (page, name) => {
        await capture(page, page.locator('[data-home-hero]'), testInfo, name);
    };

    try {
        await stable.goto('/');
        await expect(stable.locator('[data-hero-slide]')).toHaveCount(3);
        expect(await stable.locator('[data-hero-slide]').evaluateAll(slides => slides.map(el => el.dataset.heroSlide))).toEqual(initialOrder);
        await expect(stable.locator('[data-hero-active] img')).toHaveAttribute('src', /\/brand\/banners\/aac-840\.webp$/);
        await expect(stable.locator('.home-hero__copy, .home-hero__bottom')).toHaveCount(0);

        await login(page, 'editor');
        await page.goto(adminPath);
        await openHomeBlock(page, 'Banner đầu trang');
        const banner = page.locator('#sua-banner');
        const slide = slot => banner.locator('[data-banner-slide="' + slot + '"]');
        const getOrder = () => banner.locator('input[name="slide_order[]"]').evaluateAll(inputs => inputs.map(input => input.value));
        await expect(banner.locator('input[type=file]')).toHaveCount(6);
        await expect(banner.getByText('Đang dùng ảnh mặc định', { exact: false })).toHaveCount(6);
        await banner.locator('[name=banner_title]').fill(bannerTitle);
        await slide('interior').getByLabel('Tải ảnh Desktop', { exact: true })
            .setInputFiles('public/brand/banners/interior-wide-1280.webp');
        await slide('interior').getByLabel('Tải ảnh Mobile', { exact: true })
            .setInputFiles('public/brand/banners/interior-840.webp');
        await slide('interior').getByLabel('Mô tả ảnh slide Nội thất').fill(exampleAlt);

        const up = slide('art').getByRole('button', { name: 'Đưa slide Mỹ thuật lên', exact: true });
        await up.press('Enter');
        await up.press('Enter');
        expect(await getOrder()).toEqual(newOrder);
        await expect(up).toBeDisabled();
        await expect(slide('art').getByRole('button', { name: 'Đưa slide Mỹ thuật xuống' })).toBeFocused();

        const save = banner.getByRole('button', { name: 'Lưu banner', exact: true });
        await save.click();
        await expect(banner.getByText('Đã lưu banner.', { exact: true })).toBeVisible();
        await page.reload();
        expect(await getOrder()).toEqual(newOrder);
        await expect(slide('interior').getByLabel('Mô tả ảnh slide Nội thất')).toHaveValue(exampleAlt);
        await expect(slide('interior').getByText(/interior-wide-1280\.webp/)).toBeVisible();
        await expect(slide('interior').getByText(/interior-840\.webp/)).toBeVisible();
        await page.setViewportSize({ width: 1280, height: 900 });
        await capture(page, banner, testInfo, 'admin-ba-slide-1280');
        await page.setViewportSize({ width: 390, height: 844 });
        await capture(page, banner, testInfo, 'admin-ba-slide-390');
        expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBe(390);

        const desktopSrc = await slide('interior').locator('.admin-banner-image--desktop img').getAttribute('src');
        const mobileSrc = await slide('interior').locator('.admin-banner-image--mobile img').getAttribute('src');
        const publicSrc = src => src.replace('/quan-tri/trang-chu/anh/', '/trang-chu/anh/');
        expect(desktopSrc).not.toBe(mobileSrc);
        for (const width of [1280, 390]) {
            const mobile = width === 390;
            const context = await browser.newContext({
                baseURL, reducedMotion: 'no-preference', viewport: { width, height: 844 }, isMobile: mobile, hasTouch: mobile,
            });
            try {
                await context.route('**/*', route =>
                    new URL(route.request().url()).origin === new URL(baseURL).origin ? route.continue() : route.abort());
                const guest = await context.newPage();
                await guest.bringToFront();
                await guest.goto('/', { waitUntil: 'domcontentloaded' });
                const active = guest.locator('[data-hero-active]');
                await expect(guest.locator('#home-title')).toHaveText(bannerTitle);
                await expect(guest.locator('[data-home-hero] a, .home-hero__copy, .home-hero__bottom')).toHaveCount(0);
                const frame = await guest.locator('.home-hero__window').boundingBox();
                expect(frame.x).toBe(0);
                expect(frame.width).toBe(width);
                expect(Math.abs(frame.height - width / (mobile ? 16 / 9 : 3.2))).toBeLessThan(1);
                await expect(active).toHaveAttribute('data-hero-slide', 'art');
                await expect(active).toHaveAttribute('data-hero-slide', 'aac', { timeout: 8000 });
                await expect(active).toHaveAttribute('data-hero-slide', 'interior', { timeout: 8000 });
                const image = active.locator('img');
                await expect(image).toHaveAttribute('alt', exampleAlt);
                await expect.poll(() => image.evaluate(img => img.complete && img.naturalWidth > 0 ? img.currentSrc : ''))
                    .toBe(publicSrc(mobile ? mobileSrc : desktopSrc));
                await expect.poll(() => active.evaluate(el => Math.round(el.getBoundingClientRect().left))).toBe(0);
                await snapshot(guest, 'banner-slide-hai-anh-rieng-' + width);
                await expect(active).toHaveAttribute('data-hero-slide', 'art', { timeout: 8000 });
                expect(await guest.evaluate(() => document.documentElement.scrollWidth)).toBe(width);

                await guest.emulateMedia({ reducedMotion: 'reduce' });
                await guest.waitForTimeout(5200);
                await expect(active).toHaveAttribute('data-hero-slide', 'art');
                await snapshot(guest, 'banner-slide-dau-' + width);
            } finally {
                await context.close();
            }
        }

        await slide('interior').getByLabel('Tải ảnh Desktop', { exact: true }).setInputFiles({
            name: 'khong-phai-anh.txt', mimeType: 'text/plain', buffer: Buffer.from('fixture'),
        });
        await save.click();
        await expect(slide('interior').getByText('Chọn ảnh JPG, PNG hoặc WebP.', { exact: true })).toBeVisible();
        await expect(slide('interior').locator('.admin-banner-image--desktop img')).toHaveAttribute('src', desktopSrc);
        await expect(slide('interior').locator('.admin-banner-image--mobile img')).toHaveAttribute('src', mobileSrc);
        await page.reload();
        expect(await getOrder()).toEqual(newOrder);
        expect((await stable.request.get(publicSrc(desktopSrc))).status()).toBe(200);
        expect((await stable.request.get(publicSrc(mobileSrc))).status()).toBe(200);
    } finally {
        await stableContext.close();
    }
});

test('Admin chuyển Về chúng tôi qua ảnh, video hợp lệ và logo; sales không có quyền lưu', async ({ page, browser, baseURL }, testInfo) => {
    const guest = await guestPage(browser, baseURL);
    try {
        await login(page, 'admin');
        await page.goto(adminPath);
        await openHomeBlock(page, 'Về chúng tôi');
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
