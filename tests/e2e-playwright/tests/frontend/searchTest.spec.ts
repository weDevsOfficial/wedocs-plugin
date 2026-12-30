import { type BrowserContext, type Page, test, expect } from '@playwright/test';
import { DocPage } from '../../pages/docPage';
import { Selectors } from '../../pages/selectors';
import { DocData } from '../../utils/testData';
import { readBaseline, type Baseline } from '../../utils/baseline';
import { deleteDocs, seedDocs, type SeededDoc } from '../../utils/wpCli';
import { configureSpecFailFast } from '../../utils/specFailFast';

const S = Selectors.frontend;
const word = DocData.randomWord();
const section = `E2E Search ${word}`;
const article = `E2E Finding ${word}`;

let context: BrowserContext;
let page: Page;
let doc: DocPage;
let baseline: Baseline;
let made: Record<string, SeededDoc>;

test.beforeAll(async ({ browser }) => {
  baseline = readBaseline();
  made = seedDocs([{ title: section, order: 60, children: [{ title: article }] }], baseline.docId);
  // A visitor: no saved login.
  context = await browser.newContext();
  page = await context.newPage();
  doc = new DocPage(page);
});

test.afterAll(async () => {
  await context.close();
  deleteDocs([made[section].id]);
});

test.describe('Search of the docs home', () => {
  configureSpecFailFast();

  test('SR0001 : A click opens it, the arrow keys walk through the results and Enter opens one', async () => {
    await doc.openPath(baseline.pages.D01);
    await page.getByTestId(S.homeSearchField).click();

    const field = page.getByTestId(S.searchField);
    await expect(field).toBeFocused();
    await field.fill(word);

    const results = page.getByTestId(S.search).getByTestId(S.searchResult);
    await expect(results).toHaveCount(2);

    await page.keyboard.press('ArrowDown');
    await expect(results.nth(0)).toBeFocused();
    await page.keyboard.press('ArrowDown');
    await expect(results.nth(1)).toBeFocused();
    await page.keyboard.press('ArrowUp');
    await expect(results.nth(0)).toBeFocused();
    await page.keyboard.press('ArrowUp');
    await expect(field).toBeFocused();
    await page.keyboard.press('ArrowDown');
    await page.keyboard.press('ArrowDown');

    const chosen = await results.nth(1).getAttribute('href');
    expect([made[section].link, made[article].link]).toContain(chosen);

    // A doc opens in place of the docs home.
    await page.keyboard.press('Enter');
    await page.waitForURL(chosen!);
    await doc.assertDoc(chosen === made[article].link ? article : section);
  });

  test('SR0002 : The shortcut opens it, Escape closes it and gives the focus back', async () => {
    await doc.openPath(baseline.pages.D01);
    // Not the search field: from there the focus could come back by accident.
    const before = page.getByTestId(S.docTitle).first();
    await before.focus();

    await page.keyboard.press('ControlOrMeta+k');
    await expect(page.getByTestId(S.searchField)).toBeFocused();

    await page.keyboard.press('Escape');
    await expect(page.getByTestId(S.search)).toHaveCount(0);
    await expect(before).toBeFocused();
  });

  test('SR0003 : A word that is in no doc is answered, without a result', async () => {
    await doc.openPath(baseline.pages.D01);
    await page.getByTestId(S.homeSearchSubmit).click();

    const status = page.getByTestId(S.searchStatus);
    const hint = await status.textContent();
    await page.getByTestId(S.searchField).fill(`${word}nowhere`);

    // Empty while it searches, then the answer. The hint of the empty field is not one.
    await expect.poll(async () => ['', hint].includes(await status.textContent()), { message: 'an answer' }).toBe(false);
    await expect(page.getByTestId(S.searchResult)).toHaveCount(0);
  });
});

