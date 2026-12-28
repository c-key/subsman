import {expect, test} from 'vitest';
import {iconFiles, icons, iconUrl} from './icons';

test('every icon has a file and every file a label', () => {
  expect(iconFiles().toSorted()).toEqual(Object.keys(icons).toSorted());
  expect(iconUrl('unknown')).toBeUndefined();
});
