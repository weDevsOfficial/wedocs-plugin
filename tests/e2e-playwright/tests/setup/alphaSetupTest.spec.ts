import { Browser, BrowserContext, Page, test, chromium, expect } from '@playwright/test';
import { BasicLoginPage } from '../../pages/basicLogin';
import { DocsPage } from '../../pages/docs';
import { FaqPage } from '../../pages/faq';
import { Selectors } from '../../pages/selectors';
import { Users } from '../../utils/testData';
import { saveAdminAuth } from '../../utils/auth';
import { saveBaseline } from '../../utils/baseline';
import { configureSpecFailFast } from '../../utils/specFailFast';

let browser: Browser;
let context: BrowserContext;
let page: Page;

test.beforeAll(async () => {
  browser = await chromium.launch();
  context = await browser.newContext();
  page = await context.newPage();
});

test.afterAll(async () => {
  // Persist the admin session so every later spec reuses it and skips wp-login.
  // Best-effort: an empty state just makes those specs log in normally.
  await saveAdminAuth(context).catch(() => {});
  await context.close();
  await browser.close();
});

test.describe('Login and Setup (Free)', () => {
  configureSpecFailFast();

  test('LS0001 : Admin logs into WP dashboard', { tag: ['@Basic'] }, async () => {
    const login = new BasicLoginPage(page);
    await login.basicLogin(Users.adminUsername, Users.adminPassword);
  });

  test('LS0002 : weDocs menu visible in sidebar', { tag: ['@Basic'] }, async () => {
    const docs = new DocsPage(page);
    await docs.assertMenuVisible();
  });

  test('LS0003 : Docs screen opens', { tag: ['@Basic'] }, async () => {
    const docs = new DocsPage(page);
    await docs.open();
    await docs.assertScreen('All Docs');
    await docs.assertNewDocButton();
  });

  test('LS0004 : Dashboard screen opens', { tag: ['@Basic'] }, async () => {
    const docs = new DocsPage(page);
    await docs.openDashboard();
    await docs.assertScreen('Dashboard');
  });

  test('LS0005 : FAQ screen opens', { tag: ['@Basic'] }, async () => {
    const faq = new FaqPage(page);
    await faq.open();
    await expect(page.getByTestId(Selectors.admin.title)).toHaveText('FAQ');
  });

  test('LS0006 : A screen has exactly one h1', { tag: ['@Basic'] }, async () => {
    const faq = new FaqPage(page);
    // A heading of the page around the app would make two.
    expect(await faq.headingCount()).toBe(1);
  });

  // Seed the shared fixtures the feature specs read, rather than each spec
  // creating (and racing on) its own. Persisted to baseline.json.
  test('LS0007 : Seed baseline docs, FAQs and shortcode pages', { tag: ['@Basic'] }, async () => {
    const docs = new DocsPage(page);
    await docs.open();

    const baseline = await saveBaseline(page);

    expect(baseline.docId).toBeGreaterThan(0);
    expect(baseline.faqGroupId).toBeGreaterThan(0);
    expect(baseline.faqIds).toHaveLength(3);
    expect(Object.keys(baseline.pages).length).toBeGreaterThan(20);
  });
});
