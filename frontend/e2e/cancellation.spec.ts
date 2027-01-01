import {expect} from '@playwright/test';
import {create, login, shift, test, today} from './support';

test('a cancellation is recorded, written and confirmed', async ({page}) => {
  await login(page);
  await create(page, 'Fitness', async dialog => {
    await dialog.getByLabel('Beginn').fill('2025-01-01');
    await dialog.getByLabel('Anbieter').fill('Studio Nord');
  });
  const panel = page.getByRole('region', {name: 'Kündigung'});

  await panel.getByRole('button', {name: 'Kündigungsschreiben'}).click();
  await expect(panel.getByLabel('Anschrift des Anbieters')).toHaveValue('Studio Nord');
  await expect(panel.getByLabel('Text')).toHaveValue(/„Fitness“ zum nächstmöglichen Zeitpunkt/);
  await panel.getByLabel('Dein Name und deine Anschrift').fill('Erika Muster\nWeg 1');
  await expect(panel.getByLabel('Art des Vertrags')).toHaveValue('membership');
  await panel.getByLabel('Mitgliedsnummer').fill('K-42');
  await page.evaluate(() => { window.print = () => document.body.setAttribute('data-printed', ''); });
  await panel.getByRole('button', {name: 'Drucken oder als PDF speichern'}).click();
  await expect(page.locator('body[data-printed]')).toBeVisible();
  await page.emulateMedia({media: 'print'});
  await expect(page.locator('.letter')).toContainText('Mitgliedsnummer: K-42');
  await expect(page.locator('.letter')).toBeVisible();
  for (const hidden of [page.locator('header').first(), page.getByRole('heading', {name: 'Fitness'}), panel.getByLabel('Betreff')]) await expect(hidden).toBeHidden();
  await page.emulateMedia({media: 'screen'});
  await panel.getByRole('button', {name: 'Abbrechen'}).click();

  await panel.getByRole('button', {name: 'Kündigung eintragen'}).click();
  await panel.getByLabel('Gekündigt am').fill(shift(-3));
  await panel.getByRole('button', {name: 'Speichern'}).click();
  await expect(panel).toContainText('noch nicht bestätigt');
  await panel.getByRole('button', {name: 'Kündigung bearbeiten'}).click();
  await panel.getByLabel('Bestätigt am').fill(today);
  await panel.getByLabel('Bestätigtes Vertragsende').fill(shift(40));
  await panel.getByRole('button', {name: 'Speichern'}).click();
  await expect(panel).toContainText('Bestätigt am');

  await page.getByRole('button', {name: 'Zurück zur Übersicht'}).click();
  await page.getByLabel('Suchen').fill('kündigung bestätigt');
  await expect(page.getByRole('button', {name: 'Fitness', exact: true})).toBeVisible();
  await page.getByRole('button', {name: 'Fitness', exact: true}).click();
  await panel.getByRole('button', {name: 'Kündigungsschreiben'}).click();
  await expect(panel.getByLabel('Dein Name und deine Anschrift')).toHaveValue('Erika Muster\nWeg 1');
  await panel.getByRole('button', {name: 'Abbrechen'}).click();
  page.once('dialog', dialog => dialog.accept());
  await panel.getByRole('button', {name: 'Eintrag entfernen'}).click();
  await expect(panel.getByRole('button', {name: 'Kündigung eintragen'})).toBeVisible();
});

test('the letter fits the kind of contract and takes further sentences', async ({page}) => {
  await login(page);
  await create(page, 'Strom Wohnung', async dialog => { await dialog.getByLabel('Beginn').fill('2025-01-01'); });
  const panel = page.getByRole('region', {name: 'Kündigung'});
  const body = panel.getByLabel('Text', {exact: true});
  const sentence = (name: string) => panel.getByRole('button', {name, exact: true});

  await panel.getByRole('button', {name: 'Kündigungsschreiben'}).click();
  await expect(panel.getByLabel('Art des Vertrags')).toHaveValue('electricity');
  await expect(body).toHaveValue(/Stromliefervertrag[\s\S]*Schlussrechnung/);
  await expect(sentence('Schlussrechnung')).toHaveAttribute('aria-pressed', 'true');
  await panel.getByLabel('Zählernummer').fill('Z-7');
  await sentence('Keine Werbung').click();
  await expect(body).toHaveValue(/keine Angebote[^\n]*\n\nMit freundlichen Grüßen$/);

  await panel.getByLabel('Art des Vertrags').selectOption('Mobilfunk');
  await expect(panel.getByLabel('Zählernummer')).toHaveCount(0);
  await expect(panel.getByLabel('Rufnummer')).toHaveValue('');
  await sentence('Rufnummer mitnehmen').click();
  await expect(body).toHaveValue(/Mobilfunkvertrag[\s\S]*keine Angebote[\s\S]*Rufnummer/);
  await expect(body).not.toHaveValue(/Schlussrechnung/);
  await sentence('Rufnummer mitnehmen').click();
  await expect(body).not.toHaveValue(/Rufnummer/);

  await page.setViewportSize({width: 360, height: 800});
  expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBe(360);
});
