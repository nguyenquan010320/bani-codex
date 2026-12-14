import { expect, test } from '@playwright/test';

const cases = [
    { label: 'desktop', width: 1280, product: 'Gạch bê tông khí chưng áp AAC', variant: 'Quy cách minh họa A' },
    { label: 'mobile', width: 390, product: 'Tấm bê tông khí chưng áp', variant: null },
];

for (const { label, width, product, variant } of cases) {
    test('gửi báo giá và tìm đúng một yêu cầu trên ' + label, async ({ page, baseURL }) => {
        const password = process.env.BANI_BROWSER_TOKEN;
        expect(password, 'Tài khoản phải được cấp bởi fixture Playwright').toBeTruthy();
        const origin = new URL(baseURL).origin;
        await page.setViewportSize({ width, height: 900 });
        await page.route('**/*', route => new URL(route.request().url()).origin === origin ? route.continue() : route.abort());
        await page.goto('/');
        await expect(page.locator('#home-title')).toBeVisible();
        await expect(page.locator('.brand-mark img')).toBeVisible();
        if (label === 'mobile') {
            const menu = page.getByRole('button', { name: /menu điều hướng/i });
            const navigation = page.getByRole('navigation', { name: 'Điều hướng di động' });
            await menu.click();
            await expect(navigation).toBeVisible();
            await menu.click();
            await expect(navigation).toBeHidden();
        }
        await page.goto('/san-pham');
        const card = page.locator('.product-card').filter({ has: page.getByRole('heading', { name: product, exact: true }) });
        await card.getByRole('link', { name: 'Xem chi tiết ' + product, exact: true }).click();
        await expect(page.getByRole('heading', { name: product, exact: true })).toBeVisible();
        const variants = page.locator('select[name="product_variant_id"]');
        await expect(variants).toHaveCount(0);
        await page.locator('#product-quote').getByRole('button', { name: 'Nhận báo giá', exact: true }).click();
        await expect(page.locator('form[action$="/bao-gia"]')).toBeVisible();
        if (variant) {
            const variantId = await variants.locator('option').filter({ hasText: variant }).getAttribute('value');
            await variants.selectOption(variantId);
        } else {
            await expect(variants).toHaveCount(0);
        }
        const sendQuote = page.getByRole('button', { name: 'Gửi yêu cầu báo giá', exact: true });
        await sendQuote.click();
        await expect(page.locator('#error-name')).toBeVisible();
        const customer = 'Kiểm thử ' + label;
        await page.locator('input[name="name"]').fill(customer);
        await page.locator('#field-contact').fill(label + '@bani.test');
        await sendQuote.click();

        const receipt = page.locator('.editorial-code strong');
        await expect(receipt).toHaveText(/^BG-\d+$/);
        const code = await receipt.innerText();
        await page.reload();
        await expect(receipt).toHaveText(code);
        const fits = await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth);
        expect(fits).toBe(true);

        await page.goto('/quan-tri/dang-nhap');
        await page.locator('input[name="email"]').fill('sales@bani.test');
        await page.locator('input[name="password"]').fill(password);
        await page.getByRole('button', { name: 'Đăng nhập', exact: true }).click();
        await page.goto('/quan-tri/yeu-cau');
        const cards = label === 'mobile' ? '.inbox-cards article' : '.inbox-table tbody tr';
        const row = page.locator(cards).filter({ has: page.getByText(code, { exact: true }) });
        await expect(row).toHaveCount(1);
        await expect(row).toBeVisible();
        await row.getByRole('link').click();
        await expect(page.getByText(customer, { exact: true })).toBeVisible();
        await expect(page.getByText(variant ?? 'Báo giá cấp sản phẩm', { exact: true })).toBeVisible();
        await expect(page.getByText('Email: Đã gửi', { exact: true })).toBeVisible();
        await page.getByRole('button', { name: 'Tự nhận', exact: true }).click();
        await expect(page.getByText('Đã cập nhật yêu cầu.', { exact: true })).toBeVisible();
        await expect(page.getByRole('button', { name: 'Đánh dấu hoàn tất' })).toBeVisible();
    });
}
