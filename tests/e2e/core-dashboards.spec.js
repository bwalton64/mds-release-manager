const { test, expect } = require('@playwright/test');
const { execFileSync } = require('node:child_process');

const PHP_BIN = 'C:\\Users\\Brian\\AppData\\Roaming\\Local\\lightning-services\\php-8.2.29+0\\bin\\win64\\php.exe';
const PHP_INI = 'C:\\Users\\Brian\\AppData\\Roaming\\Local\\run\\y0ABrIuRL\\conf\\php\\php.ini';
const HELPER  = 'C:\\Users\\Brian\\.gemini\\antigravity\\brain\\3debe574-2eeb-4d00-8515-3d972d93e27a\\scratch\\e2e-pw-helper.php';

function runHelper(args) {
	const raw = execFileSync(PHP_BIN, ['-c', PHP_INI, HELPER, ...args], { encoding: 'utf8', stdio: ['ignore', 'pipe', 'pipe'] }).trim();
	const lines = raw.split(/\r?\n/).filter((l) => l.trim().length > 0);
	return lines[lines.length - 1] || '';
}

async function verifyDashboard(page, label, url) {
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
		await expect(page.locator('.mds-ui-kpi-grid .mds-ui-kpi').first(), `${label} renders KpiGrid`).toBeVisible({ timeout: 12000 });
		await expect(page.locator('.mds-ui-dash-masonry').first(), `${label} renders DashboardLayout masonry`).toBeVisible({ timeout: 12000 });
		await page.waitForTimeout(700);

		// Verify strict top-to-bottom vertical order: Screen Options -> 4 KPIs -> InfoBox -> (AI Cards) -> Masonry
		const rects = await page.evaluate(() => {
			const top = (sel) => {
				const el = document.querySelector(sel);
				return el ? el.getBoundingClientRect().top : null;
			};
			return {
				screenOpts: top('.mds-ui-screen-options-btn'),
				kpis: top('.mds-ui-kpi-grid'),
				infoBox: top('.mds-ui-dash-layout-wrap > .mds-ui-info-box'),
				aiBand: top('.mds-ui-dash-ai-band'),
				masonry: top('.mds-ui-dash-masonry'),
			};
		});
		expect(rects.screenOpts, `${label} Screen Options on top`).toBeLessThan(rects.kpis);
		expect(rects.kpis, `${label} KPIs above InfoBox`).toBeLessThan(rects.infoBox);
		if (rects.aiBand !== null) {
			expect(rects.infoBox, `${label} InfoBox above AI Cards`).toBeLessThan(rects.aiBand);
			expect(rects.aiBand, `${label} AI Cards above Masonry`).toBeLessThan(rects.masonry);
		} else {
			expect(rects.infoBox, `${label} InfoBox above Masonry`).toBeLessThan(rects.masonry);
		}

		// Accessible GoalsCard progressbar
		const pb = page.locator('[role="progressbar"]').first();
		await expect(pb, `${label} renders GoalsCard progressbar`).toBeVisible();
		const ariaLabel = await pb.getAttribute('aria-label');
		const ariaValueText = await pb.getAttribute('aria-valuetext');
		expect(Boolean(ariaLabel && ariaLabel.length > 0), `${label} progressbar has aria-label`).toBe(true);
		expect(Boolean(ariaValueText && ariaValueText.includes('%')), `${label} progressbar has aria-valuetext`).toBe(true);

		// Screen Options drawer interaction (test 1–4 masonry columns + Reset)
		const soBtn = page.locator('.mds-ui-screen-options-btn').first();
		await expect(soBtn, `${label} has Screen Options button`).toBeVisible();
		await expect(page.locator('.mds-ui-dash-masonry.cols-2').first(), `${label} defaults to 2-column masonry`).toBeVisible();
		await soBtn.click();
		await expect(page.locator('.mds-ui-screen-options-drawer').first(), `${label} opens Screen Options drawer`).toBeVisible();
		await page.locator('.mds-ui-screen-options-drawer button').filter({ hasText: '3 Columns' }).click();
		await expect(page.locator('.mds-ui-dash-masonry.cols-3').first(), `${label} switches to 3-column masonry`).toBeVisible();
		await page.locator('.mds-ui-screen-options-drawer button').filter({ hasText: '4 Columns' }).click();
		await expect(page.locator('.mds-ui-dash-masonry.cols-4').first(), `${label} switches to 4-column masonry`).toBeVisible();
		await page.locator('.mds-ui-screen-options-drawer button').filter({ hasText: '1 Column' }).click();
		await expect(page.locator('.mds-ui-dash-masonry.cols-1').first(), `${label} switches to 1-column masonry`).toBeVisible();
		await page.locator('.mds-ui-screen-options-drawer button').filter({ hasText: 'Reset Default Layout' }).click();
		await expect(page.locator('.mds-ui-dash-masonry.cols-2').first(), `${label} resets to 2-column masonry`).toBeVisible();
		await soBtn.click();

		// WCAG check: zero un-hidden Dashicons inside dashboard cards
		const unhiddenDashicons = await page.locator('.mds-ui-dash-layout-wrap .dashicons:not([aria-hidden="true"])').count();
		const faIcons = await page.locator('.mds-ui-dash-layout-wrap [data-fa-icon]').count();
		const cards = await page.locator('.mds-ui-dash-masonry-item').count();

		console.log(`[DASHBOARD] ${label}: cards=${cards}, faIcons=${faIcons}, aiBand=${rects.aiBand !== null}, order=${Math.round(rects.screenOpts)}<${Math.round(rects.kpis)}<${Math.round(rects.infoBox)}<${Math.round(rects.masonry)}, pb="${ariaValueText}", httpErrs=${httpErrors.length}, consoleErrs=${consoleErrors.length}`);

		expect(unhiddenDashicons, `${label} zero un-hidden decorative Dashicons`).toBe(0);
		expect(faIcons, `${label} uses canonical FA StudioIcons`).toBeGreaterThanOrEqual(2);
		expect(pageErrors, `${label} zero pageErrors`).toEqual([]);
		expect(httpErrors, `${label} zero HTTP 4xx/5xx`).toEqual([]);
		expect(consoleErrors, `${label} zero consoleErrors`).toEqual([]);
	} finally {
		page.off('console', onConsole);
		page.off('pageerror', onPageError);
		page.off('response', onResp);
	}
}

test('Verify All 3 Unified Core Dashboards (Goals, Screen Options, AddOns, WCAG 2.2 AA)', async ({ browser }) => {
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

		await verifyDashboard(page, 'Release Manager Dashboard', 'http://bgw-dev.local/wp-admin/admin.php?page=mds-release-manager');
		await verifyDashboard(page, 'MDS Backstage Dashboard', 'http://bgw-dev.local/wp-admin/admin.php?page=mds-backstage');
		await verifyDashboard(page, 'Cloud Gateway Dashboard', 'http://api.bgw-dev.local/wp-admin/admin.php?page=mds-cloud-gateway');

		await context.close();
	} finally {
		runHelper(['cleanup']);
	}
});
