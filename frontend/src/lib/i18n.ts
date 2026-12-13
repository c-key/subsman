import { writable, derived } from 'svelte/store';

export type Locale = 'de' | 'en';
const de = {
  language:'Sprache', loading:'Lädt …', login:'Anmelden', email:'E-Mail', password:'Passwort', logout:'Abmelden',
  manage:'Vertragsverwaltung', create:'Neuer Vertrag', edit:'Vertrag bearbeiten', exportDb:'SQLite exportieren',
  name:'Name', start:'Beginn', payment:'Erster Zahlungstermin', interval:'Zahlungsintervall in Monaten (leer: einmalig)',
  cancelBy:'Kündigen bis', renewal:'Verlängerung am', ends:'Vertragsende', lead:'Erinnerung: Tage vorher',
  save:'Speichern', cancel:'Abbrechen', close:'Schließen', nextPayment:'Nächste Zahlung', change:'Tarifänderung erfassen',
  terms:'Konditionen', planned:'Geplant ab', from:'Ab', decision:'Entscheidung bis', correct:'Korrigieren', withdraw:'Zurückziehen',
  correction:'Konditionen korrigieren', effective:'Wirksam ab', amount:'Betrag in kleinster Währungseinheit (999 für 9,99 EUR)',
  currency:'Währung', tier:'Tarif', description:'Leistung', difference:'Leistungsänderung', upcoming:'Als Nächstes',
  emptyAgenda:'Keine nächsten Termine.', contracts:'Verträge', empty:'Noch keine Verträge.', noPrice:'Kein aktueller Preis', ended:'Beendet',
  confirm:'Geplante Tarifänderung ab {date} zurückziehen?', failure:'Anfrage fehlgeschlagen.',
  events:{Zahlung:'Zahlung', Kündigungsfrist:'Kündigungsfrist', Verlängerung:'Verlängerung', Tarifänderung:'Tarifänderung', Entscheidungsfrist:'Entscheidungsfrist'}
};
const en: typeof de = {
  language:'Language', loading:'Loading …', login:'Sign in', email:'Email', password:'Password', logout:'Sign out',
  manage:'Manage contracts', create:'New contract', edit:'Edit contract', exportDb:'Export SQLite',
  name:'Name', start:'Start date', payment:'First payment date', interval:'Billing interval in months (blank: one-off)',
  cancelBy:'Cancel by', renewal:'Renewal date', ends:'Contract end date', lead:'Reminder: days in advance',
  save:'Save', cancel:'Cancel', close:'Close', nextPayment:'Next payment', change:'Schedule a plan change',
  terms:'Terms', planned:'Scheduled from', from:'From', decision:'Decide by', correct:'Correct', withdraw:'Withdraw',
  correction:'Correct terms', effective:'Effective from', amount:'Amount in minor units (999 for EUR 9.99)',
  currency:'Currency', tier:'Plan', description:'Benefits', difference:'Changes to benefits', upcoming:'Coming up',
  emptyAgenda:'No upcoming events.', contracts:'Contracts', empty:'No contracts yet.', noPrice:'No current price', ended:'Ended',
  confirm:'Withdraw the plan change scheduled for {date}?', failure:'Request failed.',
  events:{Zahlung:'Payment', Kündigungsfrist:'Cancellation deadline', Verlängerung:'Renewal', Tarifänderung:'Plan change', Entscheidungsfrist:'Decision deadline'}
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
  return new Intl.DateTimeFormat(lang === 'de' ? 'de-DE' : 'en-GB', {
    dateStyle: 'medium', timeZone: 'UTC'
  }).format(new Date(`${iso}T00:00:00Z`));
}
export function eventLabel(kind: string, events: Record<string, string>) {
  return Object.hasOwn(events, kind) ? events[kind] : kind;
}
