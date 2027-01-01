import {expect, test} from 'vitest';
import {byDay, byUrgency, tone, weekdays, weeksOf} from './month';

test('a month is shown in whole weeks from Monday', () => {
  const weeks = weeksOf('2026-12');
  expect(weeks).toHaveLength(5);
  expect([weeks[0][0], weeks[4][6]]).toEqual(['2026-11-30', '2027-01-03']);
  expect(weeks.every(week => week.length === 7)).toBe(true);
});

test('short and long months have four to six weeks', () => {
  expect(weeksOf('2021-02')).toHaveLength(4);
  expect(weeksOf('2021-02')[0][0]).toBe('2021-02-01');
  expect(weeksOf('2026-03')).toHaveLength(6);
  expect(weeksOf('2026-03')[0][0]).toBe('2026-02-23');
});

test('weekdays start with Monday in both languages', () => {
  expect([weekdays('de')[0].long, weekdays('de')[6].long]).toEqual(['Montag', 'Sonntag']);
  expect(weekdays('en')[0].short).toBe('Mon');
});

test('events are grouped by day in their order', () => {
  const days = byDay([{date: '2026-12-01', name: 'A'}, {date: '2026-12-01', name: 'B'}, {date: '2026-12-02', name: 'C'}]);
  expect(days.get('2026-12-01')?.map(event => event.name)).toEqual(['A', 'B']);
  expect(days.get('2026-12-03')).toBeUndefined();
});

test('deadlines differ from payments and changes', () => {
  expect(['Zahlung', 'Kündigungsfrist', 'Entscheidungsfrist', 'Verlängerung', 'Tarifänderung'].map(tone)).toEqual(['payment', 'deadline', 'deadline', 'change', 'change']);
});

test('open payments and deadlines come first within a day', () => {
  const event = (kind: string, state: string | null = null) => ({kind, state});
  const sorted = byUrgency([event('Zahlung', 'paid'), event('Zahlung'), event('Verlängerung'), event('Kündigungsfrist'), event('Zahlung', 'open')]);
  expect(sorted.map(({kind, state}) => state ?? kind)).toEqual(['open', 'Kündigungsfrist', 'Verlängerung', 'paid', 'Zahlung']);
});
