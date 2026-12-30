import { type BrowserContext, test, expect } from '@playwright/test';
import { BasicLoginPage } from '../../pages/basicLogin';
import { DocsPage } from '../../pages/docs';
import { Selectors } from '../../pages/selectors';
import { DocData, Users } from '../../utils/testData';
import { wedocsContextOptions } from '../../utils/auth';
import { deleteDocs, seedDocs, storedOrder, type SeededDoc } from '../../utils/wpCli';
import { configureSpecFailFast } from '../../utils/specFailFast';

const word = DocData.randomWord();
const title = `E2E Windows ${word}`;
const [one, two, three] = ['One', 'Two', 'Three'].map((name) => `E2E ${name} ${word}`);

let context: BrowserContext;
let first: DocsPage;
let second: DocsPage;
let made: Record<string, SeededDoc>;

test.beforeAll(async ({ browser }) => {
  // A draft: only the admin sees it, so the specs of the site keep their list. Near the front of the board.
  made = seedDocs([{ title, status: 'draft', order: 1, children: [{ title: one }, { title: two }, { title: three }] }]);
  context = await browser.newContext(wedocsContextOptions());
  first = new DocsPage(await context.newPage());
  await new BasicLoginPage(first.page).basicLogin(Users.adminUsername, Users.adminPassword);
  second = new DocsPage(await context.newPage());
});

test.afterAll(async () => {
  await context.close();
  deleteDocs([made[title].id]);
});

test.describe('The docs in two windows', () => {
  configureSpecFailFast();

  test('TW0001 : A move in the window that is out of date is refused, and the right order shows', async () => {
    const { id } = made[title];

    for (const window of [first, second]) {
      await window.open();
      await window.assertSections(id, [one, two, three]);
    }

    expect(await first.moveSection(made[one].id, 'down')).toBe(200);
    await first.assertSections(id, [two, one, three]);
    expect(storedOrder(id)).toEqual([two, one, three]);

    // The second window still shows the order from before.
    await second.assertSections(id, [one, two, three]);
    expect(await second.moveSection(made[three].id, 'up')).toBe(409);

    await expect(second.page.locator(Selectors.faq.toast)).toHaveText(/\S/);
    await second.assertSections(id, [two, one, three]);
    expect(storedOrder(id), 'the order of the first window stays').toEqual([two, one, three]);
  });

  test('TW0002 : After that the same move works', async () => {
    const { id } = made[title];

    expect(await second.moveSection(made[three].id, 'up')).toBe(200);
    expect(storedOrder(id)).toEqual([two, three, one]);

    await first.page.reload();
    await first.assertSections(id, [two, three, one]);
  });
});
