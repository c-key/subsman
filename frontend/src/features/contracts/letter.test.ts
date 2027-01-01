import {expect, it} from 'vitest';
import type {Terms} from '../../lib/api/types';
import {letterFor} from './letter';

const words = {letterSubject: 'Kündigung {name}', letterBody: '{name} endet {when}.', letterDate: 'zum {date}', letterNextDate: 'bald'};
const terms = (from: string, provider: string) => ({from, provider}) as Terms;
const contract = {name: 'Mobil', earliestEnd: '2026-05-31', terms: [terms('2025-01-01', 'Alt'), terms('2026-01-01', 'Neu'), terms('2027-01-01', 'Später')]};
const write = (data: Partial<typeof contract> | {earliestEnd: null}, today = '2026-03-01') => letterFor({...contract, ...data}, today, words, day => `<${day}>`);

it('addresses the current provider and names the earliest end', () => {
  expect(write({})).toEqual({recipient: 'Neu', subject: 'Kündigung Mobil', body: 'Mobil endet zum <2026-05-31>.'});
});
it('asks for the next possible day if no notice period is known', () => {
  expect(write({earliestEnd: null}).body).toBe('Mobil endet bald.');
});
it('uses the first provider before the contract begins', () => {
  expect(write({}, '2024-01-01').recipient).toBe('Alt');
});
