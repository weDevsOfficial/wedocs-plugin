import { type Browser, type Page, test, expect } from '@playwright/test';
import { BasicLoginPage } from '../../pages/basicLogin';
import { DocsPage } from '../../pages/docs';
import { Selectors } from '../../pages/selectors';
import { Users } from '../../utils/testData';
import { createUser } from '../../utils/wpCli';

const S = Selectors.admin;
const everybodys = ['#/docs', '#/dashboard', '#/faq', '#/changelogs', '#/glossaries', '#/premium'];
const administrators = ['#/settings', '#/migrate'];

async function loginAs(browser: Browser, username: string, password: string): Promise<{ page: Page; docs: DocsPage }> {
  const page = await (await browser.newContext()).newPage();
  await new BasicLoginPage(page).basicLogin(username, password);
  return { page, docs: new DocsPage(page) };
}

/** Click every entry of the menu: each one opens its screen and is lit. */
async function openEach(page: Page, docs: DocsPage, addresses: string[]) {
  for (const address of addresses) {
    await docs.openInWordPressMenu(address.replace('#/', ''));
    await docs.assertLit(address.replace('#/', ''));
    await expect(page.getByTestId(S.title), address).toHaveText(/\S/);
    await expect(page.getByTestId(S.problem), address).toHaveCount(0);
  }
}

test.beforeAll(() => {
  createUser(Users.editorUsername, Users.editorPassword, 'editor');
  createUser(Users.authorUsername, Users.authorPassword, 'author');
  createUser(Users.subscriberUsername, Users.subscriberPassword, 'subscriber');
});

test.describe('What a role sees of weDocs', () => {
  test('RV0001 : An administrator has every screen', async ({ browser }) => {
    const { page, docs } = await loginAs(browser, Users.adminUsername, Users.adminPassword);
    await docs.open();

    const addresses = await docs.screens();
    expect([...addresses].sort()).toEqual([...everybodys, ...administrators].sort());
    await openEach(page, docs, addresses);
    await page.context().close();
  });

  test('RV0002 : An editor has the screens for writing, and each of them opens', async ({ browser }) => {
    const { page, docs } = await loginAs(browser, Users.editorUsername, Users.editorPassword);

    await docs.open();
    const addresses = await docs.screens();
    expect([...addresses].sort()).toEqual([...everybodys].sort());
    await openEach(page, docs, addresses);
    await page.context().close();
  });

  test('RV0003 : An editor does not get the screens of an administrator by their address', async ({ browser }) => {
    const { page, docs } = await loginAs(browser, Users.editorUsername, Users.editorPassword);

    for (const address of [...administrators, '#/permissions', '#/settings/shortcodes']) {
      // Each as the first page of a visit, not as a step inside the app.
      await page.goto('about:blank');
      await docs.navigateToURL(docs.docsPage.replace('#/docs', address));
      await expect(page.getByTestId(S.problem), address).toBeVisible();
      await expect(page.getByTestId(S.title), address).toHaveCount(0);
      await expect(page.getByTestId(/^wedocs-setting/), address).toHaveCount(0);
    }

    await page.context().close();
  });

  for (const [number, role, username, password] of [
    ['4', 'An author', Users.authorUsername, Users.authorPassword],
    ['5', 'A subscriber', Users.subscriberUsername, Users.subscriberPassword],
  ]) {
    test(`RV000${number} : ${role} has no weDocs menu, and its address is refused`, async ({ browser }) => {
      const { page, docs } = await loginAs(browser, username, password);
      await expect(page.locator(Selectors.wpAdmin.menuRoot)).toHaveCount(0);

      for (const address of [docs.docsPage, docs.faqPage, docs.settingsPage]) {
        await page.goto('about:blank');
        expect((await page.goto(address))?.status(), address).toBe(403);
        await expect(page.locator('#wedocs-app')).toHaveCount(0);
      }

      await page.context().close();
    });
  }
});
