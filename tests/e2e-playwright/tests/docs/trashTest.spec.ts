import { type BrowserContext, type Page, test, expect } from '@playwright/test';
import { BasicLoginPage } from '../../pages/basicLogin';
import { DocsPage } from '../../pages/docs';
import { Selectors } from '../../pages/selectors';
import { DocData, Users } from '../../utils/testData';
import { wedocsContextOptions } from '../../utils/auth';
import { deleteDocs, seedDocs, wp, type SeededDoc } from '../../utils/wpCli';
import { configureSpecFailFast } from '../../utils/specFailFast';

const S = Selectors.trash;
const word = DocData.randomWord();
const [title, section, article, other] = ['Doc', 'Section', 'Article', 'Other'].map((name) => `E2E ${name} ${word}`);

let context: BrowserContext;
let page: Page;
let docs: DocsPage;
let made: Record<string, SeededDoc>;

/** The statuses of what this spec made. False for one that is gone. */
const statuses = (...titles: string[]) =>
  wp<(string | false)[]>(`return array_map( 'get_post_status', [ ${titles.map((one) => made[one].id).join(', ')} ] );`);

/** Open the Trash from the Docs screen, and leave only what this spec made. */
async function openTrash() {
  await docs.open();
  await page.getByTestId(Selectors.docs.trash).click();
  await docs.assertScreen('Trash');
  await page.getByTestId(Selectors.admin.search).fill(word);
}

test.beforeAll(async ({ browser }) => {
  // Drafts, so the specs of the site keep their list.
  made = seedDocs([
    { title, status: 'draft', children: [{ title: section, children: [{ title: article }] }] },
    { title: other, status: 'draft' },
  ]);
  // The article by itself, then the doc with its section.
  wp(`array_map( 'wp_trash_post', [ ${made[article].id}, ${made[title].id}, ${made[other].id} ] );`);
  context = await browser.newContext(wedocsContextOptions());
  page = await context.newPage();
  docs = new DocsPage(page);
  await new BasicLoginPage(page).basicLogin(Users.adminUsername, Users.adminPassword);
});

test.afterAll(async () => {
  await context.close();
  deleteDocs(Object.values(made).map(({ id }) => id));
});

test.describe('The Trash of the docs', () => {
  configureSpecFailFast();

  test('TR0001 : The Trash button opens our own screen, with what was trashed by itself', async () => {
    await openTrash();
    expect(page.url()).toContain('page=wedocs#/trash');
    await expect(page.getByTestId(Selectors.admin.nav('docs'))).toHaveAttribute('aria-current', 'page');

    await expect(page.getByTestId(S.row(made[title].id))).toContainText(title);
    await expect(page.getByTestId(S.row(made[article].id))).toContainText(section);
    await expect(page.getByTestId(S.row(made[other].id))).toBeVisible();
    // It went along with its doc.
    await expect(page.getByTestId(S.row(made[section].id))).toHaveCount(0);
  });

  test('TR0002 : An article is not restored below a doc that is in Trash', async () => {
    await page.getByTestId(S.restore(made[article].id)).click();
    await expect(page.locator(Selectors.faq.toast).first()).toContainText(title);
    expect(statuses(article)).toEqual(['trash']);
  });

  test('TR0003 : A doc comes back with its section, then its article can', async () => {
    for (const one of [title, article]) {
      await page.getByTestId(S.restore(made[one].id)).click();
      await expect(page.getByTestId(S.row(made[one].id))).toHaveCount(0);
    }

    expect(statuses(title, section, article)).toEqual(['draft', 'publish', 'publish']);
  });

  test('TR0004 : A doc is deleted for good after the question, not before', async () => {
    await page.getByTestId(S.remove(made[other].id)).click();
    await page.getByTestId(Selectors.admin.confirmNo).click();
    await expect(page.getByTestId(Selectors.admin.confirm)).toHaveCount(0);
    expect(statuses(other)).toEqual(['trash']);

    await page.getByTestId(S.remove(made[other].id)).click();
    await page.getByTestId(Selectors.admin.confirmYes).click();
    await expect(page.getByTestId(S.row(made[other].id))).toHaveCount(0);
    expect(statuses(other, title)).toEqual([false, 'draft']);
  });

  test('TR0005 : The way back leads to the docs', async () => {
    await page.getByTestId(S.back).click();
    await docs.assertScreen('Docs');
  });

  test('TR0006 : Empty Trash asks first', async () => {
    wp(`wp_trash_post( ${made[title].id} );`);
    await openTrash();
    await page.getByTestId(S.emptyTrash).click();
    await expect(page.getByTestId(Selectors.admin.confirm)).toContainText(/\d/);
    // Other specs can have docs in there: do not go on.
    await page.getByTestId(Selectors.admin.confirmNo).click();
    expect(statuses(title, section, article)).toEqual(['trash', 'trash', 'trash']);
  });
});
