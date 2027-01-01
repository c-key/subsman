import type {Locale} from './i18n';

const tag = (lang: Locale) => lang === 'de' ? 'de-DE' : 'en-GB';

export function fractionDigits(currency: string): number {
  try {
    return new Intl.NumberFormat('en', {style: 'currency', currency}).resolvedOptions().maximumFractionDigits ?? 2;
  } catch { return 2; } // Incomplete input such as "EU".
}

export function formatPrice(minor: number, currency: string, lang: Locale): string {
  return new Intl.NumberFormat(tag(lang), {style: 'currency', currency}).format(minor / 10 ** fractionDigits(currency));
}

/** Text for an input field, without currency and grouping. */
export function amountText(minor: number, currency: string, lang: Locale): string {
  const digits = fractionDigits(currency);
  return new Intl.NumberFormat(tag(lang), {useGrouping: false, minimumFractionDigits: digits, maximumFractionDigits: digits})
    .format(minor / 10 ** digits);
}

/** Accepts "9,99", "9.99", "1.234,56" and "1,234.56". Returns null instead of guessing. */
export function parseAmount(input: string, currency: string): number | null {
  const digits = fractionDigits(currency);
  const match = /^(\d{1,3}(?:([.,'])\d{3})(?:\2\d{3})*|\d+)(?:([.,])(\d+))?$/.exec(input.replace(/\s/g, ''));
  if (!match) return null;
  const [, whole, group, decimal, fraction = ''] = match;
  if ((group && group === decimal) || fraction.length > digits) return null;
  const minor = Number(whole.replace(/\D/g, '') + fraction.padEnd(digits, '0'));
  return minor <= 999_999_999_999 ? minor : null;
}
