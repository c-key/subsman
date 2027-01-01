import {execFileSync} from 'node:child_process';
import {readdirSync, readFileSync} from 'node:fs';
import {resolve} from 'node:path';
import {expect, type Page} from '@playwright/test';
import {accounts, data, env, php, root} from './setup.js';
import {create, login, shift, test, today} from './support';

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
  const prices = terms.getByRole('list', {name: 'Preisverlauf'}).getByRole('listitem');
  await expect(prices).toHaveText([/9,99.*ab 01\.01\.2025.*Startpreis/s, /12,50.*ab 01\.01\.2026.*▲ \+25,1/s]);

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

test('the search finds what cards and table show', async ({page}) => {
  await login(page);
  await create(page, 'Suchstrom', async dialog => {
    await dialog.getByLabel('Betrag').fill('1234,56');
    await dialog.getByLabel('Anbieter').fill('Suchwerke');
    await dialog.getByLabel('Kategorie').fill('Suchkategorie');
  });
  await page.getByRole('button', {name: 'Zurück zur Übersicht'}).click();
  await create(page, 'Suchmusik');
  await page.getByRole('button', {name: 'Zurück zur Übersicht'}).click();
  const search = page.getByLabel('Suchen');
  for (const words of ['1.234,56 €', '1234,56', 'suchwerke', 'suchkategorie', 'monatlich 1234']) {
    await search.fill(words);
    await expect(page.getByRole('button', {name: 'Suchstrom', exact: true})).toBeVisible();
    await expect(page.getByRole('button', {name: 'Suchmusik', exact: true})).toHaveCount(0);
  }
  await search.fill('monatlich such');
  await expect(page.getByRole('button', {name: 'Suchmusik', exact: true})).toBeVisible();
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

test('previous entries are offered', async ({page}) => {
  await login(page);
  await create(page, 'Internet', async dialog => {
    await dialog.getByLabel('Anbieter', {exact: true}).fill('Netz AG');
    await dialog.getByLabel('Zahlungsart', {exact: true}).fill('Lastschrift');
    await dialog.getByLabel('Kategorie', {exact: true}).fill('Technik');
    await dialog.getByLabel('Profil', {exact: true}).fill('Familie');
  });
  await page.getByRole('button', {name: 'Neuer Vertrag'}).click();
  const dialog = page.getByRole('dialog', {name: 'Neuer Vertrag'});
  for (const [field, entry] of [['Zahlungsart', 'Lastschrift'], ['Kategorie', 'Technik'], ['Profil', 'Familie']]) {
    await dialog.getByRole('combobox', {name: field}).click();
    await dialog.getByRole('option', {name: entry, exact: true}).click();
    await expect(dialog.getByRole('combobox', {name: field})).toHaveValue(entry);
    await expect(dialog.getByRole('listbox')).toHaveCount(0);
  }
  const provider = dialog.getByRole('combobox', {name: 'Anbieter'});
  await provider.click();
  await page.keyboard.press('Escape');
  await expect(dialog.getByRole('listbox')).toHaveCount(0);
  await provider.pressSequentially('netz');
  await page.keyboard.press('ArrowDown');
  await page.keyboard.press('Enter');
  await expect(provider).toHaveValue('Netz AG');
  page.once('dialog', question => question.accept());
  await page.keyboard.press('Escape');
  await expect(dialog).toHaveCount(0);
});

test('account data and password can be changed', async ({page, browser}) => {
  const other = await browser.newContext();
  const elsewhere = await other.newPage();
  await login(elsewhere, accounts.third);
  await login(page, accounts.third);
  await page.getByRole('button', {name: /^Menü/}).click();
  await page.getByRole('button', {name: 'Meine Daten'}).click();
  const save = page.getByRole('button', {name: 'Speichern'});

  await expect(page.locator('input[type=password]')).toHaveCount(0);
  await page.getByLabel('Benutzername').fill('erika');
  await save.click();
  await expect(page.getByRole('alert')).toContainText('vergeben');

  await page.getByLabel('Benutzername').fill('Nummer3');
  await save.click();
  await expect(page.getByRole('status')).toContainText('gespeichert');
  await expect(page.getByRole('button', {name: 'Menü: Nummer3'})).toBeVisible();

  const changed = {email: 'neu@example.org', username: 'Dritte', password: 'only-for-e2e-tests-4'};
  await page.getByLabel('Benutzername').fill(changed.username);
  await page.getByLabel('E-Mail').fill(changed.email);
  await page.getByLabel('Aktuelles Passwort').fill('falsch');
  await save.click();
  await expect(page.getByRole('alert')).toContainText('Aktuelles Passwort');
  await page.getByLabel('Aktuelles Passwort').fill(accounts.third.password);
  await page.getByRole('switch', {name: 'Passwort ändern'}).check();
  await page.getByLabel('Neues Passwort', {exact: true}).fill(changed.password);
  await page.getByLabel('Neues Passwort wiederholen').fill('vertippt-vertippt');
  await save.click();
  await expect(page.getByRole('alert')).toContainText('stimmen nicht überein');
  await page.getByLabel('Neues Passwort wiederholen').fill(changed.password);
  await save.click();
  await expect(page.getByRole('status')).toContainText('gespeichert');
  await expect(page.locator('input[type=password]')).toHaveCount(0);
  await expect(page.getByRole('button', {name: 'Menü: Dritte'})).toBeVisible();

  await page.reload();
  await expect(page.getByRole('button', {name: 'Neuer Vertrag'})).toBeVisible();
  await elsewhere.reload();
  await expect(elsewhere.getByLabel('Passwort')).toBeVisible();
  await login(elsewhere, changed);
  await other.close();
});

test('entries can be renamed and merged and get icons, profiles get a colour and a picture', async ({page}) => {
  await login(page);
  const labels = {provider: 'Anbieter', category: 'Kategorie', profile: 'Profil'};
  for (const [name, provider, category, profile] of [['Tagblatt', 'Verlag', 'Medein', 'Erna'], ['Magazin', 'Verlag GmbH', 'Lesen', 'Erna']]) {
    await create(page, name, async dialog => {
      await dialog.getByLabel(labels.provider, {exact: true}).fill(provider);
      await dialog.getByLabel(labels.category, {exact: true}).fill(category);
      await dialog.getByLabel(labels.profile, {exact: true}).fill(profile);
    });
  }
  await page.getByRole('button', {name: /^Menü/}).click();
  await page.getByRole('button', {name: 'Einträge verwalten'}).click();
  const group = (name: string) => page.getByRole('tabpanel', {name, exact: true});

  await group('Kategorien').getByRole('button', {name: 'Bearbeiten: Medein'}).click();
  await group('Kategorien').getByLabel('Name', {exact: true}).fill('Medien');
  await group('Kategorien').getByLabel('Icon suchen').fill('zeit');
  await expect(group('Kategorien').getByRole('radio', {name: 'Katze'})).toHaveCount(0);
  await group('Kategorien').getByRole('radio', {name: 'Zeitung', exact: true}).check();
  await group('Kategorien').getByLabel('Icon suchen').fill('gibt es nicht');
  await expect(group('Kategorien').getByText('Kein Icon passt zur Suche.')).toBeVisible();
  await group('Kategorien').getByRole('button', {name: 'Speichern'}).click();
  await expect(group('Kategorien').getByText('Medien', {exact: true})).toBeVisible();
  await expect(group('Kategorien').getByText('Medein')).toHaveCount(0);

  await page.getByRole('tab', {name: /^Anbieter/}).click();
  await group('Anbieter').getByRole('button', {name: 'Bearbeiten: Verlag', exact: true}).click();
  await group('Anbieter').getByLabel('Name', {exact: true}).fill('Verlag GmbH');
  page.once('dialog', question => question.accept());
  await group('Anbieter').getByRole('button', {name: 'Speichern'}).click();
  await expect(group('Anbieter').getByText('Verlag', {exact: true})).toHaveCount(0);

  await page.getByRole('tab', {name: /^Profile/}).click();
  const profiles = group('Profile');
  await profiles.getByRole('button', {name: 'Bearbeiten: Erna'}).click();
  await profiles.getByLabel('Bild').setInputFiles({name: 'kaputt.png', mimeType: 'image/png', buffer: Buffer.from('kein Bild')});
  await expect(page.getByRole('alert')).toContainText('Bild lässt sich nicht lesen');
  await profiles.getByLabel('Name', {exact: true}).fill('Erna Muster');
  await profiles.getByLabel('Farbe').fill('#c2185b');
  await profiles.getByLabel('Bild').setInputFiles({name: 'foto.png', mimeType: 'image/png', buffer: await page.screenshot()});
  await expect(profiles.getByRole('img', {name: 'Vorschau'})).toBeVisible();
  await profiles.getByRole('button', {name: 'Speichern'}).click();
  await expect(profiles.getByText('Erna Muster')).toBeVisible();

  await page.getByRole('button', {name: 'Verträge', exact: true}).click();
  const card = page.getByRole('listitem').filter({hasText: 'Tagblatt'});
  await expect(card).toContainText('Verlag GmbH');
  await expect(card.locator('.entry')).toHaveText('Medien');
  await expect(card.locator('.entry img')).toHaveJSProperty('complete', true);
  await expect(card.locator('.entry img')).not.toHaveJSProperty('naturalWidth', 0);
  await expect(card.locator('.badge img')).toHaveJSProperty('naturalWidth', 96);
  await page.getByRole('button', {name: 'Tagblatt', exact: true}).click();
  await expect(page.locator('.facts .badge')).toContainText('Erna Muster');
  await expect(page.locator('.facts .badge img')).toHaveCSS('border-color', 'rgb(194, 24, 91)');
});

test('entries can be added and deleted after showing where they are used', async ({page}) => {
  await login(page);
  await page.getByRole('button', {name: /^Menü/}).click();
  await page.getByRole('button', {name: 'Einträge verwalten'}).click();
  const categories = page.getByRole('tabpanel', {name: 'Kategorien', exact: true});
  const row = categories.getByRole('listitem').filter({hasText: 'Verein'});
  const add = async () => {
    await categories.getByRole('button', {name: 'Hinzufügen: Kategorien'}).click();
    await categories.getByLabel('Name', {exact: true}).fill('Verein');
    await categories.getByRole('radio', {name: 'Sport', exact: true}).check();
    await categories.getByRole('button', {name: 'Speichern'}).click();
  };
  await add();
  await expect(row).toContainText('nicht verwendet');
  await expect(row.locator('img')).toHaveCount(1);
  await add();
  await expect(page.getByRole('alert')).toContainText('gibt es schon');

  // The rejected form is still open.
  page.once('dialog', dialog => dialog.accept());
  await page.getByRole('button', {name: 'Verträge', exact: true}).click();
  await create(page, 'Sportverein', async dialog => {
    await dialog.getByRole('combobox', {name: 'Kategorie'}).click();
    await dialog.getByRole('option', {name: 'Verein', exact: true}).click();
  });
  await page.getByRole('button', {name: /^Menü/}).click();
  await page.getByRole('button', {name: 'Einträge verwalten'}).click();
  await expect(row).toContainText('1 Vertrag');
  let question = '';
  page.once('dialog', dialog => { question = dialog.message(); return dialog.dismiss(); });
  await row.getByRole('button', {name: 'Löschen: Verein'}).click();
  await expect.poll(() => question).toContain('eingetragen in: 1 Vertrag');
  await expect(row).toHaveCount(1);
  page.once('dialog', dialog => dialog.accept());
  await row.getByRole('button', {name: 'Löschen: Verein'}).click();
  await expect(row).toHaveCount(0);
  await page.getByRole('button', {name: 'Verträge', exact: true}).click();
  await expect(page.getByRole('listitem').filter({hasText: 'Sportverein'}).locator('.entry')).toHaveCount(0);
});

test('lists of entries keep their input while switching and ask before it is lost', async ({page}) => {
  await page.setViewportSize({width: 360, height: 740});
  await login(page);
  const nav = page.getByRole('navigation', {name: 'Ansichten'});
  // A click leaves no focus ring, whether the view loads data or not, and the button keeps the focus.
  for (const name of ['Auswertung', 'Termine']) {
    await nav.getByRole('button', {name}).click();
    await expect(nav.getByRole('button', {name})).toBeFocused();
    await expect(nav.getByRole('button', {name})).toHaveCSS('box-shadow', 'none');
  }
  await page.getByRole('button', {name: /^Menü/}).click();
  await page.getByRole('button', {name: 'Einträge verwalten'}).click();
  const tab = (name: string) => page.getByRole('tab', {name: new RegExp('^' + name)});
  await expect(page.getByRole('tabpanel')).toHaveCount(1);
  await page.getByRole('button', {name: 'Hinzufügen: Kategorien'}).click();
  await page.getByLabel('Name', {exact: true}).fill('Halb fertig');
  // The first list wraps around to the last one, which is Tags.
  await tab('Kategorien').focus();
  for (let step = 0; step < 2; step++) await page.keyboard.press('ArrowLeft');
  await expect(tab('Anbieter')).toBeFocused();
  await expect(page.getByRole('tabpanel', {name: 'Anbieter'})).toBeVisible();
  await expect(tab('Kategorien')).toContainText('nicht gespeichert');
  await page.getByRole('button', {name: 'Hinzufügen: Anbieter'}).click();
  expect(await page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth)).toBe(true);

  let question = '';
  page.once('dialog', dialog => { question = dialog.message(); return dialog.dismiss(); });
  await nav.getByRole('button', {name: 'Verträge'}).click();
  // Only lists with input are named, the empty form is not.
  expect(question).toContain('unter Kategorien. Seite verlassen');
  await tab('Kategorien').click();
  await expect(page.getByRole('tabpanel').getByRole('textbox', {name: 'Name'})).toHaveValue('Halb fertig');
  page.once('dialog', dialog => { question = dialog.type(); return dialog.dismiss(); });
  await page.close({runBeforeUnload: true});
  await expect.poll(() => question).toBe('beforeunload');
  page.once('dialog', dialog => dialog.accept());
  await nav.getByRole('button', {name: 'Verträge'}).click();
  await expect(page.getByRole('button', {name: 'Neuer Vertrag'})).toBeVisible();
  await expect(page.getByRole('tablist')).toHaveCount(0);
  await nav.getByRole('button', {name: 'Auswertung'}).click();
  await expect(page.getByRole('heading', {name: 'Budgets'})).toBeVisible();
});

test('the table layout is stored with the account and lists paused contracts separately', async ({page, browser}) => {
  await login(page, accounts.second);
  await create(page, 'Läuft');
  await create(page, 'Ruht');
  await page.getByRole('button', {name: 'Pausieren'}).click();
  await page.getByRole('button', {name: 'Zurück zur Übersicht'}).click();
  await expect(page.getByRole('heading', {name: 'Pausiert', exact: true})).toBeVisible();
  await expect(page.getByRole('list').filter({hasText: 'Ruht'})).not.toContainText('Läuft');
  await page.getByRole('button', {name: 'Tabelle'}).click();
  await expect(page.getByRole('table')).toHaveCount(2);

  const other = await browser.newContext();
  const elsewhere = await other.newPage();
  await login(elsewhere, accounts.second);
  const running = elsewhere.getByRole('table', {name: 'Verträge'});
  const paused = elsewhere.getByRole('table', {name: 'Pausiert'});
  await expect(running).toContainText('Läuft');
  await expect(running).not.toContainText('Ruht');
  await expect(paused.getByRole('row').nth(1).getByRole('img', {name: 'pausiert'})).toBeVisible();
  await running.getByRole('button', {name: 'Preis'}).click();
  await expect(running.getByRole('columnheader', {name: 'Preis'})).toHaveAttribute('aria-sort', 'ascending');
  await other.close();
  for (const name of ['Läuft', 'Ruht']) {
    await page.getByRole('button', {name, exact: true}).click();
    page.once('dialog', dialog => dialog.accept());
    await page.getByRole('button', {name: 'Löschen'}).click();
    await expect(page.getByRole('button', {name, exact: true})).toHaveCount(0);
  }
});

async function remove(page: Page, name: string) {
  await page.getByRole('button', {name: 'Verträge', exact: true}).click();
  await page.getByRole('button', {name, exact: true}).click();
  page.once('dialog', dialog => dialog.accept());
  await page.getByRole('button', {name: 'Löschen'}).click();
  await expect(page.getByRole('button', {name, exact: true})).toHaveCount(0);
}

test('charts show payments by month and budgets the recurring cost', async ({page}) => {
  await login(page, accounts.second);
  await create(page, 'Miete', dialog => dialog.getByLabel('Kategorie').fill('Wohnen'));
  await page.getByRole('button', {name: 'Zurück zur Übersicht'}).click();
  await page.getByRole('button', {name: 'Auswertung'}).click();

  const payments = page.getByRole('region', {name: 'Zahlungen je Monat'});
  const months = payments.getByRole('button', {name: /\d{4}: /});
  await expect(months).toHaveCount(12);
  await months.nth(5).click();
  await expect(months.nth(5)).toHaveAttribute('aria-pressed', 'true');
  await expect(payments.getByRole('listitem')).toHaveText(/Miete.*9,99/s);
  await months.nth(5).click();
  await expect(payments.getByText('Summe im Zeitraum')).toBeVisible();

  // Details appear below the pointer and for the keyboard, Escape closes them.
  const tip = page.getByRole('tooltip');
  await months.nth(3).hover();
  await expect(tip).toContainText(/Wohnen.*9,99.*100/s);
  await page.mouse.move(0, 0);
  await expect(tip).toHaveCount(0);
  await months.nth(5).focus();
  await page.keyboard.press('ArrowRight');
  await expect(months.nth(6)).toBeFocused();
  await expect(tip).toContainText('9,99');
  await page.keyboard.press('Escape');
  await expect(tip).toHaveCount(0);

  const shares = page.getByRole('listitem').filter({has: page.getByRole('progressbar', {name: 'Wohnen'})});
  await shares.getByRole('button', {name: 'Wohnen'}).click();
  await expect(shares.getByRole('button', {name: 'Miete'})).toBeVisible();

  const period = page.getByRole('combobox', {name: 'Zeitraum', exact: true});
  await period.selectOption('Letzte 12 Monate');
  await expect(months.first()).toHaveAccessibleName(/: 0,00/);
  await period.selectOption('Quartal');
  await expect(months).toHaveCount(3);
  await page.getByRole('button', {name: 'Nächster Zeitraum'}).click();
  await expect(page.getByText(/^\d\. Quartal \d{4}$/)).toBeVisible();
  await period.selectOption('Monat');
  await expect(months).toHaveCount(1);
  await period.selectOption('Eigener Zeitraum');
  await page.getByLabel('Bis: Jahr').fill('2199');
  await page.getByRole('button', {name: 'Anzeigen', exact: true}).click();
  await expect(page.getByRole('alert')).toContainText('höchstens 60 Monate');
  await expect(months).toHaveCount(1);
  const year = await page.getByLabel('Von: Jahr').inputValue();
  await page.getByLabel('Von: Monat').selectOption('Januar');
  await page.getByLabel('Bis: Monat').selectOption('Dezember');
  await page.getByLabel('Bis: Jahr').fill(String(Number(year) + 1));
  await page.getByRole('button', {name: 'Anzeigen', exact: true}).click();
  await expect(months).toHaveCount(24);
  const trend = page.getByRole('region', {name: 'Laufende Kosten pro Monat'});
  await trend.getByText('Werte anzeigen').click();
  await expect(trend.getByRole('listitem')).toHaveCount(24);
  await expect(trend.getByRole('listitem').last()).toContainText('9,99');

  const budgets = page.getByRole('region', {name: 'Budgets'});
  await budgets.getByRole('button', {name: 'Hinzufügen'}).click();
  await budgets.getByLabel('Betrag pro Monat').fill('0');
  await budgets.getByRole('button', {name: 'Speichern'}).click();
  await expect(page.getByRole('alert')).toContainText('Betrag');
  await budgets.getByLabel('Betrag pro Monat').fill('5,00');
  await budgets.getByRole('button', {name: 'Speichern'}).click();
  await expect(budgets.getByRole('listitem')).toContainText('4,99\u00a0€ über dem Budget');
  await budgets.getByRole('button', {name: 'Bearbeiten: Alle Verträge, EUR'}).click();
  await budgets.getByLabel('Betrag pro Monat').fill('20');
  await budgets.getByRole('button', {name: 'Speichern'}).click();
  await expect(budgets.getByRole('listitem')).toContainText('10,01\u00a0€ frei');
  await budgets.getByRole('button', {name: 'Hinzufügen'}).click();
  await budgets.getByLabel('Gilt für').selectOption('Wohnen');
  await budgets.getByLabel('Betrag pro Monat').fill('10');
  await budgets.getByRole('button', {name: 'Speichern'}).click();
  await expect(budgets.getByRole('listitem')).toHaveCount(2);
  page.once('dialog', dialog => dialog.accept());
  await budgets.getByRole('button', {name: 'Löschen: Alle Verträge, EUR'}).click();
  await expect(budgets.getByRole('listitem')).toHaveCount(1);

  await page.getByRole('button', {name: /^Menü/}).click();
  await page.getByRole('button', {name: 'Einträge verwalten'}).click();
  let question = '';
  page.once('dialog', dialog => { question = dialog.message(); return dialog.accept(); });
  await page.getByRole('button', {name: 'Löschen: Wohnen'}).click();
  await expect.poll(() => question).toContain('Das Budget der Kategorie wird mitgelöscht.');
  await expect(page.getByRole('button', {name: 'Löschen: Wohnen'})).toHaveCount(0);
  await page.getByRole('button', {name: 'Auswertung'}).click();
  await expect(budgets.getByText('Noch kein Budget festgelegt.')).toBeVisible();
  await months.nth(12).click();
  await payments.getByRole('button', {name: 'Miete'}).click();
  await expect(page.getByRole('heading', {name: 'Miete'})).toBeVisible();
  await remove(page, 'Miete');
});

test('sums are converted into the chosen currency, prices keep theirs', async ({page}) => {
  await login(page, accounts.sixth);
  const picker = page.getByLabel('Summen in');
  await create(page, 'Miete', dialog => dialog.getByLabel('Betrag').fill('10'));
  await page.getByRole('button', {name: 'Zurück zur Übersicht'}).click();
  await expect(picker).toHaveCount(0);
  await create(page, 'Cloud', async dialog => {
    await dialog.getByLabel('Betrag').fill('12,50');
    await dialog.getByLabel('Währung').fill('USD');
  });
  await page.getByRole('button', {name: 'Zurück zur Übersicht'}).click();
  await expect(page.getByText('120,00\u00a0€ pro Jahr')).toBeVisible();
  await expect(page.getByText('150,00\u00a0$ pro Jahr')).toBeVisible();

  await picker.selectOption('EUR');
  await expect(page.getByText('240,00\u00a0€ pro Jahr')).toBeVisible();
  await expect(page.getByText('150,00\u00a0$ pro Jahr')).toHaveCount(0);
  await expect(page.getByText(/Referenzkursen der EZB vom \d\d\.\d\d\.\d{4}/)).toBeVisible();
  await expect(page.getByText(/12,50\u00a0\$/).first()).toBeVisible();

  await page.reload();
  await expect(picker).toHaveValue('EUR');
  await page.getByRole('button', {name: 'Auswertung'}).click();
  await expect(page.getByText('240,00\u00a0€ pro Jahr')).toBeVisible();
  const payments = page.getByRole('region', {name: 'Zahlungen je Monat'});
  await expect(payments).toHaveCount(1);
  await payments.getByRole('button', {name: /\d{4}: /}).nth(5).click();
  await expect(payments.getByRole('listitem')).toHaveText([/10,00\u00a0€/, /10,00\u00a0€/]);
  const budgets = page.getByRole('region', {name: 'Budgets'});
  await budgets.getByRole('button', {name: 'Hinzufügen'}).click();
  await budgets.getByLabel('Betrag pro Monat').fill('25');
  await budgets.getByRole('button', {name: 'Speichern'}).click();
  await expect(budgets.getByRole('listitem')).toContainText('5,00\u00a0€ frei');
  await page.setViewportSize({width: 360, height: 740});
  expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(360);
  if (process.env.E2E_SHOTS) await page.screenshot({path: '../build/e2e/currency-small.png', fullPage: true});
  await page.setViewportSize({width: 1280, height: 900});
  if (process.env.E2E_SHOTS) await page.screenshot({path: '../build/e2e/currency-statistics.png', fullPage: true});

  await picker.selectOption('je Währung');
  await expect(payments).toHaveCount(2);
  await expect(budgets.getByRole('listitem')).toContainText('15,00\u00a0€ frei');
});

test('the calendar address works without a session until it is replaced or revoked', async ({page, browser}) => {
  await login(page, accounts.second);
  await create(page, 'Vereinsbeitrag');
  await page.getByRole('button', {name: 'Termine'}).click();
  const calendar = page.getByRole('region', {name: 'Kalender'});
  const download = page.waitForEvent('download');
  await calendar.getByRole('link', {name: 'iCal-Datei herunterladen'}).click();
  expect((await download).suggestedFilename()).toMatch(/\.ics$/);

  const other = await browser.newContext();
  const address = () => calendar.getByLabel('Abo-Adresse').inputValue();
  await calendar.getByRole('button', {name: 'Abo-Adresse erstellen'}).click();
  const first = await address();
  const response = await other.request.get(first);
  expect(response.headers()['content-type']).toContain('text/calendar');
  const text = await response.text();
  expect(text).toContain('Vereinsbeitrag');
  expect(text).not.toContain('9,99');

  await page.getByRole('button', {name: 'Verträge', exact: true}).click();
  await page.getByRole('button', {name: 'Termine'}).click();
  await expect(calendar.getByLabel('Abo-Adresse')).toHaveCount(0);
  page.once('dialog', dialog => dialog.accept());
  await calendar.getByRole('button', {name: 'Neue Abo-Adresse erstellen'}).click();
  const second = await address();
  expect((await other.request.get(first)).status()).toBe(404);
  expect((await other.request.get(second)).status()).toBe(200);
  page.once('dialog', dialog => dialog.accept());
  await calendar.getByRole('button', {name: 'Abo beenden'}).click();
  await expect(calendar.getByRole('button', {name: 'Abo beenden'})).toHaveCount(0);
  expect((await other.request.get(second)).status()).toBe(404);
  await other.close();
  await remove(page, 'Vereinsbeitrag');
});

test('contracts are filtered by several values and chips remove them', async ({page}) => {
  await login(page, accounts.second);
  const add = async (name: string, category: string, provider: string) => {
    const response = await page.request.post('/api/contracts', {headers: {'X-Vertragsplaner': '1'},
      data: {name, category, provider, start: today, payment: today, paymentEvery: {count: 1, unit: 'month'}, trackedFrom: today, minor: 500, currency: 'EUR'}});
    return (await response.json()).id as string;
  };
  const ids = [await add('Serien', 'Medien', 'Alpha'), await add('Server', 'Technik', 'Beta'), await add('Sport', 'Freizeit', 'Alpha')];
  await page.reload();
  // An earlier test may have left the table.
  await page.getByRole('group', {name: 'Ansicht der Liste'}).getByRole('button', {name: 'Kacheln'}).click();
  const names = page.locator('.cards h3');
  await expect(names).toHaveText(['Serien', 'Server', 'Sport']);
  const columns = () => page.locator('.cards').first().evaluate(list => getComputedStyle(list).gridTemplateColumns.split(' ').length);
  for (const [width, count] of [[700, 2], [1100, 3], [1536, 4], [1920, 5], [3440, 5]]) {
    await page.setViewportSize({width, height: 900});
    const list = (await page.locator('.cards').first().boundingBox())!;
    expect(Math.min(list.x, width - list.x - list.width)).toBeGreaterThanOrEqual(16);
    expect(await columns()).toBe(count);
  }
  const button = page.getByRole('button', {name: 'Filtern'});
  await button.click();
  const panel = page.getByRole('region', {name: 'Filtern'});
  await panel.getByRole('checkbox', {name: 'Medien'}).check();
  await panel.getByRole('checkbox', {name: 'Technik'}).check();
  await expect(names).toHaveText(['Serien', 'Server']);
  await panel.getByRole('checkbox', {name: 'Alpha'}).check();
  await expect(names).toHaveText(['Serien']);
  await expect(button).toContainText('3');
  await button.click();
  await expect(panel).toHaveCount(0);

  const chips = page.getByRole('list', {name: 'Aktive Filter'}).getByRole('listitem');
  await expect(chips).toHaveCount(3);
  await page.getByRole('button', {name: 'Filter entfernen: Anbieter Alpha'}).click();
  await expect(button).toBeFocused();
  await expect(names).toHaveText(['Serien', 'Server']);
  await page.setViewportSize({width: 360, height: 740});
  await button.click();
  expect(await page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth)).toBe(true);
  await page.getByRole('button', {name: 'Alle Filter entfernen'}).click();
  await expect(chips).toHaveCount(0);
  await expect(names).toHaveCount(3);
  for (const id of ids) await page.request.delete('/api/contracts/' + id, {headers: {'X-Vertragsplaner': '1'}, data: {revision: 1}});
});

