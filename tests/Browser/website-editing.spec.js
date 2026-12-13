import { expect, test } from '@playwright/test';
import { readFile } from 'node:fs/promises';

const news = '/quan-tri/tin-tuc';
const products = '/quan-tri/san-pham';
const groups = '/quan-tri/nhom-san-pham';

async function openAs(page, role) {
    await page.goto('/admin');
    await expect(page).toHaveURL(/\/quan-tri\/dang-nhap$/);
    await page.locator('[name=email]').fill(role + '@bani.test');
    await page.locator('[name=password]').fill(process.env.BANI_BROWSER_TOKEN);
    await page.getByRole('button', { name: 'Đăng nhập', exact: true }).click();
    await page.goto('/admin');
    await expect(page).toHaveURL(/\/quan-tri$/);
}

async function save(page, button, status) {
    await page.getByRole('button', { name: button, exact: true }).click();
    await expect(page.getByRole('status')).toHaveText(status);
}

async function verifyImage(page, image, source) {
    await expect(image).toBeVisible();
    const response = await page.request.get(await image.getAttribute('src'), {
        headers: { Accept: 'image/jpeg' },
    });
    expect(response.ok()).toBe(true);
    expect(await response.body()).toEqual(await readFile(source));
}

for (const { role, letter, width, category } of [
    { role: 'admin', letter: 'E', width: 1280, category: 'Tấm panel ALC' },
    { role: 'editor', letter: 'F', width: 390, category: 'Gạch AAC' },
]) {
    test(role + ' sửa và công bố Tin tức, Sản phẩm; phiên khách thấy đúng dữ liệu', async ({ page, browser, baseURL }) => {
        await page.setViewportSize({ width, height: 900 });
        const guest = await browser.newPage({ baseURL, viewport: { width, height: 900 }, reducedMotion: 'reduce' });
        const slug = 'noi-bat-thu-' + letter.toLowerCase();
        const cover = 'public/illustrations/stitch-alc-panels.jpg';
        const postCover = 'public/illustrations/stitch-fine-art.jpg';
        try {
            await openAs(page, role);
            await page.goto(news);
            await page.getByRole('link', { name: 'Tin tức thử ' + letter, exact: true }).click();
            const articleTitle = 'Tin tức đã chỉnh ' + letter;
            const articleBody = 'Nội dung bài viết sau khi cập nhật ' + letter;
            await page.locator('[name=title]').fill(articleTitle);
            await page.locator('[name=body]').fill(articleBody);
            await page.locator('[name=cover]').setInputFiles(postCover);
            await save(page, 'Lưu nháp', 'Đã lưu nội dung.');
            const articleEdit = page.url();
            await page.getByRole('link', { name: 'Xem trước', exact: true }).click();
            await expect(page.getByRole('heading', { name: articleTitle, exact: true })).toBeVisible();
            await expect(page.getByText(articleBody, { exact: true })).toBeVisible();
            await verifyImage(page, page.locator('main img[src*="/anh/"]').first(), postCover);
            expect((await guest.goto('/tin-tuc/' + slug)).status()).toBe(404);
            await page.goto(articleEdit);
            await save(page, 'Xuất bản', 'Đã xuất bản.');
            await guest.goto('/tin-tuc/' + slug);
            await expect(guest.getByRole('heading', { name: articleTitle, exact: true })).toBeVisible();
            await expect(guest.getByText(articleBody, { exact: true })).toBeVisible();
            await verifyImage(guest, guest.locator('main img[src$="/anh"]').first(), postCover);

            await page.goto(products);
            await page.getByRole('link', { name: 'Sản phẩm thử ' + letter, exact: true }).click();
            const name = 'Sản phẩm đã chỉnh ' + letter;
            const body = 'Nội dung sản phẩm sau khi cập nhật ' + letter;
            const variant = 'Quy cách thử ' + letter;
            const pdf = Buffer.from('%PDF-1.4\n%%EOF\n');
            await page.locator('[name=name]').fill(name);
            await page.getByRole('textbox', { name: 'Nội dung chi tiết' }).fill(body);
            await page.locator('[name=category_id]').selectOption({ label: category });
            await page.locator('[name=cover]').setInputFiles(cover);
            await page.locator('[name=catalogue]').setInputFiles({ name: 'catalogue-thu.pdf', mimeType: 'application/pdf', buffer: pdf });
            await page.getByRole('button', { name: 'Thêm quy cách' }).click();
            await page.locator('#variants input[name$="[label]"]').fill(variant);
            await page.locator('#variants input[name$="[unit]"]').fill('tấm');
            await save(page, 'Lưu nháp', 'Đã lưu sản phẩm.');
            await page.reload();
            await expect(page.locator('[name=name]')).toHaveValue(name);
            await expect(page.getByRole('textbox', { name: 'Nội dung chi tiết' })).toHaveText(body);
            await expect(page.locator('[name=category_id] option:checked')).toHaveText(category);
            await expect(page.locator('#variants input[name$="[label]"]')).toHaveValue(variant);
            await expect(page.getByText('catalogue-thu.pdf', { exact: true })).toBeVisible();
            await expect(page.getByText('stitch-alc-panels.jpg', { exact: true })).toBeVisible();
            const productEdit = page.url();
            await page.getByRole('link', { name: 'Xem trước', exact: true }).click();
            await expect(page.getByRole('heading', { name, exact: true })).toBeVisible();
            expect((await guest.goto('/san-pham/' + slug)).status()).toBe(404);
            await page.goto(productEdit);
            await save(page, 'Xuất bản', 'Đã xuất bản sản phẩm.');

            const categorySlug = role === 'admin' ? 'tam-panel-alc' : 'gach-aac';
            await guest.goto('/san-pham/nhom/' + categorySlug);
            await expect(guest.getByRole('heading', { name, exact: true })).toBeVisible();
            await guest.getByRole('link', { name: 'Xem chi tiết ' + name, exact: true }).click();
            await expect(guest).toHaveURL(new RegExp('/san-pham/' + slug + '$'));
            await expect(guest.getByText(body, { exact: true })).toBeVisible();
            await verifyImage(guest, guest.locator('.product-detail__cover img'), cover);
            const download = await guest.request.get(await guest.getByRole('link', { name: 'Tải catalogue PDF' }).getAttribute('href'));
            expect(download.headers()['content-type']).toContain('application/pdf');
            expect(await download.body()).toEqual(pdf);
            await guest.locator('#product-detail-variant').selectOption({ label: variant });
            await guest.getByRole('button', { name: 'Nhận báo giá quy cách đã chọn' }).click();
            await expect(guest).toHaveURL(/\/bao-gia\?product_id=\d+&product_variant_id=\d+$/);
            await expect(guest.locator('#quote-selected-product')).toHaveValue(name);
            await expect(guest.locator('#field-product_variant_id option:checked')).toContainText(variant);
        } finally {
            await guest.close();
        }
    });
}

