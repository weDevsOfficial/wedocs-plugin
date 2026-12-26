import { expect, type Locator, type Page } from '@playwright/test';
import { Base } from './base';
import { Selectors } from './selectors';

export class FaqPage extends Base {
  constructor(page: Page) {
    super(page);
  }

  async open() {
    await this.preferBoard('faq');
    await this.navigateToURL(this.faqPage);
    await this.waitForApp();
  }

  /** Reload and wait for the groups, which are fetched after the app is there. */
  async reloadAndWait() {
    await this.page.reload();
    await this.waitForApp();
    await this.page.getByTestId(Selectors.admin.column).first().waitFor({ timeout: 30000 });
  }

  async headingCount(): Promise<number> {
    return this.page.locator('h1:visible').count();
  }

  /** The column of a group, found by its exact name. */
  group(title: string): Locator {
    return this.page
      .getByTestId(Selectors.admin.column)
      .filter({ has: this.page.getByRole('heading', { name: title, exact: true }) });
  }

  /** The card of a question, found by its exact text. */
  question(text: string): Locator {
    return this.page
      .getByTestId(Selectors.admin.card)
      .filter({ has: this.page.getByRole('heading', { name: text, exact: true }) });
  }

  private async choose(menu: Locator, action: string) {
    await menu.click();
    await this.page.getByTestId(Selectors.admin.action(action)).click();
  }

  /** Send the open form and wait until it is gone, which it is only when the server took it. */
  private async saveForm() {
    await this.page.getByTestId(Selectors.admin.save).click();
    await expect(this.page.getByTestId(Selectors.admin.form)).toHaveCount(0);
  }

  async createGroup(title: string) {
    await this.page.getByTestId(Selectors.faq.newGroup).click();
    await this.page.getByTestId(Selectors.admin.field('name')).fill(title);
    await this.saveForm();
    await this.assertGroupVisible(title);
  }

  async renameGroup(from: string, to: string) {
    await this.groupAction(from, 'edit');
    await this.page.getByTestId(Selectors.admin.field('name')).fill(to);
    await this.saveForm();
    await this.assertGroupVisible(to);
  }

  async groupAction(title: string, action: string) {
    await this.choose(this.group(title).getByTestId(Selectors.faq.groupMenu), action);
  }

  async deleteGroup(title: string) {
    await this.groupAction(title, 'delete');
    await this.page.getByTestId(Selectors.admin.confirmYes).click();
    await expect(this.page.getByTestId(Selectors.admin.confirm)).toHaveCount(0);
  }

  /** Flip a group and wait for the write to land: a reload before that reads the old value. */
  async toggleGroupStatus(title: string) {
    const [response] = await Promise.all([
      this.page.waitForResponse(
        (r) => /wedocs\/v1\/faq-groups\//.test(decodeURIComponent(r.url())) && r.request().method() !== 'GET',
        { timeout: 20000 },
      ),
      this.groupAction(title, 'toggle'),
    ]);

    if (!response.ok()) {
      throw new Error(`toggling "${title}" failed: ${response.status()} ${await response.text()}`);
    }
  }

  async addFaq(groupTitle: string, question: string, answer: string) {
    await this.group(groupTitle).getByTestId(Selectors.faq.addQuestion).click();
    await this.page.getByTestId(Selectors.admin.field('question')).fill(question);
    await this.page.getByTestId(Selectors.admin.form).locator(Selectors.faq.editor).fill(answer);
    await this.saveForm();
  }

  async editFaq(question: string) {
    await this.choose(this.question(question).getByTestId(Selectors.admin.cardMenu), 'edit');
    await this.page.getByTestId(Selectors.admin.field('question')).waitFor();
  }

  async assertGroupVisible(title: string) {
    await expect(this.group(title)).toBeVisible();
  }

  async assertGroupAbsent(title: string) {
    await expect(this.group(title)).toHaveCount(0);
  }

  /** Text of the last message. A rejected request must not be silent. */
  async lastToast(): Promise<string | null> {
    const toast = this.page.locator(Selectors.faq.toast).first();

    try {
      await toast.waitFor({ state: 'visible', timeout: 5000 });
      return (await toast.textContent())?.trim() || null;
    } catch {
      return null;
    }
  }

  async mountedEditorCount(): Promise<number> {
    return this.page.locator(Selectors.faq.editor).count();
  }
}
