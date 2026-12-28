import {expect, test} from 'vitest';
import type {Card, Costs} from '../../lib/api/types';
import {axisMax, columns, monthlyTrend, months, series, usage} from './costs';

const card = (id: string, category: string, yearlyMinor: number | null, currency = 'EUR') => ({id, category, yearlyMinor, currency}) as Card;
const paid = (id: string, month: string, minor: number, currency = 'EUR') => ({id, month, minor, currency});

test('months cross the turn of the year', () => {
  expect(months('2026-12-28', -1, 2)).toEqual(['2026-11', '2026-12', '2027-01', '2027-02']);
});

test('series put running costs first and include contracts that only have payments', () => {
  const cards = [card('a', 'Medien', 1200), card('b', 'Wohnen', 9000), card('c', 'Früher', null), card('d', 'Fremd', 5000, 'USD')];
  const costs: Costs = {payments: [paid('c', '2026-01', 99_999), paid('a', '2026-01', 100)], trend: []};
  expect(series(cards, costs, 'EUR', 'category').map(s => s.labels)).toEqual([['Wohnen'], ['Medien'], ['Früher']]);
});

test('many labels share the last colour', () => {
  const cards = Array.from({length: 10}, (_, i) => card(String(i), `K${i}`, 1000 - i));
  const groups = series(cards, null, 'EUR', 'category');
  expect(groups).toHaveLength(8);
  expect(groups[7]).toEqual({labels: ['K7', 'K8', 'K9'], color: 7, rest: true});
  expect(series(cards.slice(0, 8), null, 'EUR', 'category').every(s => !s.rest)).toBe(true);
});

test('columns add the payments of a month per series and keep empty months', () => {
  const cards = [card('a', 'Medien', 1200), card('b', 'Medien', 600), card('c', 'Wohnen', 9000)];
  const costs: Costs = {payments: [paid('a', '2026-01', 100), paid('b', '2026-01', 50), paid('c', '2026-01', 750), paid('a', '2026-01', 7, 'USD')], trend: []};
  expect(columns(['2026-01', '2026-02'], cards, costs, 'EUR', 'category', series(cards, costs, 'EUR', 'category'))).toEqual([
    {month: '2026-01', minor: 900, parts: [{color: 0, minor: 750}, {color: 1, minor: 150}]},
    {month: '2026-02', minor: 0, parts: []},
  ]);
});

test('the trend is a monthly value and 0 without contracts', () => {
  const costs: Costs = {payments: [], trend: [{month: '2026-02', currency: 'EUR', yearlyMinor: 1200}, {month: '2026-01', currency: 'USD', yearlyMinor: 60}]};
  expect(monthlyTrend(['2026-01', '2026-02'], costs, 'EUR')).toEqual([0, 100]);
});

test.each([[0, 1], [1, 1], [101, 200], [2400, 2500], [5001, 10_000], [10_000, 10_000]])('axis for %i ends at %i', (value, max) => {
  expect(axisMax(value)).toBe(max);
});

test('budgets compare with the monthly cost of their currency and category', () => {
  const cards = [card('a', 'Medien', 12_000), card('b', 'Wohnen', 120_000), card('c', 'Medien', 60_000, 'USD'), card('d', 'Medien', null)];
  const budgets = [{category: '', currency: 'EUR', minor: 10_000}, {category: 'Medien', currency: 'EUR', minor: 2000}, {category: '', currency: 'CHF', minor: 500}];
  expect(usage(budgets, cards).map(u => [u.used, u.percent])).toEqual([[11_000, 110], [1000, 50], [0, 0]]);
});
