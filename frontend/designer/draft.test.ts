import {mkdtempSync, readdirSync, readFileSync, rmSync} from 'node:fs';
import {tmpdir} from 'node:os';
import {join} from 'node:path';
import {afterAll, expect, test} from 'vitest';
import {complete, cornerOf, filesOf, hex, readCss, variables, type Draft} from './draft';
import {store} from './plugin.js';
import {today, sampleApi, usedIcons} from './sample';
import {cleanSvg} from './svg.js';

const file = (name: string, kind: string) => readFileSync(`src/designs/${name}/design.${kind}`, 'utf8');
const standard = file('standard', 'css');
const own = readdirSync('src/designs').filter(name => name !== 'standard');
const folder = mkdtempSync(join(tmpdir(), 'subsman-designs-'));
afterAll(() => rmSync(folder, {recursive: true}));
const drawing = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1 1"><path d="M0 0h1v1H0z"/></svg>';

test('the editor offers every colour of the standard design', () => {
  expect(Object.keys(readCss(standard).colors)).toEqual([...variables]);
});

test.each(own)('%s is written as it was read', name => {
  const draft: Draft = {name, ...JSON.parse(file(name, 'json')), css: complete(standard, file(name, 'css')), icons: {}};
  expect(filesOf(draft, complete(standard))).toEqual({name, icons: {}, css: file(name, 'css'), json: file(name, 'json')});
});

test('colours and corners are normalised', () => {
  expect(['#ABC', 'aabbcc', ' #A1B2C3 ', '#12', 'red', '#aabbcc;}'].map(hex)).toEqual(['#aabbcc', '#aabbcc', '#a1b2c3', null, null, null]);
  expect([0, .6, 1, 1.25].map(cornerOf)).toEqual(['0', '.6rem', '1rem', '1.25rem']);
});

test('drawings are accepted without prolog, active content is refused', () => {
  expect(cleanSvg(`<?xml version="1.0"?>\n<!-- Tool -->${drawing}`)).toBe(drawing + '\n');
  const inside = (content: string) => cleanSvg(drawing.replace('<path', content + '<path'));
  expect(inside('<linearGradient id="a"/><path fill="url(#a)"/><use href="#a"/>')).not.toBeNull();
  for (const content of ['<script>1</script>', '<g onclick="x()"/>', '<foreignObject/>', '<image href="#a"/>', '<use href="https://example.org/a.svg#a"/>', '<path fill="url(https://example.org/a)"/>', '<style>a{}</style>']) {
    expect(inside(content), content).toBeNull();
  }
  expect([cleanSvg('text'), cleanSvg('<svg></svg>'), cleanSvg(drawing + ' '.repeat(200_000))]).toEqual([null, null, null]);
});

test('all supplied icons pass the check for drawings', () => {
  const icons = 'src/assets/fluent-emoji/';
  expect(readdirSync(icons).filter(name => !cleanSvg(readFileSync(icons + name, 'utf8')))).toEqual([]);
});

test('storing creates a folder once and removes icons that are no longer replaced', () => {
  const files = {name: 'own', css: 'css', json: 'json', icons: {bank: drawing, key: drawing}, overwrite: false};
  expect(store(files, folder)).toBe('saved');
  expect(store(files, folder)).toBe('exists');
  expect(store({...files, icons: {key: drawing}, overwrite: true}, folder)).toBe('saved');
  expect(readdirSync(join(folder, 'own', 'icons'))).toEqual(['key.svg']);
  expect(readFileSync(join(folder, 'own', 'design.css'), 'utf8')).toBe('css');
});

test.each([{name: '../x'}, {name: 'standard'}, {name: ''}, {icons: {'../x': drawing}}, {icons: {bank: '<svg/>'}}])('storing refuses %j', change => {
  expect(store({name: 'other', css: '', json: '', icons: {}, overwrite: true, ...change} as Parameters<typeof store>[0], folder)).toBe('invalid');
  expect(readdirSync(folder)).toEqual(['own']);
});

test('the sample shows every state, an open and a skipped payment', () => {
  const answer = sampleApi();
  const {contracts, icons} = answer('contracts', 'GET').data as {contracts: {id: string; state: string; open: object[]}[]; icons: object[]};
  expect(new Set(contracts.map(c => c.state))).toEqual(new Set(['active', 'upcoming', 'suspended', 'ended']));
  expect(contracts.some(c => c.open.length)).toBe(true);
  const {events} = answer(`agenda/${today.slice(0, 7)}`, 'GET').data as {events: {state: string | null}[]};
  expect(new Set(events.map(e => e.state))).toEqual(new Set(['open', 'paid', null]));
  expect(icons.length).toBe(usedIcons.length);
  expect(sampleApi(false)('contracts', 'GET').status).toBe(401);
});
