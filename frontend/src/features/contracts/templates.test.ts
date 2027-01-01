import {expect, it} from 'vitest';
import {contractPayload, termsPayload} from './drafts';
import {addCycle, commonTemplates, templateDraft} from './templates';

it('adds cycles and stays within the month', () => {
  expect(addCycle('2026-01-31', {count: 1, unit: 'month'})).toBe('2026-02-28');
  expect(addCycle('2024-02-29', {count: 1, unit: 'year'})).toBe('2025-02-28');
  expect(addCycle('2026-11-15', {count: 24, unit: 'month'})).toBe('2028-11-15');
  expect(addCycle('2026-12-31', {count: 1, unit: 'day'})).toBe('2027-01-01');
  expect(addCycle('2026-12-31', {count: 2, unit: 'week'})).toBe('2027-01-14');
});
it('starts a contract from an own template', () => {
  const draft = templateDraft({
    name: 'Strom', paymentEvery: {count: 1, unit: 'month'}, renewalEvery: {count: 1, unit: 'year'}, notice: {count: 1, unit: 'month'},
    tags: ['Haus'], minor: 4550, currency: 'CHF', provider: 'Stadtwerke', leadDays: [30, 7],
  }, '2026-03-01', 'de');
  expect(draft).toMatchObject({name: 'Strom', start: '2026-03-01', payment: '2026-03-01', renewal: '2027-03-01', tags: ['Haus'], leadDays: [30, 7]});
  expect(termsPayload(draft.terms)).toMatchObject({minor: 4550, currency: 'CHF', provider: 'Stadtwerke'});
  expect(draft).not.toHaveProperty('minor');
});
it('leaves out days that the template does not know', () => {
  const draft = templateDraft({name: 'A', paymentEvery: null, renewalEvery: null, notice: null}, '2026-03-01', 'de');
  expect(draft).toMatchObject({payment: null, renewal: null});
});
it('offers typical contracts in both languages without a price', () => {
  expect(commonTemplates('de')).toHaveLength(commonTemplates('en').length);
  const phone = commonTemplates('de').find(t => t.name === 'Mobilfunk');
  const draft = templateDraft(phone!, '2026-03-01', 'de');
  expect(draft).toMatchObject({renewal: '2028-03-01', renewalEvery: {count: 1, unit: 'month'}, category: 'Telefon und Internet', terms: {amount: '', currency: 'EUR'}});
  expect(contractPayload(draft)).not.toHaveProperty('term');
});
