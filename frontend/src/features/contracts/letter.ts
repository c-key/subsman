import type {Contract} from '../../lib/api/types';
import {fill} from '../../lib/fill';

type Words = Record<'letterSubject' | 'letterBody' | 'letterDate' | 'letterNextDate', string>;

/** First version of the letter, everything stays editable. `date` writes a day in the language of the letter. */
export function letterFor({name, earliestEnd, terms}: Pick<Contract, 'name' | 'earliestEnd' | 'terms'>, today: string, words: Words, date: (day: string) => string) {
  const provider = (terms.findLast(t => t.from <= today) ?? terms[0])?.provider ?? '';
  const when = earliestEnd ? fill(words.letterDate, {date: date(earliestEnd)}) : words.letterNextDate;
  return {recipient: provider, subject: fill(words.letterSubject, {name}), body: fill(words.letterBody, {name, when})};
}
