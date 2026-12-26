import { expect, type Locator, type Page } from '@playwright/test';
import { FrontendPage } from './frontend';
import { Selectors } from './selectors';

const S = Selectors.docPage;

/** The page of one doc, as the classic template draws it. */
export class DocPage extends FrontendPage {
  constructor(page: Page) {
    super(page);
  }

  /** Go to the address of a doc. Gives back the status of the answer. */
  async openDoc(link: string): Promise<number> {
    const response = await this.page.goto(link);
    return response?.status() ?? 0;
  }

  async assertDoc(title: string) {
    await expect(this.page.getByTestId(S.article).getByRole('heading', { level: 1 })).toHaveText(title);
  }

  heading(name: string): Locator {
    return this.page.getByTestId(S.content).getByRole('heading', { name });
  }

  /** Choose another doc in the list under the title of the one that is open. */
  async pickDoc(title: string) {
    const choice = this.page.getByTestId(S.picker).getByText(title, { exact: true }).last();
    await expect(choice).toBeHidden();
    await this.page.getByTestId(S.pickerToggle).click();
    await choice.click();
  }

  // Search.

  searchDialog(): Locator {
    return this.page.locator(S.searchDialog);
  }

  async searchFor(words: string) {
    await this.page.locator(S.searchField).fill(words);
  }

  searchResults(): Locator {
    return this.page.locator(S.searchResult);
  }

  // Vote.

  /** The number beside an answer, 0 when there is none. */
  async shownVotes(type: 'positive' | 'negative'): Promise<number> {
    const count = this.page.getByTestId(S.voteFor(type)).locator(S.voteCount);
    return (await count.count()) ? Number(await count.textContent()) : 0;
  }

  /** Vote and wait for the answer that takes the place of the question. */
  async vote(type: 'positive' | 'negative') {
    await this.page.getByTestId(S.voteFor(type)).click();
    await expect(this.page.locator(S.voteAnswer)).toBeVisible();
    await expect(this.page.getByTestId(S.vote)).toHaveCount(0);
  }

  // Help form.

  contactField(name: string): Locator {
    return this.page.getByTestId(S.contactField(name));
  }

  async openHelpForm() {
    await this.page.getByTestId(S.help).click();
    await expect(this.page.getByTestId(S.contact)).toBeVisible();
  }

  async fillHelpForm(values: Record<string, string>) {
    for (const [name, value] of Object.entries(values)) {
      await this.contactField(name).fill(value);
    }
  }

  async sendHelpForm() {
    await this.page.getByTestId(S.contactSubmit).click();
  }

  /** The browser stops the form at this field: the focus is in it, and its message beside it. */
  async assertStoppedAt(name: string, reason: 'valueMissing' | 'typeMismatch') {
    const field = this.contactField(name);
    await expect(field).toBeFocused();
    expect(
      await field.evaluate((el: HTMLInputElement, why) => el.validity[why] && el.validationMessage !== '', reason),
      `${name}: ${reason}`,
    ).toBe(true);
  }
}
