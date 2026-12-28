import {expect, it} from 'vitest';
import type {Contract, Terms} from '../../lib/api/types';
import {changeDraft, cloneDraft, contractPayload, emptyContract, termsPayload} from './drafts';

const terms = (from: string, provider: string, minor: number): Terms => ({
  from, provider, minor, until: null, every: {count: 1, unit: 'month'}, currency: 'EUR', tier: '', description: '', decision: null, billingFrom: null, billingEvery: null,
});
const contract: Contract = {
  ...emptyContract('2025-01-01'), id: 'a', revision: 3, name: 'Strom', state: 'active', suspendedOn: null, nextPayment: null, nextDeadline: null, nextRenewal: null,
  terms: [terms('2025-01-01', 'Alt', 1000), terms('2026-01-01', 'Neu', 1250), terms('2027-01-01', 'Später', 1500)], open: [], payments: [],
};

it('clones the terms valid today', () => {
  const draft = cloneDraft(contract, '2026-06-01', '(Kopie)', 'de');
  expect(draft).toMatchObject({name: 'Strom (Kopie)', trackedFrom: '2026-06-01', terms: {provider: 'Neu', amount: '12,50', from: '2025-01-01', correction: false}});
});
it('asks for date and price of a change but keeps the current plan', () => {
  expect(changeDraft(contract, '2026-06-01')).toMatchObject({provider: 'Neu', from: '', amount: '', correction: false});
});
it('sends minor units and upper case currencies, or nothing for an unreadable amount', () => {
  const draft = changeDraft(contract, '2026-06-01');
  expect(termsPayload({...draft, amount: '9,99', currency: 'usd'})).toMatchObject({minor: 999, currency: 'USD'});
  expect(termsPayload({...draft, amount: 'zehn'})).toBeNull();
});
it('drops cycles without their date', () => {
  const draft = {...emptyContract('2026-01-01'), payment: '', renewalEvery: {count: 1, unit: 'year' as const}, notice: {count: 1, unit: 'month' as const}};
  expect(contractPayload(draft)).toMatchObject({paymentEvery: null, renewalEvery: null, notice: null});
});
