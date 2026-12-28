import {writable, derived} from 'svelte/store';
import type {Cycle, Unit} from './api/types';

export type Locale = 'de' | 'en';
const de = {
  language: 'Sprache', theme: 'Darstellung', loading: 'Lädt …', login: 'Anmelden', loginName: 'Benutzername oder E-Mail', menu: 'Menü', signedInAs: 'Angemeldet als', password: 'Passwort', logout: 'Abmelden',
  views: 'Ansichten', contracts: 'Verträge', agenda: 'Termine', statistics: 'Auswertung', create: 'Neuer Vertrag', edit: 'Bearbeiten',
  editTitle: 'Vertrag bearbeiten', exportDb: 'SQLite exportieren', save: 'Speichern', cancel: 'Abbrechen', back: 'Zurück zur Übersicht', reload: 'Neu laden',
  clone: 'Klonen', copySuffix: '(Kopie)', suspend: 'Pausieren', resume: 'Fortsetzen', remove: 'Löschen',
  confirmRemove: '„{name}“ mit allen Konditionen und Zahlungen endgültig löschen?', confirmWithdraw: 'Geplante Änderung ab {date} zurückziehen?',
  confirmDiscard: 'Eingaben verwerfen?', confirmReopen: 'Zahlung vom {date} wieder als offen führen?',
  basics: 'Vertrag', terms: 'Konditionen', billing: 'Zahlung', renewalAndNotice: 'Verlängerung und Kündigung', reminder: 'Erinnerung', assignment: 'Einordnung',
  fields: {
    name: 'Name', start: 'Beginn', ends: 'Vertragsende', provider: 'Anbieter', tier: 'Tarif', description: 'Leistung', minor: 'Betrag', currency: 'Währung',
    payment: 'Erster Zahlungstermin', paymentEvery: 'Zahlungsturnus', paymentMethod: 'Zahlungsart', tracking: 'Zahlungen erfassen', trackedFrom: 'Zahlungen erfassen ab',
    renewal: 'Nächste Verlängerung am', renewalEvery: 'Verlängert sich jeweils um', notice: 'Kündigungsfrist', cancelBy: 'Kündigen bis (abweichend)',
    leadDays: 'Tage vorher', reminders: 'Per E-Mail erinnern', category: 'Kategorie', profile: 'Profil', color: 'Farbe', notes: 'Notiz', link: 'Link',
    from: 'Gilt ab', decision: 'Entscheidung bis', billingFrom: 'Neuer erster Zahlungstermin', billingEvery: 'Neuer Zahlungsturnus',
    due: 'Fällig am', status: 'Status', paidOn: 'Bezahlt am', coveredUntil: 'Bezahlt bis', note: 'Notiz',
  } as Record<string, string>,
  tracking: {manual: 'Selbst bestätigen', auto: 'Automatisch als bezahlt führen'},
  priceHint: 'Preis, Tarif und Anbieter werden in den Konditionen des Vertrags geändert, damit der Verlauf erhalten bleibt.',
  renewalHint: 'Aus Verlängerung und Kündigungsfrist wird der letzte Kündigungstag berechnet. Ein abweichendes Datum gilt nur für die nächste Verlängerung. Maßgeblich ist dein Vertrag, die Berechnung ist keine Rechtsberatung.',
  billingChange: 'Zahlungsturnus ab diesem Datum ändern', none: 'keine', once: 'einmalig', count: 'Anzahl', unit: 'Einheit',
  nextPayment: 'Nächste Zahlung', nextDeadline: 'Kündigen bis', nextRenewal: 'Verlängert sich am',
  period: 'Zeitraum', price: 'Preis', every: 'Turnus', actions: 'Aktionen', now: 'aktuell', planned: 'geplant', since: 'seit {date}', fromDate: 'ab {date}',
  change: 'Änderung erfassen', changeTitle: 'Anbieter-, Tarif- oder Preisänderung', correct: 'Korrigieren', correction: 'Konditionen korrigieren', withdraw: 'Zurückziehen',
  open: 'Offene Zahlungen', history: 'Zahlungshistorie', noHistory: 'Noch keine Zahlungen erfasst.', openState: 'Offen', paid: 'Bezahlt', skipped: 'Ausgefallen',
  markPaid: 'Als bezahlt markieren', markSkipped: 'Als ausgefallen markieren', recordTitle: 'Zahlung vom {date}', adjust: 'Anpassen', reopen: 'Wieder öffnen', automatic: 'automatisch',
  states: {active: 'aktiv', upcoming: 'beginnt später', suspended: 'pausiert', ended: 'beendet'},
  search: 'Suchen', filter: 'Filtern', all: 'Alle', unassigned: 'Ohne Angabe', sortBy: 'Sortieren nach', reverse: 'Umkehren', resetFilters: 'Filter zurücksetzen',
  stateFilters: {current: 'Laufend', open: 'Offene Zahlungen', suspended: 'Pausiert', upcoming: 'Beginnt später', ended: 'Beendet', all: 'Alle'},
  sortings: {name: 'Name', nextPayment: 'Nächster Zahlungstermin', nextDeadline: 'Kündigungsfrist', price: 'Preis pro Jahr', category: 'Kategorie', profile: 'Profil', paymentMethod: 'Zahlungsart', provider: 'Anbieter'},
  groupBy: 'Gruppieren nach', empty: 'Noch keine Verträge.', noMatch: 'Kein Vertrag passt zu diesen Filtern.', noPrice: 'Kein aktueller Preis',
  perMonth: 'pro Monat', perYear: 'pro Jahr', openCount: '{count} offen', shown: '{count} Verträge',
  overdue: 'Offene Zahlungen', next30: 'In den nächsten 30 Tagen', next90: 'In den nächsten 90 Tagen', later: 'Später', emptyAgenda: 'Keine anstehenden Termine.',
  statisticsHint: 'Laufende Verträge mit heutigem Preis. Einmalige Zahlungen und pausierte Verträge zählen nicht mit. Währungen werden nicht umgerechnet.',
  emptyStatistics: 'Keine laufenden Kosten.', themes: {auto: 'System', light: 'Hell', dark: 'Dunkel'},
  events: {Zahlung: 'Zahlung', Kündigungsfrist: 'Kündigen bis', Verlängerung: 'Verlängerung', Tarifänderung: 'Neue Konditionen', Entscheidungsfrist: 'Entscheidung bis'} as Record<string, string>,
};
const en: typeof de = {
  language: 'Language', theme: 'Appearance', loading: 'Loading …', login: 'Sign in', loginName: 'Username or email', menu: 'Menu', signedInAs: 'Signed in as', password: 'Password', logout: 'Sign out',
  views: 'Views', contracts: 'Contracts', agenda: 'Schedule', statistics: 'Statistics', create: 'New contract', edit: 'Edit',
  editTitle: 'Edit contract', exportDb: 'Export SQLite', save: 'Save', cancel: 'Cancel', back: 'Back to overview', reload: 'Reload',
  clone: 'Clone', copySuffix: '(copy)', suspend: 'Pause', resume: 'Resume', remove: 'Delete',
  confirmRemove: 'Permanently delete “{name}” with all terms and payments?', confirmWithdraw: 'Withdraw the change scheduled for {date}?',
  confirmDiscard: 'Discard your input?', confirmReopen: 'Mark the payment of {date} as open again?',
  basics: 'Contract', terms: 'Terms', billing: 'Payment', renewalAndNotice: 'Renewal and cancellation', reminder: 'Reminder', assignment: 'Organisation',
  fields: {
    name: 'Name', start: 'Start date', ends: 'End date', provider: 'Provider', tier: 'Plan', description: 'Benefits', minor: 'Amount', currency: 'Currency',
    payment: 'First payment date', paymentEvery: 'Billing cycle', paymentMethod: 'Payment method', tracking: 'Payment tracking', trackedFrom: 'Track payments from',
    renewal: 'Next renewal on', renewalEvery: 'Renews for', notice: 'Notice period', cancelBy: 'Cancel by (override)',
    leadDays: 'Days in advance', reminders: 'Remind by email', category: 'Category', profile: 'Profile', color: 'Colour', notes: 'Notes', link: 'Link',
    from: 'Effective from', decision: 'Decide by', billingFrom: 'New first payment date', billingEvery: 'New billing cycle',
    due: 'Due on', status: 'Status', paidOn: 'Paid on', coveredUntil: 'Paid until', note: 'Note',
  },
  tracking: {manual: 'Confirm manually', auto: 'Assume paid automatically'},
  priceHint: 'Price, plan and provider are changed in the terms of the contract, so the history is kept.',
  renewalHint: 'The last day to cancel is derived from renewal and notice period. An override applies to the next renewal only. Your contract is authoritative, this is not legal advice.',
  billingChange: 'Change the billing cycle from this date', none: 'none', once: 'one-off', count: 'Count', unit: 'Unit',
  nextPayment: 'Next payment', nextDeadline: 'Cancel by', nextRenewal: 'Renews on',
  period: 'Period', price: 'Price', every: 'Cycle', actions: 'Actions', now: 'current', planned: 'scheduled', since: 'since {date}', fromDate: 'from {date}',
  change: 'Record a change', changeTitle: 'Change of provider, plan or price', correct: 'Correct', correction: 'Correct terms', withdraw: 'Withdraw',
  open: 'Open payments', history: 'Payment history', noHistory: 'No payments recorded yet.', openState: 'Open', paid: 'Paid', skipped: 'Skipped',
  markPaid: 'Mark as paid', markSkipped: 'Mark as skipped', recordTitle: 'Payment of {date}', adjust: 'Adjust', reopen: 'Reopen', automatic: 'automatic',
  states: {active: 'active', upcoming: 'starts later', suspended: 'paused', ended: 'ended'},
  search: 'Search', filter: 'Filter', all: 'All', unassigned: 'Not set', sortBy: 'Sort by', reverse: 'Reverse', resetFilters: 'Reset filters',
  stateFilters: {current: 'Current', open: 'Open payments', suspended: 'Paused', upcoming: 'Starts later', ended: 'Ended', all: 'All'},
  sortings: {name: 'Name', nextPayment: 'Next payment', nextDeadline: 'Cancellation deadline', price: 'Price per year', category: 'Category', profile: 'Profile', paymentMethod: 'Payment method', provider: 'Provider'},
  groupBy: 'Group by', empty: 'No contracts yet.', noMatch: 'No contract matches these filters.', noPrice: 'No current price',
  perMonth: 'per month', perYear: 'per year', openCount: '{count} open', shown: '{count} contracts',
  overdue: 'Open payments', next30: 'Within 30 days', next90: 'Within 90 days', later: 'Later', emptyAgenda: 'Nothing coming up.',
  statisticsHint: 'Current contracts at today’s price. One-off payments and paused contracts are not included. Currencies are not converted.',
  emptyStatistics: 'No recurring costs.', themes: {auto: 'System', light: 'Light', dark: 'Dark'},
  events: {Zahlung: 'Payment', Kündigungsfrist: 'Cancel by', Verlängerung: 'Renewal', Tarifänderung: 'New terms', Entscheidungsfrist: 'Decide by'},
};

