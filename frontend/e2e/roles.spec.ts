import {readdirSync, readFileSync} from 'node:fs';
import {resolve} from 'node:path';
import {expect, type Browser, type Page} from '@playwright/test';
import {accounts, data} from './setup.js';
import {create, login, shift, test} from './support';

const carla = {email: 'carla@example.org', username: 'Carla', password: 'only-for-e2e-tests-4'};
const fits = (page: Page) => page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth);

async function menu(page: Page, entry: string) {
  await page.getByRole('button', {name: /^Menü/}).click();
  await page.getByRole('button', {name: entry, exact: true}).click();
}
async function invite(page: Page, name: string, role: string, share: boolean) {
  const form = page.getByRole('form', {name: 'Einladen'});
  await form.getByLabel('Für wen').fill(name);
  await form.getByLabel('Rolle').selectOption(role);
  if (share) await form.getByRole('switch').check();
  await form.getByRole('button', {name: 'Einladen'}).click();
  return page.getByLabel(`Einladungslink für ${name}`).inputValue();
}
/** Another person with a browser of its own. */
async function visitor(browser: Browser, task: (page: Page) => Promise<void>) {
  const context = await browser.newContext({viewport: {width: 360, height: 740}});
  try { await task(await context.newPage()); } finally { await context.close(); }
}

