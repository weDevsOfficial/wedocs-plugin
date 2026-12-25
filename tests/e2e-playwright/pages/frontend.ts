import { expect, type Locator, type Page } from '@playwright/test';
import { Base } from './base';
import { Selectors } from './selectors';

export type DocsRender = {
  wraps: number;
  col: string | null;
  docTitles: string[];
  sectionCounts: number[];
  moreLabels: string[];
  hasPager: boolean;
  pageInfo: string | null;
  nextDisabled: boolean;
  prevDisabled: boolean;
};

export type FaqRender = {
  sections: number;
  groups: { name: string; items: number; questions: string[]; openItems: number; hasIcon: boolean }[];
};

export class FrontendPage extends Base {
  constructor(page: Page) {
    super(page);
  }

  async openPath(path: string) {
    await this.navigateToURL(this.pageUrl(path));
  }

  pageUrl(path: string): string {
    return this.docsPage.replace(/\/wp-admin.*$/, '') + path;
  }

  async readDocs(): Promise<DocsRender> {
    const S = Selectors.frontend;
    const parts = this.page.locator(S.docsPart);
    const part = parts.first();
    const cards = await part.getByTestId(S.docCard).all();
    const list = part.getByTestId(S.docsList);
    const info = part.getByTestId(S.paginationInfo);
    const texts = async (from: Locator) => (await from.allTextContents()).map((text) => text.trim());

    // A step that leads nowhere is drawn without an address.
    const isDisabled = async (step: string) => {
      const link = part.getByTestId(step);
      return (await link.count()) > 0 && (await link.getAttribute('href')) === null;
    };

    return {
      wraps: await parts.count(),
      col: (await list.count()) ? (await list.getAttribute('class'))?.match(/ col-(\d+)/)?.[1] ?? null : null,
      docTitles: await texts(part.getByTestId(S.docTitle)),
      sectionCounts: await Promise.all(cards.map((card) => card.getByTestId(S.docSection).count())),
      moreLabels: [
        ...new Set(await Promise.all(cards.map(async (card) => (await texts(card.getByTestId(S.docMoreLink)))[0] ?? ''))),
      ],
      hasPager: (await part.getByTestId(S.pagination).count()) > 0,
      pageInfo: (await texts(info))[0] ?? null,
      nextDisabled: await isDisabled(S.paginationNext),
      prevDisabled: await isDisabled(S.paginationPrev),
    };
  }

  async readFaq(): Promise<FaqRender> {
    const S = Selectors.frontend;
    const parts = this.page.locator(S.faqPart);
    const groups = await parts.getByTestId(S.faqGroup).all();

    return {
      sections: await parts.count(),
      groups: await Promise.all(
        groups.map(async (group) => ({
          // The first heading is the group's own; an answer can have more of them.
          name: ((await group.getByRole('heading').first().textContent()) ?? '').trim(),
          items: await group.getByTestId(S.faqItem).count(),
          questions: (await group.getByTestId(S.faqQuestion).allTextContents()).map((text) => text.trim()),
          openItems: await group
            .getByTestId(S.faqItem)
            .evaluateAll((items) => items.filter((item) => item.hasAttribute('open')).length),
          hasIcon: (await group.getByRole('heading').first().locator('img').count()) > 0,
        })),
      ),
    };
  }

  /** Fetch a path and report only what the specs assert, without navigating. */
  async probe(path: string) {
    return this.page.evaluate(async ({ url, S }) => {
      const res = await fetch(url, { credentials: 'same-origin' });
      const html = await res.text();
      const doc = new DOMParser().parseFromString(html, 'text/html');
      const wrap = doc.querySelector(S.docsPart);

      return {
        status: res.status,
        pageInfo: wrap?.querySelector(`[data-testid="${S.paginationInfo}"]`)?.textContent?.trim() || null,
        docTitles: wrap ? [...wrap.querySelectorAll('[data-testid^="wedocs-home-doc-link-"]')].map((t) => t.textContent?.trim() || '') : [],
        // A PHP warning or fatal printed into the response would show up here.
        phpError: /Fatal error|There has been a critical error|Warning<b>|Notice:/.test(html),
        // Proof the raw query value is never echoed back into the markup.
        reflected: html.includes('<script>alert(1)</script>'),
      };
    }, { url: this.pageUrl(path), S: { docsPart: Selectors.frontend.docsPart, paginationInfo: Selectors.frontend.paginationInfo } });
  }

  /** The next page comes into the same list, so wait for its number, not for a load. */
  async clickNextPage() {
    const part = this.page.locator(Selectors.frontend.docsPart).first();
    const info = part.getByTestId(Selectors.frontend.paginationInfo);
    const before = (await info.textContent()) ?? '';

    await part.getByTestId(Selectors.frontend.paginationNext).click();
    await this.page.waitForURL(/wedocs_page=/);
    await expect(info).not.toHaveText(before);
  }

  async toggleFaqItem(index = 0) {
    const item = this.page.getByTestId(Selectors.frontend.faqItem).nth(index);
    await item.getByTestId(Selectors.frontend.faqQuestion).click();
    await this.page.waitForTimeout(400);
    return item.evaluate((el) => el.hasAttribute('open'));
  }
}
