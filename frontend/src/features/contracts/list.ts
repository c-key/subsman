import type {Card, Entry} from '../../lib/api/types';
import {compareNames} from '../../lib/sort';

export const groupings = ['category', 'profile', 'paymentMethod', 'provider'] as const;
export type Grouping = typeof groupings[number];
/** A contract has one value of each grouping but any number of tags, so tags only filter. */
export const filterKeys = [...groupings, 'tag'] as const;
export type FilterKey = typeof filterKeys[number];
export const iconKinds = ['category', 'paymentMethod'] as const;
export const sortings = ['name', 'nextPayment', 'nextDeadline', 'price', ...groupings] as const;
export type Sorting = typeof sortings[number];
/** Several values of a kind are alternatives, an empty list means no limit. */
export type Filters = {search: string; state: string} & Record<FilterKey, string[]>;
export type ActiveFilter = {key: FilterKey | 'state'; value: string};
/** Filter value for contracts without the label; no real label contains a line break. */
export const unassigned = '\n';

export const noFilters = (): Filters => ({search: '', state: 'current', category: [], profile: [], paymentMethod: [], provider: [], tag: []});

/** Every single limit besides the search. */
export function activeFilters(filters: Filters): ActiveFilter[] {
  const state = filters.state === noFilters().state ? [] : [{key: 'state' as const, value: filters.state}];
  return [...state, ...filterKeys.flatMap(key => filters[key].map(value => ({key, value})))];
}

export function withoutFilter(filters: Filters, {key, value}: ActiveFilter): Filters {
  return key === 'state' ? {...filters, state: noFilters().state} : {...filters, [key]: filters[key].filter(v => v !== value)};
}

/** Follows a renamed or deleted entry, otherwise its filter would hide every contract. */
export function replaceFilter(filters: Filters, kind: FilterKey, from: string, to: string): Filters {
  return {...filters, [kind]: [...new Set(filters[kind].map(v => v === from ? to : v))].filter(Boolean)};
}

/** All managed entries of a kind, also unused ones. */
export function namesOf(entries: Entry[], kind: FilterKey): string[] {
  return entries.filter(e => e.kind === kind).map(e => e.name).sort(compareNames);
}

export const planOf = (card: Card) => [card.provider, card.tier].filter(Boolean).join(' · ');

const valuesOf = (card: Card, key: FilterKey): string[] => key === 'tag' ? card.tags : [card[key]].filter(Boolean);

/** Labels in use, for filters. */
export function labelsOf(cards: Card[], key: FilterKey): string[] {
  return [...new Set(cards.flatMap(c => valuesOf(c, key)))].sort(compareNames);
}

function matchesState(card: Card, state: string): boolean {
  if (state === 'all') return true;
  if (state === 'open') return card.open.length > 0;
  if (state === 'cancelled') return card.cancellation !== null && card.state !== 'ended';
  return state === 'current' ? card.state !== 'ended' : card.state === state;
}

/** `displayed` adds texts that depend on the language, such as prices and dates. */
export function filterCards(cards: Card[], filters: Filters, displayed: (card: Card) => string[] = () => []): Card[] {
  const words = filters.search.toLocaleLowerCase().split(/\s+/).filter(Boolean);
  return cards.filter(card => {
    const haystack = [card.name, card.provider, card.category, card.profile, card.paymentMethod, card.tier ?? '', ...card.tags, ...displayed(card)].join(' ').toLocaleLowerCase();
    return matchesState(card, filters.state)
      && words.every(word => haystack.includes(word))
      && filterKeys.every(key => !filters[key].length || (valuesOf(card, key).length ? valuesOf(card, key) : [unassigned]).some(v => filters[key].includes(v)));
  });
}

/** Missing values stay at the end in both directions. Prices compare per year and only within a currency, `priced` may convert them. */
export function sortCards(cards: Card[], by: Sorting, descending: boolean, priced: (card: Card) => Card = card => card): Card[] {
  const value = (c: Card): string | number | null => by === 'price' ? priced(c).yearlyMinor : c[by] || null;
  return cards.toSorted((a, b) => {
    const [x, y] = [value(a), value(b)];
    if (x === null || y === null) return x === y ? compareNames(a.name, b.name) : x === null ? 1 : -1;
    const currency = by === 'price' ? (priced(a).currency ?? '').localeCompare(priced(b).currency ?? '') : 0;
    if (currency) return currency;
    const order = typeof x === 'number' && typeof y === 'number' ? x - y : compareNames(String(x), String(y));
    return (descending ? -order : order) || compareNames(a.name, b.name);
  });
}

export type Total = {currency: string; yearly: number};
/** One sum per currency. */
export function totals(cards: Card[]): Total[] {
  const sums = new Map<string, number>();
  for (const {yearlyMinor, currency} of cards) {
    if (yearlyMinor !== null && currency) sums.set(currency, (sums.get(currency) ?? 0) + yearlyMinor);
  }
  return [...sums].map(([currency, yearly]) => ({currency, yearly})).sort((a, b) => a.currency.localeCompare(b.currency));
}

export type Share = {label: string; yearly: number; percent: number};
export function shares(cards: Card[], currency: string, by: Grouping): Share[] {
  const relevant = cards.filter(c => c.currency === currency && c.yearlyMinor !== null);
  const total = totals(relevant)[0]?.yearly ?? 0;
  return [...Map.groupBy(relevant, c => c[by])]
    .map(([label, group]) => {
      const yearly = totals(group)[0].yearly;
      return {label, yearly, percent: total ? yearly / total * 100 : 0};
    })
    .sort((a, b) => b.yearly - a.yearly);
}
