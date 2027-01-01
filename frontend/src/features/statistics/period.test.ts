import {expect, test} from 'vitest';
import {addMonths} from '../../lib/months';
import {choose, monthsBetween, periodLabel, step, tick} from './period';

test('months cross the turn of the year', () => {
  expect(monthsBetween('2026-11', '2027-02')).toEqual(['2026-11', '2026-12', '2027-01', '2027-02']);
  expect(addMonths('2026-01', -1)).toBe('2025-12');
});

test.each([
  ['next', '2026-12', '2027-11'], ['last', '2026-01', '2026-12'], ['month', '2026-12', '2026-12'], ['quarter', '2026-10', '2026-12'], ['year', '2026-01', '2026-12'],
] as const)('%s in December 2026 runs from %s to %s', (preset, from, to) => {
  expect(choose(preset, '2026-12')).toEqual({preset, from, to});
});

test('calendar periods can be stepped through', () => {
  expect(step(choose('quarter', '2026-12'), 1)).toEqual({preset: 'quarter', from: '2027-01', to: '2027-03'});
  expect(step(choose('year', '2026-12'), -1)).toEqual({preset: 'year', from: '2025-01', to: '2025-12'});
  expect(step(choose('next', '2026-12'), 1)).toBeNull();
});

test('labels name the period in the chosen language', () => {
  expect(periodLabel(choose('quarter', '2026-12'), 'de')).toBe('4. Quartal 2026');
  expect(periodLabel(choose('quarter', '2026-12'), 'en')).toBe('Q4 2026');
  expect(periodLabel(choose('year', '2026-12'), 'de')).toBe('2026');
  expect(periodLabel({preset: 'custom', from: '2026-11', to: '2027-02'}, 'de')).toBe('November 2026 – Februar 2027');
});

test('long periods only mark the beginning of a year', () => {
  expect(['2026-12', '2027-01'].map(month => tick(month, 60, 'de'))).toEqual(['', '2027']);
  expect(tick('2026-12', 12, 'de')).toBe('D');
});
