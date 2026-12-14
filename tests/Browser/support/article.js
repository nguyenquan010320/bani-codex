import { expect, test as base } from '@playwright/test';

// Sign in once for these editor workflows. Each test still gets a fresh
// browser context and uses a separate anonymous session to check publication.
export const test = base.extend({
    editorSession: [async ({ browser }, use, workerInfo) => {
        const page = await browser.newPage({ baseURL: workerInfo.project.use.baseURL });
        let state;
        try {
            await page.goto('/quan-tri/dang-nhap');
            await page.locator('[name=email]').fill('editor@bani.test');
            await page.locator('[name=password]').fill(process.env.BANI_BROWSER_TOKEN);
            await page.getByRole('button', { name: 'Đăng nhập', exact: true }).click();
            await expect(page).toHaveURL('/quan-tri/san-pham');
            state = await page.context().cookies();
        } finally {
            await page.close();
        }
        await use(state);
    }, { scope: 'worker' }],
    page: async ({ page, editorSession }, use) => {
        await page.context().addCookies(editorSession);
        await use(page);
    },
});

// Wait for Tiptap rather than editing the fallback textarea during module loading.
export const articleField = page => page.locator('[data-article-mount]').getByRole('textbox', { name: 'Nội dung chi tiết' });

export async function typeArticle(page, text) {
    const field = articleField(page);
    await field.click();
    await field.press('ControlOrMeta+a');
    await page.keyboard.insertText(text);
    await expect(field).toHaveText(text);
}