test('an invited viewer sees shared contracts and cannot change them', async ({page, browser}) => {
  await login(page);
  await create(page, 'Geteilter Strom', async dialog => {
    await dialog.getByLabel('Beginn').fill(shift(-10));
    await dialog.getByLabel('Notiz').fill('Zählernummer 4711');
  });
  await menu(page, 'Konten');
  const address = await invite(page, 'Carla B.', 'Viewer', true);
  expect(address).toMatch(/#invite=[a-f0-9]{64}$/);

  await visitor(browser, async guest => {
    await guest.goto(address);
    await expect(guest.getByRole('heading', {name: 'Willkommen, Carla B.'})).toBeVisible();
    expect(guest.url()).not.toContain('invite');
    expect(await fits(guest)).toBe(true);
    await guest.getByLabel('E-Mail', {exact: true}).fill(carla.email);
    await guest.getByLabel('Benutzername').fill(carla.username);
    await guest.getByLabel('Neues Passwort', {exact: true}).fill(carla.password);
    await guest.getByLabel('Passwort wiederholen').fill('something else');
    await guest.getByRole('button', {name: 'Konto anlegen'}).click();
    await expect(guest.getByRole('alert')).toBeVisible();
    await guest.getByLabel('Passwort wiederholen').fill(carla.password);
    await guest.getByRole('button', {name: 'Konto anlegen'}).click();

    await expect(guest.getByText('Verträge von Erika')).toBeVisible();
    await expect(guest.getByRole('button', {name: 'Neuer Vertrag'})).toHaveCount(0);
    // Without the button for a new contract the others still stand side by side.
    await guest.setViewportSize({width: 1280, height: 740});
    const first = await guest.getByRole('button', {name: 'Verträge', exact: true}).boundingBox();
    const second = await guest.getByRole('button', {name: 'Termine', exact: true}).boundingBox();
    expect(second!.x - first!.x - first!.width).toBeLessThan(20);
    await guest.setViewportSize({width: 360, height: 740});
    await expect(guest.getByRole('button', {name: /^Bezahlt/})).toHaveCount(0);
    await guest.getByLabel('Suchen').fill('Geteilter Strom');
    await expect(guest.getByText('1 Vertrag', {exact: true})).toBeVisible();
    await guest.getByRole('button', {name: 'Geteilter Strom', exact: true}).click();
    await expect(guest.getByText('Zählernummer 4711')).toBeVisible();
    for (const name of ['Bearbeiten', 'Klonen', 'Pausieren', 'Löschen', 'Änderung erfassen', 'Korrigieren', 'Als bezahlt erfassen']) {
      await expect(guest.getByRole('button', {name})).toHaveCount(0);
    }
    expect(await fits(guest)).toBe(true);
    await guest.getByRole('button', {name: 'Termine', exact: true}).click();
    await expect(guest.getByRole('link', {name: /iCal|herunterladen/})).toHaveAttribute('href', /owner=/);
    await expect(guest.getByRole('button', {name: /Abo/})).toHaveCount(0);
    await guest.getByRole('button', {name: 'Auswertung'}).click();
    await expect(guest.getByRole('region', {name: 'Budgets'}).getByRole('button')).toHaveCount(0);
    await guest.getByRole('button', {name: /^Menü/}).click();
    for (const name of ['Konten', 'Freigaben', 'Einträge verwalten']) await expect(guest.getByRole('button', {name, exact: true})).toHaveCount(0);
    await expect(guest.getByRole('link', {name: 'SQLite exportieren'})).toHaveCount(0);

    await guest.keyboard.press('Escape');
    await menu(guest, 'Meine Daten');
    const wanted = guest.getByRole('switch', {name: 'Verträge von Erika'});
    await expect(wanted).not.toBeChecked();
    await wanted.check();
    await expect(wanted).toBeEnabled();
    expect(await fits(guest)).toBe(true);
    await guest.reload();
    await menu(guest, 'Meine Daten');
    await expect(guest.getByRole('switch', {name: 'Verträge von Erika'})).toBeChecked();

    // The owner stops sharing while the page is open.
    await menu(page, 'Freigaben');
    page.once('dialog', question => question.accept());
    await page.getByRole('button', {name: 'Freigabe beenden: Carla'}).click();
    await expect(page.getByText('für niemanden freigegeben')).toBeVisible();
    await menu(page, 'Konten');
    await expect(page.getByRole('listitem').filter({hasText: carla.email})).toContainText(/eingeladen von Erika, dabei seit \d/);
    await guest.keyboard.press('Escape');
    await guest.getByRole('button', {name: 'Termine', exact: true}).click();
    await guest.getByRole('button', {name: 'Auswertung', exact: true}).click();
    await expect(guest.getByText('Noch hat dir niemand Verträge freigegeben')).toBeVisible();
    await expect(guest.getByText('Geteilter Strom')).toHaveCount(0);

    // The link has been used up.
    await guest.goto(address);
    await expect(guest.getByRole('alert')).toContainText('abgelaufen, zurückgezogen oder schon benutzt');
  });
});

test('an editor switches between own and shared contracts', async ({page, browser}) => {
  await login(page);
  await create(page, 'Nur bei Erika');
  await menu(page, 'Freigaben');
  await page.getByLabel('Benutzername oder E-Mail des Kontos').fill('niemand@example.org');
  await page.getByRole('button', {name: 'Freigeben', exact: true}).click();
  await expect(page.getByRole('alert')).toBeVisible();
  await page.getByLabel('Benutzername oder E-Mail des Kontos').fill(accounts.fourth.email);
  await page.getByRole('button', {name: 'Freigeben', exact: true}).click();
  await expect(page.getByRole('listitem').filter({hasText: accounts.fourth.email})).toBeVisible();

  await visitor(browser, async guest => {
    await login(guest, accounts.fourth);
    const stock = guest.getByLabel('Verträge von');
    await expect(stock.locator('option')).toHaveText(['Meine Verträge', 'Erika']);
    await expect(guest.getByRole('button', {name: 'Nur bei Erika', exact: true})).toHaveCount(0);
    await stock.selectOption('Erika');
    await expect(guest.getByRole('button', {name: 'Nur bei Erika', exact: true})).toBeVisible();
    await expect(guest.getByRole('button', {name: 'Neuer Vertrag'})).toHaveCount(0);
    expect(await fits(guest)).toBe(true);
    await stock.selectOption('Meine Verträge');
    await expect(guest.getByRole('button', {name: 'Neuer Vertrag'})).toBeVisible();
    await expect(guest.getByRole('button', {name: 'Nur bei Erika', exact: true})).toHaveCount(0);
  });
  page.once('dialog', question => question.accept());
  await page.getByRole('button', {name: `Freigabe beenden: ${accounts.fourth.email}`}).click();
  await expect(page.getByText('für niemanden freigegeben')).toBeVisible();
});

test('an admin blocks an account and lets it set a new password', async ({page, browser}) => {
  await login(page);
  await menu(page, 'Konten');
  const {email} = accounts.second;
  const row = page.getByRole('listitem').filter({hasText: email});
  await expect(page.getByRole('listitem').filter({hasText: accounts.first.email}).getByRole('button')).toHaveCount(0);

  await visitor(browser, async guest => {
    await login(guest, accounts.second);
    page.once('dialog', question => question.accept());
    await row.getByRole('button', {name: `Sperren: ${email}`}).click();
    await expect(row.getByText('gesperrt')).toBeVisible();
    await guest.getByRole('button', {name: 'Auswertung'}).click();
    await expect(guest.getByRole('heading', {name: 'Anmelden'})).toBeVisible();
    await guest.getByLabel('Benutzername oder E-Mail').fill(email);
    await guest.getByLabel('Passwort').fill(accounts.second.password);
    await guest.getByRole('button', {name: 'Anmelden'}).click();
    await expect(guest.getByRole('alert')).toContainText('gesperrt');
    await row.getByRole('button', {name: `Entsperren: ${email}`}).click();
    await expect(row.getByText('gesperrt')).toHaveCount(0);

    page.once('dialog', question => question.accept());
    await row.getByRole('button', {name: `Passwort zurücksetzen: ${email}`}).click();
    await expect(page.getByRole('status')).toContainText(email);
    // The admin never gets to see the link, only the mail contains it.
    expect(await page.content()).not.toContain('reset=');
    const outbox = resolve(data, 'mail-outbox');
    const mail = readdirSync(outbox).map(file => readFileSync(resolve(outbox, file), 'utf8')).find(content => content.includes('#reset='));
    expect(mail).toContain(`An: ${email}`);
    await guest.goto(/http\S+#reset=\S+/.exec(mail ?? '')![0]);
    await expect(guest.getByRole('heading', {name: `Neues Passwort für ${email}`})).toBeVisible();
    await guest.getByLabel('Neues Passwort', {exact: true}).fill('changed-by-the-person');
    await guest.getByLabel('Passwort wiederholen').fill('changed-by-the-person');
    await guest.getByRole('button', {name: 'Speichern'}).click();
    await expect(guest.getByRole('button', {name: 'Neuer Vertrag'})).toBeVisible();
  });
});

test('an invitation with an address goes out by mail', async ({page, browser}) => {
  await page.setViewportSize({width: 360, height: 740});
  await login(page);
  await menu(page, 'Konten');
  const form = page.getByRole('form', {name: 'Einladen'});
  await form.getByLabel('Für wen').fill('Dora');
  await form.getByLabel('E-Mail (optional)').fill('dora@example.org');
  await form.getByRole('button', {name: 'Einladen'}).click();
  await expect(page.getByRole('status')).toContainText('dora@example.org');
  await expect(page.getByRole('listitem').filter({hasText: 'Dora'})).toContainText('eingeladen von Erika');
  await expect(page.getByLabel('Einladungslink für Dora')).toHaveCount(0);
  expect(await page.content()).not.toContain('invite=');
  expect(await fits(page)).toBe(true);
  const outbox = resolve(data, 'mail-outbox');
  const mail = readdirSync(outbox).map(file => readFileSync(resolve(outbox, file), 'utf8')).find(content => content.includes('#invite='));
  expect(mail).toContain('An: dora@example.org');
  await visitor(browser, async guest => {
    await guest.goto(/http\S+#invite=\S+/.exec(mail ?? '')![0]);
    await expect(guest.getByRole('heading', {name: 'Willkommen, Dora'})).toBeVisible();
  });
  page.once('dialog', question => question.accept());
  await page.getByRole('button', {name: 'Zurückziehen: Dora'}).click();
  await expect(page.getByRole('status')).toHaveCount(0);
});

test('roles change after a question and invitations can be withdrawn', async ({page}) => {
  await page.setViewportSize({width: 360, height: 740});
  await login(page);
  await menu(page, 'Konten');
  const select = page.getByLabel(`Rolle: ${accounts.fourth.email}`);
  page.once('dialog', question => question.dismiss());
  await select.selectOption('Admin');
  await expect(select).toHaveValue('editor');
  page.once('dialog', question => question.accept());
  await select.selectOption('Viewer');
  await expect(select).toBeEnabled();
  await page.reload();
  await menu(page, 'Konten');
  await expect(select).toHaveValue('viewer');
  await select.selectOption('Editor');
  await expect(select).toHaveValue('editor');

  const address = await invite(page, 'Dora', 'Editor', false);
  expect(await fits(page)).toBe(true);
  page.once('dialog', question => question.accept());
  await page.getByRole('button', {name: 'Zurückziehen: Dora'}).click();
  await expect(page.getByText('Keine offenen Einladungen.')).toBeVisible();
  await page.goto(address);
  await expect(page.getByRole('alert')).toContainText('abgelaufen, zurückgezogen');
});

test('an admin deletes an account only after typing its name', async ({page, browser}) => {
  await page.setViewportSize({width: 360, height: 740});
  await login(page);
  await menu(page, 'Konten');
  const {email, username} = accounts.fifth;
  const row = page.getByRole('listitem').filter({hasText: email});
  const remove = row.getByRole('button', {name: `Löschen: ${username}`});
  expect(await fits(page)).toBe(true);

  await visitor(browser, async guest => {
    await login(guest, accounts.fifth);
    page.once('dialog', question => question.dismiss());
    await remove.click();
    await expect(page.getByRole('alert')).toHaveCount(0);
    page.once('dialog', question => question.accept('Erika'));
    await remove.click();
    await expect(page.getByRole('alert')).toContainText('nicht gelöscht');
    await expect(row).toBeVisible();
    page.once('dialog', question => question.accept(username));
    await remove.click();
    await expect(row).toHaveCount(0);
    await expect(page.getByRole('alert')).toHaveCount(0);

    await guest.getByRole('button', {name: 'Auswertung'}).click();
    await expect(guest.getByRole('heading', {name: 'Anmelden'})).toBeVisible();
  });
});
