import type {Locale} from './i18n';

/** Name of a month such as "2026-12". */
export function monthLabel(month: string, lang: Locale, style: 'long' | 'short' | 'narrow' | 'month' = 'long') {
  const format: Intl.DateTimeFormatOptions = style === 'narrow' ? {month: 'narrow'} : style === 'month' ? {month: 'long'} : {month: style, year: style === 'long' ? 'numeric' : '2-digit'};
  return new Intl.DateTimeFormat(lang === 'de' ? 'de-DE' : 'en-GB', {...format, timeZone: 'UTC'}).format(new Date(`${month}-01T00:00:00Z`));
}

export function addMonths(month: string, count: number): string {
  const [year, number] = month.split('-').map(Number);
  return new Date(Date.UTC(year, number - 1 + count, 1)).toISOString().slice(0, 7);
}
