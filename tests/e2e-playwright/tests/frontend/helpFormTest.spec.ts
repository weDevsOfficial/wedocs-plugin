import { type BrowserContext, type Page, test, expect } from '@playwright/test';
import { DocPage } from '../../pages/docPage';
import { Selectors } from '../../pages/selectors';
import { DocData } from '../../utils/testData';
import { readBaseline } from '../../utils/baseline';
import { deleteDocs, seedDocs, wp, type SeededDoc } from '../../utils/wpCli';
import { configureSpecFailFast } from '../../utils/specFailFast';

const S = Selectors.docPage;
const word = DocData.randomWord();
const title = `E2E Help ${word}`;
const form = {
  name: 'E2E Reader',
  email: 'reader@example.com',
  subject: `Subject ${word}`,
  message: `Message of ${word}\nwith a second line.`,
};

type Mail = { to: string | string[]; subject: string; message: string; headers: string | string[] };

let context: BrowserContext;
let page: Page;
let doc: DocPage;
let asked: SeededDoc;
let requests = 0;

// The mails of this run: mu-plugins/wedocs-e2e-mail.php keeps them all.
const mails = () => wp<Mail[]>(`return get_option( 'wedocs_e2e_mails', [] );`).filter(({ subject }) => subject.includes(word));

test.beforeAll(async ({ browser }) => {
  asked = seedDocs([{ title, order: 62 }], readBaseline().docId)[title];
  // An address may send five mails in an hour, and earlier runs count too.
  wp(`
    global $wpdb;
    delete_option( 'wedocs_e2e_mails' );
    foreach ( $wpdb->get_col( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE '\\\\_transient\\\\_wedocs\\\\_rl\\\\_doc\\\\_feedback\\\\_%'" ) as $name ) {
      delete_transient( substr( $name, strlen( '_transient_' ) ) );
    }`);
  context = await browser.newContext();
  page = await context.newPage();
  page.on('request', (request) => {
    requests += request.postData()?.includes('wedocs_contact_feedback') ? 1 : 0;
  });
  doc = new DocPage(page);
});

test.afterAll(async () => {
  await context.close();
  deleteDocs([asked.id]);
  wp(`delete_option( 'wedocs_e2e_mails' );`);
});

test.describe('Help form of a doc', () => {
  configureSpecFailFast();

  test('HF0001 : An empty field stops the form there, one after another', async () => {
    await doc.openDoc(asked.link);
    await doc.openHelpForm();

    for (const [name, value] of Object.entries(form)) {
      await doc.sendHelpForm();
      await doc.assertStoppedAt(name, 'valueMissing');
      await doc.contactField(name).fill(value);
    }

    expect(requests, 'nothing was sent').toBe(0);
  });

  test('HF0002 : A wrong address stops the form at the address', async () => {
    await doc.contactField('email').fill('reader');
    await doc.sendHelpForm();
    await doc.assertStoppedAt('email', 'typeMismatch');
    expect(requests, 'nothing was sent').toBe(0);
  });

  test('HF0003 : An address only the server refuses is answered, and the text stays', async () => {
    // Good enough for a browser: a name and a host without a dot.
    await doc.contactField('email').fill('reader@localhost');
    await doc.sendHelpForm();

    await expect(page.getByTestId(S.contactErrors)).toHaveText(/\S/);
    await expect(doc.contactField('message')).toHaveValue(form.message);
    expect(mails()).toHaveLength(0);
  });

  test('HF0004 : A good form is sent once, also with a double click', async () => {
    requests = 0;
    await doc.contactField('email').fill(form.email);
    await page.getByTestId(S.contactSubmit).dblclick();

    // The form makes place for the thanks.
    await expect(page.getByTestId(S.contactForm)).toHaveCount(0);
    await expect(page.getByTestId(S.contact).getByText(/\S/).last()).toBeVisible();
    await expect(page.getByTestId(S.contactErrors)).toHaveCount(0);
    expect(requests).toBe(1);

    const sent = mails();
    expect(sent).toHaveLength(1);
    expect(sent[0].message).toContain(form.message.split('\n')[1]);
    expect(sent[0].message).toContain(asked.link);
    expect(String(sent[0].headers)).toContain(`Reply-To: ${form.email}`);
  });
});
