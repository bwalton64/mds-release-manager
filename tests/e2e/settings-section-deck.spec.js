const { test, expect } = require('@playwright/test');
const { runSuiteHelper } = require('./helpers/localwp-env');

test('Release Details uses the persisted settings section deck', async ({ browser }) => {
	test.setTimeout(120000);
	const creds = JSON.parse(runSuiteHelper(['seed']));
	const context = await browser.newContext({ ignoreHTTPSErrors: true, viewport: { width: 1440, height: 900 } });
	const page = await context.newPage();

	try {
		await page.goto('http://bgw-dev.local/wp-login.php', { waitUntil: 'domcontentloaded' });
		await page.fill('#user_login', creds.username);
		await page.fill('#user_pass', creds.password);
		await Promise.all([
			page.waitForURL(/\/wp-admin\//, { timeout: 45000 }),
			page.click('#wp-submit'),
		]);

		await page.goto('http://bgw-dev.local/wp-admin/post.php?post=92&action=edit', { waitUntil: 'domcontentloaded' });
		await page.getByRole('tab', { name: 'Release Details' }).click();

		const deck = page.locator('.mds-ui-settings-deck');
		const section = page.locator('.mds-ui-settings-section-card').filter({ hasText: 'Label & Distribution' });
		await expect(deck).toBeVisible();
		await expect(section).toBeVisible();
		await expect(page.getByRole('button', { name: 'Screen Options' })).toHaveCount(1);
		await expect(deck.locator('.mds-ui-settings-section-card')).toHaveCount(4);

		await page.getByRole('button', { name: 'Screen Options' }).click();
		await expect(page.locator('.mds-ui-settings-visible-sections')).toHaveCount(0);
		await expect(page.getByText('Section Order', { exact: true })).toHaveCount(0);
		await expect(page.getByRole('button', { name: 'Collapse All' })).toHaveCount(0);
		await expect(section.getByRole('button', { name: /Reorder Label & Distribution/ })).toBeVisible();
		await expect(section.locator('h2')).toHaveCSS('font-weight', '700');
		await page.getByRole('radio', { name: 'One Column' }).check();
		await expect(deck.locator('.mds-ui-settings-deck-grid')).toHaveClass(/cols-1/);

		await page.reload({ waitUntil: 'domcontentloaded' });
		await page.getByRole('tab', { name: 'Release Details' }).click();
		await expect(deck.locator('.mds-ui-settings-deck-grid')).toHaveClass(/cols-1/);

		await page.getByRole('button', { name: 'Screen Options' }).click();
		await page.getByRole('button', { name: 'Reset Layout' }).click();
		await expect(deck.locator('.mds-ui-settings-deck-grid')).toHaveClass(/cols-2/);

		const identityHandle = deck.getByRole('button', { name: /Reorder Release Identity/ });
		await identityHandle.focus();
		await identityHandle.press('ArrowDown');
		await expect(deck.locator('.mds-ui-settings-section-card').nth(0)).toContainText('Primary Artist');
		await expect(deck.locator('.mds-ui-settings-section-card').nth(1)).toContainText('Release Identity');
		await page.getByRole('button', { name: 'Reset Layout' }).click();

		await page.setViewportSize({ width: 782, height: 900 });
		await expect(section.locator('.mds-ui-settings-section-grip')).toHaveCount(0);
		await expect(section).toHaveAttribute('draggable', 'false');
		const overflow = await page.evaluate(() => document.querySelector('.mds-ui-settings-deck').scrollWidth > document.querySelector('.mds-ui-settings-deck').clientWidth);
		expect(overflow).toBe(false);

		await page.goto('http://bgw-dev.local/wp-admin/admin.php?page=mds-release-settings', { waitUntil: 'domcontentloaded' });
		await expect(page.locator('.mds-ui-settings-deck')).toBeVisible();
		await expect(page.locator('.mds-ui-settings-section-card')).toHaveCount(3);
		await page.getByRole('tab', { name: 'Fallback Templates & Routing' }).click();
		await expect(page.locator('.mds-ui-settings-section-card')).toHaveCount(2);
		await page.getByRole('tab', { name: 'AI & Content Protection' }).click();
		await expect(page.locator('.mds-ui-settings-section-card')).toHaveCount(2);
	} finally {
		await context.close();
		runSuiteHelper(['cleanup']);
	}
});
