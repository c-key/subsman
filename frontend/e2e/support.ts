import {execFileSync} from 'node:child_process';
import {resolve} from 'node:path';
import {expect, test as base, type Locator, type Page} from '@playwright/test';
import {accounts, data, env, php, root} from './setup.js';

/** Fails on script errors and on anything the Content Security Policy blocks. */
export const test = base.extend({
  page: async ({page}, use) => {
    // All tests share one address, so its login limit starts anew for each of them.
    execFileSync(php, ['-r', '(new PDO("sqlite:" . $argv[1]))->exec("DELETE FROM login_attempts");', resolve(data, 'accounts.sqlite')], {cwd: root, env});
    const problems: string[] = [];
    page.on('pageerror', error => problems.push(error.message));
    page.on('console', message => { if (/content security policy/i.test(message.text())) problems.push(message.text()); });
    await use(page);
    expect(problems).toEqual([]);
  },
});

export const today = new Date().toLocaleDateString('sv', {timeZone: 'Europe/Berlin'});
export const shift = (days: number) => new Date(Date.parse(today) + days * 86_400_000).toISOString().slice(0, 10);

export async function login(page: Page, account = accounts.first) {
  await page.goto('/');
  await page.getByLabel('Benutzername oder E-Mail').fill(account.username || account.email);
  await page.getByLabel('Passwort').fill(account.password);
  await page.getByRole('button', {name: 'Anmelden'}).click();
  await expect(page.getByRole('button', {name: 'Neuer Vertrag'})).toBeVisible();
}
export async function create(page: Page, name: string, fill?: (dialog: Locator) => Promise<void>) {
  await page.getByRole('button', {name: 'Neuer Vertrag'}).click();
  const dialog = page.getByRole('dialog', {name: 'Neuer Vertrag'});
  await dialog.getByLabel('Name', {exact: true}).fill(name);
  await dialog.getByLabel('Betrag').fill('9,99');
  await fill?.(dialog);
  await dialog.getByRole('button', {name: 'Speichern'}).click();
  await expect(page.getByRole('heading', {name})).toBeVisible();
}
