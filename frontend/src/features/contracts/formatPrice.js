export function formatPrice(minor, currency) {
  const formatter = new Intl.NumberFormat('de-DE', {style: 'currency', currency});
  return formatter.format(minor / 10 ** formatter.resolvedOptions().maximumFractionDigits);
}
