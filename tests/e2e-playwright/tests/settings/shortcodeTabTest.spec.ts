import { Browser, BrowserContext, Page, test, chromium, expect } from '@playwright/test';
import { BasicLoginPage } from '../../pages/basicLogin';
import { SettingsPage } from '../../pages/settings';
import { Selectors } from '../../pages/selectors';
import { Users } from '../../utils/testData';
import { wedocsContextOptions } from '../../utils/auth';
import { rest } from '../../utils/apiHelper';
import { configureSpecFailFast } from '../../utils/specFailFast';

let browser: Browser;
let context: BrowserContext;
let page: Page;
let settings: SettingsPage;

test.beforeAll(async () => {
  browser = await chromium.launch();
  context = await browser.newContext({
    ...wedocsContextOptions(),
    permissions: ['clipboard-read', 'clipboard-write'],
  });
  page = await context.newPage();
  const login = new BasicLoginPage(page);
  await login.basicLogin(Users.adminUsername, Users.adminPassword);
  settings = new SettingsPage(page);
  await settings.open();
  await settings.openPanel('shortcodes');
});

test.afterAll(async () => {
  await context.close();
  await browser.close();
});

test.describe('Settings: Shortcodes panel', () => {
  configureSpecFailFast();

  test('ST0001 : The panel lists both free shortcodes', async () => {
    const cards = await settings.shortcodeCards();
    const titles = cards.map((c) => c.title);

    expect(titles).toContain('Documentation List');
    expect(titles).toContain('FAQ Section');
  });

  test('ST0002 : Every listed shortcode carries a plan badge', async () => {
    const cards = await settings.shortcodeCards();

    for (const card of cards) {
      expect(card.plan, `${card.title} should carry a plan badge`).toMatch(/^(Free|Pro)$/);
    }
  });

  test('ST0003 : With Pro inactive the Changelog card is not advertised', async () => {
    // A shortcode the site cannot render must not appear.
    const cards = await settings.shortcodeCards();
    expect(cards.map((c) => c.title)).not.toContain('Changelog');

    const free = cards.filter((c) => c.plan === 'Free');
    expect(free).toHaveLength(cards.length);
  });

  test('ST0004 : Documented attributes match what the shortcode accepts', async () => {
    const cards = await settings.shortcodeCards();

    const docs = cards.find((c) => c.title === 'Documentation List')!;
    expect(docs.attributes).toEqual(['template', 'heading', 'include', 'exclude', 'col', 'items', 'paginate', 'more', 'new_tab', 'trending', 'recent', 'products', 'dark_topics', 'categories']);

    const faq = cards.find((c) => c.title === 'FAQ Section')!;
    expect(faq.attributes).toEqual(['group', 'limit', 'orderby', 'order']);
  });

  test('ST0005 : Every example is a shortcode the site can actually run', async () => {
    const cards = await settings.shortcodeCards();

    for (const card of cards) {
      expect(card.example, `${card.title} example`).toMatch(/^\[wedocs(_faq)?\b.*\]$/);
    }
  });

  test('ST0006 : Copy puts the example on the clipboard', async () => {
    for (const card of await settings.shortcodeCards()) {
      await page.getByTestId(Selectors.settings.copy(card.tag)).click();
      await expect.poll(() => page.evaluate(() => navigator.clipboard.readText())).toBe(card.example);
    }
  });

  test('ST0008 : What is chosen goes on a new page with a click, and the page is listed', async () => {
    const card = page.getByTestId('wedocs-shortcode-wedocs');
    const title = `E2E docs ${Date.now()}`;

    await page.getByTestId('wedocs-shortcode-options-wedocs').click();
    await page.getByTestId('wedocs-setting-shortcode.wedocs.template').click();
    await page.getByRole('option', { name: 'Tiles', exact: true }).click();
    await page.getByTestId('wedocs-setting-shortcode.wedocs.heading').fill('Ask "us"');
    await expect(card.locator('code').first()).toHaveText('[wedocs template="tiles" heading="Ask us"]');

    await page.getByTestId('wedocs-shortcode-add-wedocs').click();
    await page.getByTestId('wedocs-add-title').fill(title);
    const [saved] = await Promise.all([
      page.waitForResponse((r) => r.url().includes('/wp/v2/pages') && r.request().method() === 'POST'),
      page.getByTestId('wedocs-form-save').click(),
    ]);
    const { id, link } = await saved.json();

    try {
      await expect(page.getByTestId('wedocs-form')).toHaveCount(0);
      const all = page.getByRole('button', { name: 'Show all pages' });
      if (await all.count()) {
        await all.first().click();
      }
      await expect(page.getByTestId('wedocs-used-on-wedocs').getByRole('link', { name: `View ${title}` })).toHaveAttribute('href', link);

      const visit = await context.newPage();
      await visit.goto(link);
      await expect(visit.getByRole('heading', { name: 'Ask us' })).toBeVisible();
      await visit.close();
    } finally {
      await rest(page, `/wp/v2/pages/${id}?force=true`, 'DELETE');
    }
  });

  test('ST0007 : The panel renders without console errors', async () => {
    const errors: string[] = [];
    page.on('console', (m) => m.type() === 'error' && errors.push(m.text()));

    await settings.open();
    await settings.openPanel('shortcodes');
    await page.waitForTimeout(1000);

    expect(errors).toEqual([]);
  });
});
