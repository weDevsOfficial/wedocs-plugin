import { type Browser, type Page, test, expect } from '@playwright/test';
import { BasicLoginPage } from '../../pages/basicLogin';
import { DocsPage } from '../../pages/docs';
import { Selectors } from '../../pages/selectors';
import { Users } from '../../utils/testData';
import { createUser } from '../../utils/wpCli';

const S = Selectors.admin;
const everybodys = ['docs', 'dashboard', 'faq', 'changelogs', 'glossaries'];
const administrators = { settings: '#/settings', migration: '#/migrate', permissions: '#/permissions' };

async function loginAs(browser: Browser, username: string, password: string): Promise<{ page: Page; docs: DocsPage }> {
  const page = await (await browser.newContext()).newPage();
  await new BasicLoginPage(page).basicLogin(username, password);
  return { page, docs: new DocsPage(page) };
}

/** The entries of the weDocs menu, without what stands before the name of each. */
async function entries(page: Page): Promise<string[]> {
  await page.getByTestId(S.navEntry).first().waitFor();
  return page
    .getByTestId(S.navEntry)
    .evaluateAll((links) => links.map((link) => (link as HTMLElement).dataset.testid!.replace('wedocs-nav-', '')));
}

/** Click every entry of the menu: each one opens its screen. */
async function openEach(page: Page, ids: string[]) {
  for (const id of ids) {
    await page.getByTestId(S.nav(id)).click();
    await expect(page.getByTestId(S.nav(id)), id).toHaveAttribute('aria-current', 'page');
    await expect(page.getByTestId(S.title), id).toHaveText(/\S/);
    await expect(page.getByTestId(S.problem), id).toHaveCount(0);

    // The settings have a menu of their own in place of this one.
    if (id === 'settings') {
      await page.goBack();
    }
  }
}

/** Without weDocs Pro the menu ends with a card, and its button opens what Pro adds. */
async function openProCard(page: Page) {
  await page.getByTestId(S.proCard).getByRole('link').click();
  await expect(page).toHaveURL(/#\/premium/);
  await expect(page.getByTestId(S.title)).toHaveText(/\S/);
  await expect(page.getByTestId(S.problem)).toHaveCount(0);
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

    const ids = await entries(page);
    // Nothing to bring over here: Migration is then a link below the settings.
    expect([...ids].sort()).toEqual([...everybodys, 'settings', 'permissions'].sort());
    await openEach(page, ids);
    await openProCard(page);

    await page.getByTestId(S.nav('settings')).click();
    await page.getByTestId('wedocs-settings-migration').click();
    await expect(page).toHaveURL(/#\/migrate/);
    await expect(page.getByTestId(S.title)).toHaveText(/\S/);
    await page.context().close();
  });

  test('RV0002 : An editor has the screens for writing, and each of them opens', async ({ browser }) => {
    const { page, docs } = await loginAs(browser, Users.editorUsername, Users.editorPassword);

    // The menu of WordPress offers the same.
    const links = await page
      .locator(`${Selectors.wpAdmin.menuRoot} .wp-submenu a`)
      .evaluateAll((all) => all.map((link) => (link as HTMLAnchorElement).hash));
    expect(links).toContain('#/faq');

    for (const address of Object.values(administrators)) {
      expect(links).not.toContain(address);
    }

    await docs.open();
    const ids = await entries(page);
    expect([...ids].sort()).toEqual([...everybodys].sort());
    await openEach(page, ids);
    await openProCard(page);
    await page.context().close();
  });

  test('RV0003 : An editor does not get the screens of an administrator by their address', async ({ browser }) => {
    const { page, docs } = await loginAs(browser, Users.editorUsername, Users.editorPassword);

    for (const address of [...Object.values(administrators), '#/settings/shortcodes']) {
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
