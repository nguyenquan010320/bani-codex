import { expect, test } from '@playwright/test';

const cases = [
    { label: 'desktop', width: 1280, product: 'Xem sản phẩm', variant: 'Quy cách minh họa A' },
    { label: 'mobile', width: 360, product: 'Tấm bê tông khí chưng áp', variant: null },
];

for (const { label, width, product, variant } of cases) {
    test('gửi báo giá và tìm đúng một yêu cầu trên ' + label, async ({ page }) => {
        const password = process.env.BANI_BROWSER_PASSWORD;
        expect(password, 'Mật khẩu của tài khoản thử nghiệm').toBeTruthy();
        await page.setViewportSize({ width, height: 900 });
        await page.goto('/');
        await expect(page.getByRole('heading', { name: 'Bê tông khí chưng áp', exact: true })).toBeVisible();
        await expect(page.locator('.brand-mark img')).toBeVisible();
        if (label === 'mobile') {
            await page.getByRole('button', { name: 'Menu', exact: true }).click();
            await expect(page.getByRole('navigation', { name: 'Điều hướng di động' })).toBeVisible();
            await page.getByRole('button', { name: 'Menu', exact: true }).click();
        }
        await page.getByRole('link', { name: product, exact: true }).click();
        await expect(page.locator('h1')).toBeVisible();
        const variants = page.locator('select[name="product_variant_id"]');
        if (variant) {
            await variants.selectOption({ label: variant });
        } else {
            await expect(variants).toHaveCount(0);
        }
        await page.getByRole('button', { name: 'Nhận báo giá', exact: true }).click();
        await expect(page.locator('form[action$="/bao-gia"]')).toBeVisible();
        await page.getByRole('button', { name: 'Gửi yêu cầu', exact: true }).click();
        await expect(page.locator('#error-name')).toBeVisible();
        const customer = 'Kiểm thử ' + label;
        await page.locator('input[name="name"]').fill(customer);
        await page.locator('input[name="email"]').fill(label + '@bani.test');
        await page.getByRole('button', { name: 'Gửi yêu cầu', exact: true }).click();

        const receipt = page.locator('.receipt-code-box__value');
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
        await page.getByRole('button', { name: 'Tự nhận', exact: true }).click();
        await expect(page.getByText('Đã cập nhật yêu cầu.', { exact: true })).toBeVisible();
        await expect(page.getByRole('button', { name: 'Đánh dấu hoàn tất' })).toBeVisible();
    });
}
