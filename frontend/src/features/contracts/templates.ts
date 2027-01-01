import type {Cycle, Template, Unit} from '../../lib/api/types';
import type {Locale} from '../../lib/i18n';
import {amountText} from '../../lib/money';
import {emptyContract, emptyTerms, type ContractDraft} from './drafts';

/** Values for a new contract. `term` is the time until the first renewal if it differs from the later ones. */
export type Prefill = Pick<Template, 'name' | 'paymentEvery' | 'renewalEvery' | 'notice'> & Partial<Template> & {term?: Cycle};

const span = (count: number, unit: Unit): Cycle => ({count, unit});
const [day, month, quarter, year] = [span(1, 'day'), span(1, 'month'), span(3, 'month'), span(1, 'year')];
type Common = {name: Record<Locale, string>; category: Record<Locale, string>} & Pick<Prefill, 'paymentEvery' | 'renewalEvery' | 'notice' | 'term'>;
const [media, telecom, home, insurance, sport, software] = [
  {de: 'Unterhaltung', en: 'Entertainment'}, {de: 'Telefon und Internet', en: 'Phone and internet'}, {de: 'Wohnen', en: 'Home'},
  {de: 'Versicherung', en: 'Insurance'}, {de: 'Sport', en: 'Sports'}, {de: 'Software', en: 'Software'},
];
/** Usual in Germany: after the first term the contract can be cancelled monthly. */
const monthlyAfter = (term: Cycle) => ({paymentEvery: month, term, renewalEvery: month, notice: month});
const common: Common[] = [
  {name: {de: 'Domain und Webhosting', en: 'Domain and web hosting'}, category: telecom, paymentEvery: year, renewalEvery: year, notice: month},
  {name: {de: 'Fitnessstudio', en: 'Gym'}, category: sport, ...monthlyAfter(year)},
  {name: {de: 'Gas', en: 'Gas'}, category: home, ...monthlyAfter(year)},
  {name: {de: 'Internet', en: 'Internet'}, category: telecom, ...monthlyAfter(span(24, 'month'))},
  {name: {de: 'Kfz-Versicherung', en: 'Car insurance'}, category: insurance, paymentEvery: year, renewalEvery: year, notice: month},
  {name: {de: 'Mobilfunk', en: 'Mobile phone'}, category: telecom, ...monthlyAfter(span(24, 'month'))},
  {name: {de: 'Rundfunkbeitrag', en: 'Broadcasting fee'}, category: home, paymentEvery: quarter, renewalEvery: null, notice: null},
  {name: {de: 'Software-Abo', en: 'Software subscription'}, category: software, paymentEvery: year, renewalEvery: year, notice: day},
  {name: {de: 'Streaming', en: 'Streaming'}, category: media, paymentEvery: month, renewalEvery: month, notice: day},
  {name: {de: 'Strom', en: 'Electricity'}, category: home, ...monthlyAfter(year)},
  {name: {de: 'Vereinsmitgliedschaft', en: 'Club membership'}, category: sport, paymentEvery: year, renewalEvery: year, notice: quarter},
  {name: {de: 'Versicherung', en: 'Insurance'}, category: insurance, paymentEvery: year, renewalEvery: year, notice: quarter},
  {name: {de: 'Zeitung', en: 'Newspaper'}, category: media, ...monthlyAfter(year)},
];

/** Typical contracts without prices. */
export const commonTemplates = (lang: Locale): Prefill[] => common.map(c => ({...c, name: c.name[lang], category: c.category[lang]}));

export const firstTerm = ({term, renewalEvery}: Prefill): Cycle | null => term ?? renewalEvery;

/** Stays within the month: one month after January 31 is the last day of February. */
export function addCycle(from: string, {count, unit}: Cycle): string {
  const date = new Date(`${from}T00:00:00Z`);
  if (unit === 'day' || unit === 'week') date.setUTCDate(date.getUTCDate() + count * (unit === 'week' ? 7 : 1));
  else {
    const wanted = date.getUTCDate();
    date.setUTCDate(1);
    date.setUTCMonth(date.getUTCMonth() + count * (unit === 'year' ? 12 : 1));
    const last = new Date(Date.UTC(date.getUTCFullYear(), date.getUTCMonth() + 1, 0)).getUTCDate();
    date.setUTCDate(Math.min(wanted, last));
  }
  return date.toISOString().slice(0, 10);
}

export function templateDraft(prefill: Prefill, today: string, lang: Locale): ContractDraft {
  const {term: _, minor, provider = '', currency = 'EUR', tier = '', description = '', ...fields} = prefill;
  const term = firstTerm(prefill);
  return structuredClone({
    ...emptyContract(today), ...fields,
    payment: fields.paymentEvery ? today : null, renewal: term && addCycle(today, term),
    terms: {...emptyTerms(today), provider, currency, tier, description, amount: minor === undefined ? '' : amountText(minor, currency, lang)},
  });
}
