import {execFileSync} from 'node:child_process';
import {readdirSync, readFileSync} from 'node:fs';
import {resolve} from 'node:path';
import {expect, test as base, type Locator, type Page} from '@playwright/test';
import {accounts, data, env, php, root} from './setup.js';

/** Fails on script errors and on anything the Content Security Policy blocks. */
const test = base.extend({
  page: async ({page}, use) => {
    const problems: string[] = [];
    page.on('pageerror', error => problems.push(error.message));
    page.on('console', message => { if (/content security policy/i.test(message.text())) problems.push(message.text()); });
    await use(page);
    expect(problems).toEqual([]);
  },
});

const today = new Date().toLocaleDateString('sv', {timeZone: 'Europe/Berlin'});
const shift = (days: number) => new Date(Date.parse(today) + days * 86_400_000).toISOString().slice(0, 10);

async function login(page: Page, account = accounts.first) {
  await page.goto('/');
  await page.getByLabel('Benutzername oder E-Mail').fill(account.username || account.email);
  await page.getByLabel('Passwort').fill(account.password);
  await page.getByRole('button', {name: 'Anmelden'}).click();
  await expect(page.getByRole('button', {name: 'Neuer Vertrag'})).toBeVisible();
}
async function create(page: Page, name: string, fill?: (dialog: Locator) => Promise<void>) {
  await page.getByRole('button', {name: 'Neuer Vertrag'}).click();
  const dialog = page.getByRole('dialog', {name: 'Neuer Vertrag'});
  await dialog.getByLabel('Name', {exact: true}).fill(name);
  await dialog.getByLabel('Betrag').fill('9,99');
  await fill?.(dialog);
  await dialog.getByRole('button', {name: 'Speichern'}).click();
  await expect(page.getByRole('heading', {name})).toBeVisible();
}

test('contract from creation to deletion', async ({page}) => {
  await login(page);
  await create(page, 'Strom', async dialog => {
    await dialog.getByLabel('Beginn').fill('2025-01-01');
    await dialog.getByLabel('Anbieter').fill('Stadtwerke');
    await dialog.getByLabel('Tarif').fill('Basis');
    await dialog.getByLabel('Kategorie').fill('Wohnen');
  });
  const terms = page.getByRole('region', {name: 'Konditionen'});

  await terms.getByRole('button', {name: 'Änderung erfassen'}).click();
  await terms.getByLabel('Gilt ab').fill('2026-01-01');
  await terms.getByLabel('Anbieter').fill('Ökostrom GmbH');
  await terms.getByLabel('Tarif').fill('Grün');
  await terms.getByLabel('Betrag').fill('keine Zahl');
  await terms.getByRole('button', {name: 'Speichern'}).click();
  await expect(page.getByRole('alert')).toContainText('Betrag');
  await terms.getByLabel('Betrag').fill('12,50');
  await terms.getByRole('button', {name: 'Speichern'}).click();
  await expect(terms.getByRole('row').nth(1)).toContainText(/seit 01\.01\.2026.*Ökostrom GmbH.*Grün.*12,50/s);
  await expect(terms.getByRole('row').nth(2)).toContainText(/01\.01\.2025 – 31\.12\.2025.*Stadtwerke.*Basis.*9,99/s);

  await page.getByRole('button', {name: 'Zurück zur Übersicht'}).click();
  await expect(page.getByText('150,00\u00a0€ pro Jahr')).toBeVisible();
  await page.getByRole('button', {name: 'Auswertung'}).click();
  await expect(page.getByRole('progressbar', {name: 'Wohnen'})).toHaveAttribute('value', '100');
  await page.getByRole('button', {name: 'Verträge'}).click();

  await page.getByRole('button', {name: 'Strom', exact: true}).click();
  await page.getByRole('button', {name: 'Klonen'}).click();
  await page.getByRole('button', {name: 'Speichern'}).click();
  await expect(page.getByRole('heading', {name: 'Strom (Kopie)'})).toBeVisible();
  await page.getByRole('button', {name: 'Pausieren'}).click();
  await expect(page.getByRole('button', {name: 'Fortsetzen'})).toBeVisible();

  page.once('dialog', dialog => dialog.dismiss());
  await page.getByRole('button', {name: 'Löschen'}).click();
  await expect(page.getByRole('heading', {name: 'Strom (Kopie)'})).toBeVisible();
  page.once('dialog', dialog => dialog.accept());
  await page.getByRole('button', {name: 'Löschen'}).click();
  await expect(page.getByRole('button', {name: 'Strom', exact: true})).toBeVisible();
  await expect(page.getByRole('button', {name: 'Strom (Kopie)'})).toHaveCount(0);
});

