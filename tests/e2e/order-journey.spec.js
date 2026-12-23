import { expect, test } from '@playwright/test';
import { waitForAlpine } from './helpers.js';

const restaurantName = process.env.E2E_RESTAURANT || 'K.C Cafe';
const dishName = process.env.E2E_DISH || 'Mapo Tofu';

/**
 * The one flow the app exists for: sign up, pick a restaurant, build what the
 * group is ordering in the menu builder, and land on the saved order page.
 * Each run registers a fresh account, so it needs no seeded user.
 */
test('a new user can build an order and see it saved', async ({ page }, testInfo) => {
    const email = `e2e-${Date.now()}-${testInfo.project.name}@example.com`;

    await test.step('register', async () => {
        await page.goto('/register');
        await page.getByLabel('Name').fill('E2E Tester');
        await page.getByLabel('Email').fill(email);
        await page.getByLabel('Password', { exact: true }).fill('e2e-password-123');
        await page.getByLabel('Confirm Password').fill('e2e-password-123');
        await page.getByRole('button', { name: 'Register' }).click();
        await expect(page.getByRole('heading', { name: 'What we ordered' })).toBeVisible();
    });

    await test.step('open the restaurant and start an order', async () => {
        await waitForAlpine(page);
        await page.getByRole('link', { name: restaurantName }).first().click();
        await expect(page.getByRole('heading', { name: restaurantName })).toBeVisible();
        await waitForAlpine(page);
        await page.getByRole('button', { name: 'Start an order' }).click();
    });

    await test.step('add a dish in the menu builder', async () => {
        await expect(page.getByRole('textbox', { name: 'Order name' })).toBeVisible();

        // on desktop the add panel is a side panel beside the order, not a bottom sheet
        const panel = await page.getByRole('region', { name: 'Add dishes' }).boundingBox();
        const orderList = await page.getByRole('main').boundingBox();
        if (testInfo.project.name === 'desktop') {
            expect(panel.x).toBeGreaterThanOrEqual(orderList.x + orderList.width - 1);
            expect(panel.y).toBeLessThan(orderList.y);
        } else {
            expect(panel.y).toBeGreaterThan(orderList.y);
        }

        const dishInput = page.getByRole('textbox', { name: 'Add a dish' });
        await dishInput.fill(`2 ${dishName}`);
        await dishInput.press('Enter');

        await expect(page.locator('.row').filter({ hasText: dishName })).toBeVisible();
        await expect(page.locator('.row').filter({ hasText: dishName })).toContainText('2×');
        await expect(page.getByRole('status')).toHaveText('Saved');
    });

    await test.step('finish and see the saved order', async () => {
        await page.getByRole('link', { name: 'Done' }).click();
        await expect(page).toHaveURL(/\/orders\/\d+(\?.*)?$/);
        await expect(page.getByText(dishName)).toBeVisible();
    });

    await test.step('say how many it was for and whether it was enough', async () => {
        await waitForAlpine(page);
        await page.getByLabel('How many people?').fill('5');
        await page.getByLabel('How many people?').press('Tab');
        await expect(page.getByText('5 people')).toBeVisible();
        await page.getByRole('button', { name: 'just right' }).click();
        await expect(page.getByRole('button', { name: 'just right' })).toHaveAttribute('aria-pressed', 'true');
    });

    await test.step('the order survives a reload', async () => {
        await page.reload();
        await expect(page.getByText(dishName)).toBeVisible();
        await expect(page.getByText('5 people')).toBeVisible();
    });

    await test.step('delete the order, after confirming', async () => {
        const orderUrl = page.url();
        await waitForAlpine(page);
        await page.getByRole('button', { name: 'Delete order' }).click();
        await page.getByRole('button', { name: 'Keep it' }).click();
        await page.getByRole('button', { name: 'Delete order' }).click();
        await page.getByRole('button', { name: 'Delete', exact: true }).click();
        await expect(page.getByRole('heading', { name: restaurantName })).toBeVisible();
        expect((await page.request.get(orderUrl)).status()).toBe(404);
    });
});
