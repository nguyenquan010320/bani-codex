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
            await page.locator('[name=body]').fill(body);
            await page.locator('[name=category_id]').selectOption({ label: category });
            await page.locator('[name=cover]').setInputFiles(cover);
            await page.locator('[name=catalogue]').setInputFiles({ name: 'catalogue-thu.pdf', mimeType: 'application/pdf', buffer: pdf });
            await page.getByRole('button', { name: 'Thêm quy cách' }).click();
            await page.locator('#variants input[name$="[label]"]').fill(variant);
            await page.locator('#variants input[name$="[unit]"]').fill('tấm');
            await save(page, 'Lưu nháp', 'Đã lưu sản phẩm.');
            await page.reload();
            await expect(page.locator('[name=name]')).toHaveValue(name);
            await expect(page.locator('[name=body]')).toHaveValue(body);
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


test('Lĩnh vực thứ 5 và 6 xuất hiện trên Trang chủ sau khi dự án được công bố', async ({ page, browser, baseURL }) => {
    test.setTimeout(90_000);
    const guest = await browser.newPage({ baseURL, reducedMotion: 'reduce' });
    const areas = '/quan-tri/linh-vuc';
    const projects = '/quan-tri/du-an';
    const names = [
        'Bê tông khí chưng áp', 'Nội thất & kiến trúc', 'Mỹ thuật', 'Bất động sản',
        'Lĩnh vực thứ năm', 'Lĩnh vực thứ sáu',
    ];
    const cover = 'public/illustrations/stitch-interior.jpg';
    const alternative = 'public/illustrations/stitch-aac-installation.jpg';
    const edits = [];
    const publicCards = guest.locator('#du-an .home-item--project');
    try {
        await openAs(page, 'editor');
        for (let index = 0; index < names.length; index++) {
            const number = index + 1;
            const areaSlug = 'linh-vuc-mo-rong-' + number;
            if (number > 4) {
                await page.goto(areas);
                await page.getByRole('link', { name: 'Tạo nội dung' }).click();
                await page.locator('[name=name]').fill(names[index]);
                await page.locator('[name=slug]').fill(areaSlug);
                await page.locator('[name=sort_order]').fill(String(100 + number));
                await page.locator('[name=summary]').fill('Lĩnh vực thử để kiểm tra nội dung Trang chủ.');
                await page.locator('[name=body]').fill('Nội dung dùng riêng cho kiểm thử.');
                await save(page, 'Lưu nháp', 'Đã lưu nội dung.');
                edits[index] = { area: page.url() };
                await save(page, 'Xuất bản', 'Đã xuất bản.');
            }
            await page.goto(projects);
            await page.getByRole('link', { name: 'Tạo nội dung' }).click();
            await page.locator('[name=title]').fill('Dự án mở rộng ' + number);
            await page.locator('[name=slug]').fill('du-an-mo-rong-' + number);
            await page.locator('[name=summary]').fill('Dự án dùng riêng cho kiểm thử.');
            await page.locator('[name=bani_scope]').fill('Nội dung dự án thử.');
            await page.getByLabel(names[index] + ' ·', { exact: false }).check();
            await page.locator('input[name="images[]"]').setInputFiles(number === 6 ? [cover, alternative] : cover);
            await save(page, 'Lưu nháp', 'Đã lưu nội dung.');
            if (number > 4) {
                edits[index].project = page.url();
                await guest.goto('/');
                await expect(publicCards).toHaveCount(number - 1);
                await expect(publicCards.getByRole('link', { name: 'Dự án mở rộng ' + number, exact: true })).toHaveCount(0);
            }
            if (number === 6) {
                await page.locator('[name=cover_image_id]').selectOption({ label: '2. stitch-aac-installation.jpg' });
                await save(page, 'Lưu nháp', 'Đã lưu nội dung.');
            }
            await save(page, 'Xuất bản', 'Đã xuất bản.');
        }

        for (const width of [1280, 390]) {
            await guest.setViewportSize({ width, height: 844 });
            await guest.goto('/');
            await expect(publicCards).toHaveCount(6);
            await expect(publicCards.locator('.home-kicker')).toHaveText(names);
            expect(await guest.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth)).toBe(true);
            const first = await publicCards.first().boundingBox();
            const fourth = await publicCards.nth(3).boundingBox();
            expect(fourth.x).toBeCloseTo(first.x, 0);
            expect(fourth.y).toBeGreaterThan(first.y);
            for (const number of [5, 6]) {
                const slug = 'linh-vuc-mo-rong-' + number;
                const title = 'Dự án mở rộng ' + number;
                const card = publicCards.filter({ has: guest.getByRole('link', { name: title, exact: true }) });
                const link = card.getByRole('link', { name: title, exact: true });
                await verifyImage(guest, card.locator('img'), number === 6 ? alternative : cover);
                await link.click();
                await expect(guest).toHaveURL(baseURL + '/du-an?linh_vuc=' + slug);
                await expect(guest.getByText('Dự án mở rộng ' + number, { exact: true })).toBeVisible();
                await expect(guest.getByText('Dự án mở rộng 1', { exact: true })).toHaveCount(0);
                await guest.goto('/');
            }
        }

        await page.goto(edits[4].project);
        await save(page, 'Ẩn nội dung', 'Đã ẩn nội dung.');
        await guest.reload();
        await expect(publicCards).toHaveCount(5);
        await expect(publicCards.getByText(names[4], { exact: true })).toHaveCount(0);
        await page.goto(edits[5].area);
        await save(page, 'Ẩn nội dung', 'Đã ẩn nội dung.');
        await guest.reload();
        await expect(publicCards).toHaveCount(4);
        await expect(publicCards.getByText(names[5], { exact: true })).toHaveCount(0);
    } finally {
        await guest.close();
    }
});
