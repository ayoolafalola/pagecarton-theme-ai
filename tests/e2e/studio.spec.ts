import { expect, test, type Page } from '@playwright/test';

/** Creates a theme from the first ready-made template through the API and opens the studio on it. */
async function openNewTheme(page: Page, name: string): Promise<string> {
  await page.goto('/');
  // Wait for the app's own session request so both share one session cookie.
  await expect(page.getByRole('button', { name: '+ New' })).toBeVisible();
  const session = await (await page.request.get('/api/session')).json();
  const id = `${name.toLowerCase().replace(/[^a-z0-9]+/g, '-')}-${Date.now().toString(36)}`;
  const response = await page.request.post(`/api/themes/${id}/from-template`, {
    headers: { 'X-CSRF-Token': session.csrf_token },
    data: { template_id: 'commerce-modern', site_name: name, description: '' },
  });
  expect(response.status()).toBe(201);
  await page.evaluate((themeId) => localStorage.setItem('pc-studio-theme', themeId), id);
  await page.reload();
  await expect(page.getByLabel('Theme')).toHaveValue(id);
  return id;
}

const canvas = (page: Page) => page.frameLocator('iframe[title="Theme preview"]');

test('creates a theme from a template', async ({ page }) => {
  await page.goto('/');
  await page.getByRole('button', { name: '+ New' }).click();
  const dialog = page.getByRole('dialog', { name: 'Create a theme' });
  await dialog.getByRole('radio', { name: /Luxe Boutique/ }).click();
  await dialog.getByLabel('Organization name (optional)').fill('Playwright Boutique');
  await dialog.getByRole('button', { name: 'Create and edit' }).click();
  await expect(dialog).toBeHidden();
  await expect(page.getByLabel('Theme')).toHaveText(/Playwright Boutique/);
  await expect(page.getByRole('navigation', { name: 'Pages' }).getByRole('button')).toHaveCount(6);
  await expect(canvas(page).locator('.site-logo')).toContainText('Playwright Boutique');
});

test('edits a section in the inspector, autosaves, and undoes', async ({ page }) => {
  await openNewTheme(page, 'Inspector Shop');
  await canvas(page)
    .locator('[data-pc-id="home_hero"]')
    .click({ position: { x: 20, y: 20 } });
  const inspector = page.getByRole('region', { name: 'Hero settings' });
  await expect(inspector).toBeVisible();
  await inspector.getByLabel('Heading').fill('Saved by autosave');
  await expect(page.getByText('All changes saved')).toBeVisible();
  await expect(page.getByRole('button', { name: 'Version 2' })).toBeVisible();
  await expect(canvas(page).locator('h1')).toHaveText('Saved by autosave');

  await page.getByRole('button', { name: 'Undo' }).click();
  await expect(page.getByRole('button', { name: 'Version 1' })).toBeVisible();
  await expect(canvas(page).locator('h1')).not.toHaveText('Saved by autosave');
});

test('edits a headline in place on the canvas', async ({ page }) => {
  await openNewTheme(page, 'Inline Shop');
  const headline = canvas(page).locator('[data-pc-editable="heading"]').first();
  await headline.click();
  await headline.press('ControlOrMeta+a');
  await headline.pressSequentially('Typed on the page');
  await headline.press('Enter');
  await expect(page.getByRole('button', { name: 'Version 2' })).toBeVisible();
  await expect(page.getByRole('region', { name: 'Hero settings' }).getByLabel('Heading')).toHaveValue(
    'Typed on the page',
  );
});

