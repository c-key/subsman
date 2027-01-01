import {expect, it} from 'vitest';
import {groupEvents} from './groups';

it('groups events at the 30 and 90 day limits', () => {
  const event = (date: string) => ({id: '', key: date, name: '', kind: 'Zahlung', date});
  const groups = groupEvents(['2026-01-01', '2026-01-31', '2026-02-01', '2026-04-01', '2026-04-02'].map(event), '2026-01-01');
  expect(Object.values(groups).map(list => list.map(e => e.date))).toEqual([
    ['2026-01-01', '2026-01-31'], ['2026-02-01', '2026-04-01'], ['2026-04-02'],
  ]);
});
