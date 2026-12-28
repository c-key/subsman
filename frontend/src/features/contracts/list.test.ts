import {expect, it} from 'vitest';
import type {Card} from '../../lib/api/types';
import {filterCards, noFilters, shares, sortCards, totals, unassigned} from './list';

const card = (data: Partial<Card>): Card => ({
  id: data.name ?? '', revision: 1, name: '', state: 'active', start: '2026-01-01', ends: null, provider: '', category: '', profile: '',
  paymentMethod: '', color: '#445577', minor: 100, currency: 'EUR', tier: '', paymentEvery: null, nextPayment: null, nextDeadline: null,
  nextRenewal: null, yearlyMinor: 1200, open: [], ...data,
});
const cards = [
  card({name: 'Musik', category: 'Medien', yearlyMinor: 12000, nextPayment: '2026-02-01', provider: 'Klang AG'}),
  card({name: 'Hosting', category: 'Technik', yearlyMinor: 3000, currency: 'USD', nextPayment: '2026-01-15'}),
  card({name: 'Alt', state: 'ended', yearlyMinor: null, minor: null, currency: null}),
  card({name: 'Video', category: 'Medien', yearlyMinor: 4000, open: [{due: '2026-01-01', minor: 1, currency: 'EUR'}]}),
  card({name: 'Zeitung', yearlyMinor: null, state: 'suspended'}),
];
const names = (list: Card[]) => list.map(c => c.name);

it('hides ended contracts by default and filters by words and labels', () => {
  expect(names(filterCards(cards, noFilters()))).toEqual(['Musik', 'Hosting', 'Video', 'Zeitung']);
  expect(names(filterCards(cards, {...noFilters(), search: 'KLANG mus'}))).toEqual(['Musik']);
  expect(names(filterCards(cards, {...noFilters(), state: 'open'}))).toEqual(['Video']);
  expect(names(filterCards(cards, {...noFilters(), category: 'Medien'}))).toEqual(['Musik', 'Video']);
  expect(names(filterCards(cards, {...noFilters(), state: 'all', category: unassigned}))).toEqual(['Alt', 'Zeitung']);
});

it('searches labels and the displayed texts together', () => {
  const displayed = (c: Card) => c.name === 'Musik' ? ['1.234,50 €', '1234,50', '01.02.2026'] : [];
  const found = (search: string) => names(filterCards(cards, {...noFilters(), search}, displayed));
  expect(found('1.234,50 €')).toEqual(['Musik']);
  expect(found('1234,5')).toEqual(['Musik']);
  expect(found('medien 02.2026')).toEqual(['Musik']);
  expect(found('technik 02.2026')).toEqual([]);
});

it('keeps missing values last in both directions', () => {
  expect(names(sortCards(cards, 'nextPayment', false))).toEqual(['Hosting', 'Musik', 'Alt', 'Video', 'Zeitung']);
  expect(names(sortCards(cards, 'nextPayment', true))).toEqual(['Musik', 'Hosting', 'Alt', 'Video', 'Zeitung']);
});

it('compares prices only within a currency', () => {
  expect(names(sortCards(cards, 'price', true))).toEqual(['Musik', 'Video', 'Hosting', 'Alt', 'Zeitung']);
});

it('never mixes currencies in sums', () => {
  expect(totals(cards)).toEqual([{currency: 'EUR', yearly: 16000}, {currency: 'USD', yearly: 3000}]);
  expect(shares(cards, 'EUR', 'category')).toEqual([{label: 'Medien', yearly: 16000, percent: 100}]);
});
