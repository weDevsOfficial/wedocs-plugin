import { expect, type Locator, type Page } from '@playwright/test';
import { Base } from './base';
import { Selectors } from './selectors';

export class DocsPage extends Base {
  constructor(page: Page) {
    super(page);
  }

  async open() {
    await this.preferBoard('docs');
    await this.navigateToURL(this.docsPage);
    await this.waitForApp();
  }

  async openDashboard() {
    await this.navigateToURL(this.dashboardPage);
    await this.waitForApp();
  }

  async assertMenuVisible() {
    await this.navigateToURL(this.wpAdminPage);
    await this.assertVisible(Selectors.wpAdmin.menuRoot);
  }

  async assertScreen(title: string) {
    await expect(this.page.getByTestId(Selectors.admin.title)).toHaveText(title);
  }

  async assertNewDocButton() {
    await expect(this.page.getByTestId(Selectors.docs.newDoc)).toBeVisible();
  }

  async assertDocListed(title: string) {
    await expect(this.page.getByTestId(Selectors.admin.column).filter({ hasText: title }).first()).toBeVisible();
  }

  /** Open a screen with its entry in the WordPress menu: '' for the docs. */
  async openInWordPressMenu(screen: string) {
    await this.page.locator(Selectors.admin.wordPressMenu(screen)).click();
  }

  /** The addresses of the weDocs screens in the WordPress menu, from the # on. */
  async screens(): Promise<string[]> {
    return this.page
      .locator(`${Selectors.wpAdmin.menuRoot} .wp-submenu a[href*="page=wedocs#/"]`)
      .evaluateAll((links) => links.map((link) => (link as HTMLAnchorElement).hash));
  }

  /** Expect the entry of a screen to be lit in the WordPress menu, and no other. */
  async assertLit(screen: string) {
    await expect(this.page.locator(`${Selectors.wpAdmin.menuRoot} .wp-submenu a[aria-current="page"]`)).toHaveAttribute(
      'href',
      new RegExp(`page=wedocs#/${screen}$`),
    );
  }

  /** Change the address after the # as the address bar does it. */
  async typeAddress(path: string) {
    await this.page.evaluate((hash) => {
      window.location.hash = hash;
    }, path);
  }

  // The form of a new doc.

  async startDoc(title: string) {
    await this.page.getByTestId(Selectors.docs.newDoc).click();
    await this.page.getByTestId(Selectors.admin.field('title')).fill(title);
  }

  /** Save the open form as a draft and wait until it is gone, which it is only when the server took it. */
  async saveDraft() {
    await this.page.getByTestId(Selectors.admin.draft).click();
    await expect(this.page.getByTestId(Selectors.admin.form)).toHaveCount(0);
  }

  // The board.

  /** The column of a doc, found by its exact title. */
  doc(title: string): Locator {
    return this.page
      .getByTestId(Selectors.admin.column)
      .filter({ has: this.page.getByRole('heading', { name: title, exact: true }) });
  }

  /** Expect these sections in the column of a doc, in this order. */
  async assertSections(docId: number, titles: string[]) {
    await expect(
      this.page.getByTestId(Selectors.admin.columnOf(docId)).getByTestId(Selectors.admin.card).getByRole('heading'),
    ).toHaveText(titles);
  }

  /** Move a section with its menu and wait for the answer. Gives back its status. */
  async moveSection(id: number, way: 'up' | 'down'): Promise<number> {
    await this.page.getByTestId(Selectors.admin.cardMenuOf(id)).click();
    const [response] = await Promise.all([
      this.page.waitForResponse((r) => /wedocs\/v1\/docs\/order/.test(decodeURIComponent(r.url()))),
      this.page.getByTestId(Selectors.admin.action(`move-${way}`)).click(),
    ]);
    return response.status();
  }

  /** The admin menu icon is the weDocs mark served as a data URI, not a dashicon. */
  async menuIconBackground(): Promise<string> {
    return this.page.evaluate((sel) => {
      const el = document.querySelector(sel) as HTMLElement | null;
      return el ? getComputedStyle(el).backgroundImage : '';
    }, Selectors.wpAdmin.menuIcon);
  }
}
