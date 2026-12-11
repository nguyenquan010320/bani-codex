import { expect, test } from '@playwright/test';

test('Banner quay về ảnh đầu khi bật giảm chuyển động và chạy lại khi tắt', async ({ page }) => {
    await page.setViewportSize({ width: 1280, height: 844 });
    await page.emulateMedia({ reducedMotion: 'no-preference' });
    await page.goto('/');

    const current = page.locator('[data-hero-active]');
    const leaving = page.locator('[data-hero-leaving]');
    await expect(current).toHaveAttribute('aria-label', '1 / 3');
    await expect(current).toHaveAttribute('aria-label', '2 / 3', { timeout: 8000 });

    await page.emulateMedia({ reducedMotion: 'reduce' });
    await expect(current).toHaveAttribute('aria-label', '1 / 3');
    await expect(leaving).toHaveCount(0);
    await new Promise(resolve => setTimeout(resolve, 5500));
    await expect(current).toHaveAttribute('aria-label', '1 / 3');

    await page.emulateMedia({ reducedMotion: 'no-preference' });
    await expect(current).toHaveAttribute('aria-label', '2 / 3', { timeout: 8000 });
});

test('Ảnh thẻ sản phẩm chỉ zoom khi hover và cho phép chuyển động', async ({ page }) => {
    await page.setViewportSize({ width: 1280, height: 844 });
    await page.emulateMedia({ reducedMotion: 'no-preference' });
    await page.goto('/');
    await expect(page.locator('[data-page-loader]')).toBeHidden();

    const card = page.locator('.home-featured-product').filter({ has: page.locator('img') }).first();
    const image = card.locator('img');
    await expect(image).toHaveCSS('transform', 'none');
    await card.hover();
    await expect(image).toHaveCSS('transform', 'matrix(1.04, 0, 0, 1.04, 0, 0)');
    await page.mouse.move(0, 0);
    await expect(image).toHaveCSS('transform', 'none');

    await page.emulateMedia({ reducedMotion: 'reduce' });
    await card.hover();
    await expect(image).toHaveCSS('transform', 'none');
    const duration = await image.evaluate(img => parseFloat(getComputedStyle(img).transitionDuration));
    expect(duration).toBeLessThan(0.001);
});
