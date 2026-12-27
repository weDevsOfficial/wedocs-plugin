import { Browser, BrowserContext, Page, test, chromium, expect } from '@playwright/test';
import { BasicLoginPage } from '../../pages/basicLogin';
import { FaqPage } from '../../pages/faq';
import { FaqData, Users } from '../../utils/testData';
import { wedocsContextOptions } from '../../utils/auth';
import { configureSpecFailFast } from '../../utils/specFailFast';
import { Selectors } from '../../pages/selectors';

let browser: Browser;
let context: BrowserContext;
let page: Page;
let faq: FaqPage;

const group = FaqData.randomGroup();
const item = FaqData.randomFaq();

test.beforeAll(async () => {
  browser = await chromium.launch();
  context = await browser.newContext(wedocsContextOptions());
  page = await context.newPage();
  const login = new BasicLoginPage(page);
  await login.basicLogin(Users.adminUsername, Users.adminPassword);
  faq = new FaqPage(page);
  // These steps are those of the board; the rows have a spec of their own.
  await faq.open();
  await faq.createGroup(group.title);
});

test.afterAll(async () => {
  await faq.deleteGroup(group.title).catch(() => {});
  await context.close();
  await browser.close();
});

test.describe('FAQ item CRUD', () => {
  configureSpecFailFast();

  test('FI0001 : The list of questions mounts no editors', async () => {
    // One rich text editor per question once made the page most of the DOM.
    expect(await faq.mountedEditorCount()).toBe(0);
  });

  test('FI0002 : Admin adds a question to the group', async () => {
    await faq.addFaq(group.title, item.question, item.answer);
    await expect(faq.group(group.title).filter({ has: faq.question(item.question) })).toBeVisible();
  });

  test('FI0003 : Adding a question reports through a toast', async () => {
    expect(await faq.lastToast()).toBeTruthy();
  });

  test('FI0004 : The question and its answer are still there after a reload', async () => {
    await faq.reloadAndWait();
    await faq.editFaq(item.question);

    await expect(page.getByTestId(Selectors.admin.field('question'))).toHaveValue(item.question);
    await expect(page.getByTestId(Selectors.admin.form).locator(Selectors.faq.editor)).toHaveText(item.answer);

    // Nothing was changed, so closing asks nothing.
    await page.getByTestId(Selectors.admin.panelClose).click();
    await expect(page.getByTestId(Selectors.admin.form)).toHaveCount(0);
  });

  test('FI0005 : A question without its text is refused at the field', async () => {
    await faq.group(group.title).getByTestId(Selectors.faq.addQuestion).click();
    await page.getByTestId(Selectors.admin.save).click();

    const field = page.getByTestId(Selectors.admin.field('question'));
    await expect(field).toHaveAttribute('aria-invalid', 'true');
    await expect(field).toBeFocused();

    await page.getByTestId(Selectors.admin.panelClose).click();
    await expect(page.getByTestId(Selectors.admin.form)).toHaveCount(0);
  });

  test('FI0006 : The question survives a round trip without entity corruption', async () => {
    // Editing seeded from `rendered` instead of `raw` once wrote wptexturize
    // output back into the post, so "&" came back as "&#038;".
    const tricky = `Tom & Jerry ${Date.now()}`;
    await faq.addFaq(group.title, tricky, 'Answer for the entity probe.');
    await faq.reloadAndWait();
    await expect(faq.question(tricky)).toBeVisible();

    await faq.editFaq(tricky);
    await expect(page.getByTestId(Selectors.admin.field('question'))).toHaveValue(tricky);
    await page.getByTestId(Selectors.admin.panelClose).click();
  });

  test('FI0007 : An open question is in the address, and Back asks before it drops what was typed', async () => {
    const form = page.getByTestId(Selectors.admin.form);
    const field = page.getByTestId(Selectors.admin.field('question'));

    await faq.editFaq(item.question);
    await expect(page).toHaveURL(/#\/faq\/question\/\d+$/);
    await faq.reloadAndWait();
    await expect(field).toHaveValue(item.question);
    await page.getByTestId(Selectors.admin.panelClose).click();
    await expect(form).toHaveCount(0);
    await expect(page).toHaveURL(/#\/faq$/);

    await faq.editFaq(item.question);
    await field.fill('Not saved');
    await page.goBack();
    await page.getByTestId('wedocs-confirm-no').click();
    await expect(field).toHaveValue('Not saved');
    await page.goBack();
    await page.getByTestId('wedocs-confirm-yes').click();
    await expect(form).toHaveCount(0);
    await expect(page).toHaveURL(/#\/faq$/);

    // A saved change asks nothing.
    await faq.editFaq(item.question);
    await field.fill(`${item.question} again`);
    await page.getByTestId(Selectors.admin.save).click();
    await expect(form).toHaveCount(0);
    await expect(page).toHaveURL(/#\/faq$/);
    await expect(faq.question(`${item.question} again`)).toBeVisible();
  });
});
