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

    test('slider arrows only appear when a column has something to page to', async ({ page }) => {
        await page.goto('/', { waitUntil: 'domcontentloaded' });

        // E2eSeeder marks two products featured (Feature Items) and discounts
        // one product that is not featured (Limited Time Offer). The theme's
        // slick clones slides without a marker class, so count distinct names.
        const distinctProducts = (selector) =>
            page.evaluate(
                (sel) => new Set([...document.querySelectorAll(sel)].map((a) => a.textContent.trim())).size,
                selector,
            );

        await expect.poll(() => distinctProducts('.ec-fre-products .ec-fs-pro-title a')).toBe(2);
        await expect.poll(() => distinctProducts('.ec-spe-products .ec-fs-pro-title a')).toBe(1);

        // The slider is told whether to build arrows from the product count, so
        // the one-product column must be initialised with arrows off — slick
        // hides the buttons itself only while nothing can slide, and this is
        // the option that keeps them off when that stops being true.
        const arrowsEnabled = (selector) =>
            page.evaluate((sel) => {
                const $ = window.jQuery;

                return $ && $(sel).hasClass('slick-initialized')
                    ? $(sel).slick('slickGetOption', 'arrows')
                    : null;
            }, selector);

        await expect.poll(() => arrowsEnabled('.ec-fre-products')).toBe(true);
        await expect.poll(() => arrowsEnabled('.ec-spe-products')).toBe(false);

        // Two products: the column can slide, so both arrows stay.
        await expect(page.locator('.ec-fre-products .slick-arrow')).toHaveCount(2);

        // One product: clicking an arrow would do nothing, so neither renders.
        await expect(page.locator('.ec-spe-products .slick-arrow')).toHaveCount(0);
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
