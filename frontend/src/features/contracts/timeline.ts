import type {Contract, Terms} from '../../lib/api/types';

export type Trend = 'start' | 'up' | 'down' | 'same';
/** One period of the price bar. `change` is a fraction, null if the prices cannot be compared. */
export type Segment = {terms: Terms; days: number; trend: Trend; change: number | null};

const perYear = {day: 365, week: 365 / 7, month: 12, year: 1};
const daysBetween = (from: string, to: string) => Math.round((Date.parse(to) - Date.parse(from)) / 86_400_000);
const yearly = ({minor, every}: Terms) => every ? minor * perYear[every.unit] / every.count : minor;

function changeFrom(before: Terms | undefined, now: Terms): number | null {
  if (!before || before.currency !== now.currency || !before.every !== !now.every || !before.minor) return null;
  return yearly(now) / yearly(before) - 1;
}

/** Periods from the start until today or the end of the contract, without planned changes. */
export function timeline({terms, ends}: Pick<Contract, 'terms' | 'ends'>, today: string): Segment[] {
  const last = ends && ends < today ? ends : today;
  const begun = terms.filter(t => t.from <= last);
  return begun.map((period, index) => {
    const before = begun[index - 1];
    const change = changeFrom(before, period);
    // Rounding differences of converted cycles are no price change.
    const trend = !before ? 'start' : change === null || Math.abs(change) < .0005 ? 'same' : change > 0 ? 'up' : 'down';
    return {terms: period, days: Math.max(1, daysBetween(period.from, begun[index + 1]?.from ?? last)), trend, change};
  });
}
