import type {Contract} from '../../lib/api/types';
import {fill} from '../../lib/fill';

/** Sentences offered for every contract. */
const always = ['debit', 'noContact', 'erase', 'death'] as const;
/** What a letter for this kind of contract needs on top. `preset` is part of the first version, `offered` waits behind a button. */
const areas = {
  general: {preset: [], offered: ['price']},
  mobile: {preset: [], offered: ['number', 'extended', 'price', 'unavailable']},
  internet: {preset: [], offered: ['number', 'hardware', 'extended', 'price', 'unavailable']},
  electricity: {preset: ['finalBill'], offered: ['meter', 'price', 'moving']},
  gas: {preset: ['finalBill'], offered: ['meter', 'price', 'moving']},
  car: {preset: [], offered: ['noClaims', 'premium', 'claim']},
  insurance: {preset: [], offered: ['premium', 'claim']},
  membership: {preset: [], offered: ['health', 'premium']},
  press: {preset: [], offered: ['price']},
  media: {preset: [], offered: ['hardware', 'price']},
} as const;

export type Area = keyof typeof areas;
export type Sentence = typeof always[number] | typeof areas[Area]['preset' | 'offered'][number];
export const areaKeys = Object.keys(areas) as Area[];
export const sentencesOf = (area: Area): Sentence[] => [...areas[area].preset, ...areas[area].offered, ...always];

type Words = Record<'letterSubject' | 'letterGreeting' | 'letterOpening' | 'letterConfirm' | 'letterClosing' | 'letterDate' | 'letterNextDate', string>
  & {letterAreas: Record<Area, {what: string}>; letterSentences: Record<Sentence, {text: string}>};
type Source = Pick<Contract, 'name' | 'category' | 'earliestEnd' | 'terms'>;

/** The first match wins, so the narrower kinds come first. */
const signs: [Area, RegExp][] = [
  ['car', /kfz|auto-?versicherung|motorrad-?versicherung|car insurance/i],
  ['insurance', /versicherung|insurance/i],
  ['mobile', /mobilfunk|handy|mobile phone|phone plan/i],
  ['internet', /internet|\bdsl\b|festnetz|glasfaser|broadband/i],
  ['electricity', /strom|electricity/i],
  ['gas', /\b(erd|natural )?gas(anbieter|vertrag)?\b/i],
  ['membership', /fitness|\bgym\b|verein|mitgliedschaft|membership|\bsports?\b/i],
  ['press', /zeitung|zeitschrift|newspaper|magazine?\b/i],
  ['media', /streaming|pay-?tv|fernsehen|unterhaltung|entertainment/i],
];

/** The name says more than the category: "Phone and internet" holds both mobile and internet contracts. */
export function guessArea({name, category}: Pick<Contract, 'name' | 'category'>): Area {
  for (const value of [name, category]) {
    const found = signs.find(([, sign]) => sign.test(value));
    if (found) return found[0];
  }
  return 'general';
}

function opening({name, earliestEnd}: Source, area: Area, words: Words, date: (day: string) => string) {
  const when = earliestEnd ? fill(words.letterDate, {date: date(earliestEnd)}) : words.letterNextDate;
  return fill(words.letterOpening, {what: words.letterAreas[area].what, name, when});
}

/** First version of the letter, everything stays editable. `date` writes a day in the language of the letter. */
export function letterFor(contract: Source, area: Area, today: string, words: Words, date: (day: string) => string) {
  const provider = (contract.terms.findLast(t => t.from <= today) ?? contract.terms[0])?.provider ?? '';
  const body = [
    words.letterGreeting, opening(contract, area, words, date), ...areas[area].preset.map(key => words.letterSentences[key].text),
    words.letterConfirm, words.letterClosing,
  ].join('\n\n');
  return {recipient: provider, subject: fill(words.letterSubject, {name: contract.name}), body};
}

/** Adds the sentence as a paragraph before the closing words or takes it out again. */
export function toggleSentence(body: string, sentence: string, closing: string): string {
  if (body.includes(sentence)) return body.replace(sentence, () => '').replace(/\n{3,}/g, '\n\n').trim();
  const end = body.lastIndexOf(closing);
  const [before, after] = end < 0 ? [body, ''] : [body.slice(0, end), body.slice(end)];
  return [before.trimEnd(), sentence, after].filter(Boolean).join('\n\n');
}

/** Exchanges what belongs to the kind of contract and keeps everything written by hand. */
export function changeArea(body: string, contract: Source, from: Area, to: Area, words: Words, date: (day: string) => string): string {
  const has = (key: Sentence) => body.includes(words.letterSentences[key].text);
  const toggle = (key: Sentence) => { body = toggleSentence(body, words.letterSentences[key].text, words.letterClosing); };
  body = body.replace(opening(contract, from, words, date), () => opening(contract, to, words, date));
  sentencesOf(from).filter(key => has(key) && !sentencesOf(to).includes(key)).forEach(toggle);
  areas[to].preset.filter(key => !has(key)).forEach(toggle);
  return body;
}
