import { type BrowserContext, type Page, test, expect } from '@playwright/test';
import { DocPage } from '../../pages/docPage';
import { DocData } from '../../utils/testData';
import { readBaseline } from '../../utils/baseline';
import { deleteDocs, seedDocs, wp, type SeededDoc } from '../../utils/wpCli';
import { configureSpecFailFast } from '../../utils/specFailFast';

const title = `E2E Vote ${DocData.randomWord()}`;

let context: BrowserContext;
let page: Page;
let doc: DocPage;
let voted: SeededDoc;

const storedVotes = () =>
  wp<{ positive: number; negative: number }>(
    `return [ 'positive' => (int) get_post_meta( ${voted.id}, 'positive', true ), 'negative' => (int) get_post_meta( ${voted.id}, 'negative', true ) ];`,
  );

test.beforeAll(async ({ browser }) => {
  voted = seedDocs([{ title, order: 61 }], readBaseline().docId)[title];
  context = await browser.newContext();
  page = await context.newPage();
  doc = new DocPage(page);
});

test.afterAll(async () => {
  await context.close();
  deleteDocs([voted.id]);
});

test.describe('Vote on a doc', () => {
  configureSpecFailFast();

  test('VT0001 : A visitor votes, and the vote is counted and stored', async () => {
    await doc.openDoc(voted.link);
    expect(await doc.shownVotes('positive')).toBe(0);

    await doc.vote('positive');
    expect(storedVotes()).toEqual({ positive: 1, negative: 0 });

    await page.reload();
    expect(await doc.shownVotes('positive')).toBe(1);
    expect(await doc.shownVotes('negative')).toBe(0);
  });

  test('VT0002 : A second vote of the same browser changes nothing', async () => {
    await page.reload();
    await doc.vote('positive');
    await page.reload();
    await doc.vote('negative');

    expect(storedVotes()).toEqual({ positive: 1, negative: 0 });
    await page.reload();
    expect(await doc.shownVotes('positive')).toBe(1);
    expect(await doc.shownVotes('negative')).toBe(0);
  });
});
