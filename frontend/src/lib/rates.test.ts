import {expect, test} from 'vitest';
import type {Card, Costs, Rates} from './api/types';
import {convertCard, currenciesOf, monthlyCosts, targetOf} from './rates';

const rates: Rates = {day: '2026-03-13', rates: {USD: '1.25', JPY: '160', CHF: '0.9'}};
const card = (minor: number | null, currency: string | null, yearlyMinor = minor) => ({id: 'a', minor, currency, yearlyMinor}) as Card;
const converted = (minor: number, from: string, to: string) => {
  const {yearlyMinor, currency} = convertCard(card(minor, from), targetOf({currency: to, rates}));
  return [yearlyMinor, currency];
};

test.each([
  [1250, 'USD', 'EUR', 1000], [1000, 'EUR', 'USD', 1250], [1250, 'USD', 'CHF', 900], [1600, 'JPY', 'EUR', 1000], [1000, 'EUR', 'JPY', 1600], [999, 'EUR', 'EUR', 999], [100, 'CHF', 'EUR', 111],
])('%i %s in %s is %i', (minor, from, to, expected) => {
  expect(converted(minor, from, to)).toEqual([expected, to]);
});

test('without a current rate the amount stays in its currency', () => {
  expect(converted(500, 'RUB', 'EUR')).toEqual([500, 'RUB']);
  expect(targetOf({currency: 'RUB', rates})).toBeNull();
  expect(targetOf({currency: '', rates})).toBeNull();
  expect(targetOf({currency: 'EUR', rates: null})).toBeNull();
  expect(convertCard(card(500, 'USD'), null)).toEqual(card(500, 'USD'));
});

test('contracts without price or recurring cost stay without', () => {
  const target = targetOf({currency: 'EUR', rates});
  expect(convertCard(card(null, null), target)).toEqual(card(null, null));
  expect(convertCard({...card(1250, 'USD'), yearlyMinor: null}, target)).toMatchObject({minor: 1000, yearlyMinor: null, currency: 'EUR'});
});

test('each payment uses the rates of its day and a month forms one row per currency', () => {
  const costs: Costs = {
    from: '2026-01', to: '2026-04', rates: {'2026-01-05': {USD: '1.00'}, '2026-01-20': {USD: '2.00'}},
    payments: [
      {id: 'a', day: '2026-01-05', currency: 'USD', minor: 1000}, {id: 'a', day: '2026-01-20', currency: 'USD', minor: 1000}, {id: 'a', day: '2026-01-20', currency: 'EUR', minor: 1},
      {id: 'b', day: '2026-01-05', currency: 'RUB', minor: 7}, {id: 'a', day: '2026-04-05', currency: 'USD', minor: 1000},
    ],
    trend: [{day: '2026-01-05', currency: 'EUR', yearlyMinor: 100}, {day: '2026-01-20', currency: 'USD', yearlyMinor: 200}, {day: '2026-04-20', currency: 'USD', yearlyMinor: 200}],
  };
  const {payments, trend} = monthlyCosts(costs, targetOf({currency: 'EUR', rates}));
  expect(payments).toEqual([
    {id: 'a', month: '2026-01', currency: 'EUR', minor: 1501}, {id: 'b', month: '2026-01', currency: 'RUB', minor: 7}, {id: 'a', month: '2026-04', currency: 'EUR', minor: 800},
  ]);
  expect(trend).toEqual([{month: '2026-01', currency: 'EUR', yearlyMinor: 200}, {month: '2026-04', currency: 'EUR', yearlyMinor: 160}]);

  const separate = monthlyCosts(costs, null);
  expect(separate.payments[0]).toEqual({id: 'a', month: '2026-01', currency: 'USD', minor: 2000});
  expect(separate.trend).toHaveLength(3);
});

test('the euro is offered although it has no rate', () => {
  expect(currenciesOf(rates)).toEqual(['CHF', 'EUR', 'JPY', 'USD']);
});
