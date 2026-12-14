import { expect } from '@playwright/test';
import { test, articleField as surface } from './support/article.js';
import { readFileSync } from 'node:fs';

const photo = 'public/illustrations/stitch-aac-closeup.jpg';
const other = 'public/illustrations/stitch-aac-installation.jpg';
const button = (page, name) => page.getByRole('button', { name, exact: true });

async function paste(page, html, text = 'Văn bản dự phòng') {
    await page.context().grantPermissions(['clipboard-read', 'clipboard-write']);
    await page.evaluate(async ({ html, text }) => {
        const types = { 'text/plain': new Blob([text], { type: 'text/plain' }) };
        if (html) types['text/html'] = new Blob([html], { type: 'text/html' });
        await navigator.clipboard.write([new ClipboardItem(types)]);
    }, { html, text });
    await page.keyboard.press('Control+v');
}

async function checkArticle(body, editing = false) {
    await expect(body.locator('h3')).toHaveText('Vật liệu cho công trình');
    const lines = body.locator('p').filter({ hasText: 'Dòng thứ nhất' });
    await expect(lines.locator('br')).toHaveCount(1);
    await expect(lines).toContainText('Dòng thứ hai');
    await expect(body.locator('p').filter({ hasText: 'Đoạn mới' })).toHaveCount(1);
    const longParagraph = body.locator('p').filter({ hasText: 'Kiểm tra đoạn văn dài' });
    if (await longParagraph.count()) {
        await expect(longParagraph).toContainText('Phần kết của đoạn văn dài.');
        const line = await longParagraph.evaluate(element => {
            const style = getComputedStyle(element);
            return {
                height: element.getBoundingClientRect().height,
                lineHeight: parseFloat(style.lineHeight),
                margin: parseFloat(style.marginBottom),
                width: element.getBoundingClientRect().width,
                scrollWidth: element.scrollWidth,
            };
        });
        expect(line.height).toBeGreaterThan(line.lineHeight);
        expect(line.margin).toBeGreaterThan(0);
        expect(line.scrollWidth - line.width).toBeLessThanOrEqual(1);
    }
    const phrase = body.locator('strong em u');
    await expect(phrase).toHaveText('Định dạng kết hợp');
    await expect(phrase).toHaveCSS('font-family', 'Georgia');
    await expect(phrase).toHaveCSS('font-size', '20px');
    await expect(phrase).toHaveCSS('color', 'rgb(29, 78, 216)');
    await expect(body.locator('figure img')).toHaveCount(2);
    const tags = await body.evaluate(el => [...el.children].map(n => n.tagName));
    expect(tags.slice(0, 6)).toEqual(['H3', 'P', 'FIGURE', 'P', 'FIGURE', 'P']);
    if (editing) {
        await expect(body.getByLabel('Chú thích ảnh').first()).toHaveValue('Hình thứ nhất');
        await expect(body.getByLabel('Chú thích ảnh').last()).toHaveValue('Hình thứ hai');
    } else {
        await expect(body.locator('figcaption')).toHaveText(['Hình thứ nhất', 'Hình thứ hai']);
    }
}

