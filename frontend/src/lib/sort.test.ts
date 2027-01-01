import {expect, test} from 'vitest';
import {compareNames} from './sort';

test('names are ordered alphanumerically', () => {
  expect(['Tarif 10', 'Zoo', 'Ökostrom', 'tarif 2', 'Post', 'Anker'].toSorted(compareNames))
    .toEqual(['Anker', 'Ökostrom', 'Post', 'tarif 2', 'Tarif 10', 'Zoo']);
});
