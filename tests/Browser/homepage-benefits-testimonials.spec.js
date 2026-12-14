import { expect, test } from '@playwright/test';
import { openHomeBlock } from './support/homepage.js';
import { fileURLToPath } from 'node:url';

const samplePhoto = fileURLToPath(new URL('../../public/illustrations/aac-material.jpg', import.meta.url));
const sampleLogo = fileURLToPath(new URL('../../public/brand/bani-group.jpg', import.meta.url));
const homepage = '/quan-tri/trang-chu';
const benefitsTitle = '3 lợi ích khi đồng hành cùng Bani Group';
const updatedTitle = 'Tư vấn vật liệu theo nhu cầu sử dụng';
const person = 'Khách hàng minh họa';
const quote = 'Tôi muốn trao đổi về vật liệu phù hợp cho vách ngăn trước khi gửi yêu cầu tư vấn.';
const feedbackTitle = 'Chia sẻ từ khách hàng';

test('Editor cập nhật ba lợi ích và quản lý phản hồi trên Trang chủ', async ({ page, browser, baseURL }, testInfo) => {
    await page.setViewportSize({ width: 1280, height: 900 });
    const guest = await browser.newContext({ baseURL });
    const localOnly = route => new URL(route.request().url()).origin === new URL(baseURL).origin ? route.continue() : route.abort();
    await page.context().route('**/*', localOnly);
    await guest.route('**/*', localOnly);
    try {
        await page.goto('/quan-tri/dang-nhap');
        await page.locator('input[name="email"]').fill('editor@bani.test');
        await page.locator('input[name="password"]').fill(process.env.BANI_BROWSER_TOKEN);
        await page.getByRole('button', { name: 'Đăng nhập', exact: true }).click();
        await page.goto(homepage + '#sua-loi-ich');

        const benefits = page.locator('#sua-loi-ich');
        const selection = benefits.locator('[data-benefit-card="selection"]');
        const supply = benefits.locator('[data-benefit-card="supply"]');
        await expect(selection.getByLabel('Tiêu đề thẻ')).toHaveValue('Tư vấn chọn vật liệu');
        await expect(selection.locator('img')).toHaveAttribute('src', /aac-material\.jpg$/);
        await benefits.getByLabel('Tiêu đề khối Ba lợi ích').fill(benefitsTitle);
        await benefits.getByLabel('Đoạn giới thiệu').fill('Trao đổi cùng Bani Group về vật liệu, quy cách và kế hoạch giao nhận cho công trình.');
        await selection.getByLabel('Tiêu đề thẻ').fill(updatedTitle);
        await selection.getByLabel('Mô tả thẻ').fill('Chia sẻ vị trí sử dụng và nhu cầu công trình để cùng cân nhắc vật liệu phù hợp.');
        await selection.getByLabel('Mô tả ảnh').fill('Gạch bê tông khí chưng áp minh họa');
        await selection.getByLabel('Thay ảnh của thẻ').setInputFiles(samplePhoto);
        await supply.getByRole('button', { name: /Đưa thẻ .* lên/ }).click();
        await supply.getByRole('button', { name: /Đưa thẻ .* lên/ }).click();
        await benefits.getByRole('button', { name: 'Lưu ba lợi ích' }).click();
        await expect(benefits.getByText('Đã lưu ba lợi ích.')).toBeVisible();
        await page.reload();
        await expect(benefits.locator('[data-benefit-card]').first()).toHaveAttribute('data-benefit-card', 'supply');
        await expect(selection.getByLabel('Tiêu đề thẻ')).toHaveValue(updatedTitle);
        await expect(selection.getByText('Ảnh đang dùng')).toBeVisible();

        await openHomeBlock(page, 'Khách hàng nói về chúng tôi');
        const feedback = page.locator('#sua-khach-hang');
        await feedback.getByLabel('Tiêu đề khối phản hồi').fill(feedbackTitle);
        await feedback.getByRole('button', { name: 'Lưu chữ hiển thị' }).click();
        await expect(feedback.getByText('Đã lưu chữ hiển thị.')).toBeVisible();
        await feedback.getByText('Thêm phản hồi', { exact: true }).click();
        const add = feedback.getByRole('form', { name: 'Thêm phản hồi' });
        await add.getByLabel('Trích dẫn').fill('Nội dung sẽ được biên tập trước khi công bố.');
        await add.getByLabel('Tên người nhận xét').fill(person);
        await add.getByLabel('Ảnh đại diện (tùy chọn)').setInputFiles(sampleLogo);
        await add.getByRole('button', { name: 'Lưu phản hồi mới' }).click();
        await expect(feedback.getByText('Đã lưu phản hồi.')).toBeVisible();
        const entry = feedback.getByRole('article', { name: person, exact: true });
        await expect(entry.getByText('Đang ẩn', { exact: true })).toBeVisible();

        const publicPage = await guest.newPage();
        await publicPage.goto('/#khach-hang');
        const publicFeedback = publicPage.locator('#khach-hang');
        await expect(publicFeedback.getByText('Nội dung minh họa').first()).toBeVisible();
        await expect(publicFeedback.getByText(person, { exact: true })).toHaveCount(0);

        await entry.getByText('Chỉnh sửa phản hồi', { exact: true }).click();
        await entry.getByLabel('Trích dẫn').fill(quote);
        await entry.getByLabel('Chức danh hoặc đơn vị (tùy chọn)').fill('Đơn vị kiểm thử bố cục');
        await entry.getByRole('button', { name: 'Lưu phản hồi', exact: true }).click();
        await expect(feedback.getByText('Đã lưu phản hồi.')).toBeVisible();
        await entry.getByRole('button', { name: 'Công bố', exact: true }).click();
        await expect(feedback.getByText('Đã công bố phản hồi.')).toBeVisible();
        await page.reload();
        await expect(entry.getByText('Đã công bố', { exact: true })).toBeVisible();

        const publicBenefits = publicPage.locator('#loi-ich');
        for (const width of [1280, 390]) {
            await publicPage.setViewportSize({ width, height: 844 });
            await publicPage.reload();
            await expect(publicPage.locator('[data-page-loader]')).toBeHidden();
            await expect(publicBenefits.getByRole('heading', { name: benefitsTitle })).toBeVisible();
            await expect(publicBenefits.getByRole('heading', { level: 3 })).toHaveText([
                'Trao đổi kế hoạch cung ứng', updatedTitle, 'Hỗ trợ rà soát quy cách',
            ]);
            await expect(publicBenefits.getByAltText('Gạch bê tông khí chưng áp minh họa')).toHaveAttribute('src', /\/trang-chu\/anh\/benefit\/\d+$/);
            await expect(publicFeedback.getByRole('heading', { name: feedbackTitle })).toBeVisible();
            await expect(publicFeedback.getByText(quote)).toBeVisible();
            await expect(publicFeedback.getByText('Đơn vị kiểm thử bố cục')).toBeVisible();
            await expect(publicFeedback.getByText('Nội dung minh họa')).toHaveCount(0);
            await expect(publicFeedback.locator('img[src*="/testimonial/"]')).toHaveCount(1);
            expect(await publicPage.evaluate(() => document.documentElement.scrollWidth)).toBe(width);
            const intro = await publicBenefits.locator('header').boundingBox();
            const cards = await publicBenefits.getByRole('list').boundingBox();
            expect(width === 1280 ? intro.x < cards.x : intro.y < cards.y).toBe(true);
            for (const [label, section] of [['ba-loi-ich', publicBenefits], ['phan-hoi-khach-hang', publicFeedback]]) {
                await section.scrollIntoViewIfNeeded();
                await expect.poll(() => section.locator('img').evaluateAll(images =>
                    images.every(image => image.complete && image.naturalWidth > 0))).toBe(true);
                const path = testInfo.outputPath(label + '-' + width + '.png');
                await section.screenshot({ path, animations: 'disabled' });
                await testInfo.attach(label + ' ' + width, { path, contentType: 'image/png' });
            }
        }

        await page.setViewportSize({ width: 390, height: 844 });
        await entry.getByText('Chỉnh sửa phản hồi', { exact: true }).click();
        await expect(entry.getByLabel('Trích dẫn')).toHaveValue(quote);
        expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBe(390);
        const proof = testInfo.outputPath('quan-tri-phan-hoi-390.png');
        await entry.screenshot({ path: proof, animations: 'disabled' });
        await testInfo.attach('Quản trị phản hồi ở 390 px', { path: proof, contentType: 'image/png' });

        await entry.getByRole('button', { name: 'Ẩn', exact: true }).click();
        await expect(feedback.getByText('Đã ẩn phản hồi.')).toBeVisible();
        await publicPage.reload();
        await expect(publicFeedback.getByText(person, { exact: true })).toHaveCount(0);
        await expect(publicFeedback.getByText('Nội dung minh họa').first()).toBeVisible();
    } finally {
        await guest.close();
    }
});
