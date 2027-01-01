import {beforeEach, expect, test} from 'vitest';
import {get} from 'svelte/store';
import {editable, linkAddress, owner, ownerFor, readLink} from './access';
import {apiUrl} from './api/client.js';

beforeEach(() => owner.set(''));

test('requests name the owner of shared contracts', () => {
  expect(apiUrl('contracts')).toBe('./api/contracts');
  expect(get(editable)).toBe(true);
  owner.set('b1');
  expect(get(editable)).toBe(false);
  expect(apiUrl('contracts/a')).toBe('./api/contracts/a?owner=b1');
  expect(apiUrl('calendar', {lang: 'en'})).toBe('./api/calendar?owner=b1&lang=en');
});
test('requests about the own account never name another owner', () => {
  owner.set('b1');
  for (const route of ['account', 'preferences', 'shares/x', 'users/x/reset', 'logout']) expect(ownerFor(route)).toBe('');
});
test('a link survives writing and reading', () => {
  const link = {purpose: 'invite', key: 'a'.repeat(64)} as const;
  const address = linkAddress(link, 'https://example.org/subsman/index.html?x=1#old');
  expect(address).toBe(`https://example.org/subsman/index.html?x=1#invite=${link.key}`);
  expect(readLink(new URL(address).hash)).toEqual(link);
  expect(readLink('')).toBeNull();
  expect(readLink('#invite=short')).toBeNull();
  expect(readLink(`#other=${link.key}`)).toBeNull();
});
