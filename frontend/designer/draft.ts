import type {Pair} from '../src/lib/contrast';
import type {Design} from '../src/lib/design';

/** `icons` holds the replaced drawings by file name. */
export type Draft = Design & {name: string; css: Values; icons: Record<string, string>};
export type Values = {colors: Record<string, Pair>; corner: string; filter: string};

/** Every colour of a design, in the order of the editor. A test compares it with the standard design. */
export const groups = {
  areas: ['page', 'surface', 'field'],
  controls: ['accent', 'accent-hover', 'accent-fill', 'accent-fill-hover', 'on-accent'],
  confirm: ['positive', 'positive-hover', 'on-positive'],
  charts: ['series-0', 'series-1', 'series-2', 'series-3', 'series-4', 'series-5', 'series-6', 'series-7'],
} as const;
export const variables = Object.values(groups).flat();

export function readCss(css: string): {colors: Record<string, Pair>; corner?: string; filter?: string} {
  const colors = [...css.matchAll(/--([\w-]+): light-dark\((#\w{6}), (#\w{6})\)/g)].map(([, name, light, dark]): [string, Pair] => [name, [light, dark]]);
  return {colors: Object.fromEntries(colors), corner: css.match(/--corner: ([^;]+);/)?.[1], filter: css.match(/--icon-filter: ?([^;]*);/)?.[1].trim()};
}
/** Values that a design leaves out come from the standard. */
export function complete(standard: string, css = ''): Values {
  const [base, own] = [readCss(standard), readCss(css)];
  return {colors: {...base.colors, ...own.colors}, corner: own.corner ?? base.corner ?? '0', filter: own.filter ?? base.filter ?? ''};
}

/** With `standard` only the values that differ from it. */
export function writeCss(selector: string, {colors, corner, filter}: Values, standard?: Values): string {
  const lines = variables.filter(name => colors[name].join() !== standard?.colors[name].join()).map(name => `  --${name}: light-dark(${colors[name].join(', ')});`);
  if (corner !== standard?.corner) lines.push(`  --corner: ${corner};`);
  if (filter !== standard?.filter) lines.push(`  --icon-filter: ${filter};`);
  return `${selector} {\n${lines.join('\n')}${lines.length ? '\n' : ''}}\n`;
}
export function filesOf({name, label, colors, css, icons}: Draft, standard: Values) {
  return {name, icons, css: writeCss(`:root:root[data-design=${name}]`, css, standard), json: JSON.stringify({label, colors}, null, 2) + '\n'};
}

/** "#ABC" and "aabbcc" become "#aabbcc", null for anything else. */
export function hex(value: string): string | null {
  const digits = value.trim().replace(/^#/, '').toLowerCase();
  if (/^[0-9a-f]{3}$/.test(digits)) return '#' + [...digits].map(d => d + d).join('');
  return /^[0-9a-f]{6}$/.test(digits) ? '#' + digits : null;
}
export const cornerOf = (rem: number): string => rem ? String(rem).replace(/^0\./, '.') + 'rem' : '0';
export const folderName = (value: string): boolean => /^[a-z0-9-]{1,40}$/.test(value) && value !== 'standard';
export const imageAddress = (svg: string): string => `data:image/svg+xml,${encodeURIComponent(svg)}`;
