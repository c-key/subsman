import type {Locale} from '../../lib/i18n';
import {monthLabel} from '../../lib/months';

export const presets = ['next', 'last', 'month', 'quarter', 'year', 'custom'] as const;
export type Preset = typeof presets[number];
/** Whole months such as "2026-12", both included. */
export type Period = {preset: Preset; from: string; to: string};

export function addMonths(month: string, count: number): string {
  const [year, number] = month.split('-').map(Number);
  return new Date(Date.UTC(year, number - 1 + count, 1)).toISOString().slice(0, 7);
}
export function monthsBetween(from: string, to: string): string[] {
  const range = [];
  for (let month = from; month <= to; month = addMonths(month, 1)) range.push(month);
  return range;
}

/** The period of a preset around the given month. */
export function choose(preset: Exclude<Preset, 'custom'>, month: string): Period {
  if (preset === 'next') return {preset, from: month, to: addMonths(month, 11)};
  if (preset === 'last') return {preset, from: addMonths(month, -11), to: month};
  const length = lengths[preset];
  const from = addMonths(month, -((Number(month.slice(5)) - 1) % length));
  return {preset, from, to: addMonths(from, length - 1)};
}
const lengths = {month: 1, quarter: 3, year: 12};

/** Calendar periods can be stepped through, null for all others. */
export function step(period: Period, direction: -1 | 1): Period | null {
  const {preset, from, to} = period;
  if (preset !== 'month' && preset !== 'quarter' && preset !== 'year') return null;
  const count = lengths[preset] * direction;
  return {preset, from: addMonths(from, count), to: addMonths(to, count)};
}

export function periodLabel({preset, from, to}: Period, lang: Locale): string {
  const year = from.slice(0, 4);
  if (preset === 'year') return year;
  if (preset === 'month' || from === to) return monthLabel(from, lang);
  if (preset === 'quarter') {
    const quarter = Math.ceil(Number(from.slice(5)) / 3);
    return lang === 'de' ? `${quarter}. Quartal ${year}` : `Q${quarter} ${year}`;
  }
  return `${monthLabel(from, lang)} – ${monthLabel(to, lang)}`;
}

/** Label below a month of a chart. Many months only show where a year begins. */
export function tick(month: string, count: number, lang: Locale): string {
  if (count > 24) return month.endsWith('-01') ? month.slice(0, 4) : '';
  return monthLabel(month, lang, count > 6 ? 'narrow' : 'short');
}
