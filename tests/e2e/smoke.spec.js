import { expect, test } from '@playwright/test';
import { waitForAlpine } from './helpers.js';

const restaurantName = process.env.E2E_RESTAURANT || 'K.C Cafe';

test('the app reports healthy, including its database', async ({ request }) => {
    const response = await request.get('/up');

    expect(response.status()).toBe(200);
});

// TEMPORARY: deliberately failing, to check a red e2e run blocks the merge. Remove before merging.
test('deliberately failing check (temporary)', async ({ page }) => {
    await page.goto('/');

    await expect(page.getByRole('heading', { name: 'This heading does not exist' })).toBeVisible({ timeout: 2_000 });
});

test('the home page loads with its styles and lists restaurants', async ({ page }) => {
    const failedAssets = [];
    page.on('response', (response) => {
        if (response.url().includes('/build/assets/') && !response.ok()) {
            failedAssets.push(`${response.status()} ${response.url()}`);
        }
    });

    await page.goto('/');
    await waitForAlpine(page);

    await expect(page.getByRole('heading', { name: 'Our spots' })).toBeVisible();
    await expect(page.getByRole('link', { name: restaurantName })).toBeVisible();
    expect(failedAssets).toEqual([]);
});

test('the app installs to the home screen and its service worker takes over page loads', async ({ page, request }) => {
    const manifest = await request.get('/manifest.webmanifest');
    expect(manifest.ok()).toBe(true);
    expect((await manifest.json()).display).toBe('standalone');

    await page.goto('/');
    await page.evaluate(() => navigator.serviceWorker.ready);
    await page.reload();

    expect(await page.evaluate(() => Boolean(navigator.serviceWorker.controller))).toBe(true);
    await expect(page.getByRole('heading', { name: 'Our spots' })).toBeVisible();
});
