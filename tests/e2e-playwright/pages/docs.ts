import { expect, type Page } from '@playwright/test';
import { Base } from './base';
import { Selectors } from './selectors';

export class DocsPage extends Base {
  constructor(page: Page) {
    super(page);
  }

  async open() {
    await this.navigateToURL(this.docsPage);
    await this.waitForApp();
  }

  async openDashboard() {
    await this.navigateToURL(this.dashboardPage);
    await this.waitForApp();
  }

  /** On a screen of WordPress: the weDocs app has a menu of its own and hides this one. */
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

  /** The admin menu icon is the weDocs mark served as a data URI, not a dashicon. */
  async menuIconBackground(): Promise<string> {
    return this.page.evaluate((sel) => {
      const el = document.querySelector(sel) as HTMLElement | null;
      return el ? getComputedStyle(el).backgroundImage : '';
    }, Selectors.wpAdmin.menuIcon);
  }
}
