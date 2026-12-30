import { test, expect } from '@playwright/test';
import { BasicLoginPage } from '../../pages/basicLogin';
import { Users } from '../../utils/testData';
import { configureSpecFailFast } from '../../utils/specFailFast';

test.describe('The Docs Grid block in the editor', () => {
  configureSpecFailFast();

  test('GE0001 : It shows the docs with their sections, and never puts a list of ids in an address', async ({ page }) => {
    await new BasicLoginPage(page).basicLogin(Users.adminUsername, Users.adminPassword);
    const asked: string[] = [];
    page.on('request', (request) => asked.push(decodeURIComponent(request.url())));

    await page.goto('/wp-admin/post-new.php?post_type=page');
    await page.waitForFunction(() => Boolean((window as any).wp?.blocks?.getBlockType('wedocs/wedocs-docs-grid')));
    await page.evaluate(() => {
      const { blocks, data } = (window as any).wp;
      data.dispatch('core/preferences').set('core/edit-post', 'welcomeGuide', false);
      data.dispatch('core/preferences').set('core', 'enableChoosePatternModal', false);
      data.dispatch('core/block-editor').resetBlocks([blocks.createBlock('wedocs/wedocs-docs-grid')]);
    });

    const canvas = page.frameLocator('iframe[name="editor-canvas"]');
    const grid = canvas.locator('.wedocs-docs-grid');
    await expect(grid.locator(':scope > *').first()).toBeVisible();
    await expect(canvas.getByTestId('wedocs-grid-empty')).toHaveCount(0);
    // The address grew with the site until the server refused it.
    expect(asked.filter((url) => url.includes('parent_in'))).toEqual([]);
  });
});