test('adds a section from the gallery and moves it', async ({ page }) => {
  await openNewTheme(page, 'Gallery Shop');
  await page.getByRole('button', { name: '+ Add section' }).click();
  const dialog = page.getByRole('dialog', { name: /Add a section/ });
  await expect(dialog.getByRole('searchbox', { name: 'Search sections' })).toBeFocused();
  await page.keyboard.type('slideshow');
  await expect(dialog.getByRole('listbox', { name: 'Section types' }).getByRole('option')).toHaveCount(2);
  await dialog.getByRole('option', { name: /Post slideshow/ }).click();
  await dialog.getByLabel('Position').selectOption('__first__');
  await dialog.getByLabel('Heading (optional)').fill('Fresh slideshow');
  await dialog.getByRole('button', { name: 'Add post slideshow' }).click();
  await expect(dialog).toBeHidden();
  const rail = page.getByRole('complementary', { name: 'Page structure' });
  await expect(rail.getByRole('button').first()).toContainText('Fresh slideshow');
  await expect(canvas(page).locator('[data-pc-id]').first()).toContainText('Fresh slideshow');

  await page.getByRole('region', { name: 'Collection settings' }).getByRole('button', { name: 'Move down' }).click();
  await expect(rail.getByRole('button').nth(1)).toContainText('Fresh slideshow');
});

test('AI changes arrive as a proposal that saves nothing until accepted', async ({ page }) => {
  await openNewTheme(page, 'Proposal Shop');
  const dock = page.getByRole('region', { name: 'AI assistant' });
  await dock.getByLabel('Ask AI').fill('Make the headline punchier');
  await dock.getByRole('button', { name: 'Propose changes' }).click();

  await expect(dock.getByText(/heading .* → “AI headline for testing”/)).toBeVisible();
  await expect(dock.getByText(/Skipped:/)).toBeVisible();
  await expect(page.getByText('Previewing the AI proposal')).toBeVisible();
  await expect(canvas(page).locator('h1')).toHaveText('AI headline for testing');
  await expect(page.getByRole('button', { name: 'Version 1' })).toBeVisible();

  await dock.getByRole('checkbox').nth(1).uncheck();
  await dock.getByRole('button', { name: 'Accept 1' }).click();
  await expect(page.getByRole('button', { name: 'Version 2' })).toBeVisible();
  await expect(canvas(page).locator('h1')).toHaveText('AI headline for testing');

  await page.getByRole('button', { name: 'Version 2' }).click();
  const history = page.getByRole('dialog', { name: 'Version history' });
  await expect(history.getByText('“Make the headline punchier”')).toBeVisible();
  await expect(history.locator('.badge.ai')).toBeVisible();
});

test('restyle mode keeps only design changes', async ({ page }) => {
  await openNewTheme(page, 'Restyle Shop');
  const dock = page.getByRole('region', { name: 'AI assistant' });
  await dock.getByRole('button', { name: 'Restyle' }).click();
  await dock.getByLabel('Ask AI').fill('Warmer colors');
  await dock.getByRole('button', { name: 'Propose changes' }).click();
  await expect(dock.getByText(/Design › colors › primary/)).toBeVisible();
  await expect(dock.getByText(/Outside what this request may change/)).toHaveCount(2);
  await expect(dock.getByRole('button', { name: 'Accept 1' })).toBeEnabled();
});

test('a stale tab is told to reload instead of overwriting newer changes', async ({ page, browser }) => {
  const id = await openNewTheme(page, 'Conflict Shop');
  const other = await browser.newPage();
  await other.goto('/');
  await other.evaluate((themeId) => localStorage.setItem('pc-studio-theme', themeId), id);
  await other.reload();
  await canvas(other)
    .locator('[data-pc-id="home_hero"]')
    .click({ position: { x: 20, y: 20 } });
  await other.getByRole('region', { name: 'Hero settings' }).getByLabel('Heading').fill('From the other tab');
  await expect(other.getByRole('button', { name: 'Version 2' })).toBeVisible();

  await canvas(page)
    .locator('[data-pc-id="home_hero"]')
    .click({ position: { x: 20, y: 20 } });
  await page.getByRole('region', { name: 'Hero settings' }).getByLabel('Heading').fill('From this tab');
  await expect(page.getByRole('alert')).toContainText('changed somewhere else');
  await page.getByRole('button', { name: 'Load the latest version' }).click();
  await expect(canvas(page).locator('h1')).toHaveText('From the other tab');
  await other.close();
});

