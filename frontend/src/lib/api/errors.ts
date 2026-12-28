import type { Locale } from '../i18n';

const messages: Record<string, Record<Locale, string>> = {
  'auth.invalid': {de:'Benutzername, E-Mail oder Passwort stimmt nicht.', en:'Incorrect username, email or password.'},
  'auth.required': {de:'Bitte erneut anmelden.', en:'Please sign in again.'},
  'auth.limit': {de:'Zu viele Anmeldeversuche. Bitte später erneut versuchen.', en:'Too many sign-in attempts. Try again later.'},
  'account.invalid': {de:'Diese Angabe ist ungültig:', en:'This value is not valid:'},
  'account.taken': {de:'Bereits an ein anderes Konto vergeben:', en:'Already used by another account:'},
  'account.password': {de:'Das Passwort stimmt nicht:', en:'The password is not correct:'},
  'account.mismatch': {de:'Die neuen Passwörter stimmen nicht überein.', en:'The new passwords do not match.'},
  'label.image': {de:'Dieses Bild lässt sich nicht lesen. Bitte PNG, JPEG oder WebP wählen.', en:'This picture cannot be read. Please choose PNG, JPEG or WebP.'},
  'label.missing': {de:'Diesen Eintrag gibt es nicht mehr.', en:'This entry no longer exists.'},
  'label.taken': {de:'Diesen Eintrag gibt es schon.', en:'This entry already exists.'},
  'contract.not_found': {de:'Vertrag nicht gefunden.', en:'Contract not found.'},
  'contract.stale': {de:'Der Vertrag wurde inzwischen geändert. Bitte neu laden.', en:'This contract has changed. Please reload it.'},
  'contract.terms_conflict': {de:'Die Konditionen wurden nicht geändert. Bitte Datum und bestehende Einträge prüfen.', en:'Terms were not changed. Check the date and existing entries.'},
  'statistics.period': {de:'Der Zeitraum muss mit dem früheren Monat beginnen und darf höchstens 60 Monate umfassen.', en:'The period must start with the earlier month and may cover at most 60 months.'},
  'agenda.month': {de:'Diesen Monat kann der Kalender nicht anzeigen.', en:'The calendar cannot show this month.'},
  'contract.invalid': {de:'Bitte Vertragsdaten, Termine und Beträge prüfen.', en:'Please check contract details, dates and amounts.'},
  'calendar.missing': {de:'Diese Kalenderadresse gilt nicht mehr.', en:'This calendar address is no longer valid.'},
  'request.route': {de:'Unbekannter API-Pfad.', en:'Unknown API route.'},
  'request.method': {de:'Diese Aktion ist nicht erlaubt.', en:'Method not allowed.'},
  'request.https': {de:'HTTPS erforderlich.', en:'HTTPS is required.'},
  'request.headers': {de:'Ungültige Anfrage-Header.', en:'Invalid request headers.'},
  'request.json': {de:'Ungültiges JSON-Objekt.', en:'Invalid JSON object.'},
  'request.size': {de:'Anfrage zu groß.', en:'Request too large.'},
  'server.failure': {de:'Interner Serverfehler.', en:'Internal server error.'},
  'unknown': {de:'Anfrage fehlgeschlagen.', en:'Request failed.'}
};

export function errorMessage(code: string, language: Locale): string {
  return (Object.hasOwn(messages, code) ? messages[code] : messages.unknown)[language];
}