test.describe('Search of the doc page', () => {
  configureSpecFailFast();

  test('SR0004 : A click opens it, and a word of a title leads to that doc', async () => {
    await doc.openDoc(made[section].link);
    await page.getByTestId(Selectors.docPage.search).click();
    await expect(page.locator(Selectors.docPage.searchField)).toBeFocused();

    await doc.searchFor(`Finding ${word}`);
    await expect(doc.searchResults()).toHaveCount(1);

    // It opens beside the doc that is being read.
    const [found] = await Promise.all([context.waitForEvent('page'), doc.searchResults().click()]);
    await found.waitForURL(made[article].link);
    await new DocPage(found).assertDoc(article);
    await found.close();
  });

  test('SR0005 : The shortcut opens it and Escape closes it', async () => {
    await doc.openDoc(made[section].link);
    await expect(doc.searchDialog()).toBeHidden();

    await page.keyboard.press('ControlOrMeta+k');
    await expect(doc.searchDialog()).toBeVisible();
    await expect(page.locator(Selectors.docPage.searchField)).toBeFocused();

    await page.keyboard.press('Escape');
    await expect(doc.searchDialog()).toBeHidden();
  });

  test('SR0006 : A word that is in no doc is answered, without a result', async () => {
    await doc.openDoc(made[section].link);
    await page.getByTestId(Selectors.docPage.search).click();

    const answer = page.locator(Selectors.docPage.searchEmpty);
    const blank = (await answer.textContent())?.trim() ?? '';

    // First one that is there, so the list has come.
    await doc.searchFor(word);
    await expect(doc.searchResults()).toHaveCount(2);
    await doc.searchFor(`${word}nowhere`);
    await expect(doc.searchResults()).toHaveCount(0);
    await expect(answer).toHaveText(/\S/);
    await expect(answer).not.toHaveText(blank);
  });

  test('SR0011 : The words are marked, and the cross ends a search that is on its way', async () => {
    const counted: string[] = [];
    await page.route('**/search/count*', route => {
      counted.push(route.request().postData() ?? '');
      return route.fulfill({ status: 204 });
    });

    await doc.openDoc(made[section].link);
    await page.getByTestId(Selectors.docPage.search).click();
    await doc.searchFor(word);
    await expect(doc.searchResults()).toHaveCount(2);
    await expect(doc.searchResults().first().locator('mark').first()).toHaveText(word, { ignoreCase: true });

    await doc.searchFor(`${word} `);
    await page.locator('.search-clean').click();
    // Longer than an answer takes, and than a search waits before it is counted.
    await page.waitForTimeout(2500);
    await expect(doc.searchResults()).toHaveCount(0);
    expect(counted).toEqual([]);

    // A search the server did not answer is not one without a result.
    await page.route('**/search/quick*', route => route.fulfill({ status: 429 }));
    await doc.searchFor(`${word}nowhere`);
    await page.waitForTimeout(2500);
    expect(counted).toEqual([]);
    await page.unroute('**/search/quick*');

    await doc.searchFor(`${word}nowhere else`);
    await expect.poll(() => counted.length).toBe(1);
    expect(JSON.parse(counted[0])).toEqual({ query: `${word}nowhere else`, results: 0 });
    await page.unroute('**/search/count*');
  });

  test('SR0012 : A result can be read under the pointer and after it has left', async () => {
    await doc.openDoc(made[section].link);
    await page.getByTestId(Selectors.docPage.search).click();
    await doc.searchFor(word);
    await expect(doc.searchResults()).toHaveCount(2);

    // The lowest contrast of a text in the result with the ground behind it.
    const contrast = () =>
      doc.searchResults().first().evaluate(result => {
        const pen = document.createElement('canvas').getContext('2d', { willReadFrequently: true })!;
        const paint = (colours: string[]) => {
          pen.clearRect(0, 0, 1, 1);
          for (const colour of ['#fff', ...colours]) {
            pen.fillStyle = colour;
            pen.fillRect(0, 0, 1, 1);
          }
          const [r, g, b] = [...pen.getImageData(0, 0, 1, 1).data].map(v => (v / 255 <= 0.03928 ? v / 3294.6 : ((v / 255 + 0.055) / 1.055) ** 2.4));
          return 0.2126 * r + 0.7152 * g + 0.0722 * b;
        };
        const texts = [...result.querySelectorAll('*')].filter(e => [...e.childNodes].some(n => n.nodeType === 3 && n.textContent!.trim()));
        return Math.min(
          ...texts.map(e => {
            const grounds: string[] = [];
            for (let at: Element | null = e; at; at = at.parentElement) grounds.unshift(getComputedStyle(at).backgroundColor);
            const [low, high] = [paint(grounds), paint([...grounds, getComputedStyle(e).color])].sort((x, y) => x - y);
            return (high + 0.05) / (low + 0.05);
          }),
        );
      });

    await doc.searchResults().first().hover();
    await expect.poll(contrast, { message: 'under the pointer' }).toBeGreaterThanOrEqual(4.5);
    await page.locator(Selectors.docPage.searchField).hover();
    await expect.poll(contrast, { message: 'after it has left' }).toBeGreaterThanOrEqual(4.5);
  });

  test('SR0007 : Enter keeps the page, the arrow keys walk through the results and Escape gives the focus back', async () => {
    await doc.openDoc(made[section].link);
    const opener = page.getByTestId(Selectors.docPage.searchSubmit);
    await opener.focus();
    await page.keyboard.press('Enter');

    const field = page.locator(Selectors.docPage.searchField);
    await expect(field).toBeFocused();
    await doc.searchFor(word);
    const results = doc.searchResults();
    await expect(results).toHaveCount(2);

    await page.keyboard.press('Enter');
    await page.keyboard.press('ArrowDown');
    await expect(results.nth(0)).toBeFocused();
    await expect(page).toHaveURL(made[section].link);
    await page.keyboard.press('ArrowDown');
    await expect(results.nth(1)).toBeFocused();
    await page.keyboard.press('ArrowUp');
    await page.keyboard.press('ArrowUp');
    await expect(field).toBeFocused();
    await expect(field).toHaveValue(word);

    await page.keyboard.press('Escape');
    await expect(doc.searchDialog()).toBeHidden();
    await expect(opener).toBeFocused();
  });

  test('SR0008 : On a phone the focus goes back to the button of the list the search was in', async () => {
    await page.setViewportSize({ width: 390, height: 844 });
    await doc.openDoc(made[section].link);
    const list = page.getByTestId(Selectors.docPage.menuOpen);
    await list.click();
    await page.getByTestId(Selectors.docPage.search).click();
    await expect(page.locator(Selectors.docPage.searchField)).toBeFocused();
    await expect(page.getByTestId(Selectors.docPage.menu)).toBeHidden();

    await page.keyboard.press('Escape');
    await expect(doc.searchDialog()).toBeHidden();
    await expect(list).toBeFocused();
  });
});
