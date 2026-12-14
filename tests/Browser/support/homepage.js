import { expect } from '@playwright/test';

export async function openHomeBlock(page, title) {
    const toggle = page.getByRole('button', { name: title, exact: true });
    await expect(toggle).toBeEnabled();
    if (await toggle.getAttribute('aria-expanded') === 'false') await toggle.click();
    await expect(toggle).toHaveAttribute('aria-expanded', 'true');
}
