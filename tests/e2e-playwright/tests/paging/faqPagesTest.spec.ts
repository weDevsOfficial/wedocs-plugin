import { type BrowserContext, type Page, test, expect } from '@playwright/test';
import { BasicLoginPage } from '../../pages/basicLogin';
import { FaqPage } from '../../pages/faq';
import { Pager } from '../../pages/pager';
import { Selectors } from '../../pages/selectors';
import { DocData, Users } from '../../utils/testData';
import { wedocsContextOptions } from '../../utils/auth';
import { wp } from '../../utils/wpCli';
import { configureSpecFailFast } from '../../utils/specFailFast';

const word = DocData.randomWord();
const early = `E2E Early ${word}`;
const late = `E2E Late ${word}`;

let context: BrowserContext;
let page: Page;
let faq: FaqPage;
let pager: Pager;

const countGroups = () => wp<number>(`return (int) wp_count_terms( [ 'taxonomy' => 'wedocs_faq_group', 'hide_empty' => false ] );`);

test.beforeAll(async ({ browser }) => {
  // One before all groups of the site and the others after them.
  wp(`
    foreach ( range( 0, 25 ) as $i ) {
      $term = wp_insert_term( $i ? "E2E Crowd $i ${word}" : '${early}', 'wedocs_faq_group' );
      update_term_meta( $term['term_id'], 'order', $i ? 1000 + $i : -1 );
      update_term_meta( $term['term_id'], 'status', true );
    }`);
  context = await browser.newContext(wedocsContextOptions());
  page = await context.newPage();
  await new BasicLoginPage(page).basicLogin(Users.adminUsername, Users.adminPassword);
  faq = new FaqPage(page);
  pager = new Pager(page);
});

test.afterAll(async () => {
  await context.close();
  wp(`
    foreach ( get_terms( [ 'taxonomy' => 'wedocs_faq_group', 'hide_empty' => false, 'search' => '${word}', 'fields' => 'ids' ] ) as $id ) {
      wp_delete_term( $id, 'wedocs_faq_group' );
    }`);
});

test.describe('Pages of the FAQ screen', () => {
  configureSpecFailFast();

  test('PQ0001 : The next page has the groups that are not on the first', async () => {
    await faq.open();
    const first = await pager.shown();
    expect(first).toHaveLength(20);
    await pager.assertOn(1);

    await pager.next();
    await pager.assertOn(2);
    const second = await pager.shown();
    expect(second.filter((id) => first.includes(id))).toEqual([]);
    expect(second).toHaveLength(Math.min(20, countGroups() - 20));
  });

  test('PQ0002 : A search on page 2 finds a group of page 1', async () => {
    await faq.assertGroupAbsent(early);
    await pager.search(early);
    await faq.assertGroupVisible(early);
    await expect(pager.columns()).toHaveCount(1);
    // Without the words the list is back where it was.
    await pager.search('');
    await pager.assertOn(2);
  });

  test('PQ0003 : A new group shows on the page it is on', async () => {
    await pager.open(1);
    await pager.assertOn(1);
    await faq.createGroup(late);
    await pager.assertOnLast();
    // The page it was on is gone, and not left above the new one.
    await expect(page.getByTestId(Selectors.admin.column)).toHaveCount(countGroups() % 20 || 20);

    // It is stored there, and not just drawn.
    await faq.reloadAndWait();
    await pager.assertOn(1);
    await faq.assertGroupAbsent(late);
    // Other groups of the site can make it more than two pages.
    await pager.open(Math.ceil(countGroups() / 20));
    await pager.assertOnLast();
    await faq.assertGroupVisible(late);
  });
});
