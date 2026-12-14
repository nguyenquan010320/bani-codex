import { expect, test } from '@playwright/test';
import { openHomeBlock } from './support/homepage.js';

const settings = '/quan-tri/trang-chu';
const sections = [
    ['san-pham', 'Sản phẩm', 'Sản phẩm nổi bật'],
    ['du-an', 'Dự án', 'Dự án tiêu biểu'],
    ['tin-tuc', 'Tin tức', 'Tin tức nổi bật'],
];
const title = (label, letter) => label + ' thử ' + letter;

async function login(page, role) {
    await page.goto('/quan-tri/dang-nhap');
    await page.locator('input[name=email]').fill(role + '@bani.test');
    await page.locator('input[name=password]').fill(process.env.BANI_BROWSER_TOKEN);
    await page.getByRole('button', { name: 'Đăng nhập', exact: true }).click();
    await expect(page.getByRole('navigation', { name: 'Điều hướng quản trị' })).toBeVisible();
    return page.locator('form[action$="/dang-xuat"] input[name="_token"]').getAttribute('value');
}

test('Sắp xếp nội dung nổi bật, tự điền, loại mục ẩn và giữ đúng quyền lưu', async ({ page, browser, baseURL }, testInfo) => {
    test.setTimeout(90_000);
    const origin = new URL(baseURL).origin;
    const guestContext = await browser.newContext({ baseURL, reducedMotion: 'reduce' });
    await guestContext.route('**/*', route => new URL(route.request().url()).origin === origin ? route.continue() : route.abort());
    const guest = await guestContext.newPage();
    const active = new Map();
    const csrf = await login(page, 'admin');
    const action = (href, name) => page.request.post(href.replace(/\/sua$/, '/' + name), {
        form: { _token: csrf }, maxRedirects: 0,
    });
    const formFor = key => page.locator('#noi-bat-' + key);
    const save = async form => {
        await form.getByRole('button', { name: 'Lưu thứ tự nổi bật' }).click();
        await expect(form.getByRole('status')).toHaveText('Đã lưu thứ tự nổi bật.');
    };
    const verify = async (key, label, letters) => {
        await expect(guest.locator('#' + key + ' h3')).toHaveText(letters.map(letter => title(label, letter)));
    };

    try {
        for (const [key, label] of sections) {
            await page.goto('/quan-tri/' + key);
            for (const letter of ['A', 'B', 'C', 'D']) {
                const href = await page.getByRole('link', { name: title(label, letter), exact: true }).getAttribute('href');
                expect((await action(href, 'xuat-ban')).status()).toBe(303);
                active.set(key + letter, href);
            }
        }

        await guest.goto('/');
        for (const [key, label] of sections) {
            await verify(key, label, key === 'san-pham' ? ['D', 'C', 'B'] : ['D', 'C', 'B', 'A']);
        }
        const originalBanner = await guest.locator('[data-hero-slide]').first().locator('picture.home-hero__visual > img').getAttribute('src');

        await page.goto(settings);
        for (const [key, label, blockTitle] of sections) {
            await openHomeBlock(page, blockTitle);
            const form = formFor(key);
            await form.getByLabel('Ưu tiên 1', { exact: true }).selectOption({ label: title(label, 'A') });
            await form.getByLabel('Ưu tiên 2', { exact: true }).selectOption({ label: title(label, 'B') });
            await save(form);
            await form.getByRole('button', { name: 'Đưa ưu tiên 2 lên một vị trí' }).click();
            await save(form);
            await page.reload();
            await expect(form.getByLabel('Ưu tiên 1', { exact: true }).locator('option:checked')).toHaveText(title(label, 'B'));
            await expect(form.getByLabel('Ưu tiên 2', { exact: true }).locator('option:checked')).toHaveText(title(label, 'A'));
            await expect(form.getByLabel('Ưu tiên 3', { exact: true })).toHaveValue('');
        }
        await expect(page.getByRole('link', { name: 'Xem khối trên trang chủ' })).toHaveAttribute('href', origin + '/#tin-tuc');
        await guest.reload();
        for (const [key, label] of sections) {
            await verify(key, label, key === 'san-pham' ? ['B', 'A', 'D'] : ['B', 'A', 'D', 'C']);
        }
        await expect(guest.locator('[data-hero-slide]').first().locator('picture.home-hero__visual > img')).toHaveAttribute('src', originalBanner);

        for (const width of [1280, 390]) {
            await guest.setViewportSize({ width, height: 900 });
            await guest.evaluate(() => document.fonts.ready);
            for (const [key] of sections) {
                const block = guest.locator('#' + key);
                await block.scrollIntoViewIfNeeded();
                await expect(block.locator('h3').first()).toBeVisible();
                await expect.poll(() => block.locator('img').evaluateAll(images =>
                    images.every(image => image.complete && image.naturalWidth > 0))).toBe(true);
            }
            const projects = guest.locator('#du-an .home-project-card');
            const projectColumns = await projects.evaluateAll(cards => new Set(cards.map(card => card.getBoundingClientRect().left)).size);
            expect(projectColumns).toBe(width === 390 ? 2 : 4);
            const featuredProject = projects.first();
            const projectLink = featuredProject.getByRole('link');
            await expect(projectLink).toHaveCount(1);
            const projectUrl = await projectLink.getAttribute('href');
            await featuredProject.locator('img').click();
            await expect(guest).toHaveURL(projectUrl);
            await guest.goBack();
            await featuredProject.locator('h3').click();
            await expect(guest).toHaveURL(projectUrl);
            await guest.goBack();

            const news = guest.locator('#tin-tuc .home-news-card');
            await expect(news.locator('h3')).toHaveText(['B', 'A', 'D', 'C'].map(letter => title('Tin tức', letter)));
            const columns = await news.evaluateAll(cards => new Set(cards.map(card => card.getBoundingClientRect().left)).size);
            expect(columns).toBe(1);
            await expect(guest.locator('#tin-tuc .home-news__all')).toHaveAttribute('href', origin + '/tin-tuc');
            expect(await guest.evaluate(() => document.documentElement.scrollWidth === window.innerWidth)).toBe(true);
            await guest.evaluate(() => window.scrollTo({ top: 0, behavior: 'instant' }));
            const image = testInfo.outputPath('trang-chu-noi-bat-' + width + '.png');
            await guest.screenshot({ path: image, fullPage: true, animations: 'disabled' });
            await testInfo.attach('Trang chủ ' + width, { path: image, contentType: 'image/png' });

            for (const card of await news.all()) {
                const link = card.getByRole('link');
                await expect(link).toHaveCount(1);
                const titleUrl = await link.getAttribute('href');
                await card.locator('img').click();
                await expect(guest).toHaveURL(titleUrl);
                await guest.goBack();
                await card.locator('.home-news-card__summary').click();
                await expect(guest).toHaveURL(titleUrl);
                await guest.goBack();
            }
        }

        await page.goto('/quan-tri/nhom-san-pham');
        const category = page.getByRole('heading', { name: 'Nhóm nổi bật cần ẩn' }).locator('xpath=following-sibling::form[1]');
        await category.getByLabel('Hiển thị nhóm').uncheck();
        await category.getByRole('button', { name: 'Lưu nhóm' }).click();
        await category.getByRole('button', { name: 'Xác nhận ẩn nhóm' }).click();
        await expect(page.getByRole('status')).toHaveText('Đã lưu nhóm sản phẩm.');
        for (const slot of ['du-anA', 'tin-tucB']) {
            expect((await action(active.get(slot), 'an')).status()).toBe(303);
            active.delete(slot);
        }

        await guest.reload();
        await verify('san-pham', 'Sản phẩm', ['B', 'D', 'C']);
        await verify('du-an', 'Dự án', ['B', 'D', 'C']);
        await verify('tin-tuc', 'Tin tức', ['A', 'D', 'C']);

        await page.goto(settings);
        await expect(formFor('san-pham').getByLabel('Ưu tiên 2').locator('option:checked')).toHaveText('Sản phẩm thử A · Không còn công khai');
        await expect(formFor('du-an').getByLabel('Ưu tiên 2').locator('option:checked')).toHaveText('Dự án thử A · Không còn công khai');
        await expect(formFor('tin-tuc').getByLabel('Ưu tiên 1').locator('option:checked')).toHaveText('Tin tức thử B · Không còn công khai');
        for (const [key, , blockTitle] of sections) {
            await openHomeBlock(page, blockTitle);
            const form = formFor(key);
            for (const select of await form.locator('select').all()) await select.selectOption('');
            await save(form);
        }
        await guest.reload();
        await verify('san-pham', 'Sản phẩm', ['D', 'C', 'B']);
        await verify('du-an', 'Dự án', ['D', 'C', 'B']);
        await verify('tin-tuc', 'Tin tức', ['D', 'C', 'A']);

        for (const letter of ['B', 'C']) {
            expect((await action(active.get('du-an' + letter), 'an')).status()).toBe(303);
            active.delete('du-an' + letter);
        }
        await guest.reload();
        const projectBlock = guest.locator('#du-an');
        for (const width of [1280, 390]) {
            await guest.setViewportSize({ width, height: 844 });
            await verify('du-an', 'Dự án', ['D']);
            await expect(projectBlock.getByText('Chưa có dự án được công bố.')).toHaveCount(0);
            expect(await guest.evaluate(() => document.documentElement.scrollWidth === window.innerWidth)).toBe(true);
        }
        expect((await action(active.get('du-anD'), 'an')).status()).toBe(303);
        active.delete('du-anD');
        await guest.reload();
        for (const width of [1280, 390]) {
            await guest.setViewportSize({ width, height: 844 });
            await expect(projectBlock.locator('.home-project-card')).toHaveCount(0);
            await expect(projectBlock.getByText('Chưa có dự án được công bố.')).toBeVisible();
            await expect(projectBlock.getByRole('link', { name: 'Xem trang dự án' })).toHaveAttribute('href', origin + '/du-an');
            expect(await guest.evaluate(() => document.documentElement.scrollWidth === window.innerWidth)).toBe(true);
        }

        const sales = await browser.newPage({ baseURL });
        try {
            const token = await login(sales, 'sales');
            for (const [key] of sections) {
                const response = await sales.request.post(settings + '/noi-bat/' + key, { form: { _token: token } });
                expect(response.status()).toBe(403);
            }
        } finally {
            await sales.close();
        }
    } finally {
        for (const href of active.values()) await action(href, 'an');
        await guestContext.close();
    }
});
