import { type BrowserContext, type Page, test, expect } from '@playwright/test';
import { BasicLoginPage } from '../../pages/basicLogin';
import { DocsPage } from '../../pages/docs';
import { FrontendPage } from '../../pages/frontend';
import { SettingsPage } from '../../pages/settings';
import { Selectors } from '../../pages/selectors';
import { DocData, Users } from '../../utils/testData';
import { readBaseline } from '../../utils/baseline';
import { createShortcodePage } from '../../utils/apiHelper';
import { wedocsContextOptions } from '../../utils/auth';
import { configureSpecFailFast } from '../../utils/specFailFast';

// Nothing here saves a template for the whole site: other specs look at the
// docs home and at doc pages at the same moment.

const S = Selectors.settings;
const F = Selectors.frontend;
const PATH = '/e2e-help-desk/';
const heading = `E2E Heading ${DocData.randomWord()}`;

let context: BrowserContext;
let page: Page;
let settings: SettingsPage;
let front: FrontendPage;
let visitor: Page;
let docId: number;

test.beforeAll(async ({ browser }) => {
  docId = readBaseline().docId;
  context = await browser.newContext(wedocsContextOptions());
  page = await context.newPage();
  await new BasicLoginPage(page).basicLogin(Users.adminUsername, Users.adminPassword);
  settings = new SettingsPage(page);
  await settings.open();
  await createShortcodePage(page, 'e2e-tiles', 'E2E Tiles', '[wedocs template="tiles" new_tab="no"]');
  await createShortcodePage(page, 'e2e-directory', 'E2E Directory', '[wedocs template="directory"]');
  await createShortcodePage(page, 'e2e-help-desk', 'E2E Help Desk', `[wedocs template="help-desk" heading="${heading}"]`);

  visitor = await (await browser.newContext()).newPage();
  front = new FrontendPage(visitor);
});

test.afterAll(async () => {
  await visitor.context().close();
  await context.close();
});

