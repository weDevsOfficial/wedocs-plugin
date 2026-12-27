import { type BrowserContext, type Page, test, expect } from '@playwright/test';
import { BasicLoginPage } from '../../pages/basicLogin';
import { DocsPage } from '../../pages/docs';
import { Selectors } from '../../pages/selectors';
import { DocData, Users } from '../../utils/testData';
import { wedocsContextOptions } from '../../utils/auth';
import { rest } from '../../utils/apiHelper';
import { configureSpecFailFast } from '../../utils/specFailFast';

const S = Selectors.admin;
const title = `E2E Unsaved ${DocData.randomWord()}`;

let context: BrowserContext;
let page: Page;
let docs: DocsPage;

test.beforeAll(async ({ browser }) => {
  context = await browser.newContext(wedocsContextOptions());
  await new BasicLoginPage(await context.newPage()).basicLogin(Users.adminUsername, Users.adminPassword);
});

test.afterAll(async () => {
  await context.close();
});

/** Leave the form, say no to the question: the form is there with what was typed. */
async function stay() {
  await expect(page.getByTestId(S.confirm)).toBeVisible();
  await page.getByTestId(S.confirmNo).click();
  await expect(page.getByTestId(S.confirm)).toHaveCount(0);
  await expect(page.getByTestId(S.field('title'))).toHaveValue(title);
  await expect(page).toHaveURL(/#\/docs$/);
}

async function assertNotStored() {
  const found = await rest<unknown[]>(page, `/wp/v2/docs?search=${encodeURIComponent(title)}&status=any`);
  expect(found, 'nothing was saved').toHaveLength(0);
}

test.describe('Text that is not saved', () => {
  configureSpecFailFast();

  test.beforeEach(async () => {
    // A tab of its own for each test, with two screens in it: Back has somewhere to go.
    page = await context.newPage();
    docs = new DocsPage(page);
    await docs.openDashboard();
    await page.getByTestId(S.nav('docs')).click();
    await docs.assertScreen('Docs');
    await docs.startDoc(title);
  });

  test('UT0001 : Cancel, a click beside the form and Escape ask first: Stay keeps the text, Leave drops it', async () => {
    await page.getByTestId(S.cancel).click();
    await stay();
    await page.mouse.click(5, 300);
    await stay();
    await page.keyboard.press('Escape');
    await stay();

    await page.keyboard.press('Escape');
    await page.getByTestId(S.confirmYes).click();
    await expect(page.getByTestId(S.form)).toHaveCount(0);
    await docs.assertScreen('Docs');

    // A new form starts empty, and leaves without a question.
    await page.getByTestId(Selectors.docs.newDoc).click();
    await expect(page.getByTestId(S.field('title'))).toHaveValue('');
    await page.keyboard.press('Escape');
    await expect(page.getByTestId(S.form)).toHaveCount(0);
    await expect(page.getByTestId(S.confirm)).toHaveCount(0);
    await assertNotStored();
  });

  test('UT0002 : Back asks first: Stay keeps the text, Leave goes back', async () => {
    await page.goBack();
    await stay();

    await page.goBack();
    await page.getByTestId(S.confirmYes).click();
    await page.waitForURL(/#\/dashboard$/);
    await docs.assertScreen('Dashboard');
    await expect(page.getByTestId(S.form)).toHaveCount(0);
    await assertNotStored();
  });

  test('UT0003 : Back, a link of the WordPress menu and a typed address ask too when WordPress made the way there', async () => {
    // The form of beforeEach, given up.
    await page.keyboard.press('Escape');
    await page.getByTestId(S.confirmYes).click();
    await docs.switchMenu('wordpress');

    await docs.openInWordPressMenu('dashboard');
    await docs.assertScreen('Dashboard');
    await docs.openInWordPressMenu('docs');
    await docs.assertScreen('Docs');
    await docs.startDoc(title);

    await page.goBack();
    await stay();
    // The open screen itself, for which the browser adds no step.
    await docs.openInWordPressMenu('docs');
    await stay();
    await docs.openInWordPressMenu('dashboard');
    await stay();
    await docs.typeAddress('/dashboard');
    await stay();

    await page.goBack();
    await page.getByTestId(S.confirmYes).click();
    await page.waitForURL(/#\/dashboard$/);
    await docs.assertScreen('Dashboard');
    await expect(page.getByTestId(S.form)).toHaveCount(0);

    // Nothing typed: Back and Forward as always.
    await page.goForward();
    await docs.assertScreen('Docs');
    await page.goBack();
    await docs.assertScreen('Dashboard');
    await expect(page.getByTestId(S.confirm)).toHaveCount(0);
    await assertNotStored();

    // The browser remembers the choice for the other tests.
    await docs.switchMenu('wedocs');
  });
});
