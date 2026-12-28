import {readdirSync, readFileSync} from 'node:fs';
import {expect, test, vi} from 'vitest';

vi.hoisted(() => vi.stubGlobal('document', {documentElement: {dataset: {}}}));
const {designs, knownDesign} = await import('./design');

const folder = 'src/designs/';
const names = readdirSync(folder);
const read = (name: string) => readFileSync(`${folder}${name}/design.css`, 'utf8');
/** Pairs of light and dark colours by variable. */
const colors = (css: string) => Object.fromEntries([...css.matchAll(/--([\w-]+): light-dark\((#\w{6}), (#\w{6})\)/g)].map(([, name, light, dark]) => [name, [light, dark]]));
const standard = read('standard');
const variables = (css: string) => [...css.matchAll(/^ {2}--([\w-]+):/gm)].map(([, name]) => name);

function luminance(color: string) {
  const [r, g, b] = [1, 3, 5].map(i => parseInt(color.slice(i, i + 2), 16) / 255).map(c => c <= .04045 ? c / 12.92 : ((c + .055) / 1.055) ** 2.4);
  return .2126 * r + .7152 * g + .0722 * b;
}
function contrast(a: string, b: string) {
  const [dark, light] = [luminance(a), luminance(b)].toSorted((x, y) => x - y);
  return (light + .05) / (dark + .05);
}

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
  const color = {...colors(standard), ...colors(read(name))};
  const pairs = [['accent', 'page'], ['accent', 'surface'], ['on-accent', 'accent-fill'], ['on-accent', 'accent-fill-hover'], ['on-positive', 'positive'], ['on-positive', 'positive-hover']];
  for (const [text, background] of pairs) for (const mode of [0, 1]) {
    expect(contrast(color[text][mode], color[background][mode]), `${text} on ${background}, ${mode ? 'dark' : 'light'}`).toBeGreaterThanOrEqual(4.5);
  }
});
