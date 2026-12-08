import { expect, test } from '@playwright/test';

const appOrigin = new URL(
    process.env.PLAYWRIGHT_BASE_URL ?? `http://127.0.0.1:${process.env.PLAYWRIGHT_PORT ?? 8000}`,
).origin;

test.describe('storefront smoke', () => {
    // The storefront loads fonts/maps from third-party CDNs. Abort those so the
    // suite is deterministic and does not wait on external networks.
    test.beforeEach(async ({ page }) => {
        await page.route('**/*', (route) => {
            const url = route.request().url();

            return url.startsWith(appOrigin) || url.startsWith('data:')
                ? route.continue()
                : route.abort();
        });
    });

    test('home page renders the storefront shell', async ({ page }) => {
        const response = await page.goto('/', { waitUntil: 'domcontentloaded' });

        expect(response?.status()).toBe(200);
        await expect(page).toHaveTitle(/Sodai/i);
        await expect(page.locator('header').first()).toBeVisible();
        await expect(page.locator('body')).toContainText(/products/i);
    });

    test('product catalog is reachable', async ({ page }) => {
        const response = await page.goto('/products', { waitUntil: 'domcontentloaded' });

        expect(response?.status()).toBe(200);
        await expect(page.locator('header').first()).toBeVisible();
    });

    test('product page keeps the struck list price in step with the variant', async ({ page }) => {
        await page.goto('/products/e2e-variant-price-product', { waitUntil: 'domcontentloaded' });

        const oldPrice = page.locator('#variant-old-price');
        const newPrice = page.locator('#variant-price');

        // The seeded default (Sage) is 10% off, so the saving the home cards
        // advertise survives the click through to the product page.
        await expect(oldPrice).toBeVisible();
        await expect(oldPrice).toContainText('500');
        await expect(newPrice).toContainText('450');

        // Clay is the same product at full price: no strike to show.
        await page.locator('.variant-value-option[title="Clay"]').click();
        await expect(oldPrice).toBeHidden();
        await expect(newPrice).toContainText('900');

        // Picking the discounted colour again brings the strike back.
        await page.locator('.variant-value-option[title="Sage"]').click();
        await expect(oldPrice).toBeVisible();
        await expect(oldPrice).toContainText('500');
        await expect(newPrice).toContainText('450');
    });

    test('contact page renders the form', async ({ page }) => {
        const response = await page.goto('/contact', { waitUntil: 'domcontentloaded' });

        expect(response?.status()).toBe(200);
        await expect(page.locator('form').first()).toBeVisible();
    });

    test('unknown URLs return 404', async ({ page }) => {
        const response = await page.goto('/this-route-does-not-exist');

        expect(response?.status()).toBe(404);
    });
});
