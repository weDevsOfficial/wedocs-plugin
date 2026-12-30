import { type BrowserContext, type Page, test, expect } from '@playwright/test';
import { BasicLoginPage } from '../../pages/basicLogin';
import { DocsPage } from '../../pages/docs';
import { Pager } from '../../pages/pager';
import { DocData, Users } from '../../utils/testData';
import { wedocsContextOptions } from '../../utils/auth';
import { deleteDocs, seedDocs, wp } from '../../utils/wpCli';
import { configureSpecFailFast } from '../../utils/specFailFast';

const word = DocData.randomWord();
const early = `E2E Early ${word}`;
const late = `E2E Late ${word}`;

let context: BrowserContext;
let page: Page;
let docs: DocsPage;
let pager: Pager;

test.beforeAll(async ({ browser }) => {
  // One before all docs of the site and the others after them. Drafts, so nothing changes for a reader.
  seedDocs([
    { title: early, status: 'draft', order: 0 },
    ...Array.from({ length: 25 }, (_, i) => ({ title: `E2E Crowd ${i + 1} ${word}`, status: 'draft' as const, order: 1000 + i })),
  ]);
  context = await browser.newContext(wedocsContextOptions());
  page = await context.newPage();
  await new BasicLoginPage(page).basicLogin(Users.adminUsername, Users.adminPassword);
  docs = new DocsPage(page);
  pager = new Pager(page);
});

test.afterAll(async () => {
  await context.close();
  deleteDocs(wp<number[]>(`return get_posts( [ 'post_type' => 'docs', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 's' => '${word}' ] );`));
});

test.describe('Pages of the Docs screen', () => {
  configureSpecFailFast();

  test('PG0001 : The next page has the docs that are not on the first', async () => {
    await docs.open();
    const first = await pager.shown();
    expect(first).toHaveLength(20);
    await pager.assertOn(1);

    await pager.next();
    await pager.assertOn(2);
    const second = await pager.shown();
    expect(second.filter((id) => first.includes(id))).toEqual([]);

    const total = wp<number>(`return count( get_posts( [ 'post_type' => 'docs', 'post_status' => 'any', 'post_parent' => 0, 'numberposts' => -1, 'fields' => 'ids' ] ) );`);
    expect(second).toHaveLength(Math.min(20, total - 20));
  });

  test('PG0002 : A search on page 2 finds a doc of page 1', async () => {
    await expect(docs.doc(early)).toHaveCount(0);
    await pager.search(early);
    await expect(docs.doc(early)).toBeVisible();
    await expect(pager.columns()).toHaveCount(1);
    // Without the words the list is back where it was.
    await pager.search('');
    await pager.assertOn(2);
  });

  test('PG0003 : A new doc shows on the page it is on', async () => {
    await pager.open(1);
    await pager.assertOn(1);
    await docs.startDoc(late);
    await docs.saveDraft();

    await expect(docs.doc(late)).toBeVisible();
    await pager.assertOnLast();

    // It is stored there, and not just drawn.
    await page.reload();
    await pager.assertOn(1);
    await expect(docs.doc(late)).toHaveCount(0);
    await pager.next();
    await pager.assertOnLast();
    await expect(docs.doc(late)).toBeVisible();
  });
});
