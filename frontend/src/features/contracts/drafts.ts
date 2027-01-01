import type {Contract, ContractFields, Terms, TermsFields} from '../../lib/api/types';
import {amountText, parseAmount} from '../../lib/money';
import type {Locale} from '../../lib/i18n';

/** Form state. The amount stays text until it is saved. */
export type TermsDraft = TermsFields & {from: string; amount: string; correction: boolean};
export type ContractDraft = ContractFields & {terms: TermsDraft};
export type PaymentDraft = {due: string; amount: string; currency: string; paidOn: string | null; coveredUntil: string | null; note: string};

export const defaultColor = '#445577';

export function emptyTerms(from: string): TermsDraft {
  return {from, amount: '', provider: '', currency: 'EUR', tier: '', description: '', decision: null, billingFrom: null, billingEvery: null, correction: false};
}

export function emptyContract(today: string): ContractDraft {
  return {
    name: '', start: today, ends: null, payment: today, paymentEvery: {count: 1, unit: 'month'},
    renewal: null, renewalEvery: null, notice: null, cancelBy: null, leadDays: [14], reminders: true,
    tracking: 'manual', trackedFrom: today,
    category: '', profile: '', paymentMethod: '', color: defaultColor, notes: '', link: '', tags: [],
    terms: emptyTerms(today),
  };
}

export function fieldsOf(c: ContractFields): ContractFields {
  const {name, start, ends, payment, paymentEvery, renewal, renewalEvery, notice, cancelBy, leadDays, reminders, tracking, trackedFrom,
    category, profile, paymentMethod, color, notes, link, tags} = c;
  return {name, start, ends, payment, paymentEvery, renewal, renewalEvery, notice, cancelBy, leadDays, reminders, tracking, trackedFrom,
    category, profile, paymentMethod, color, notes, link, tags};
}

export function editDraft(contract: Contract): ContractDraft {
  return structuredClone({...fieldsOf(contract), terms: emptyTerms(contract.start)});
}

export function termsDraft(terms: Terms, lang: Locale): TermsDraft {
  const {from, minor, provider, currency, tier, description, decision, billingFrom, every} = terms;
  return structuredClone({from, amount: amountText(minor, currency, lang), provider, currency, tier, description, decision, billingFrom, billingEvery: billingFrom ? terms.billingEvery : every, correction: true});
}

export function currentTerms(contract: Contract, today: string): Terms {
  return contract.terms.findLast(t => t.from <= today) ?? contract.terms[0];
}

/** A planned change starts from the current plan, only date and price are asked anew. The cycle only counts with a new payment date. */
export function changeDraft(contract: Contract, today: string): TermsDraft {
  const {provider, currency, tier, description, every} = currentTerms(contract, today);
  return {...emptyTerms(''), provider, currency, tier, description, billingEvery: every};
}

/** A copy starts with the terms valid today and without payment history. */
export function cloneDraft(contract: Contract, today: string, suffix: string, lang: Locale): ContractDraft {
  const current = currentTerms(contract, today);
  const billed = contract.terms.findLast(t => t.from <= current.from && t.billingFrom);
  return structuredClone({
    ...fieldsOf(contract), name: `${contract.name} ${suffix}`, trackedFrom: today,
    // The confirmed end belongs to the cancelled contract only.
    ends: contract.cancellation?.confirmedOn ? null : contract.ends,
    payment: billed?.billingFrom ?? contract.payment, paymentEvery: current.every,
    terms: {...termsDraft(current, lang), from: contract.start, decision: null, billingFrom: null, billingEvery: null, correction: false},
  });
}

/** Returns null while the amount is not readable. */
export function termsPayload(draft: TermsDraft) {
  const {amount, correction: _, ...rest} = draft;
  const minor = parseAmount(amount, draft.currency.toUpperCase());
  return minor === null ? null : {...rest, currency: rest.currency.toUpperCase(), billingEvery: rest.billingFrom ? rest.billingEvery : null, minor};
}

export function contractPayload(draft: ContractDraft): ContractFields {
  const fields = fieldsOf(draft);
  return {
    ...fields,
    paymentEvery: fields.payment ? fields.paymentEvery : null,
    renewalEvery: fields.renewal ? fields.renewalEvery : null,
    notice: fields.renewal ? fields.notice : null,
  };
}