for (const section of ['trang-noi-dung', 'linh-vuc', 'san-pham']) {
    test('Dán HTML, thay ảnh thiếu và đổi định dạng sau khi dán · ' + section, async ({ page, browser, baseURL }, info) => {
        test.setTimeout(55000);
        const errors = [];
        page.on('pageerror', error => errors.push(error.message));
        const about = section === 'trang-noi-dung';
        const url = about ? '/gioi-thieu' : '/' + section + '/thu-dinh-dang';
        const admin = '/quan-tri/' + section;
        await page.goto(admin);
        const current = page.locator('.admin-row a').first();
        if (about && await current.isVisible()) {
            await current.click();
            if (await button(page, 'Ẩn nội dung').isVisible()) await button(page, 'Ẩn nội dung').click();
        } else await page.goto(admin + '/tao');
        const form = page.locator('form.editor-form');
        await form.locator(about ? '[name=title]' : '[name=name]').fill('Bài thử định dạng ' + section);
        if (!about) {
            await form.locator('[name=slug]').fill('thu-dinh-dang');
            await form.locator('[name=summary]').fill('Bài thử trình soạn.');
        }
        if (section === 'san-pham') await form.locator('[name=category_id]').selectOption({ index: 1 });
        const editor = surface(page);
        await editor.click();
        await page.keyboard.press('Control+a');
        const longParagraph = section === 'linh-vuc' ? '<p>Kiểm tra đoạn văn dài. '
            + 'Đoạn văn này dùng để kiểm tra cách bài Lĩnh vực xuống dòng trên các kích thước màn hình. '.repeat(10)
            + 'Phần kết của đoạn văn dài.</p>' : '';
        // Representative clipboard fragments, free of client content or external files.
        await paste(page, '<b style="font-weight:normal" id="docs-internal-guid-test">'
            + '<h3>Vật liệu cho công trình</h3><p class="MsoNormal">Dòng thứ nhất<br>\nDòng thứ hai<o:p></o:p></p>'
            + '<figure><img src="data:image/jpeg;base64,' + readFileSync(photo).toString('base64') + '"><figcaption>Hình thứ nhất</figcaption></figure>'
            + '<p>Đoạn mới</p><p><img src="file:///missing/temporary.jpg" alt="Hình thứ hai"></p>'
            + '<p><span style="font-weight:700;font-style:italic;text-decoration:underline;font-size:13.999999999999998pt;font-family:Arial;position:fixed">Định dạng kết hợp</span></p>' + longParagraph + '</b>');
        await expect(editor.locator('strong em u')).toHaveText('Định dạng kết hợp');
        await expect(editor.locator('figure img')).toHaveCount(1);
        await expect(editor).toContainText('Chưa tải được ảnh 2');
        const save = form.getByRole('button', { name: /Lưu (nháp|thay đổi)/ });
        await save.click();
        await expect(form.getByRole('alert')).toContainText('Ảnh còn thiếu ở vị trí 2');
        const chooser = page.waitForEvent('filechooser');
        await button(page, 'Tải ảnh thay thế').click();
        await (await chooser).setFiles(other);
        await expect(editor.locator('figure img')).toHaveCount(2);
        await expect(editor.locator('figure img').last()).toHaveAttribute('src', /\/thu-vien-anh\/anh\/\d+$/);

        await editor.locator('strong em u').click();
        await page.keyboard.press('End');
        await page.keyboard.press('Shift+Home');
        await expect.poll(() => page.evaluate(() => getSelection().toString())).toBe('Định dạng kết hợp');
        const font = page.getByRole('combobox', { name: 'Phông chữ' });
        const size = page.getByRole('textbox', { name: 'Cỡ chữ (pt)' });
        await expect(size).toHaveValue('14');
        await expect(font).toHaveValue('Arial');
        for (const mark of ['Đậm', 'Nghiêng', 'Gạch chân']) await expect(button(page, mark)).toHaveAttribute('aria-pressed', 'true');
        await font.selectOption('Georgia');
        await size.fill('15');
        await size.press('Enter');
        await button(page, 'Giảm cỡ chữ').click();
        await expect(size).toHaveValue('14');
        await button(page, 'Tăng cỡ chữ').click();
        await button(page, 'Màu chữ').click();
        await button(page, 'Xanh dương').click();
        await checkArticle(editor, true);
        await save.click();
        await expect(page.getByRole('status')).toContainText('Đã lưu');
        const edit = page.url();
        await page.reload();
        await checkArticle(editor, true);
        await expect(form.locator('textarea[name=body]')).not.toHaveValue(/data:image|file:|position:|MsoNormal|docs-internal/);
        await page.getByRole('link', { name: 'Xem trước', exact: true }).click();
        await checkArticle(page.locator('main .article-prose'));
        await page.goto(edit);
        await button(page, 'Xuất bản').click();
        await expect(page.getByRole('status')).toContainText('Đã xuất bản');
        const guest = await browser.newPage({ baseURL, reducedMotion: 'reduce' });
        try {
            for (const width of [1280, 390]) {
                await guest.setViewportSize({ width, height: 850 });
                await guest.goto(url);
                const article = guest.locator('main .article-prose');
                await checkArticle(article);
                for (const [i, file] of [photo, other].entries()) {
                    const src = await article.locator('img').nth(i).getAttribute('src');
                    expect(src.startsWith(baseURL + url + '/anh-noi-dung/')).toBeTruthy();
                    expect(await (await guest.request.get(src)).body()).toEqual(readFileSync(file));
                }
                expect(await guest.evaluate(() => document.documentElement.scrollWidth)).toBe(width);
                await article.screenshot({ path: info.outputPath('dinh-dang-' + width + '.png') });
            }
        } finally { await guest.close(); }
        expect(errors).toEqual([]);
    });
}

