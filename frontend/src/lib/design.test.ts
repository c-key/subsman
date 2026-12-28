import {readdirSync, readFileSync} from 'node:fs';
import {expect, test, vi} from 'vitest';
import {readCss} from '../../designer/draft';
import {weakPairs} from './contrast';

vi.hoisted(() => vi.stubGlobal('document', {documentElement: {dataset: {}}}));
const {designs, knownDesign} = await import('./design');

const folder = 'src/designs/';
const names = readdirSync(folder);
const read = (name: string) => readFileSync(`${folder}${name}/design.css`, 'utf8');
const standard = read('standard');
const variables = (css: string) => [...css.matchAll(/^ {2}--([\w-]+):/gm)].map(([, name]) => name);

test('every folder is offered, the standard first', () => {
  expect([...designs.keys()].toSorted()).toEqual(names.toSorted());
  expect([...designs.keys()][0]).toBe('standard');
  expect([knownDesign('forest'), knownDesign('gone'), knownDesign(null)]).toEqual(['forest', 'standard', 'standard']);
});

test.each(names)('%s sets only known variables for its own name', name => {
  expect(read(name)).toContain(name === 'standard' ? ':root:root {' : `:root:root[data-design=${name}] {`);
  expect(variables(standard)).toEqual(expect.arrayContaining(variables(read(name))));
});

test.each(names)('%s is readable in light and dark', name => {
  expect(weakPairs({...readCss(standard).colors, ...readCss(read(name)).colors})).toEqual([]);
});
