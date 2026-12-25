import { type Page } from '@playwright/test';
import { Base } from './base';
import { Selectors } from './selectors';

export class SettingsPage extends Base {
  constructor(page: Page) {
    super(page);
  }

  async open() {
    await this.navigateToURL(this.settingsPage);
    await this.waitForApp();
  }

  async openPanel(id: string) {
    await this.page.getByTestId(Selectors.settings.panel(id)).click();
    await this.page.waitForURL(new RegExp(`#/settings/${id}`));
  }

  /** Every shortcode on the Shortcodes panel, in the order it is shown. */
  async shortcodeCards() {
    const cards = this.page.getByTestId(Selectors.settings.shortcode);
    await cards.first().waitFor();

    return Promise.all(
      (await cards.all()).map(async (card) => {
        const tag = ((await card.getAttribute('data-testid')) ?? '').replace('wedocs-shortcode-', '');
        const attributes = card.getByTestId(Selectors.settings.attribute(tag));

        return {
          tag,
          title: (await card.getByRole('heading').textContent())?.trim() ?? '',
          plan: (await card.getByText(/^(Free|Pro)$/).first().textContent())?.trim() ?? '',
          example: (await card.locator('code').first().textContent())?.trim() ?? '',
          attributes: (await attributes.locator('dt code').allTextContents()).map((text) => text.trim()),
        };
      }),
    );
  }
}