test('the schedule switches between list and monthly calendar', async ({page}) => {
  await login(page, accounts.second);
  await create(page, 'Wochenmarkt', async dialog => {
    await dialog.getByLabel('Beginn').fill(today);
    await dialog.getByLabel('Zahlungen erfassen ab').fill(today);
    await dialog.getByLabel('Zahlungsturnus: Einheit').selectOption('week');
  });
  await page.getByRole('button', {name: 'Termine', exact: true}).click();
  const layout = page.getByRole('group', {name: 'Ansicht der Termine'});
  const month = page.getByRole('region', {name: 'Monatskalender'});
  await expect(layout.getByRole('button', {name: 'Liste'})).toHaveAttribute('aria-pressed', 'true');
  await expect(month).toHaveCount(0);
  await layout.getByRole('button', {name: 'Monatskalender'}).click();

  const chosen = month.locator('[aria-current=date]');
  await expect(chosen).toHaveAccessibleName(/1 Termin$/);
  // Anywhere in the field, not only on the number.
  const field = month.locator('td.today');
  const {width, height} = (await field.boundingBox())!;
  await field.click({position: {x: width - 6, y: height - 6}});
  await expect(chosen).toHaveAttribute('aria-pressed', 'true');
  await expect(month.locator('.events > li')).toHaveText(/Wochenmarkt.*Zahlung, 9,99.*Offen/s);
  await page.getByRole('button', {name: /Als bezahlt markieren: Wochenmarkt/}).click();
  await expect(month.locator('.events > li')).toHaveText(/Bezahlt/);

  // Later months show every payment, not only the next one.
  await month.getByRole('button', {name: 'Nächster Monat'}).click();
  await expect(month.getByRole('heading', {name: 'Im ganzen Monat'})).toBeVisible();
  expect(await month.locator('.events > li').count()).toBeGreaterThanOrEqual(4);
  const label = await month.locator('.stepper strong').innerText();
  await month.locator('.event').first().click();
  await expect(page.getByRole('heading', {name: 'Wochenmarkt'})).toBeVisible();
  await page.getByRole('button', {name: 'Zurück zur Übersicht'}).click();
  await expect(month.locator('.stepper strong')).toHaveText(label);
  await month.getByRole('button', {name: 'Heute', exact: true}).click();
  await expect(chosen).toBeVisible();

  await page.reload();
  await page.getByRole('button', {name: 'Termine', exact: true}).click();
  await expect(month).toBeVisible();
  await page.setViewportSize({width: 360, height: 740});
  expect(await page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth)).toBe(true);
  await layout.getByRole('button', {name: 'Liste'}).click();
  await expect(month).toHaveCount(0);
  await page.getByRole('button', {name: 'Verträge', exact: true}).click();
  await remove(page, 'Wochenmarkt');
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
  await expect(page.getByRole('listitem').filter({hasText: 'Zeitung'})).toContainText('1 offen');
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
  const {contracts} = await (await page.request.get('/api/contracts')).json();
  const id = contracts.find((c: {name: string}) => c.name === 'Geheim').id;

  const other = await browser.newContext();
  const second = await other.newPage();
  await login(second, accounts.second);
  await expect(second.getByText('Noch keine Verträge.')).toBeVisible();
  const route = `/api/contracts/${id}`;
  expect((await second.request.get(route)).status()).toBe(404);
  const headers = {'X-Vertragsplaner': '1'};
  expect((await second.request.delete(route, {headers, data: {revision: 1}})).status()).toBe(404);
  const dump = (await (await second.request.get('/api/export')).body()).toString('latin1');
  expect(dump).toMatch(/^SQLite format 3/);
  expect(dump).not.toContain('Geheim');
  expect(dump).not.toContain(accounts.second.email);
  await other.close();
  expect((await (await page.request.get('/api/export')).body()).toString('latin1')).toContain('Geheim');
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
  await other.getByRole('button', {name: 'Speichern', exact: true}).click();
  await expect(other.getByRole('alert')).toContainText('inzwischen geändert');
  await expect(other.getByLabel('Name', {exact: true})).toHaveValue('Überschrieben');
  await other.getByRole('button', {name: 'Neu laden'}).click();
  await expect(other.getByRole('heading', {name: 'Doppelt'})).toBeVisible();
  await expect(other.getByRole('heading', {name: 'Doppelt'}).getByRole('img', {name: 'pausiert'})).toBeVisible();
});

