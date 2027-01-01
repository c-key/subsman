import {expect, it} from 'vitest';
import type {Terms} from '../../lib/api/types';
import {areaKeys, changeArea, guessArea, letterFor, sentencesOf, toggleSentence, type Area, type Sentence} from './letter';
import {commonTemplates} from './templates';

const sentences = Object.fromEntries(areaKeys.flatMap(sentencesOf).map(key => [key, {text: `Satz ${key}.`}])) as Record<Sentence, {text: string}>;
const words = {
  letterSubject: 'Kündigung {name}', letterGreeting: 'Hallo,', letterOpening: '{what} {name} endet {when}.', letterConfirm: 'Bitte bestätigen.', letterClosing: 'Gruß',
  letterDate: 'zum {date}', letterNextDate: 'bald', letterAreas: Object.fromEntries(areaKeys.map(key => [key, {what: `<${key}>`}])) as Record<Area, {what: string}>, letterSentences: sentences,
};
const terms = (from: string, provider: string) => ({from, provider}) as Terms;
const contract = {name: 'Mobil', category: '', earliestEnd: '2026-05-31' as string | null, terms: [terms('2025-01-01', 'Alt'), terms('2026-01-01', 'Neu'), terms('2027-01-01', 'Später')]};
const date = (day: string) => `<${day}>`;
const write = (data: Partial<typeof contract>, area: Area = 'general', today = '2026-03-01') => letterFor({...contract, ...data}, area, today, words, date);

it('addresses the current provider and names the earliest end', () => {
  expect(write({})).toEqual({recipient: 'Neu', subject: 'Kündigung Mobil', body: 'Hallo,\n\n<general> Mobil endet zum <2026-05-31>.\n\nBitte bestätigen.\n\nGruß'});
});
it('asks for the next possible day if no notice period is known', () => {
  expect(write({earliestEnd: null}).body).toContain('Mobil endet bald.');
});
it('uses the first provider before the contract begins', () => {
  expect(write({}, 'general', '2024-01-01').recipient).toBe('Alt');
});
it('asks energy suppliers for the final bill', () => {
  for (const area of areaKeys) expect(write({}, area).body.includes('Satz finalBill.'), area).toBe(area === 'electricity' || area === 'gas');
});
it('recognises the kind of contract by name, then by category', () => {
  expect(commonTemplates('de').map(t => [t.name, guessArea({name: t.name, category: t.category ?? ''})])).toEqual([
    ['Domain und Webhosting', 'internet'], ['Fitnessstudio', 'membership'], ['Gas', 'gas'], ['Internet', 'internet'], ['Kfz-Versicherung', 'car'], ['Mobilfunk', 'mobile'],
    ['Rundfunkbeitrag', 'general'], ['Software-Abo', 'general'], ['Streaming', 'media'], ['Strom', 'electricity'], ['Vereinsmitgliedschaft', 'membership'],
    ['Versicherung', 'insurance'], ['Zeitung', 'press'],
  ]);
  expect(guessArea({name: 'Las Vegas Reise', category: ''})).toBe('general');
  expect(guessArea({name: 'Haus', category: 'Strom'})).toBe('electricity');
});
it('adds a sentence before the closing words and removes it again', () => {
  const {body} = write({});
  const added = toggleSentence(body, 'Kosten $& bleiben.', 'Gruß');
  expect(added).toMatch(/Bitte bestätigen\.\n\nKosten \$& bleiben\.\n\nGruß$/);
  expect(toggleSentence(added, 'Kosten $& bleiben.', 'Gruß')).toBe(body);
});
it('adds a sentence at the end if the closing words are gone', () => {
  expect(toggleSentence('Text', 'Satz.', 'Gruß')).toBe('Text\n\nSatz.');
  expect(toggleSentence('Text\n\nSatz.', 'Satz.', 'Gruß')).toBe('Text');
});
it('exchanges only the parts of the kind of contract', () => {
  const own = toggleSentence(toggleSentence(`${write({}, 'electricity').body}\nErika`, 'Satz meter.', 'Gruß'), 'Satz debit.', 'Gruß');
  const changed = changeArea(own, contract, 'electricity', 'mobile', words, date);
  expect(changed).toBe('Hallo,\n\n<mobile> Mobil endet zum <2026-05-31>.\n\nBitte bestätigen.\n\nSatz debit.\n\nGruß\nErika');
  expect(changeArea(changed, contract, 'mobile', 'gas', words, date)).toContain('Satz finalBill.');
});
