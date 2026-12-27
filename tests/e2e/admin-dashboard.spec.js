import { expect, test } from '@playwright/test';
import { DEMO_ADMIN, submitAdminLogin } from './support/admin-auth';

// Fixtures come from database/seeders/E2eSeeder.php (E2E_SEED=true): a
// delivered order that counts as today's revenue, a pending order, and an
// active out-of-stock product for the low-stock list.
const DELIVERED_ORDER = 'E2E-ORD-DELIVERED';
const PENDING_ORDER = 'E2E-ORD-PENDING';
const TOP_PRODUCT = 'E2E Checkout Product';
const LOW_STOCK_PRODUCT = 'E2E Out Of Stock Product';

test.describe.configure({ mode: 'serial', timeout: 90_000 });

test.describe('admin dashboard', () => {
    test('renders the KPI cards, lists and revenue chart from the seeded demo data', async ({ page }) => {
        await submitAdminLogin(page, DEMO_ADMIN);

        // Listen only after login: the login page loads Google reCAPTCHA,
        // which is not part of the dashboard under test.
        const consoleErrors = [];
        page.on('console', (message) => {
            if (message.type() === 'error') {
                consoleErrors.push(`console: ${message.text()}`);
            }
        });
        page.on('pageerror', (error) => {
            consoleErrors.push(`pageerror: ${error.message}`);
        });

        const response = await page.goto('/admin/dashboard', { waitUntil: 'domcontentloaded' });

        expect(response?.status()).toBe(200);

        const cardWithTitle = (title) =>
            page.locator('.card').filter({ has: page.locator('.card-title', { hasText: title }) });
        const kpiCard = (label) =>
            page.locator('a.card').filter({ has: page.locator('p.text-uppercase', { hasText: label }) });

        // ── KPI cards: each shows a real value from the seeded data ──
        const revenueCard = kpiCard('Revenue (30 days)');
        const ordersCard = kpiCard('Orders');
        const customersCard = kpiCard('Customers');
        const lowStockCard = kpiCard('Low / out of stock');

        for (const card of [revenueCard, ordersCard, customersCard, lowStockCard]) {
            await expect(card).toBeVisible();
        }

        const numberIn = async (card) => Number((await card.locator('h3').innerText()).replace(/[^\d]/g, ''));

        await expect(revenueCard.locator('h3')).toHaveText(/[\d,]+\.\d{2}$/);
        expect(await numberIn(revenueCard)).toBeGreaterThan(0);
        await expect(revenueCard).toContainText(/\b[1-9]\d* orders?\b/);

        expect(await numberIn(ordersCard)).toBeGreaterThanOrEqual(3);
        await expect(ordersCard).toContainText(/[1-9]\d* pending/);
        await expect(ordersCard).toContainText(/[1-9]\d* delivered/);

        expect(await numberIn(customersCard)).toBeGreaterThanOrEqual(1);
        expect(await numberIn(lowStockCard)).toBeGreaterThanOrEqual(1);

        // ── Needs-attention cards ──
        await expect(page.locator('h4', { hasText: /pending orders?/ })).toBeVisible();
        await expect(page.locator('h4', { hasText: /reviews? to moderate/ })).toBeVisible();
        await expect(page.locator('h4', { hasText: /refunds? to review/ })).toBeVisible();

        // ── Revenue chart: ApexCharts draws an SVG area series with axes ──
        const chartCard = cardWithTitle('Revenue trend');
        const chart = page.locator('#dashboardRevenueChart');

        await expect(chartCard).toBeVisible();
        await expect(chartCard.getByRole('link', { name: 'Full report' })).toBeVisible();

        const chartData = await chart.evaluate((element) => ({
            labels: JSON.parse(element.dataset.labels || '[]'),
            revenue: JSON.parse(element.dataset.revenue || '[]'),
            currency: element.dataset.currency || '',
        }));

        expect(chartData.labels).toHaveLength(30);
        expect(chartData.revenue).toHaveLength(30);
        expect(chartData.revenue.reduce((sum, value) => sum + Number(value), 0)).toBeGreaterThan(0);

        const canvas = chart.locator('.apexcharts-canvas');
        await expect(canvas).toBeVisible({ timeout: 15_000 });
        await expect(canvas.locator('svg.apexcharts-svg')).toBeVisible();
        await expect(canvas.locator('path.apexcharts-area').first()).toBeAttached();
        await expect(canvas.locator('.apexcharts-xaxis-texts-g text').first()).toBeVisible();
        await expect(canvas.locator('.apexcharts-yaxis-texts-g text').first()).toContainText(
            chartData.currency || /[\d,]+/,
        );

        // ── Top products and low stock list the seeded products ──
        const topProductsCard = cardWithTitle('Top products');
        await expect(topProductsCard).toBeVisible();
        await expect(topProductsCard).toContainText(TOP_PRODUCT);

        const lowStockList = cardWithTitle('Low stock');
        await expect(lowStockList).toBeVisible();
        await expect(lowStockList).toContainText(LOW_STOCK_PRODUCT);
        await expect(lowStockList).toContainText('Out of stock');

        // ── Recent orders list the seeded orders ──
        const recentOrdersCard = cardWithTitle('Recent orders');
        await expect(recentOrdersCard).toBeVisible();
        await expect(recentOrdersCard).toContainText(DELIVERED_ORDER);
        await expect(recentOrdersCard).toContainText(PENDING_ORDER);

        // Let late image loads finish so a missing asset's 404 console error
        // is caught too, then fail on any browser error or uncaught exception.
        await page.waitForFunction(() => Array.from(document.images).every((image) => image.complete));

        expect(consoleErrors, `Console errors:\n${consoleErrors.join('\n')}`).toEqual([]);
    });
});
