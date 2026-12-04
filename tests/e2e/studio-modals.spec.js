const { test, expect } = require('@playwright/test');
const { runSuiteHelper } = require('./helpers/localwp-env');

function runHelper(args) {
	return runSuiteHelper(args);
}

async function verifyStudioModal(page, btnLabel, minNavItems = 4) {
	const consoleErrors = [];
	const pageErrors = [];
	const httpErrors = [];

	const onConsole = (m) => {
		if (m.type() === 'error' && !m.text().includes('Permissions policy violation')) consoleErrors.push(m.text());
	};
	const onPageError = (e) => pageErrors.push(String(e));
	const onResp = (r) => {
		if (r.status() >= 400) httpErrors.push(`${r.status()} ${r.url()}`);
	};

	page.on('console', onConsole);
	page.on('pageerror', onPageError);
	page.on('response', onResp);

	try {
		const btn = page.locator('button.page-title-action').filter({ hasText: btnLabel }).first();
		await expect(btn, `Trigger button "${btnLabel}" visible`).toBeVisible({ timeout: 10000 });
		const hasTriggerIcon = (await btn.locator('[data-fa-icon], svg').count()) > 0;
		expect(hasTriggerIcon, `Trigger button "${btnLabel}" has Font Awesome SVG icon`).toBe(true);

		await btn.click();
		const frame = page.locator('.mds-ui-app-modal-frame').first();
		await expect(frame, `"${btnLabel}" opens unified AppModalShell`).toBeVisible({ timeout: 8000 });

		// 1. Flush-docked sidebar exists inside AppModalShell, and NO nested legacy sidebar inside <main>
		const dockedNavCount = await frame.locator('.mds-ui-app-modal-body > nav.mds-ui-app-modal-nav').count();
		const nestedSidebarCount = await frame.locator('.mds-ui-app-modal-main .mds-cr-app-sidebar, .mds-ui-app-modal-main .mds-cm-app-sidebar').count();
		const navBtnCount = await frame.locator('.mds-ui-app-modal-nav .mds-ui-app-modal-nav-btn').count();
		const navIconCount = await frame.locator('.mds-ui-app-modal-nav .mds-ui-app-modal-nav-btn svg').count();

		// 2. Instant StudioDashboard renders immediately
		const hasDashboard = (await frame.locator('.mds-ui-studio-dashboard').count()) > 0;
		const mainText = await frame.locator('.mds-ui-app-modal-main').innerText();
		const hasObjectObject = mainText.includes('[object Object]');

		console.log(`[STUDIO] ${btnLabel}: dockedNav=${dockedNavCount}, nestedSidebar=${nestedSidebarCount}, navBtns=${navBtnCount}, navIcons=${navIconCount}, dashboard=${hasDashboard}, httpErrs=${httpErrors.length}, consoleErrs=${consoleErrors.length}`);

		expect(dockedNavCount, `"${btnLabel}" has flush-docked AppModalShell sidebar`).toBe(1);
		expect(nestedSidebarCount, `"${btnLabel}" has zero disconnected nested sidebars`).toBe(0);
		expect(navBtnCount, `"${btnLabel}" sidebar has nav items`).toBeGreaterThanOrEqual(minNavItems);
		expect(navIconCount, `"${btnLabel}" sidebar items have icons`).toBeGreaterThanOrEqual(minNavItems);
		expect(hasDashboard, `"${btnLabel}" renders instant StudioDashboard`).toBe(true);
		expect(hasObjectObject, `"${btnLabel}" has no [object Object]`).toBe(false);
		expect(pageErrors, `"${btnLabel}" zero pageErrors`).toEqual([]);
		expect(httpErrors, `"${btnLabel}" zero HTTP 4xx/5xx`).toEqual([]);
		expect(consoleErrors, `"${btnLabel}" zero MDS consoleErrors`).toEqual([]);

		// Close modal cleanly via Escape
		await page.keyboard.press('Escape');
		await expect(frame).toBeHidden({ timeout: 5000 });
	} finally {
		page.off('console', onConsole);
		page.off('pageerror', onPageError);
		page.off('response', onResp);
	}
}

test('Verify all 4 Unified Studio Modals on Release 92 & Artist 70', async ({ browser }) => {
	test.setTimeout(180000);
	const creds = JSON.parse(runHelper(['seed']));
	try {
		const context = await browser.newContext({ ignoreHTTPSErrors: true, viewport: { width: 1440, height: 900 } });
		const page = await context.newPage();

		await page.goto('http://bgw-dev.local/wp-login.php', { waitUntil: 'domcontentloaded' });
		await page.fill('#user_login', creds.username);
		await page.fill('#user_pass', creds.password);
		await Promise.all([
			page.waitForURL(/\/wp-admin\//, { waitUntil: 'domcontentloaded', timeout: 45000 }),
			page.click('#wp-submit'),
		]);

		// Release 92: Catalog Studio, Commerce Studio, Promotion Studio
		await page.goto('http://bgw-dev.local/wp-admin/post.php?post=92&action=edit', { waitUntil: 'domcontentloaded' });
		await page.waitForTimeout(1500);
		await page.evaluate(() => { const d = document.getElementById('post-lock-dialog'); if (d) d.remove(); });
		await verifyStudioModal(page, 'Catalog Studio');
		await verifyStudioModal(page, 'Commerce Studio');
		await verifyStudioModal(page, 'Promotion Studio');

		// Artist 70: Catalog Studio, Commerce Studio, Frontstage Studio
		await page.goto('http://bgw-dev.local/wp-admin/post.php?post=70&action=edit', { waitUntil: 'domcontentloaded' });
		await page.waitForTimeout(1500);
		await page.evaluate(() => { const d = document.getElementById('post-lock-dialog'); if (d) d.remove(); });
		await verifyStudioModal(page, 'Catalog Studio');
		await verifyStudioModal(page, 'Commerce Studio', 3);
		await verifyStudioModal(page, 'Frontstage Studio');

		await context.close();
	} finally {
		runHelper(['cleanup']);
	}
});