test('the command palette jumps to pages', async ({ page }) => {
  await openNewTheme(page, 'Palette Shop');
  await page.keyboard.press('ControlOrMeta+k');
  const palette = page.getByRole('dialog', { name: 'Command palette' });
  await palette.getByRole('combobox').fill('page: cart');
  await page.keyboard.press('Enter');
  await expect(palette).toBeHidden();
  await expect(page.getByRole('navigation', { name: 'Pages' }).getByRole('button', { name: 'Cart' })).toHaveAttribute(
    'aria-current',
    'page',
  );
});

test('deleting needs the theme name typed out', async ({ page }) => {
  await openNewTheme(page, 'Doomed Shop');
  await page.getByRole('button', { name: 'More' }).click();
  await page.getByRole('menuitem', { name: 'Delete this theme…' }).click();
  const dialog = page.getByRole('dialog', { name: 'Delete this theme?' });
  const confirm = dialog.getByRole('button', { name: 'Delete permanently' });
  await expect(confirm).toBeDisabled();
  await dialog.getByLabel(/to confirm/).fill('Doomed Shop');
  await confirm.click();
  await expect(page.getByText('Deleted Doomed Shop.')).toBeVisible();
  await expect(page.getByLabel('Theme')).not.toHaveText(/Doomed Shop/);
});

test('brand and footer are saved together', async ({ page }) => {
  await openNewTheme(page, 'Brand Shop');
  await page.getByRole('button', { name: 'More' }).click();
  await page.getByRole('menuitem', { name: 'Brand & footer' }).click();
  const dialog = page.getByRole('dialog', { name: 'Brand & footer' });
  await dialog.getByLabel('Logo').setInputFiles('tests/e2e/pixel.png');
  await dialog.getByLabel('Footer text').fill('© Brand Shop, made in Lagos');
  await dialog.getByRole('button', { name: 'Save' }).click();
  await expect(dialog).toBeHidden();
  await expect(canvas(page).locator('.pc-footer')).toContainText('made in Lagos');
  await expect(canvas(page).locator('.site-logo img')).toHaveAttribute('src', /^\/media\/[a-f0-9]{64}\.png$/);
});

test('navigation presets, header button and links', async ({ page }) => {
  await openNewTheme(page, 'Nav Shop');
  await expect(canvas(page).locator('.pc-header')).toHaveClass(/pc-nav-split/);
  // Clicking the header in the preview opens the navigation settings.
  await canvas(page)
    .locator('.pc-header')
    .click({ position: { x: 5, y: 5 } });
  const dialog = page.getByRole('dialog', { name: 'Navigation' });
  await expect(dialog.frameLocator('iframe[title="Navigation preview"]').locator('.pc-header')).toBeVisible();

  await dialog.getByRole('radio', { name: /Bold dark bar/ }).click();
  await expect(dialog.getByLabel('Background')).toHaveValue('dark');
  await expect(dialog.getByLabel('Text')).toHaveValue('Shop now'); // the theme's own button is kept
  await dialog.getByLabel('Text').fill('Order today');
  await dialog.getByRole('button', { name: '+ Add link' }).click();
  await dialog.getByLabel('Link label').last().fill('Journal');
  await dialog.getByLabel('Link path').last().fill('/journal');
  await dialog.getByRole('button', { name: 'Save' }).click();
  await expect(dialog).toBeHidden();

  const header = canvas(page).locator('.pc-header');
  await expect(header).toHaveClass(/pc-nav-bg-dark/);
  await expect(header.locator('nav')).toContainText('Journal');
  await expect(header.locator('.pc-nav-cta')).toHaveText('Order today');

  // On phones the links collapse behind a menu button.
  await page.getByRole('button', { name: 'Phone' }).click();
  await expect(header.locator('nav')).toBeHidden();
  await header.getByRole('button', { name: 'Menu' }).click();
  await expect(header.locator('nav')).toBeVisible();
});