test('Admin đổi tên nhóm: danh mục và hai menu cập nhật, URL cũ giữ nguyên; Editor không có quyền', async ({ page, browser, baseURL }) => {
    const editor = await browser.newPage({ baseURL });
    const guest = await browser.newPage({ baseURL, reducedMotion: 'reduce', viewport: { width: 1280, height: 900 } });
    const oldUrl = '/san-pham/nhom/gach-aac';
    try {
        await openAs(page, 'admin');
        await page.goto(groups);
        const original = page.locator('form').filter({ has: page.locator('input[name=slug][value="gach-aac"]') });
        const action = await original.getAttribute('action');
        await original.locator('[name=name]').fill('Gạch AAC đã đổi tên');
        await original.getByRole('button', { name: 'Lưu nhóm' }).click();
        await expect(page.getByRole('status')).toHaveText('Đã lưu nhóm sản phẩm.');
        await page.reload();
        await expect(page.getByRole('heading', { name: 'Gạch AAC đã đổi tên', exact: true })).toBeVisible();
        expect((await guest.goto(oldUrl)).status()).toBe(200);
        await expect(guest.getByRole('heading', { name: 'Gạch AAC đã đổi tên', exact: true })).toBeVisible();
        await guest.getByRole('button', { name: 'Menu con Sản phẩm', exact: true }).hover();
        const desktop = guest.locator('#menu-desktop-catalogue a');
        await expect(desktop).toHaveCount(8);
        await expect(desktop.first()).toHaveText('Gạch AAC đã đổi tên');
        await expect(desktop.first()).toHaveAttribute('href', baseURL + oldUrl);
        await guest.setViewportSize({ width: 390, height: 844 });
        await guest.reload();
        await guest.getByRole('button', { name: 'Mở menu điều hướng', exact: true }).click();
        await guest.getByRole('navigation', { name: 'Điều hướng di động' }).getByRole('button', { name: 'Sản phẩm', exact: true }).click();
        const mobile = guest.locator('#menu-mobile-catalogue a');
        await expect(mobile).toHaveCount(9);
        await expect(mobile.nth(1)).toHaveText('Gạch AAC đã đổi tên');
        await expect(mobile.nth(1)).toHaveAttribute('href', baseURL + oldUrl);
        await openAs(editor, 'editor');
        await expect(editor.getByRole('navigation', { name: 'Điều hướng quản trị' }).getByText('Nhóm sản phẩm')).toHaveCount(0);
        expect((await editor.goto(groups)).status()).toBe(403);
        const token = await editor.context().request.get('/quan-tri');
        const html = await token.text();
        const csrf = html.match(/name="_token" value="([^"]+)"/)[1];
        const denied = await editor.request.post(action, { form: { _token: csrf, name: 'Không được lưu', slug: 'gach-aac' } });
        expect(denied.status()).toBe(403);
    } finally {
        await editor.close();
        await guest.close();
    }
});

