import { type BrowserContext, type Page, test, expect } from '@playwright/test';
import { SettingsPage } from '../../pages/settings';
import { Selectors } from '../../pages/selectors';
import { rest } from '../../utils/apiHelper';
import { wedocsContextOptions } from '../../utils/auth';
import { configureSpecFailFast } from '../../utils/specFailFast';

const S = Selectors.settings;
const PROVIDER = 'ai.default_provider';
const KEY = 'ai.providers.google.api_key';
const SECRET = 'e2e-not-a-real-key';

let context: BrowserContext;
let page: Page;
let settings: SettingsPage;
let before: string;

const stored = () => rest<any>(page, '/wedocs/v1/settings');
const field = (key: string) => page.getByTestId(S.field(key));

test.beforeAll(async ({ browser }) => {
  context = await browser.newContext(wedocsContextOptions());
  page = await context.newPage();
  // No provider is asked with a key that is made up.
  await page.route(/ai(\/|%2F)models/, (route) => route.fulfill({ json: { models: [], dynamic: false, source: 'static_fallback' } }));
  settings = new SettingsPage(page);
  await settings.open();
  before = (await stored()).values[PROVIDER];
});

test.afterAll(async () => {
  await rest(page, '/wedocs/v1/settings', 'POST', { values: { [PROVIDER]: before, [KEY]: null } }).catch(() => {});
  await context.close();
});

test.describe('AI Control and the panels of Pro', () => {
  configureSpecFailFast();

  test('AC0001 : The key of the chosen provider is saved, and never comes back to the browser', async () => {
    await settings.openPanel('ai');
    await settings.choose(PROVIDER, 'google');
    await expect(field('ai.providers.openai.api_key')).toHaveCount(0);

    await field(KEY).fill(SECRET);
    await page.getByTestId(S.save).click();
    await expect(page.getByTestId(S.discard)).toHaveCount(0);

    await page.reload();
    await expect(page.getByTestId(S.choice(PROVIDER, 'google'))).toBeChecked();
    await expect(page.getByTestId(S.keyStatus('google'))).toHaveText('Key saved');
    await expect(field(KEY)).toHaveValue('');
    expect(await page.content()).not.toContain(SECRET);

    const answer = await stored();
    expect(answer.secrets[KEY]).toBe(true);
    expect(JSON.stringify(answer)).not.toContain(SECRET);
  });

  test('AC0002 : A refused key is told, and the key can be removed', async () => {
    await page.getByTestId(`${S.field(KEY)}-test`).click();
    await expect(page.getByText('The provider did not accept the key, or did not answer.')).toBeVisible();

    await page.getByTestId(`${S.field(KEY)}-remove`).click();
    await page.getByTestId(S.save).click();
    await expect(page.getByTestId(S.discard)).toHaveCount(0);
    await expect(page.getByTestId(S.keyStatus('google'))).toHaveText('Not set up');
    expect((await stored()).secrets[KEY]).toBe(false);
  });

  test('AC0004 : An option of Pro stands locked where Pro has it', async () => {
    for (const [panel, key] of [
      ['ai', 'ai.image_analysis.enabled'],
      ['general', 'general.docs_url_structure'],
      ['templates', 'layout.column'],
      ['templates', 'templates.copy_page'],
    ]) {
      await page.getByTestId(S.panel(panel)).click();
      await expect(page.getByTestId(S.locked(key))).toBeVisible();
      await expect(field(key)).toHaveCount(0);
    }
  });

  test('AC0003 : A panel of Pro shows what is in it', async () => {
    for (const panel of ['changelog', 'mcp', 'assistant-placement']) {
      await page.getByTestId(S.panel(panel)).click();
      await expect(page.getByTestId(S.sample)).toBeVisible();
      // A picture only: nothing in it takes the focus or a click.
      await expect(page.getByTestId(S.sample).getByRole('button')).toHaveCount(0);
    }
  });
});
