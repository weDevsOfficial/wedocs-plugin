import { type BrowserContext, type Page, test, expect } from '@playwright/test';
import { BasicLoginPage } from '../../pages/basicLogin';
import { DocsPage } from '../../pages/docs';
import { Selectors } from '../../pages/selectors';
import { DocData, Users } from '../../utils/testData';
import { wedocsContextOptions } from '../../utils/auth';
import { deleteDocs, seedDocs, storedOrder, type SeededDoc } from '../../utils/wpCli';
import { configureSpecFailFast } from '../../utils/specFailFast';

const word = DocData.randomWord();
const title = `E2E Cards ${word}`;
const [one, two] = ['One', 'Two'].map((name) => `E2E ${name} ${word}`);
const article = `E2E Text ${word}`;
const [inner, next] = ['Inner', 'Next'].map((name) => `E2E ${name} ${word}`);
const S = Selectors.docs;

let context: BrowserContext;
let page: Page;
let docs: DocsPage;
let made: Record<string, SeededDoc>;

test.beforeAll(async ({ browser }) => {
  // A draft: only the admin sees it, so the specs of the site keep their list.
  made = seedDocs([
    { title, status: 'draft', order: 1, children: [{ title: one, children: [{ title: article, children: [{ title: inner }, { title: next }] }] }, { title: two }] },
  ]);
  context = await browser.newContext(wedocsContextOptions());
  page = await context.newPage();
  docs = new DocsPage(page);
  await new BasicLoginPage(page).basicLogin(Users.adminUsername, Users.adminPassword);
});

test.afterAll(async () => {
  await context.close();
  deleteDocs([made[title].id]);
});

test.describe('The docs as cards, and the page of a doc', () => {
  configureSpecFailFast();

  test('DG0001 : The docs open as cards, and a card leads to the page of its doc', async () => {
    // As for somebody who never chose a view: not docs.open(), and without what the saved login remembers.
    await page.evaluate(() => window.localStorage.removeItem('wedocs-view-docs'));
    await docs.navigateToURL(docs.docsPage);
    await docs.waitForApp();
    await expect(page.getByTestId(Selectors.admin.columnOf(made[title].id))).toContainText('2 Sections');

    await page.getByTestId(S.openDoc(made[title].id)).click();
    await expect(page).toHaveURL(new RegExp(`#/docs/${made[title].id}$`));
    await docs.assertLit('docs');
    await expect(page.getByTestId(S.article(made[article].id))).toBeVisible();
  });

  test('DG0005 : Articles inside an article fold, and are dragged by their handle', async () => {
    const fold = page.getByTestId(S.foldArticle(made[article].id));
    await expect(fold).toHaveText('2');
    await fold.click();
    await expect(page.getByTestId(S.article(made[inner].id))).toHaveCount(0);
    await fold.click();

    const handle = page.getByTestId(S.dragArticle(made[inner].id));
    await expect(handle).toBeVisible();
    await page.getByTestId(S.article(made[next].id)).scrollIntoViewIfNeeded();
    const from = (await handle.boundingBox())!;
    const to = (await page.getByTestId(S.article(made[next].id)).boundingBox())!;
    const saved = page.waitForResponse((r) => /wedocs\/v1\/docs\/order/.test(decodeURIComponent(r.url())));
    await page.mouse.move(from.x + from.width / 2, from.y + from.height / 2);
    await page.mouse.down();
    await page.mouse.move(from.x + from.width / 2, to.y + to.height / 2 + 5, { steps: 15 });
    await page.mouse.up();
    expect((await saved).ok()).toBe(true);
    await expect.poll(() => storedOrder(made[article].id)).toEqual([next, inner]);
  });

  test('DG0002 : A section folds, and a new order of the sections is kept', async () => {
    await page.getByTestId(S.openSection(made[one].id)).click();
    await expect(page.getByTestId(S.article(made[article].id))).toHaveCount(0);

    expect(await docs.moveSection(made[one].id, 'down')).toBe(200);
    await expect.poll(() => storedOrder(made[title].id)).toEqual([two, one]);
  });

  test('DG0003 : A search opens what it finds, and the way back leads to the cards', async () => {
    await page.getByTestId(Selectors.admin.search).fill(article);
    await expect(page.getByTestId(S.article(made[article].id))).toBeVisible();
    await expect(page.getByTestId(S.openSection(made[two].id))).toHaveCount(0);

    await page.getByTestId(S.back).click();
    await expect(page.getByTestId(S.openDoc(made[title].id))).toBeVisible();
  });

  test('DG0004 : The menu of WordPress folds and unfolds, and the app takes the room', async () => {
    const button = page.locator('#collapse-button');
    const left = async () => (await page.locator('h1:visible').first().boundingBox())?.x ?? 0;
    // Short, so the menu is longer than the window and its button has to be scrolled to.
    await page.setViewportSize({ width: 1280, height: 600 });
    const wide = await left();

    await button.click();
    await expect(button).toHaveAttribute('aria-expanded', 'false');
    await expect.poll(left).toBeLessThan(wide - 100);

    await button.click();
    await expect(button).toHaveAttribute('aria-expanded', 'true');
    await expect.poll(left).toBe(wide);
  });
});
