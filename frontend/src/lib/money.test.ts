import {describe, expect, it} from 'vitest';
import {amountText, formatPrice, parseAmount} from './money';

describe('parseAmount', () => {
  it.each([
    ['9,99', 'EUR', 999], ['9.99', 'EUR', 999], ['9,9', 'EUR', 990], ['0', 'EUR', 0], ['12', 'EUR', 1200],
    ['1.234,56', 'EUR', 123456], ['1,234.56', 'USD', 123456], ['1.234', 'EUR', 123400], ['1 234,56', 'EUR', 123456],
    ['1.234.567,8', 'EUR', 123456780], ['1200', 'JPY', 1200],
  ])('%s %s', (text, currency, minor) => expect(parseAmount(text, currency)).toBe(minor));

  it.each([['', 'EUR'], ['-1', 'EUR'], ['9,999,9', 'EUR'], ['1.23.45', 'EUR'], ['abc', 'EUR'], ['9,', 'EUR'], ['1,5', 'JPY'], ['99999999999999', 'EUR']])(
    'rejects %s %s', (text, currency) => expect(parseAmount(text, currency)).toBeNull());

  it('reads back what the form shows', () => {
    for (const lang of ['de', 'en'] as const) {
      for (const [minor, currency] of [[123456, 'EUR'], [5, 'EUR'], [1200, 'JPY']] as const) {
        expect(parseAmount(amountText(minor, currency, lang), currency)).toBe(minor);
      }
    }
  });
});

it('formats by currency', () => {
  expect(formatPrice(999, 'EUR', 'en')).toBe('€9.99');
  expect(formatPrice(999, 'JPY', 'en')).toBe('JP¥999');
});