test('the dialog keeps input until it is discarded', async ({page}) => {
  await login(page);
  await page.getByRole('button', {name: 'Auswertung'}).click();
  const trigger = page.getByRole('button', {name: 'Neuer Vertrag'});
  const dialog = page.getByRole('dialog', {name: 'Neuer Vertrag'});
  await trigger.click();
  await expect(page.getByLabel('Suchen')).toBeVisible();
  await page.keyboard.press('Escape');
  await expect(dialog).toHaveCount(0);

  await trigger.click();
  await dialog.getByLabel('Name', {exact: true}).fill('Halbfertig');
  await dialog.getByLabel('Betrag').fill('keine Zahl');
  await dialog.getByRole('button', {name: 'Speichern'}).click();
  await expect(dialog.getByRole('alert')).toContainText('Betrag');
  page.once('dialog', question => question.dismiss());
  await page.keyboard.press('Escape');
  await expect(dialog.getByLabel('Name', {exact: true})).toHaveValue('Halbfertig');
  page.once('dialog', question => question.accept());
  await dialog.getByRole('button', {name: 'Abbrechen'}).click();
  await expect(dialog).toHaveCount(0);
  await expect(page.getByRole('alert')).toHaveCount(0);
});

test('the menu shows the account and offers export and sign-out', async ({page}) => {
  await login(page);
  const toggle = page.getByRole('button', {name: 'Menü: Erika'});
  await expect(toggle).toContainText('Erika');
  await toggle.click();
  await expect(page.getByText(accounts.first.email)).toBeVisible();
  const download = page.waitForEvent('download');
  await page.getByRole('link', {name: 'SQLite exportieren'}).click();
  expect((await download).suggestedFilename()).toBe('vertraege.sqlite');
  await toggle.click();
  await page.keyboard.press('Escape');
  await expect(toggle).toBeFocused();
  await expect(page.getByRole('button', {name: 'Abmelden'})).toBeHidden();
  await toggle.click();
  await page.getByRole('button', {name: 'Abmelden'}).click();
  await expect(page.getByLabel('Passwort')).toBeVisible();
  await login(page, {...accounts.first, username: ''});
});

test('payments are confirmed, adjusted and reopened', async ({page}) => {
  await login(page);
  await create(page, 'Zeitung', async dialog => {
    await dialog.getByLabel('Beginn').fill(shift(-20));
    await dialog.getByLabel('Zahlungen erfassen ab').fill(shift(-20));
    await dialog.getByLabel('Zahlungsturnus: Einheit').selectOption('week');
    await dialog.getByLabel('Zahlungsturnus: Anzahl').fill('2');
  });
  const history = page.getByRole('region', {name: 'Zahlungshistorie'});
  await expect(history.getByRole('row')).toHaveCount(3);
  await page.getByRole('button', {name: 'Zurück zur Übersicht'}).click();
  await page.getByRole('button', {name: /Als bezahlt markieren: Zeitung/}).click();
  await expect(page.getByText(/1 offen/)).toBeVisible();
  await page.getByRole('button', {name: 'Zeitung', exact: true}).click();

  await history.getByRole('button', {name: 'Als bezahlt markieren'}).click();
  await history.getByLabel('Betrag').fill('8,00');
  await history.getByRole('button', {name: 'Als bezahlt markieren'}).first().click();
  await expect(history.getByRole('row').nth(1)).toContainText(/8,00.*Bezahlt/s);
  page.once('dialog', dialog => dialog.accept());
  await history.getByRole('button', {name: 'Wieder öffnen'}).first().click();
  await expect(history.getByText('Offen', {exact: true})).toBeVisible();
});

