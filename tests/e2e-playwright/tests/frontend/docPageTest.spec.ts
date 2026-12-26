import { type BrowserContext, type Page, test, expect } from '@playwright/test';
import { DocPage } from '../../pages/docPage';
import { Selectors } from '../../pages/selectors';
import { DocData } from '../../utils/testData';
import { readBaseline } from '../../utils/baseline';
import { deleteDocs, seedDocs, type SeededDoc } from '../../utils/wpCli';
import { configureSpecFailFast } from '../../utils/specFailFast';

const S = Selectors.docPage;
const word = DocData.randomWord();
const section = `E2E Reading ${word}`;
const articles = ['First', 'Second', 'Third'].map((name) => `E2E ${name} ${word}`);
const long = '<p>One line of a long text.</p>'.repeat(60);

let context: BrowserContext;
let page: Page;
let doc: DocPage;
let made: Record<string, SeededDoc>;

test.beforeAll(async ({ browser }) => {
  made = seedDocs(
    [
      {
        title: section,
        order: 63,
        children: articles.map((title) => ({ title, content: `${long}<h2>Far below</h2>${long}<h3>Deeper still</h3>${long}` })),
      },
    ],
    readBaseline().docId,
  );
  context = await browser.newContext();
  page = await context.newPage();
  doc = new DocPage(page);
});

test.afterAll(async () => {
  await context.close();
  deleteDocs([made[section].id]);
});

test.describe('Page of a doc', () => {
  configureSpecFailFast();

  test('DP0001 : The link of a heading leads to it, also for who opens the address', async () => {
    await doc.openDoc(made[articles[0]].link);
    const heading = doc.heading('Deeper still');
    await expect(heading).not.toBeInViewport();

    const address = await heading.locator(S.headingLink).getAttribute('href');
    expect(address).toMatch(/^#./);

    // As somebody who got the link: a fresh page with that address.
    const other = await context.newPage();
    await other.goto(made[articles[0]].link + address);
    const target = new DocPage(other).heading('Deeper still');
    await expect(target).toBeInViewport();
    await other.close();

    await heading.locator(S.headingLink).click();
    await expect(page).toHaveURL(made[articles[0]].link + address);
    // At the top of the window, not just somewhere in it.
    await expect.poll(async () => (await heading.boundingBox())!.y).toBeLessThan(200);
  });

  test('DP0002 : Next and Previous walk through the articles in their order', async () => {
    await doc.openDoc(made[articles[0]].link);

    for (const title of articles.slice(1)) {
      await page.getByTestId(S.navNext).click();
      await page.waitForURL(made[title].link);
      await doc.assertDoc(title);
    }

    await page.getByTestId(S.navPrev).click();
    await page.waitForURL(made[articles[1]].link);
    await doc.assertDoc(articles[1]);

    // Before the first article is the section it is in.
    await doc.openDoc(made[articles[0]].link);
    await page.getByTestId(S.navPrev).click();
    await page.waitForURL(made[section].link);
  });

  test('DP0003 : The picker leads to another doc', async () => {
    const other = DocData.pagination(1);
    await doc.openDoc(made[section].link);

    await doc.pickDoc(other);
    await doc.assertDoc(other);

    // It names the doc that is open now, and leads back.
    await expect(page.getByTestId(S.pickerToggle)).toHaveText(other);
    await doc.pickDoc(DocData.baseline.title);
    await doc.assertDoc(DocData.baseline.title);
  });

  test('DP0004 : On a phone the list of docs is a drawer that opens, closes and leads on', async () => {
    await page.setViewportSize({ width: 390, height: 844 });
    await doc.openDoc(made[articles[0]].link);
    const drawer = page.getByTestId(S.menu);
    const open = page.getByTestId(S.menuOpen);
    await expect(drawer).toBeHidden();

    await open.click();
    await expect(drawer).toBeInViewport();
    await expect(page.getByTestId(S.menuClose)).toBeFocused();
    await page.getByTestId(S.menuClose).click();
    await expect(drawer).toBeHidden();
    await expect(open).toBeFocused();

    await open.click();
    await expect(drawer).toBeVisible();
    await page.keyboard.press('Escape');
    await expect(drawer).toBeHidden();

    await open.click();
    await page.getByTestId(S.menuList).getByRole('link', { name: articles[2] }).click();
    await page.waitForURL(made[articles[2]].link);
    await doc.assertDoc(articles[2]);
    await expect(drawer).toBeHidden();
  });

  test('DP0005 : On a wide screen the same list stands beside the text', async () => {
    await page.setViewportSize({ width: 1440, height: 900 });
    await doc.openDoc(made[articles[0]].link);
    await expect(page.getByTestId(S.menuOpen)).toBeHidden();
    await expect(page.getByTestId(S.menuList).getByRole('link', { name: articles[0] })).toBeVisible();
  });

  test('DP0006 : The print button prints the article alone, with its closed boxes open', async () => {
    await context.addInitScript(() => {
      window.close = () => {};
      window.print = () => document.documentElement.setAttribute('data-printed', '');
    });
    await doc.openDoc(made[articles[2]].link);
    await page.evaluate(() =>
      document
        .querySelector('.wedocs-single-content article .entry-content')!
        .insertAdjacentHTML('afterbegin', '<details><summary>More</summary><p id="inside">Inside</p></details>'),
    );

    // The second time everything is in the browser's cache, and the window is ready at once.
    for (let time = 0; time < 2; time++) {
      const [paper] = await Promise.all([context.waitForEvent('page'), page.getByTestId(S.print).click()]);

      await expect(paper.locator('html[data-printed]')).toBeAttached();
      await expect(paper).toHaveTitle(articles[2]);
      await expect(paper.getByRole('heading', { level: 1 })).toHaveText(articles[2]);
      await expect(paper.locator('#inside')).toBeVisible();
      await expect(paper.getByTestId(S.navPrev)).toHaveCount(0);
      await paper.close();
    }

    // A browser that blocks the window prints the page.
    await page.evaluate(() => {
      window.open = () => null;
    });
    await page.getByTestId(S.print).click();
    await expect(page.locator('html[data-printed]')).toBeAttached();
  });
});
