import type {Budget, Card} from '../../lib/api/types';
import {convertCard, type MonthlyCosts, type Target} from '../../lib/rates';
import {totals, type Grouping} from '../contracts/list';

/** Series with their own colour, all further ones share the last. */
export const colors = 7;
export type Series = {labels: string[]; color: number; rest: boolean};
export type Part = {color: number; minor: number};
export type Column = {month: string; minor: number; parts: Part[]};

/** Labels of a grouping by cost. The order also covers contracts that only appear in payments. */
export function series(cards: Card[], costs: MonthlyCosts | null, currency: string, by: Grouping): Series[] {
  const sums = new Map<string, number>();
  const add = (label: string, minor: number) => sums.set(label, (sums.get(label) ?? 0) + minor);
  const labels = new Map(cards.map(c => [c.id, c[by]]));
  for (const card of cards) if (card.currency === currency && card.yearlyMinor !== null) add(card[by], card.yearlyMinor);
  const recurring = new Set(sums.keys());
  for (const {id, currency: paidIn, minor} of costs?.payments ?? []) {
    const label = labels.get(id) ?? '';
    if (paidIn === currency && !recurring.has(label)) add(label, minor);
  }
  const ordered = [...sums].sort(([a, x], [b, y]) => Number(recurring.has(b)) - Number(recurring.has(a)) || y - x).map(([label]) => label);
  const own = ordered.length > colors + 1 ? ordered.slice(0, colors) : ordered;
  const others = ordered.slice(own.length);
  return [...own.map((label, color) => ({labels: [label], color, rest: false})), ...(others.length ? [{labels: others, color: colors, rest: true}] : [])];
}

export function columns(range: string[], cards: Card[], costs: MonthlyCosts, currency: string, by: Grouping, groups: Series[]): Column[] {
  const labels = new Map(cards.map(c => [c.id, c[by]]));
  return range.map(month => {
    const paid = costs.payments.filter(p => p.month === month && p.currency === currency);
    const parts = groups.map(({labels: names, color}) => ({color, minor: paid.filter(p => names.includes(labels.get(p.id) ?? '')).reduce((sum, p) => sum + p.minor, 0)}));
    return {month, minor: paid.reduce((sum, p) => sum + p.minor, 0), parts: parts.filter(p => p.minor)};
  });
}

/** Adds the parts of all months per colour, the largest first. */
export function sumParts(data: Column[]): Part[] {
  const sums = new Map<number, number>();
  for (const {color, minor} of data.flatMap(c => c.parts)) sums.set(color, (sums.get(color) ?? 0) + minor);
  return [...sums].map(([color, minor]) => ({color, minor})).sort((a, b) => b.minor - a.minor);
}

export type Slice = Part & {percent: number};
/** Parts of the same colour form one slice. */
export function slicesOf(parts: Part[]): Slice[] {
  const sums = sumParts([{month: '', minor: 0, parts}]).sort((a, b) => a.color - b.color);
  const total = sums.reduce((sum, p) => sum + p.minor, 0);
  return sums.map(p => ({...p, percent: total ? p.minor * 100 / total : 0}));
}

/** Path of a ring segment in a box of 42 units, clockwise from the top. Start and length in percent. */
export function arc(start: number, percent: number): string {
  const point = (at: number) => [Math.sin(at * Math.PI / 50), -Math.cos(at * Math.PI / 50)].map(v => (21 + 15.9 * v).toFixed(3)).join(' ');
  // An arc cannot end where it starts, so a segment consists of two halves.
  return `M${point(start)}A15.9 15.9 0 0 1 ${point(start + percent / 2)}A15.9 15.9 0 0 1 ${point(start + percent)}`;
}

/** Recurring cost per month for every month of the range, 0 where nothing runs. */
export function monthlyTrend(range: string[], costs: MonthlyCosts, currency: string): number[] {
  return range.map(month => Math.round((costs.trend.find(t => t.month === month && t.currency === currency)?.yearlyMinor ?? 0) / 12));
}

/** Smallest of 1, 2, 2.5, 5 or 10 times a power of ten that is not below the value. */
export function axisMax(value: number): number {
  if (value <= 0) return 1;
  const power = 10 ** Math.floor(Math.log10(value));
  return (([1, 2, 2.5, 5].find(step => step * power >= value)) ?? 10) * power;
}

export type Usage = Budget & {used: number; percent: number};
/** Compares each budget with the recurring cost per month at today's prices. With a target, contracts in other currencies count as well. */
export function usage(budgets: Budget[], cards: Card[], target: Target | null = null): Usage[] {
  return budgets.map(budget => {
    const relevant = cards.map(c => convertCard(c, target && {...target, currency: budget.currency})).filter(c => c.currency === budget.currency && (!budget.category || c.category === budget.category));
    const used = Math.round((totals(relevant)[0]?.yearly ?? 0) / 12);
    return {...budget, used, percent: used * 100 / budget.minor};
  });
}