test('accounts are separated', async ({page, browser}) => {
  await login(page);
  await create(page, 'Geheim');
  const {contracts} = await (await page.request.get('/api.php?route=contracts')).json();
  const id = contracts.find((c: {name: string}) => c.name === 'Geheim').id;

  const other = await browser.newContext();
  const second = await other.newPage();
  await login(second, accounts.second);
  await expect(second.getByText('Noch keine Verträge.')).toBeVisible();
  const route = `/api.php?route=${encodeURIComponent('contracts/' + id)}`;
  expect((await second.request.get(route)).status()).toBe(404);
  const headers = {'X-Vertragsplaner': '1'};
  expect((await second.request.delete(route, {headers, data: {revision: 1}})).status()).toBe(404);
  const dump = (await (await second.request.get('/api.php?route=export')).body()).toString('latin1');
  expect(dump).toMatch(/^SQLite format 3/);
  expect(dump).not.toContain('Geheim');
  expect(dump).not.toContain(accounts.second.email);
  await other.close();
  expect((await (await page.request.get('/api.php?route=export')).body()).toString('latin1')).toContain('Geheim');
});

test('a stale contract is not overwritten', async ({page, context}) => {
  await login(page);
  await create(page, 'Doppelt');
  const other = await context.newPage();
  await other.goto('/');
  await other.getByRole('button', {name: 'Doppelt', exact: true}).click();
  await page.getByRole('button', {name: 'Pausieren'}).click();
  await expect(page.getByRole('button', {name: 'Fortsetzen'})).toBeVisible();

  await other.getByRole('button', {name: 'Bearbeiten'}).click();
  await other.getByLabel('Name', {exact: true}).fill('Überschrieben');
  await other.getByRole('button', {name: 'Speichern'}).click();
  await expect(other.getByRole('alert')).toContainText('inzwischen geändert');
  await expect(other.getByLabel('Name', {exact: true})).toHaveValue('Überschrieben');
  await other.getByRole('button', {name: 'Neu laden'}).click();
  await expect(other.getByRole('heading', {name: 'Doppelt'})).toContainText('pausiert');
});

test('language, dark theme and narrow screens', async ({page}) => {
  await page.setViewportSize({width: 360, height: 740});
  await login(page);
  const fits = () => page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth);
  await create(page, 'Einsehrlangervertragsnameohneleerzeichendertrotzdemumbrechenmuss');
  expect(await fits()).toBe(true);
  await page.getByRole('button', {name: 'Bearbeiten'}).click();
  expect(await fits()).toBe(true);
  await page.getByRole('button', {name: 'Abbrechen'}).click();
  for (const name of ['Termine', 'Auswertung', 'Verträge']) {
    await page.getByRole('button', {name, exact: true}).click();
    expect(await fits()).toBe(true);
  }
  await page.getByLabel('Sprache').selectOption('en');
  await page.getByLabel('Appearance').selectOption('dark');
  await page.reload();
  await expect(page.getByRole('button', {name: 'New contract'})).toBeVisible();
  await expect(page.locator('html')).toHaveAttribute('data-theme', 'dark');
  await page.getByRole('button', {name: 'Menu: Erika'}).click();
  expect(await fits()).toBe(true);
  await page.getByRole('button', {name: 'Sign out'}).click();
  await expect(page.getByRole('heading', {name: 'Sign in'})).toBeVisible();
});

test('a reminder is written once', async ({page}) => {
  await login(page);
  await create(page, 'Erinnerung', async dialog => {
    await dialog.getByLabel('Nächste Verlängerung am').fill(shift(40));
    await dialog.getByLabel('Kündigungsfrist: Einheit').selectOption('month');
    await dialog.getByLabel('Tage vorher').fill('30');
  });
  const outbox = resolve(data, 'mail-outbox');
  const notify = () => {
    execFileSync(php, ['bin/console.php', 'notify'], {cwd: root, env});
    return readdirSync(outbox).map(file => readFileSync(resolve(outbox, file), 'utf8')).filter(mail => /Kündigungsfrist/.test(mail) && mail.includes('Erinnerung'));
  };
  expect(notify()).toHaveLength(1);
  expect(notify()).toHaveLength(1);
});
