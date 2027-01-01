import {expect, test} from 'vitest';
import {findIcons, iconGroups} from './iconGroups';
import {iconFiles, iconUrl, replacedIcons} from './icons';

const all = iconGroups.flatMap(group => Object.entries(group.icons));

test('every icon has a file and every file a label', () => {
  expect(iconFiles().toSorted()).toEqual(all.map(([name]) => name).toSorted());
  expect(iconUrl('unknown', 'standard')).toBeUndefined();
});

test('a design replaces single icons, the others stay', () => {
  const own = {'../designs/own/icons/bank.svg': '/own-bank.svg'};
  expect(iconUrl('bank', 'own', own)).toBe('/own-bank.svg');
  expect(iconUrl('bank', 'standard', own)).toBe(iconUrl('bank', 'standard'));
  expect(iconUrl('key', 'own', own)).toBe(iconUrl('key', 'standard'));
  expect(iconFiles()).toEqual(expect.arrayContaining(replacedIcons()));
});

test.each(['de', 'en'] as const)('labels are unique (%s)', locale => {
  expect(new Set(all.map(([, label]) => label[locale])).size).toBe(all.length);
});

test('search looks at labels and groups in the chosen language', () => {
  expect(findIcons('', 'de').size).toBe(all.length);
  expect([...findIcons(' HUND ', 'de')]).toEqual(['dog', 'guide-dog', 'seal', 'service-dog']);
  expect(findIcons('Handschuhe', 'en').size).toBe(0);
  expect([...findIcons('trinken', 'de')]).toContain('pizza');
});
