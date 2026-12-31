import type {Card, Costs, Overview, Rates} from './api/types';
import {fractionDigits} from './money';

/** Currency all other rates refer to, itself not part of them. */
const base = 'EUR';
/** Currency of all sums and the rates that lead there. */
export type Target = {currency: string; rates: Rates};

const known = (currency: string, {rates}: Rates) => currency === base || currency in rates;

export function targetOf({currency, rates}: Pick<Overview, 'currency' | 'rates'>): Target | null {
  return currency && rates && known(currency, rates) ? {currency, rates} : null;
}
export function currenciesOf({rates}: Rates): string[] {
  return [base, ...Object.keys(rates)].sort();
}

/** Rates of the day apply where they exist, otherwise the latest ones. A currency without a current rate keeps its amount. */
function convert(minor: number, from: string, {currency, rates}: Target, ofDay: Record<string, string> = {}): {minor: number; currency: string} {
  if (from === currency || !known(from, rates)) return {minor, currency: from};
  const rate = (name: string) => name === base ? 1 : Number(ofDay[name] ?? rates.rates[name]);
  const amount = minor / 10 ** fractionDigits(from) / rate(from) * rate(currency);
  return {minor: Math.round(amount * 10 ** fractionDigits(currency)), currency};
}

export function convertCard(card: Card, target: Target | null): Card {
  if (!target || !card.currency) return card;
  const amount = (minor: number | null) => minor === null || !card.currency ? null : convert(minor, card.currency, target).minor;
  return {...card, minor: amount(card.minor), yearlyMinor: amount(card.yearlyMinor), currency: convert(0, card.currency, target).currency};
}

/** Costs added up per month, contract and currency. */
export interface MonthlyCosts {
  from: string; to: string;
  payments: {id: string; month: string; currency: string; minor: number}[];
  trend: {month: string; currency: string; yearlyMinor: number}[];
}
/** Each amount uses the rates of its own day. Without a target nothing is converted. */
export function monthlyCosts({from, to, payments: paid, trend: running, rates}: Costs, target: Target | null): MonthlyCosts {
  const converted = (minor: number, currency: string, day: string) => target ? convert(minor, currency, target, rates[day]) : {minor, currency};
  const payments = new Map<string, MonthlyCosts['payments'][number]>();
  for (const {id, day, ...price} of paid) {
    const {minor, currency} = converted(price.minor, price.currency, day);
    const month = day.slice(0, 7);
    const key = [id, month, currency].join();
    payments.set(key, {id, month, currency, minor: minor + (payments.get(key)?.minor ?? 0)});
  }
  const trend = new Map<string, MonthlyCosts['trend'][number]>();
  for (const {day, yearlyMinor, ...price} of running) {
    const {minor, currency} = converted(yearlyMinor, price.currency, day);
    const month = day.slice(0, 7);
    const key = month + currency;
    trend.set(key, {month, currency, yearlyMinor: minor + (trend.get(key)?.yearlyMinor ?? 0)});
  }
  return {from, to, payments: [...payments.values()], trend: [...trend.values()]};
}