test('Văn bản thuần, màu mặc định và kiểu chữ khi đặt con trỏ', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto('/quan-tri/linh-vuc/tao');
    const editor = surface(page);
    await editor.click();
    const size = page.getByRole('textbox', { name: 'Cỡ chữ (pt)' });
    await expect(size).toHaveValue('12');
    await paste(page, '', 'Dòng một\r\nDòng hai\r\n\r\nĐoạn mới');
    await expect(editor.locator('p')).toHaveCount(2);
    await expect(editor.locator('p').first().locator('br')).toHaveCount(1);
    await expect(editor.locator('p').last()).toHaveText('Đoạn mới');
    await page.keyboard.press('Control+End');
    await page.getByRole('combobox', { name: 'Phông chữ' }).selectOption('Arial');
    await button(page, 'Tăng cỡ chữ').click();
    await button(page, 'Màu chữ').click();
    await button(page, 'Xanh Bani').click();
    await expect(editor).toBeFocused();
    await page.keyboard.insertText('Chữ mới');
    const added = editor.locator('span').filter({ hasText: 'Chữ mới' });
    await expect(added).toHaveText('Chữ mới');
    await expect(added).toHaveCSS('color', 'rgb(11, 51, 38)');
    await expect(added).toHaveCSS('font-family', 'Arial');
    await expect(size).toHaveValue('13');
    await button(page, 'Màu chữ').click();
    await button(page, 'Màu mặc định').click();
    await expect(editor).toBeFocused();
    await page.keyboard.insertText('Mặc định');
    await expect(added).toHaveText('Chữ mới');
    expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBe(390);
});


test('Clipboard Word có RTF, ảnh hoàn thành ngược thứ tự và có liên kết tạm', async ({ page }) => {
    await page.goto('/quan-tri/linh-vuc/tao');
    const editor = surface(page);
    await editor.click();
    const files = [photo, other].map(path => readFileSync(path).toString('hex'));
    await editor.evaluate((el, files) => {
        const decode = window.createImageBitmap.bind(window);
        let release;
        const holdFirst = new Promise(resolve => { release = resolve; });
        window.createImageBitmap = async file => {
            if (file.name === 'anh-bai-viet-1.jpeg') await holdFirst;
            return decode(file);
        };
        document.addEventListener('finish-first', release, { once: true });
        const data = new DataTransfer();
        data.setData('text/html', '<p>Đoạn A</p><p><img src="file:///a.jpg"></p><p class="MsoCaption">Chú thích 1</p>'
            + '<p>Đoạn B</p><p><img src="file:///b.jpg"></p><p>Đoạn C</p>');
        data.setData('text/rtf', '{\\rtf1 ' + files.map(hex => '{\\pict\\jpegblip\\bliptag1{\\*\\blipuid 1234}' + hex + '}').join('') + '}');
        el.dispatchEvent(new ClipboardEvent('paste', { clipboardData: data, bubbles: true, cancelable: true }));
    }, files);
    await expect(editor.locator('figure')).toHaveCount(2);
    await expect(editor.locator('figure').last().locator('img')).toBeVisible();
    await expect(editor.locator('figure').first()).toContainText('Đang đọc ảnh 1');
    await page.evaluate(() => document.dispatchEvent(new Event('finish-first')));
    await expect(editor.locator('figure img')).toHaveCount(2);
    await expect(editor.getByLabel('Chú thích ảnh').first()).toHaveValue('Chú thích 1');
    expect(await editor.evaluate(el => [...el.children].map(node => node.querySelector('img')?.alt || node.textContent)))
        .toEqual(['Đoạn A', 'anh-bai-viet-1.jpeg', 'Đoạn B', 'anh-bai-viet-2.jpeg', 'Đoạn C']);
    await page.keyboard.press('Control+End');
    await paste(page, '<p><img src="https://example.invalid/locked.png"></p><p>Chữ sau ảnh lỗi</p>');
    await expect(editor).toContainText('Chưa tải được ảnh');
    await expect(editor).toContainText('Chữ sau ảnh lỗi');
    await expect(editor.locator('figure img')).toHaveCount(2);
    await expect(editor.locator('img[src^=http]')).toHaveCount(0);
});
