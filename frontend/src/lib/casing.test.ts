import {expect, test} from 'vitest';
import {startsLowercase} from './casing';

test.each([['strom', true], [' öl', true], ['Strom', false], ['Öl', false], ['1&1', false], ['', false], ['  ', false]])('%j', (value, expected) => {
  expect(startsLowercase(value)).toBe(expected);
});
