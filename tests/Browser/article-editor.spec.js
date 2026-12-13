import { expect, test } from '@playwright/test';

const caption = 'Ảnh minh họa bố cục bài viết';
const imagePath = 'public/illustrations/stitch-aac-closeup.jpg';

for (const article of [
    { name: 'Giới thiệu', admin: '/quan-tri/trang-noi-dung', public: '/gioi-thieu' },
    { name: 'Lĩnh vực mới', admin: '/quan-tri/linh-vuc', public: '/linh-vuc/linh-vuc-bai-viet-thu' },
    { name: 'Sản phẩm', admin: '/quan-tri/san-pham', public: '/san-pham/san-pham-bai-viet-thu' },
]) {
    test('Soạn trực quan, xem trước và xuất bản '+article.name, async ({ page, browser, baseURL }, testInfo) => {
        test.setTimeout(65_000);
        const product = article.name === 'Sản phẩm';
        const about = article.name === 'Giới thiệu';
        const title = 'Bài viết thử '+article.name;
        const guest = await browser.newContext({ baseURL, reducedMotion: 'reduce' });
        const publicPage = await guest.newPage();
        try {
            await page.goto('/quan-tri/dang-nhap');
            await page.locator('[name=email]').fill('editor@bani.test');
            await page.locator('[name=password]').fill(process.env.BANI_BROWSER_TOKEN);
            await page.getByRole('button', { name: 'Đăng nhập', exact: true }).click();
            const create = await page.goto(article.admin+'/tao');
            if (about && create.status() === 404) {
                await page.goto(article.admin);
                await page.locator('.admin-row a').first().click();
                const hide = page.getByRole('button', { name: 'Ẩn nội dung', exact: true });
                if (await hide.isVisible()) await hide.click();
            }

            const form = page.locator('form').filter({ has: page.locator('[data-project-editor]') });
            await form.locator(about ? '[name=title]' : '[name=name]').fill(title);
            if (!about) {
                await form.locator('[name=slug]').fill(article.public.split('/').at(-1));
                await form.locator('[name=summary]').fill('Tóm tắt bài viết minh họa.');
            }
            if (product) {
                await form.locator('[name=category_id]').selectOption({ index: 1 });
            }
            const content = page.getByRole('textbox', { name: 'Nội dung chi tiết' });
            const button = name => page.getByRole('button', { name, exact: true });
            await content.fill('Mở đầu bài viết');
            await content.press('Home');
            await content.press('Shift+End');
            for (const format of ['Đậm','Nghiêng','Gạch chân']) await button(format).click();
            await content.press('End');
            await content.press('Shift+Enter');
            await page.keyboard.insertText('Dòng tiếp theo trong đoạn');
            await content.press('Enter');
            await page.keyboard.insertText('Cách bố trí nội dung');
            await button('Tiêu đề phụ').click();
            await content.press('End');
            await content.press('Enter');
            const chooser = page.waitForEvent('filechooser');
            await button('Chèn ảnh mới').click();
            await (await chooser).setFiles(imagePath);
            await content.getByLabel('Chú thích ảnh').fill(caption);
            await content.press('Control+End');
            await button('Danh sách gạch đầu dòng').click();
            await page.keyboard.insertText('Chuẩn bị thông tin');
            await content.press('Enter');
            await page.keyboard.insertText('Đối chiếu dữ liệu');
            await content.press('Enter');
            await content.press('Enter');
            await button('Danh sách đánh số').click();
            await page.keyboard.insertText('Xem trước bài viết');

            await form.getByRole('button', { name: /Lưu (nháp|thay đổi)/ }).click();
            await expect(page.getByRole('status')).toContainText('Đã lưu');
            const edit = page.url();
            await page.reload();
            await expect(content.locator('h2')).toHaveText('Cách bố trí nội dung');
            await expect(content.getByLabel('Chú thích ảnh')).toHaveValue(caption);
            await content.getByLabel('Chú thích ảnh').fill(caption+' đã sửa');
            await form.getByRole('button', { name: /Lưu (nháp|thay đổi)/ }).click();
            await expect(page.getByRole('status')).toContainText('Đã lưu');

            for (const width of [1280,390]) {
                await page.setViewportSize({ width, height: 844 });
                await expect(content.getByLabel('Chú thích ảnh')).toHaveValue(caption+' đã sửa');
                expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBe(width);
                await page.locator('[data-project-editor]').screenshot({ path: testInfo.outputPath('trinh-soan-'+width+'.png') });
            }
            await page.getByRole('link', { name: 'Xem trước', exact: true }).click();
            const privateImage = page.locator('main .prose figure img');
            const privateUrl = await privateImage.getAttribute('src');
            expect(new URL(privateUrl).pathname).toMatch(/^\/quan-tri\//);
            expect((await page.request.get(privateUrl)).status()).toBe(200);
            expect((await guest.request.get(privateUrl,{maxRedirects:0})).status()).toBe(302);
            const file = privateUrl.split('/').at(-1);
            const imageUrl = article.public+'/anh-noi-dung/'+file;
            expect((await guest.request.get(imageUrl)).status()).toBe(404);
            await publicPage.goto(article.public);
            await expect(publicPage.getByRole('heading', { name: title, exact: true })).toHaveCount(0);
            await page.goto(edit);
            await button('Xuất bản').click();
            await expect(page.getByRole('status')).toContainText('Đã xuất bản');

            for (const width of [1280,390]) {
                await publicPage.setViewportSize({ width, height: 844 });
                await publicPage.goto(article.public);
                const body = publicPage.locator('main .prose').filter({hasText:'Cách bố trí nội dung'});
                await expect(body.locator('h2')).toHaveText('Cách bố trí nội dung');
                const opener = body.locator('p').filter({hasText:'Dòng tiếp theo trong đoạn'});
                await expect(opener).toContainText('Mở đầu bài viết');
                await expect(opener.locator('br')).toHaveCount(1);
                for (const selector of ['b, strong','i, em','u']) {
                    await expect(opener.locator(selector).first()).toContainText('Mở đầu bài viết');
                }
                await expect(body.locator('ul li')).toHaveText(['Chuẩn bị thông tin','Đối chiếu dữ liệu']);
                await expect(body.locator('ol li')).toHaveText(['Xem trước bài viết']);
                await expect(body.locator('figure figcaption')).toHaveText(caption+' đã sửa');
                const image = body.locator('figure img');
                await expect(image).toHaveAttribute('src',baseURL+imageUrl);
                await image.scrollIntoViewIfNeeded();
                await expect.poll(() => image.evaluate(el => el.naturalWidth)).toBeGreaterThan(0);
                expect(await publicPage.evaluate(() => document.documentElement.scrollWidth)).toBe(width);
                await body.screenshot({ path: testInfo.outputPath('bai-viet-'+width+'.png') });
            }
        } finally {
            await guest.close();
        }
    });
}