test('a lowercase first letter is pointed out but can be saved', async ({page}) => {
  await login(page);
  const hint = page.getByText('Beginnt mit einem Kleinbuchstaben');
  await create(page, 'eBook', async dialog => {
    await expect(hint).toHaveCount(1);
    await dialog.getByLabel('Name', {exact: true}).fill('EBook');
    await expect(hint).toHaveCount(0);
    await dialog.getByLabel('Name', {exact: true}).fill('eBook');
    await dialog.getByLabel('Kategorie').fill('lesen');
    await expect(hint).toHaveCount(2);
  });
  await page.getByRole('button', {name: 'Bearbeiten'}).first().click();
  await expect(page.getByRole('dialog')).toBeVisible();
  await expect(hint).toHaveCount(0);
  await page.getByRole('dialog').getByRole('button', {name: 'Abbrechen'}).click();
  page.once('dialog', dialog => dialog.accept());
  await page.getByRole('button', {name: 'Löschen'}).click();
  await expect(page.getByRole('button', {name: 'eBook', exact: true})).toHaveCount(0);
});

test('the design is stored with the account, the sign-in page uses the default', async ({page, browser}) => {
  const root = page.locator('html');
  await login(page);
  await expect(root).toHaveAttribute('data-design', 'forest');
  await page.getByRole('button', {name: 'Menü: Erika'}).click();
  await page.getByRole('button', {name: 'Meine Daten'}).click();
  await page.getByRole('button', {name: 'Beere'}).click();
  await expect(root).toHaveAttribute('data-design', 'berry');
  await expect(page.getByRole('button', {name: 'Beere'})).toHaveAttribute('aria-pressed', 'true');
  await expect(page.getByRole('button', {name: 'Speichern'})).toHaveCSS('background-color', 'rgb(155, 31, 99)');

  const other = await browser.newContext();
  const elsewhere = await other.newPage();
  await elsewhere.goto('/');
  await expect(elsewhere.locator('html')).toHaveAttribute('data-design', 'forest');
  await login(elsewhere);
  await expect(elsewhere.locator('html')).toHaveAttribute('data-design', 'berry');
  await other.close();

  await page.getByRole('button', {name: 'Menü: Erika'}).click();
  await page.getByRole('button', {name: 'Abmelden'}).click();
  await expect(root).toHaveAttribute('data-design', 'forest');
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
    if (name === 'Auswertung') await expect(page.getByRole('region', {name: 'Laufende Kosten pro Monat'})).toBeVisible();
    expect(await fits()).toBe(true);
  }
  await page.getByRole('button', {name: 'Tabelle', exact: true}).click();
  await expect(page.getByRole('table').first()).toBeVisible();
  expect(await fits()).toBe(true);
  await page.getByLabel('Sprache').selectOption('en');
  await page.getByRole('group', {name: 'Appearance'}).getByRole('button', {name: 'Dark'}).click();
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

  await page.getByRole('button', {name: 'Bearbeiten'}).click();
  const dialog = page.getByRole('dialog');
  await dialog.getByRole('button', {name: 'Weitere Erinnerung'}).click();
  await dialog.getByRole('button', {name: 'Weitere Erinnerung'}).click();
  await dialog.getByRole('button', {name: 'Löschen: 14 Tage vorher'}).click();
  await expect(dialog.getByLabel('Tage vorher', {exact: true})).toHaveCount(2);
  await dialog.getByRole('button', {name: 'Speichern', exact: true}).click();
  await expect(page.getByText('30, 7 Tage vorher')).toBeVisible();

  await page.getByRole('button', {name: /^Menü/}).click();
  await page.getByRole('button', {name: 'Meine Daten', exact: true}).click();
  const reminders = page.getByRole('region', {name: 'Erinnerungen'});
  await expect(reminders).toContainText(/Zuletzt geprüft: .+ Konten mit Fehlern: 0\./);

  await page.setViewportSize({width: 360, height: 740});
  await reminders.getByLabel('Erinnerungen kommen').selectOption('ntfy');
  await reminders.getByLabel('Adresse für Erinnerungen').fill('https://ntfy.example.org');
  await reminders.getByRole('button', {name: 'Speichern'}).click();
  await expect(page.getByRole('alert')).toContainText('Adresse für Erinnerungen');
  await reminders.getByLabel('Adresse für Erinnerungen').fill('https://ntfy.example.org/erika');
  await reminders.getByRole('button', {name: 'Speichern'}).click();
  await expect(reminders.getByRole('status')).toBeVisible();
  expect(readdirSync(outbox).map(file => readFileSync(resolve(outbox, file), 'utf8')).filter(mail => mail.startsWith('An: ntfy https://ntfy.example.org/erika'))).toHaveLength(1);
  expect(await page.evaluate(() => document.documentElement.scrollWidth <= document.documentElement.clientWidth)).toBe(true);
  await page.reload();
  await page.getByRole('button', {name: /^Menü/}).click();
  await page.getByRole('button', {name: 'Meine Daten', exact: true}).click();
  await expect(reminders.getByLabel('Adresse für Erinnerungen')).toHaveValue('https://ntfy.example.org/erika');
  await reminders.getByLabel('Erinnerungen kommen').selectOption('');
  await reminders.getByRole('button', {name: 'Speichern'}).click();
  await expect(reminders.getByRole('status')).toBeVisible();
});

test('the API does not name its PHP version', async ({request}) => {
  const headers = (await request.get('/api/design')).headers();
  expect(headers['x-content-type-options']).toBe('nosniff');
  expect(headers).not.toHaveProperty('x-powered-by');
});
