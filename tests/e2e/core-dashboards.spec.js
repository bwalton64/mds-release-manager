const { test, expect } = require('@playwright/test');
const { runSuiteHelper } = require('./helpers/localwp-env');

function runHelper(args) {
	return runSuiteHelper(args);
}

async function verifyPortal(page, label, url, kind) {
	const consoleErrors = [];
	const pageErrors = [];
	const httpErrors = [];

	const onConsole = (m) => { if (m.type() === 'error') consoleErrors.push(m.text()); };
	const onPageError = (e) => pageErrors.push(String(e));
	const onResp = (r) => { if (r.status() >= 400) httpErrors.push(`${r.status()} ${r.url()}`); };

	page.on('console', onConsole);
	page.on('pageerror', onPageError);
	page.on('response', onResp);

	try {
		await page.goto(url, { waitUntil: 'domcontentloaded' });
		await page.waitForTimeout(700);
		if ( kind === 'artist' ) {
			await expect(page.locator('.mds-ui-studio-home'), `${label} renders artist portal`).toBeVisible({ timeout: 12000 });
			await expect(page.locator('.mds-ui-next-action'), `${label} prioritizes one next action`).toBeVisible();
			await expect(page.locator('.mds-ui-studio-catalog-summary'), `${label} renders release-state summary`).toContainText('Released Catalog');
			await expect(page.locator('.mds-ui-healthy-completed'), `${label} collapses healthy items`).toBeVisible();
		} else {
			await expect(page.locator('.mds-ui-control-center'), `${label} renders administrator portal`).toBeVisible({ timeout: 12000 });
			await expect(page.locator('.mds-ui-portal-queue, .mds-ui-portal-empty').first(), `${label} presents its problem state`).toBeVisible();
			await expect(page.locator('.mds-ui-service-health'), `${label} renders health summary`).toBeVisible();
		}
		expect(await page.locator('.mds-ui-dash-masonry').count(), `${label} does not use legacy masonry`).toBe(0);
		await page.setViewportSize({ width: 320, height: 800 });
		const layout = await page.evaluate(() => ({
			scroll: document.documentElement.scrollWidth,
			viewport: window.innerWidth,
		}));
		expect(layout.scroll, `${label} reflows at 320 CSS pixels`).toBeLessThanOrEqual(layout.viewport);
		await page.setViewportSize({ width: 1440, height: 900 });
		expect(pageErrors, `${label} zero pageErrors`).toEqual([]);
		expect(httpErrors, `${label} zero HTTP 4xx/5xx`).toEqual([]);
		expect(consoleErrors, `${label} zero consoleErrors`).toEqual([]);
	} finally {
		page.off('console', onConsole);
		page.off('pageerror', onPageError);
		page.off('response', onResp);
	}
}

test('Verify Active Audience-Specific Core Portals (WCAG 2.2 AA)', async ({ browser }) => {
	test.setTimeout(180000);
	const creds = JSON.parse(runHelper(['seed']));
	try {
		const context = await browser.newContext({ ignoreHTTPSErrors: true, viewport: { width: 1440, height: 900 } });
		const page = await context.newPage();

		for (const base of ['http://bgw-dev.local', 'http://api.bgw-dev.local']) {
			await page.goto(`${base}/wp-login.php`, { waitUntil: 'domcontentloaded' });
			await page.fill('#user_login', creds.username);
			await page.fill('#user_pass', creds.password);
			await Promise.all([
				page.waitForURL(/\/wp-admin\//, { waitUntil: 'domcontentloaded', timeout: 45000 }),
				page.click('#wp-submit'),
			]);
		}

		await verifyPortal(page, 'Release Manager Dashboard', 'http://bgw-dev.local/wp-admin/admin.php?page=mds-release-manager', 'artist');
		await verifyPortal(page, 'MDS Backstage Dashboard', 'http://bgw-dev.local/wp-admin/options-general.php?page=mds-cloud-broker', 'administrator');
		await verifyPortal(page, 'Cloud Gateway Dashboard', 'http://api.bgw-dev.local/wp-admin/admin.php?page=mds-cloud-gateway', 'administrator');

		await context.close();
	} finally {
		runHelper(['cleanup']);
	}
});
