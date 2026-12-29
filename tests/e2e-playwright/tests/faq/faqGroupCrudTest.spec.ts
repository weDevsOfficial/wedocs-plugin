import { Browser, BrowserContext, Page, test, chromium, expect } from '@playwright/test';
import { BasicLoginPage } from '../../pages/basicLogin';
import { Selectors } from '../../pages/selectors';
import { FaqPage } from '../../pages/faq';
import { FaqData, Users } from '../../utils/testData';
import { wedocsContextOptions } from '../../utils/auth';
import { configureSpecFailFast } from '../../utils/specFailFast';

let browser: Browser;
let context: BrowserContext;
let page: Page;
let faq: FaqPage;

const group = FaqData.randomGroup();
const renamed = FaqData.randomGroup().title;

test.beforeAll(async () => {
  browser = await chromium.launch();
  context = await browser.newContext(wedocsContextOptions());
  page = await context.newPage();
  const login = new BasicLoginPage(page);
  await login.basicLogin(Users.adminUsername, Users.adminPassword);
  faq = new FaqPage(page);
  // These steps are those of the board; the rows have a spec of their own.
  await faq.open();
});

test.afterAll(async () => {
  // FG0006 removes the copy, so the original is this spec's to clean up.
  await faq.deleteGroup(renamed).catch(() => {});
  await context.close();
  await browser.close();
});

test.describe('FAQ group CRUD', () => {
  configureSpecFailFast();

  test('FG0001 : Admin creates a FAQ group', async () => {
    // Creating a group was a hard 403 until the taxonomy was given caps that a
    // role actually holds, and the UI reported nothing at all.
    await faq.createGroup(group.title);
    await faq.assertGroupVisible(group.title);
  });

  test('FG0002 : Creating a group raises a success toast', async () => {
    const toast = await faq.lastToast();
    expect(toast).toBeTruthy();
  });

  test('FG0003 : Admin renames the group', async () => {
    await faq.renameGroup(group.title, renamed);
    await faq.assertGroupVisible(renamed);
    await faq.assertGroupAbsent(group.title);
  });

  test('FG0004 : Admin toggles the group inactive and back', async () => {
    await faq.toggleGroupStatus(renamed);
    await faq.reloadAndWait();
    await expect(faq.group(renamed).getByText('Hidden from the site'), 'group should now be hidden').toHaveCount(1);

    await faq.toggleGroupStatus(renamed);
    await faq.reloadAndWait();
    await faq.assertGroupVisible(renamed);
    await expect(faq.group(renamed).getByText('Hidden from the site'), 'group should be shown again').toHaveCount(0);
  });

  test('FG0005 : Admin duplicates the group', async () => {
    await faq.groupAction(renamed, 'duplicate');

    // Assert the copy itself, not a number of groups: spec files run in
    // parallel workers and the others create and delete their own.
    await faq.assertGroupVisible(`${renamed} (Copy)`);
    await faq.reloadAndWait();
    await faq.assertGroupVisible(`${renamed} (Copy)`);
  });

  test('FG0007 : During a search the question before a delete counts every question of the group', async () => {
    await faq.addFaq(renamed, 'Findable question?', 'Yes.');
    await faq.addFaq(renamed, 'Another one?', 'Yes.');
    await page.getByTestId(Selectors.admin.search).fill('Findable question');
    await expect(faq.question('Another one?')).toHaveCount(0);

    await faq.groupAction(renamed, 'delete');
    await expect(page.getByTestId(Selectors.admin.confirm)).toContainText('2 questions');
    await page.getByTestId(Selectors.admin.confirmNo).click();
    await page.getByTestId(Selectors.admin.search).fill('');
  });

  test('FG0006 : Admin deletes a group and it reports through a toast', async () => {
    const copy = `${renamed} (Copy)`;

    await faq.deleteGroup(copy);

    // Here, before any reload: it goes away by itself.
    // Deletes used to 403 for everyone, administrators included, and the UI said
    // nothing at all, so the report is the point of the test.
    expect(await faq.lastToast(), 'delete should report an outcome').toBeTruthy();

    await faq.reloadAndWait();

    await faq.assertGroupAbsent(copy);
    // The original must survive its copy being removed.
    await faq.assertGroupVisible(renamed);
  });
});
