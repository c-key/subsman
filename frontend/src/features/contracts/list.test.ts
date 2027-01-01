import {expect, it} from 'vitest';
import type {Card} from '../../lib/api/types';
import {activeFilters, filterCards, labelsOf, noFilters, replaceFilter, shares, sortCards, totals, unassigned, withoutFilter} from './list';

const card = (data: Partial<Card>): Card => ({
  id: data.name ?? '', revision: 1, name: '', state: 'active', start: '2026-01-01', ends: null, cancellation: null, provider: '', category: '', profile: '',
  paymentMethod: '', color: '#445577', tags: [], minor: 100, currency: 'EUR', tier: '', paymentEvery: null, nextPayment: null, nextDeadline: null,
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
  expect(names(filterCards([...cards, card({name: 'Weg', cancellation: 'sent'}), card({name: 'Vorbei', cancellation: 'confirmed', state: 'ended'})], {...noFilters(), state: 'cancelled'}))).toEqual(['Weg']);
  expect(names(filterCards(cards, {...noFilters(), category: ['Medien']}))).toEqual(['Musik', 'Video']);
  expect(names(filterCards(cards, {...noFilters(), state: 'all', category: [unassigned]}))).toEqual(['Alt', 'Zeitung']);
});

it('combines several values as alternatives and several fields as conditions', () => {
  const found = (filters: Partial<ReturnType<typeof noFilters>>) => names(filterCards(cards, {...noFilters(), ...filters}));
  expect(found({category: ['Medien', 'Technik']})).toEqual(['Musik', 'Hosting', 'Video']);
  expect(found({category: ['Technik', unassigned]})).toEqual(['Hosting', 'Zeitung']);
  expect(found({category: ['Medien', 'Technik'], provider: ['Klang AG']})).toEqual(['Musik']);
});

it('lists, removes and renames single filters', () => {
  const filters = {...noFilters(), search: 'a', state: 'open', category: ['Medien', 'Technik'], provider: [unassigned]};
  expect(activeFilters(noFilters())).toEqual([]);
  expect(activeFilters(filters)).toEqual([{key: 'state', value: 'open'}, {key: 'category', value: 'Medien'}, {key: 'category', value: 'Technik'}, {key: 'provider', value: unassigned}]);
  expect(withoutFilter(filters, {key: 'category', value: 'Medien'}).category).toEqual(['Technik']);
  expect(withoutFilter(filters, {key: 'state', value: 'open'}).state).toBe('current');
  expect(replaceFilter(filters, 'category', 'Medien', 'Technik').category).toEqual(['Technik']);
  expect(replaceFilter(filters, 'category', 'Medien', '').category).toEqual(['Technik']);
});

it('finds contracts by any of their tags', () => {
  const tagged = [card({name: 'A', tags: ['Arbeit', 'Urlaub']}), card({name: 'B', tags: ['Haus']}), card({name: 'C'})];
  const found = (filters: Partial<ReturnType<typeof noFilters>>) => names(filterCards(tagged, {...noFilters(), ...filters}));
  expect(labelsOf(tagged, 'tag')).toEqual(['Arbeit', 'Haus', 'Urlaub']);
  expect(found({tag: ['Urlaub', 'Haus']})).toEqual(['A', 'B']);
  expect(found({tag: [unassigned]})).toEqual(['C']);
  expect(found({search: 'urlaub'})).toEqual(['A']);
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
