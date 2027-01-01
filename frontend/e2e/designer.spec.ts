import {expect, test} from '@playwright/test';
import {ports} from './setup.js';

test('the design editor previews colours and icons without signing in', async ({page}) => {
  const problems: string[] = [];
  page.on('pageerror', error => problems.push(error.message));
  await page.goto(`http://127.0.0.1:${ports.designer}/designer/`);
  const light = page.frameLocator('iframe[title="Vorschau, Hell"]');
  const dark = page.frameLocator('iframe[title="Vorschau, Dunkel"]');
  const add = {name: 'Neuer Vertrag'};
  await expect(dark.getByRole('button', add)).toHaveCSS('background-color', 'rgb(242, 140, 51)', {timeout: 30_000});

  await page.getByLabel('Schaltflächen, Dunkel, Hex', {exact: true}).fill('#0F0');
  await page.getByLabel('Schaltflächen, Dunkel, Hex', {exact: true}).blur();
  await expect(dark.getByRole('button', add)).toHaveCSS('background-color', 'rgb(0, 255, 0)');
  await expect(light.getByRole('button', add)).toHaveCSS('background-color', 'rgb(1, 114, 173)');
  await page.getByLabel('Links und Auswahl, Hell, Hex', {exact: true}).fill('#eeeeee');
  await page.getByLabel('Links und Auswahl, Hell, Hex', {exact: true}).blur();
  await expect(page.getByText('Links und Auswahl auf Hintergrund, Hell: 1,1 statt')).toBeVisible();
  await page.getByRole('button', {name: 'Zurücksetzen: Links und Auswahl'}).click();
  await expect(page.getByText('Alle geprüften Texte haben genug Kontrast.')).toBeVisible();

  const svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1 1"><path d="M0 0h1v1H0z"/></svg>';
  await page.getByRole('button', {name: 'Icons'}).click();
  await page.getByLabel('Mehrere Dateien ersetzen').setInputFiles([
    {name: 'bank.svg', mimeType: 'image/svg+xml', buffer: Buffer.from(svg)}, {name: 'unknown.svg', mimeType: 'image/svg+xml', buffer: Buffer.from(svg)}]);
  await expect(page.getByRole('alert')).toContainText('unknown.svg');
  await expect(light.locator('img.icon[src^="data:image/svg+xml"]').first()).toBeVisible();

  // The files themselves are covered by the unit tests, the repository stays untouched here.
  let sent: Record<string, unknown> = {};
  await page.route('**/designer/save', route => { sent = route.request().postDataJSON(); return route.fulfill({json: {result: 'saved'}}); });
  await page.getByLabel('Name des Ordners').fill('own');
  await page.getByLabel('Bezeichnung auf Deutsch').fill('Eigenes');
  await page.getByLabel('Bezeichnung auf Englisch').fill('Own');
  await page.getByRole('button', {name: 'Speichern', exact: true}).click();
  await expect(page.getByText('Gespeichert unter frontend/src/designs/own')).toBeVisible();
  expect(sent).toEqual({name: 'own', overwrite: false, icons: {bank: svg + '\n'},
    css: ':root:root[data-design=own] {\n  --accent-fill: light-dark(#0172ad, #00ff00);\n}\n',
    json: JSON.stringify({label: {de: 'Eigenes', en: 'Own'}, colors: ['#0172ad', '#00ff00']}, null, 2) + '\n'});

  for (const view of ['Termine', 'Auswertung']) {
    await light.getByRole('button', {name: view, exact: true}).click();
    await expect(light.getByRole('heading', {level: 2}).first()).toBeVisible();
  }
  await page.getByRole('button', {name: 'Anmeldung'}).click();
  await expect(light.getByLabel('Benutzername oder E-Mail')).toBeVisible();
  expect(problems).toEqual([]);
});
