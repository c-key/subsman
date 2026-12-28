import type {Locale} from '../../lib/i18n';

const DAY = 86_400_000;
const iso = (time: number) => new Date(time).toISOString().slice(0, 10);

/** Whole weeks from Monday to Sunday around a month such as "2026-12". */
export function weeksOf(month: string): string[][] {
  const first = Date.parse(`${month}-01`);
  const start = first - (new Date(first).getUTCDay() + 6) % 7 * DAY;
  const weeks = [];
  for (let monday = start; monday === start || iso(monday).startsWith(month); monday += 7 * DAY) {
    weeks.push(Array.from({length: 7}, (_, day) => iso(monday + day * DAY)));
  }
  return weeks;
}

/** Monday to Sunday. */
export function weekdays(lang: Locale): {short: string; long: string}[] {
  const name = (day: number, weekday: 'short' | 'long') =>
    new Intl.DateTimeFormat(lang === 'de' ? 'de-DE' : 'en-GB', {weekday, timeZone: 'UTC'}).format(new Date(Date.UTC(2024, 0, day)));
  // 1 January 2024 was a Monday.
  return Array.from({length: 7}, (_, index) => ({short: name(index + 1, 'short'), long: name(index + 1, 'long')}));
}

export function byDay<T extends {date: string}>(events: T[]): Map<string, T[]> {
  const days = new Map<string, T[]>();
  for (const event of events) days.set(event.date, [...days.get(event.date) ?? [], event]);
  return days;
}

/** Colour group of an event. */
export function tone(kind: string): 'payment' | 'deadline' | 'change' {
  if (kind === 'Zahlung') return 'payment';
  return kind === 'Kündigungsfrist' || kind === 'Entscheidungsfrist' ? 'deadline' : 'change';
}

/** Open payments and deadlines first, so they are not hidden when a day has many events. */
export function byUrgency<T extends {kind: string; state: string | null}>(events: T[]): T[] {
  const rank = ({kind, state}: T) => state === 'open' ? 0 : tone(kind) === 'deadline' ? 1 : tone(kind) === 'change' ? 2 : 3;
  return events.toSorted((a, b) => rank(a) - rank(b));
}
