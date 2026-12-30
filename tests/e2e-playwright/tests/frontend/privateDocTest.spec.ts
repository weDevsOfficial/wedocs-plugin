import { type Browser, type Page, test, expect } from '@playwright/test';
import { BasicLoginPage } from '../../pages/basicLogin';
import { DocPage } from '../../pages/docPage';
import { Selectors } from '../../pages/selectors';
import { DocData, Users } from '../../utils/testData';
import { readBaseline } from '../../utils/baseline';
import { createUser, deleteDocs, seedDocs, type SeededDoc } from '../../utils/wpCli';
import { configureSpecFailFast } from '../../utils/specFailFast';

const S = Selectors.frontend;
const word = DocData.randomWord();
const section = `E2E Private ${word}`;
// Published, but in a section only editors can read.
const inside = `E2E Inside ${word}`;
const open = `E2E Open ${word}`;

let made: Record<string, SeededDoc>;

test.beforeAll(() => {
  const { docId } = readBaseline();
  made = seedDocs([{ title: section, status: 'private', order: 64, children: [{ title: inside }] }, { title: open, order: 65 }], docId);
  createUser(Users.editorUsername, Users.editorPassword, 'editor');
});

test.afterAll(() => deleteDocs([made[section].id, made[open].id]));

/** A page of its own for one reader. */
async function reader(browser: Browser, login?: (page: Page) => Promise<void>) {
  const page = await (await browser.newContext()).newPage();
  await login?.(page);
  return { page, doc: new DocPage(page) };
}

test.describe('A doc only editors can read', () => {
  configureSpecFailFast();

  test('PD0001 : A visitor does not get it by its address', async ({ browser }) => {
    const { page, doc } = await reader(browser);

    for (const title of [section, inside]) {
      expect(await doc.openDoc(made[title].link), title).toBe(404);
      await expect(page.getByTestId(Selectors.docPage.article)).toHaveCount(0);
      await expect(page.getByText(title)).toHaveCount(0);
    }

    expect(await doc.openDoc(made[open].link)).toBe(200);
    // Nor in the list beside a doc they can read.
    const list = page.getByTestId(Selectors.docPage.menuList);
    await expect(list.getByRole('link', { name: open })).toHaveCount(1);
    await expect(list.getByText(section)).toHaveCount(0);
    await expect(list.getByText(inside)).toHaveCount(0);
    await page.context().close();
  });

  test('PD0002 : A visitor does not find it on the docs home or in a search', async ({ browser }) => {
    const { page, doc } = await reader(browser);
    await doc.openPath(readBaseline().pages.D01);

    await expect(page.getByTestId(`wedocs-home-section-${made[open].id}`)).toBeVisible();
    await expect(page.getByTestId(`wedocs-home-section-${made[section].id}`)).toHaveCount(0);
    await expect(page.getByText(inside)).toHaveCount(0);

    await page.getByTestId(S.homeSearchField).click();
    await page.getByTestId(S.searchField).fill(word);
    // The only one of the three with this word that a visitor may read.
    await expect(page.getByTestId(S.searchResult)).toHaveCount(1);
    await expect(page.getByTestId(S.searchResult)).toContainText(open);

    await doc.openDoc(made[open].link);
    await page.getByTestId(Selectors.docPage.search).click();
    await doc.searchFor(word);
    await expect(doc.searchResults()).toHaveCount(1);
    await expect(doc.searchResults()).toContainText(open);
    await page.context().close();
  });

  test('PD0003 : An editor reads it and finds what is in it', async ({ browser }) => {
    const { page, doc } = await reader(browser, (tab) => new BasicLoginPage(tab).basicLogin(Users.editorUsername, Users.editorPassword));

    for (const title of [section, inside]) {
      expect(await doc.openDoc(made[title].link), title).toBe(200);
      await expect(page.getByTestId(Selectors.docPage.article)).toContainText(title);
    }

    await doc.openPath(readBaseline().pages.D01);
    await page.getByTestId(S.homeSearchField).click();
    await page.getByTestId(S.searchField).fill(word);
    await expect(page.getByTestId(S.searchResult).filter({ hasText: inside })).toHaveCount(1);
    await page.context().close();
  });
});
