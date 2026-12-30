import { expect, type Locator, type Page } from '@playwright/test';
import { Selectors } from './selectors';

const S = Selectors.admin;

/** The pages of a long list in the admin: the same on every screen that has them. */
export class Pager {
  readonly page: Page;

  constructor(page: Page) {
    this.page = page;
  }

  columns(): Locator {
    return this.page.getByTestId(S.column);
  }

  /** The test ids of the docs or groups on the page that is open. */
  async shown(): Promise<string[]> {
    await this.columns().first().waitFor();
    return this.columns().evaluateAll((columns) => columns.map((column) => (column as HTMLElement).dataset.testid ?? ''));
  }

  async next() {
    await this.page.getByTestId(S.pagerNext).click();
  }

  async open(page: number) {
    await this.page.getByTestId(S.pagerPage(page)).click();
  }

  async assertOn(page: number) {
    await expect(this.page.getByTestId(S.pagerPage(page))).toHaveAttribute('aria-current', 'page');
  }

  /** On the last page there is nothing to go on to. */
  async assertOnLast() {
    await expect(this.page.getByTestId(S.pager)).toBeVisible();
    await expect(this.page.getByTestId(S.pagerNext)).toBeDisabled();
  }

  async search(words: string) {
    await this.page.getByTestId(S.search).fill(words);
  }
}