test('uses a bundled demo picture for a section image', async ({ page }) => {
  await openNewTheme(page, 'Demo Shop');
  await canvas(page)
    .locator('[data-pc-id="home_hero"]')
    .click({ position: { x: 20, y: 20 } });
  const inspector = page.getByRole('region', { name: 'Hero settings' });
  await inspector.getByRole('button', { name: 'Demo pictures' }).click();
  await inspector.getByLabel('Topic').selectOption('travel');
  await inspector.getByRole('button', { name: 'Use demo picture: Mountains above clouds' }).click();
  await expect(inspector.getByRole('radio', { name: 'Mountains above clouds' })).toHaveAttribute(
    'aria-checked',
    'true',
  );
  await expect(canvas(page).locator('[data-pc-id="home_hero"] .pc-section-image')).toHaveAttribute(
    'src',
    '/assets/demo/mountains.jpg',
  );
});

test('offers templates for every category', async ({ page }) => {
  await page.goto('/');
  await page.getByRole('button', { name: '+ New' }).click();
  const dialog = page.getByRole('dialog', { name: 'Create a theme' });
  for (const category of ['Blog', 'Corporate', 'Personal', 'Sales / Landing Page']) {
    await dialog.getByRole('tab', { name: new RegExp(category.replace('/', '\\/')) }).click();
    await expect(dialog.getByRole('radio')).toHaveCount(3);
  }
  await dialog.getByRole('radio', { name: /Table & Co/ }).click();
  await dialog.getByRole('button', { name: 'Create and edit' }).click();
  await expect(dialog).toBeHidden();
  await expect(canvas(page).locator('.pc-hero.pc-image-background')).toBeVisible();
  await expect(canvas(page).locator('.pc-nav-cta')).toHaveText('Book a table');
});

test('uploads a section image and previews the standalone HTML5 export', async ({ page }) => {
  await openNewTheme(page, 'Media Shop');
  await canvas(page)
    .locator('[data-pc-id="home_hero"]')
    .click({ position: { x: 20, y: 20 } });
  const inspector = page.getByRole('region', { name: 'Hero settings' });
  await inspector.locator('input[type=file]').first().setInputFiles('tests/e2e/pixel.png');
  await expect(inspector.getByRole('radio', { name: 'pixel' }).first()).toHaveAttribute('aria-checked', 'true');

  await page.getByRole('button', { name: 'HTML5 view' }).click();
  await expect(canvas(page).locator('[data-pc-id]')).toHaveCount(0);
  await page.getByRole('button', { name: 'Phone' }).click();
  await expect(page.locator('main.canvas')).toHaveClass(/phone/);
});

test('adds a new page', async ({ page }) => {
  await openNewTheme(page, 'Pages Shop');
  const rail = page.getByRole('complementary', { name: 'Page structure' });
  await rail.getByText('Pages', { exact: true }).click();
  await rail.getByLabel('New page title').fill('Our Story');
  await rail.getByRole('button', { name: 'Add', exact: true }).click();
  const tabs = page.getByRole('navigation', { name: 'Pages' });
  await expect(tabs.getByRole('button', { name: 'Our Story' })).toBeVisible();
  await expect(rail.getByRole('heading', { name: 'Our Story' })).toBeVisible();
});

test('adds testimonials and edits an item in the inspector', async ({ page }) => {
  await openNewTheme(page, 'Items Shop');
  await page.getByRole('button', { name: '+ Add section' }).click();
  const dialog = page.getByRole('dialog', { name: /Add a section/ });
  await page.keyboard.type('testimonials');
  await dialog.getByRole('option', { name: /Testimonials/ }).click();
  await dialog.getByRole('button', { name: 'Add testimonials' }).click();
  await expect(dialog).toBeHidden();

  const section = canvas(page).locator('[data-pc-type="collection"]', { hasText: 'What our customers say' });
  await expect(section.getByRole('img', { name: 'Rated 5 out of 5' }).first()).toBeVisible();
  await expect(section.getByRole('button', { name: 'Next slide' })).toBeVisible();

  const items = page.getByRole('group', { name: 'Items' });
  await items.getByRole('button', { name: 'Amaka Obi' }).click();
  await items.getByLabel('Name').fill('Playwright Reviewer');
  await expect(section).toContainText('Playwright Reviewer');
});
