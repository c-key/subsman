/**
 * @param {number} minor
 * @param {string} currency
 * @param {'de'|'en'} lang
 */
export function formatPrice(minor, currency, lang) {
  const formatter = new Intl.NumberFormat(lang === 'de' ? 'de-DE' : 'en-GB', {style: 'currency', currency});
  return formatter.format(minor / 10 ** (formatter.resolvedOptions().maximumFractionDigits ?? 2));
}
