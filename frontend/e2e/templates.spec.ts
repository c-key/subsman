import {expect, type Page} from '@playwright/test';
import {create, login, test} from './support';

/** A wide picture, as logos often are. */
async function logo(page: Page) {
  const url = await page.evaluate(() => {
    const canvas = document.createElement('canvas');
    [canvas.width, canvas.height] = [400, 100];
    const context = canvas.getContext('2d')!;
    context.fillStyle = '#0b6e4f';
    context.fillRect(0, 0, 400, 100);
    return canvas.toDataURL('image/png');
  });
  return {name: 'logo.png', mimeType: 'image/png', buffer: Buffer.from(url.split(',')[1], 'base64')};
}

test('tags are collected, filtered and renamed, and the provider gets a logo', async ({page}) => {
  await login(page);
  await create(page, 'Ferienhaus', async dialog => {
    await dialog.getByLabel('Anbieter').fill('Hausnetz');
    const tag = dialog.getByLabel('Tag hinzufügen');
    await tag.fill('Urlaub');
    await tag.press('Enter');
    await expect(tag).toHaveValue('');
    await tag.fill('Steuer');
    await dialog.getByLabel('Notiz').fill('Tag wird beim Verlassen übernommen');
    await tag.fill('Falsch');
    await tag.press('Enter');
    await dialog.getByRole('button', {name: 'Tag entfernen: Falsch'}).click();
  });
  await expect(page.locator('.facts .tag')).toHaveText(['Steuer', 'Urlaub']);

  await page.getByRole('button', {name: 'Zurück zur Übersicht'}).click();
  // Other tests leave the account with the table.
  await page.getByRole('button', {name: 'Kacheln'}).click();
  await page.getByRole('button', {name: 'Filter'}).click();
  await page.getByRole('group', {name: 'Tags'}).getByLabel('Urlaub').check();
  await expect(page.getByRole('list', {name: 'Aktive Filter'})).toContainText('Tags: Urlaub');
  await expect(page.locator('.cards h3')).toHaveText(['Ferienhaus']);

  await page.getByRole('button', {name: /^Kontomenü|^Menü/}).click();
  await page.getByRole('button', {name: 'Einträge verwalten'}).click();
  await page.getByRole('tab', {name: 'Tags'}).click();
  await page.getByRole('button', {name: 'Bearbeiten: Urlaub'}).click();
  await page.getByLabel('Name', {exact: true}).fill('Ferien');
  await page.getByRole('button', {name: 'Speichern'}).click();
  await expect(page.getByRole('button', {name: 'Bearbeiten: Ferien'})).toBeVisible();

  await page.getByRole('tab', {name: 'Anbieter'}).click();
  await page.getByRole('button', {name: 'Bearbeiten: Hausnetz'}).click();
  await page.getByLabel('Logo').setInputFiles(await logo(page));
  await expect(page.getByAltText('Vorschau')).toHaveJSProperty('naturalWidth', 192);
  await page.getByRole('button', {name: 'Speichern'}).click();
  await page.getByRole('button', {name: 'Verträge'}).click();
  await expect(page.locator('.cards .logo')).toHaveJSProperty('naturalHeight', 48);
  await expect(page.locator('.cards .tag')).toHaveText(['Ferien', 'Steuer']);
});

test('contracts start from typical and own templates', async ({page}) => {
  await login(page);
  await page.getByRole('button', {name: 'Neuer Vertrag'}).click();
  const dialog = page.getByRole('dialog', {name: 'Neuer Vertrag'});
  const template = dialog.getByLabel('Vorlage');
  await template.selectOption({label: 'Mobilfunk'});
  await expect(dialog).toContainText('Bitte mit deinem Vertrag vergleichen.');
  await dialog.getByLabel('Beginn').fill('2026-01-31');
  await dialog.getByLabel('Beginn').blur();
  await expect(dialog.getByLabel('Nächste Verlängerung am')).toHaveValue('2028-01-31');
  page.once('dialog', question => question.dismiss());
  await template.selectOption({label: 'Strom'});
  await expect(dialog.getByLabel('Name', {exact: true})).toHaveValue('Mobilfunk');
  await dialog.getByLabel('Name', {exact: true}).fill('Handy Anna');
  await dialog.getByLabel('Betrag').fill('14,99');
  await dialog.getByRole('button', {name: 'Speichern'}).click();
  await expect(page.getByRole('heading', {name: 'Handy Anna'})).toBeVisible();

  await page.getByRole('button', {name: 'Als Vorlage speichern'}).click();
  await expect(page.getByText('Die Vorlage ist gespeichert.')).toBeVisible();
  await page.getByRole('button', {name: 'Neuer Vertrag'}).click();
  await template.selectOption({label: 'Handy Anna'});
  await expect(dialog.getByLabel('Betrag')).toHaveValue('14,99');
  await expect(dialog.getByLabel('Kategorie')).toHaveValue('Telefon und Internet');
  await dialog.getByRole('button', {name: 'Abbrechen'}).click();

  await page.getByRole('button', {name: /^Kontomenü|^Menü/}).click();
  await page.getByRole('button', {name: 'Einträge verwalten'}).click();
  const templates = page.getByRole('region', {name: 'Vorlagen'});
  page.once('dialog', question => question.accept());
  await templates.getByRole('button', {name: 'Löschen: Handy Anna'}).click();
  await expect(templates).toContainText('Noch keine Vorlagen.');
});