test('Trang chủ hiển thị công trình thật theo ngày công bố và trang Dự án vẫn lọc theo lĩnh vực', async ({ page, browser, baseURL }) => {
    test.setTimeout(90_000);
    const guest = await browser.newPage({ baseURL, reducedMotion: 'reduce' });
    const areas = [
        ['Bê tông khí chưng áp', 'be-tong-khi-chung-ap'],
        ['Nội thất & kiến trúc', 'noi-that-kien-truc'],
        ['Mỹ thuật', 'my-thuat'],
        ['Bất động sản', 'bat-dong-san'],
        ['Lĩnh vực thứ năm', 'linh-vuc-mo-rong-5'],
        ['Lĩnh vực thứ sáu', 'linh-vuc-mo-rong-6'],
    ];
    const names = areas.slice(0, 4).map(([name]) => name);
    const cover = 'public/illustrations/stitch-interior.jpg';
    const publicCards = guest.locator('#du-an .home-project-card');
    try {
        await guest.goto('/');
        const existingProjects = await publicCards.locator('h3').allTextContents();
        await openAs(page, 'editor');
        for (const [index, [name, slug]] of areas.entries()) {
            const number = index + 1;
            if (number > 4) {
                await page.goto('/quan-tri/linh-vuc/tao');
                await page.locator('[name=name]').fill(name);
                await page.locator('[name=slug]').fill(slug);
                await page.locator('[name=summary]').fill('Lĩnh vực thử để kiểm tra nội dung Trang chủ.');
                await page.getByRole('textbox', { name: 'Nội dung chi tiết' }).fill('Nội dung dùng riêng cho kiểm thử.');
                await save(page, 'Lưu nháp', 'Đã lưu nội dung.');
                await save(page, 'Xuất bản', 'Đã xuất bản.');
            }
            await page.goto('/quan-tri/du-an/tao');
            await page.locator('[name=title]').fill('Dự án mở rộng ' + number);
            await page.locator('[name=slug]').fill('du-an-mo-rong-' + number);
            await page.locator('[name=summary]').fill('Dự án dùng riêng cho kiểm thử.');
            await page.locator('[name=bani_scope]').fill('Nội dung dự án thử.');
            await page.getByLabel(name + ' ·', { exact: false }).check();
            await page.locator('input[name="images[]"]').setInputFiles(cover);
            await save(page, 'Lưu nháp', 'Đã lưu nội dung.');
            if (number !== 4) await save(page, 'Xuất bản', 'Đã xuất bản.');
        }
        await page.goto('/quan-tri/linh-vuc');
        for (const [name] of areas.slice(4)) await expect(page.getByRole('link', { name, exact: true })).toBeVisible();
        await page.goto('/quan-tri/du-an');
        for (const number of [5, 6]) await expect(page.getByRole('link', { name: 'Dự án mở rộng ' + number, exact: true })).toBeVisible();

        for (const width of [1280, 390]) {
            await guest.setViewportSize({ width, height: 844 });
            await guest.goto('/');
            const menuId = width === 390 ? '#menu-mobile-areas' : '#menu-desktop-areas';
            expect(await guest.locator(menuId + ' a').allTextContents()).toEqual(names);
            const newProjects = [6, 5, 3, 2, 1].map(number => 'Dự án mở rộng ' + number);
            await expect(publicCards.locator('h3')).toHaveText([...newProjects, ...existingProjects].slice(0, 8));
            await expect(publicCards.getByText('Dự án mở rộng 4', { exact: true })).toHaveCount(0);
            expect(await guest.evaluate(() => document.documentElement.scrollWidth === window.innerWidth)).toBe(true);
            const card = publicCards.first();
            const url = baseURL + '/du-an/du-an-mo-rong-6';
            const link = card.getByRole('link', { name: 'Dự án mở rộng 6', exact: true });
            await expect(link).toHaveAttribute('href', url);
            await verifyImage(guest, card.locator('img'), cover);
            await link.click();
            await expect(guest).toHaveURL(url);

            const filter = baseURL + '/du-an?linh_vuc=noi-that-kien-truc';
            await guest.goto(filter);
            await expect(guest.locator('main a[aria-current="true"]')).toHaveAttribute('href', filter);
            await expect(guest.getByText('Dự án mở rộng 2', { exact: true })).toBeVisible();
            await expect(guest.getByText('Dự án mở rộng 6', { exact: true })).toHaveCount(0);
        }
    } finally {
        await guest.close();
    }
});