const units: Record<Locale, Record<Unit, [each: string, one: string, many: string]>> = {
  de: {day: ['täglich', 'Tag', 'Tage'], week: ['wöchentlich', 'Woche', 'Wochen'], month: ['monatlich', 'Monat', 'Monate'], year: ['jährlich', 'Jahr', 'Jahre']},
  en: {day: ['daily', 'day', 'days'], week: ['weekly', 'week', 'weeks'], month: ['monthly', 'month', 'months'], year: ['yearly', 'year', 'years']},
};

function initial(): Locale {
  try {
    const saved = localStorage.getItem('subsman.locale');
    if (saved === 'en' || saved === 'de') return saved;
  } catch { /* Storage is optional. */ }
  return navigator.language.startsWith('en') ? 'en' : 'de';
}
export const locale = writable<Locale>(initial());
export const text = derived(locale, lang => lang === 'en' ? en : de);
locale.subscribe(lang => { document.documentElement.lang = lang; });
export function selectLanguage(value: string) {
  if (value !== 'de' && value !== 'en') return;
  locale.set(value);
  try { localStorage.setItem('subsman.locale', value); } catch { /* Session only. */ }
}
export function dateLabel(iso: string | null, lang: Locale) {
  if (!iso) return '–';
  return new Intl.DateTimeFormat(lang === 'de' ? 'de-DE' : 'en-GB', {dateStyle: 'medium', timeZone: 'UTC'}).format(new Date(`${iso}T00:00:00Z`));
}
export function unitLabel(unit: Unit, count: number, lang: Locale) {
  return units[lang][unit][count === 1 ? 1 : 2];
}
/** "monatlich" or "alle 3 Monate"; without a cycle the text for one-off payments. */
export function cycleLabel(cycle: Cycle | null, lang: Locale) {
  if (!cycle) return (lang === 'de' ? de : en).once;
  const {count, unit} = cycle;
  if (count === 1) return units[lang][unit][0];
  return `${lang === 'de' ? 'alle' : 'every'} ${count} ${unitLabel(unit, count, lang)}`;
}
/** "3 Monate" for notice periods and contract terms. */
export function spanLabel(cycle: Cycle, lang: Locale) {
  return `${cycle.count} ${unitLabel(cycle.unit, cycle.count, lang)}`;
}
export function fill(template: string, values: Record<string, string | number>) {
  return template.replace(/\{(\w+)\}/g, (match, key: string) => String(values[key] ?? match));
}
