import { expect, type Page } from '@playwright/test';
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
    await this.page.waitForURL(new RegExp(`#/settings/(styles/)?${id}`));
  }

  /** Choose a template by its picture. The button of it is hidden under that. */
  async choose(key: string, value: string) {
    const choice = this.page.getByTestId(Selectors.settings.choice(key, value));
    await this.page.locator('label').filter({ has: choice }).click();
    await expect(choice).toBeChecked();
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
          attributes: await attributes.evaluateAll(
            (rows, start) => rows.map((row) => (row as HTMLElement).dataset.testid!.slice(start)),
            `wedocs-shortcode-${tag}-`.length,
          ),
        };
      }),
    );
  }
}
