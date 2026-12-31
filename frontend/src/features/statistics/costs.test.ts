import {expect, test} from 'vitest';
import type {Card} from '../../lib/api/types';
import type {MonthlyCosts} from '../../lib/rates';
import {arc, axisMax, columns, monthlyTrend, series, slicesOf, sumParts, usage} from './costs';

const card = (id: string, category: string, yearlyMinor: number | null, currency = 'EUR') => ({id, category, yearlyMinor, currency}) as Card;
const paid = (id: string, month: string, minor: number, currency = 'EUR') => ({id, month, minor, currency});

test('series put running costs first and include contracts that only have payments', () => {
  const cards = [card('a', 'Medien', 1200), card('b', 'Wohnen', 9000), card('c', 'Früher', null), card('d', 'Fremd', 5000, 'USD')];
  const costs: MonthlyCosts = {from: '2026-01', to: '2026-02', payments: [paid('c', '2026-01', 99_999), paid('a', '2026-01', 100)], trend: []};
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
  const costs: MonthlyCosts = {from: '2026-01', to: '2026-02', payments: [paid('a', '2026-01', 100), paid('b', '2026-01', 50), paid('c', '2026-01', 750), paid('a', '2026-01', 7, 'USD')], trend: []};
  expect(columns(['2026-01', '2026-02'], cards, costs, 'EUR', 'category', series(cards, costs, 'EUR', 'category'))).toEqual([
    {month: '2026-01', minor: 900, parts: [{color: 0, minor: 750}, {color: 1, minor: 150}]},
    {month: '2026-02', minor: 0, parts: []},
  ]);
});

test('the summary adds all months per series, the largest first', () => {
  const data = [{month: '2026-01', minor: 30, parts: [{color: 0, minor: 10}, {color: 1, minor: 20}]}, {month: '2026-02', minor: 5, parts: [{color: 0, minor: 5}]}];
  expect(sumParts(data)).toEqual([{color: 1, minor: 20}, {color: 0, minor: 15}]);
  expect(slicesOf([{color: 7, minor: 25}, {color: 0, minor: 50}, {color: 7, minor: 25}])).toEqual([{color: 0, minor: 50, percent: 50}, {color: 7, minor: 50, percent: 50}]);
});

test('a ring segment starts at the top and may fill the whole ring', () => {
  expect(arc(0, 50)).toBe('M21.000 5.100A15.9 15.9 0 0 1 36.900 21.000A15.9 15.9 0 0 1 21.000 36.900');
  expect(arc(0, 100)).toBe('M21.000 5.100A15.9 15.9 0 0 1 21.000 36.900A15.9 15.9 0 0 1 21.000 5.100');
});

test('the trend is a monthly value and 0 without contracts', () => {
  const costs: MonthlyCosts = {from: '2026-01', to: '2026-02', payments: [], trend: [{month: '2026-02', currency: 'EUR', yearlyMinor: 1200}, {month: '2026-01', currency: 'USD', yearlyMinor: 60}]};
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
