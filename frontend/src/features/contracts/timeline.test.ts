import {expect, it} from 'vitest';
import type {Terms} from '../../lib/api/types';
import {timeline} from './timeline';

const month = {count: 1, unit: 'month'} as const;
const terms = (from: string, minor: number, more: Partial<Terms> = {}): Terms => ({
  from, minor, until: null, every: month, provider: '', currency: 'EUR', tier: '', description: '', decision: null, billingFrom: null, billingEvery: null, ...more,
});

it('shows each price until the next change and the current one until today', () => {
  const result = timeline({ends: null, terms: [terms('2026-01-01', 1000), terms('2026-01-11', 1200), terms('2026-01-31', 900), terms('2026-03-01', 2000)]}, '2026-02-05');
  expect(result.map(s => [s.terms.minor, s.days, s.trend])).toEqual([[1000, 10, 'start'], [1200, 20, 'up'], [900, 5, 'down']]);
  expect(result[1].change).toBeCloseTo(.2);
});

it('compares different cycles per year and leaves other currencies alone', () => {
  const year = {count: 1, unit: 'year'} as const;
  const result = timeline({ends: null, terms: [terms('2025-01-01', 1000), terms('2025-02-01', 12000, {every: year}), terms('2025-03-01', 500, {currency: 'USD'})]}, '2026-01-01');
  expect(result.map(s => s.trend)).toEqual(['start', 'same', 'same']);
  expect(result[2].change).toBeNull();
});

it('stops at the end of the contract and is empty before the start', () => {
  expect(timeline({ends: '2026-01-05', terms: [terms('2026-01-01', 1000)]}, '2026-02-01')[0].days).toBe(4);
  expect(timeline({ends: null, terms: [terms('2026-03-01', 1000)]}, '2026-02-01')).toEqual([]);
});
