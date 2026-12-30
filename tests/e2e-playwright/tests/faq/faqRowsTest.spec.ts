import { type BrowserContext, type Page, test, expect } from '@playwright/test';
import { BasicLoginPage } from '../../pages/basicLogin';
import { FaqPage } from '../../pages/faq';
import { Selectors } from '../../pages/selectors';
import { FaqData, Users } from '../../utils/testData';
import { wedocsContextOptions } from '../../utils/auth';
import { configureSpecFailFast } from '../../utils/specFailFast';

const S = Selectors.faq;
const title = FaqData.randomGroup().title;
const renamed = FaqData.randomGroup().title;
const question = `Rows question ${Date.now()}`;

let context: BrowserContext;
let page: Page;
let faq: FaqPage;

test.beforeAll(async ({ browser }) => {
  context = await browser.newContext(wedocsContextOptions());
  page = await context.newPage();
  faq = new FaqPage(page);
  await new BasicLoginPage(page).basicLogin(Users.adminUsername, Users.adminPassword);
  // As for somebody who never chose a view.
  await page.evaluate(() => window.localStorage.removeItem('wedocs-view-faq'));
  await faq.navigateToURL(faq.faqPage);
  await faq.waitForApp();
});

test.afterAll(async () => {
  await context.close();
});

test.describe('The FAQ as rows, its first view', () => {
  configureSpecFailFast();

  test('FR0001 : A new question shows at once in its group, which opens for it', async () => {
    await faq.createGroup(title);
    await expect(faq.group(title).getByTestId(S.rowOpen)).toHaveAttribute('aria-expanded', 'false');

    await faq.addFaq(title, question, 'An answer.');
    await expect(faq.group(title).getByTestId(S.rowOpen)).toHaveAttribute('aria-expanded', 'true');
    await expect(faq.question(question)).toBeVisible();
  });

  test('FR0004 : A question is dragged to another place of its group, and stays there', async () => {
    const other = `${question} second`;
    const titles = () => faq.group(title).getByRole('heading', { level: 3 }).allTextContents();
    await faq.addFaq(title, other, 'Another answer.');
    await expect.poll(titles).toEqual([question, other]);

    // A new group is the last one, below the window.
    await faq.question(other).scrollIntoViewIfNeeded();
    const from = await faq.question(question).boundingBox();
    const to = await faq.question(other).boundingBox();
    const saved = page.waitForResponse(
      (r) => /wedocs\/v1\/faq/.test(decodeURIComponent(r.url())) && r.request().method() !== 'GET',
    );
    // On the row itself, beside its text.
    await page.mouse.move(from!.x + from!.width / 2, from!.y + from!.height / 2);
    await page.mouse.down();
    await page.mouse.move(to!.x + to!.width / 2, to!.y + to!.height / 2 + 5, { steps: 15 });
    await page.mouse.up();
    expect((await saved).ok()).toBe(true);
    await expect.poll(titles).toEqual([other, question]);

    await faq.reloadAndWait();
    await faq.group(title).getByTestId(S.rowOpen).click();
    await expect.poll(titles).toEqual([other, question]);
  });

  test('FR0002 : The switch of a group is kept', async () => {
    const active = faq.group(title).getByTestId(S.rowActive);
    await expect(active).toBeChecked();

    const saved = page.waitForResponse(
      (r) => /wedocs\/v1\/faq-groups\//.test(decodeURIComponent(r.url())) && r.request().method() !== 'GET',
    );
    await active.click();
    expect((await saved).ok()).toBe(true);

    await faq.reloadAndWait();
    await expect(active).not.toBeChecked();
  });

  test('FR0003 : A group is renamed and deleted from its row', async () => {
    await faq.group(title).getByTestId(S.rowEdit).click();
    await page.getByTestId(Selectors.admin.field('name')).fill(renamed);
    await page.getByTestId(Selectors.admin.save).click();
    await faq.assertGroupVisible(renamed);
    await faq.assertGroupAbsent(title);

    await faq.group(renamed).getByTestId(S.rowDelete).click();
    await page.getByTestId(Selectors.admin.confirmYes).click();
    await faq.assertGroupAbsent(renamed);
    await faq.reloadAndWait();
    await faq.assertGroupAbsent(renamed);
  });
});
