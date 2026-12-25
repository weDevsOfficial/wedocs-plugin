import { expect, type Page } from '@playwright/test';
import { Selectors } from './selectors';
import { Base } from './base';

export class BasicLoginPage extends Base {
  constructor(page: Page) {
    super(page);
  }

  /**
   * Land in wp-admin. With the saved storageState the login form never appears,
   * so only fill it when it does.
   */
  async basicLogin(username: string, password: string) {
    await this.navigateToURL(this.wpAdminPage);

    if (await this.page.isVisible(Selectors.login.emailField)) {
      // wp-login.php moves the focus to the name a moment after it has loaded.
      // Text that is on its way to the password then lands in the name.
      await expect(async () => {
        await this.fillFirst(Selectors.login.emailField, username);
        await this.fillFirst(Selectors.login.passwordField, password);
        await expect(this.page.locator(Selectors.login.emailField)).toHaveValue(username, { timeout: 100 });
        await expect(this.page.locator(Selectors.login.passwordField)).toHaveValue(password, { timeout: 100 });
      }).toPass();
      await this.clickFirst(Selectors.login.submit);
      await this.waitForLoading();
    }

    await this.validateBasicLogin();
  }

  async loginAndVisitDocs(username: string, password: string) {
    await this.basicLogin(username, password);
    await this.navigateToURL(this.docsPage);
    await this.waitForApp();
  }

  async loginAndVisitFaq(username: string, password: string) {
    await this.basicLogin(username, password);
    await this.navigateToURL(this.faqPage);
    await this.waitForApp();
  }

  async validateBasicLogin() {
    await this.assertVisible(Selectors.login.dashboardLoaded);
  }
}