test.describe('Templates', () => {
  configureSpecFailFast();

  test('TM0001 : A shortcode names its own template and heading', async () => {
    await front.openPath(PATH);

    const part = visitor.locator(F.helpDeskPart);
    await expect(part.getByTestId(F.band).getByRole('heading', { name: heading })).toBeVisible();
    await expect(part.getByTestId(F.docOf(docId))).toContainText(DocData.baseline.title);

    // The search of the template opens the dialog and finds the doc.
    await part.getByTestId(F.homeSearchField).fill(DocData.baseline.article);
    await part.getByTestId(F.homeSearchSubmit).click();
    await expect(visitor.getByTestId(F.searchResult).filter({ hasText: DocData.baseline.article }).first()).toBeVisible();

    // The other pages keep the template of the site.
    await front.openPath(readBaseline().pages.D01);
    await expect(visitor.locator(F.docsPart)).toBeVisible();
    await expect(visitor.locator(F.helpDeskPart)).toHaveCount(0);
  });

  test('TM0002 : A template is tried out in the preview, and Pro ones cannot be chosen', async () => {
    await settings.open();
    await settings.openPanel('templates');

    await expect(page.getByTestId(S.lockedChoice('templates.home', 'blueprint'))).toBeVisible();
    await expect(page.getByTestId(S.choice('templates.home', 'blueprint'))).toHaveCount(0);
    await expect(page.getByTestId(S.lockedChoice('templates.home', 'tabs'))).toBeVisible();

    // Only the options of the chosen template show.
    await expect(page.getByTestId(S.field('templates.heading'))).toHaveCount(0);
    await settings.choose('templates.home', 'help-desk');
    await page.getByTestId(S.field('templates.heading')).fill(heading);

    const preview = page.getByTestId(S.preview).first().contentFrame();
    await expect(preview.getByTestId(F.band).getByRole('heading', { name: heading })).toBeAttached();

    // React keeps what the server drew: the docs on the dark band.
    await expect(preview.locator('.wedocs-fe-desk__topics--dark')).toHaveCount(0);
    await page.getByTestId(S.field('templates.dark_topics')).click();
    await expect(preview.locator('.wedocs-fe-desk__topics--dark')).toBeAttached();
  });

  test('TM0003 : Only who may change the settings sees a preview', async () => {
    const frame = page.getByTestId(S.preview).nth(1);

    await settings.choose('templates.article', 'compact');
    await expect(frame.contentFrame().locator('body.wedocs-article--compact')).toBeAttached();
    await settings.choose('templates.article', 'reader');
    await expect(frame.contentFrame().locator('body.wedocs-article--reader')).toBeAttached();
    const address = (await frame.getAttribute('src'))!;

    await visitor.goto(address);
    await expect(visitor.locator('body.wedocs-article--classic')).toBeAttached();

    await page.getByTestId(S.discard).click();
    await expect(page.getByTestId(S.choice('templates.article', 'classic'))).toBeChecked();
  });

  test('TM0007 : A reader makes the list of docs wider, and the browser remembers it', async () => {
    const frame = page.getByTestId(S.preview).nth(1);
    const reader = await context.newPage();
    const handle = reader.getByTestId(Selectors.docPage.listHandle);
    const width = async () => Math.round((await reader.getByTestId(Selectors.docPage.article).boundingBox())!.width);
    const open = async () => {
      await reader.goto((await frame.getAttribute('src'))!);
      return width();
    };

    await settings.open();
    await settings.openPanel('templates');

    // Off, as on a site that never saved it, there is none.
    await settings.choose('templates.article', 'compact');
    await expect(frame.contentFrame().locator('body.wedocs-article--compact')).toBeAttached();
    const before = await open();
    await expect(handle).toHaveCount(0);

    await page.getByTestId(S.field('templates.resize')).click();
    await expect(frame.contentFrame().getByTestId(Selectors.docPage.listHandle)).toBeAttached();
    expect(await open()).toBe(before);

    // Beside a link, which comes below the pointer as the list gets wider. The browser must not drag it instead.
    const box = (await handle.boundingBox())!;
    const link = (await reader.getByTestId(Selectors.docPage.menuList).getByRole('link').first().boundingBox())!;
    const [x, y] = [box.x + box.width / 2, link.y + link.height / 2];
    await reader.mouse.move(x, y);
    await reader.mouse.down();
    await reader.mouse.move(x + 90, y, { steps: 3 });
    await reader.mouse.up();
    expect(await width()).toBeLessThan(before - 60);

    const chosen = await width();
    expect(await open()).toBe(chosen);

    await handle.dblclick({ position: { x: 8, y: 60 } });
    expect(await width()).toBe(before);

    await handle.press('ArrowRight');
    expect(await width()).toBeLessThan(before);

    await reader.close();
    await page.getByTestId(S.discard).click();
  });

  test('TM0004 : An icon chosen in the Docs screen shows on the docs home, until it is removed', async () => {
    const D = Selectors.docs;
    const docs = new DocsPage(page);
    // On this template every doc has an icon: a page while none is chosen.
    const drawing = async () => {
      await front.openPath(PATH);
      return visitor.getByTestId(F.docOf(docId)).locator('svg').first().innerHTML();
    };
    const openDialog = async () => {
      await docs.open();
      await page.getByTestId(D.docMenu(docId)).click();
      await page.getByTestId(D.changeIcon).click();
    };
    const before = await drawing();

    await openDialog();
    // By a word that is not in its name.
    await page.getByTestId(D.iconSearch).fill('begin');
    await page.getByTestId(D.icon('rocket')).click();
    await page.getByTestId(Selectors.admin.save).click();
    await expect(page.getByTestId(Selectors.admin.form)).toHaveCount(0);
    expect(await drawing()).not.toBe(before);

    await openDialog();
    await expect(page.getByTestId(D.icon('rocket'))).toHaveAttribute('aria-pressed', 'true');
    await page.getByTestId(D.removeIcon).click();
    await expect(page.getByTestId(Selectors.admin.form)).toHaveCount(0);
    expect(await drawing()).toBe(before);
  });

  test('TM0006 : Tiles shows each section below its doc, and a tile opens the section', async () => {
    await front.openPath('/e2e-tiles/');

    const { sectionId } = readBaseline();
    const tile = visitor.locator(F.tilesPart).getByTestId(F.docOf(docId)).getByTestId(F.section(sectionId));
    await expect(tile).toContainText(DocData.baseline.section);
    await expect(tile).toContainText('1 article');

    await tile.getByRole('link').click();
    await expect(visitor.getByRole('heading', { name: DocData.baseline.section }).first()).toBeVisible();
  });

  test('TM0005 : Directory lists the docs by their first letter, and a letter jumps to its docs', async () => {
    await front.openPath('/e2e-directory/');

    const part = visitor.locator(F.directoryPart);
    const letter = DocData.baseline.title[0].toUpperCase();
    const group = part.getByTestId(F.docsList).locator('> li').filter({ has: visitor.getByRole('heading', { name: letter, exact: true }) });
    await expect(group.getByTestId(F.docOf(docId))).toContainText(DocData.baseline.title);

    // A site whose docs all start with one letter needs no letters to jump to.
    const jump = part.getByTestId(F.letters).getByRole('link', { name: letter, exact: true });

    if ((await part.getByRole('heading', { level: 3 }).count()) > 1) {
      await jump.click();
      await expect(visitor).toHaveURL(new RegExp(`#${await group.getAttribute('id')}$`));
      await expect(group).toBeInViewport();
    } else {
      await expect(jump).toHaveCount(0);
    }
  });
});
