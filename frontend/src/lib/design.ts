import {writable} from 'svelte/store';
import type {Locale} from './i18n';

export type Design = {label: Record<Locale, string>; colors: [string, string]};

import.meta.glob('../designs/*/design.css', {eager: true});
const files = import.meta.glob<Design>('../designs/*/design.json', {eager: true, import: 'default'});
/** By folder name, the standard first. */
export const designs = new Map(Object.entries(files)
  .map(([path, value]): [string, Design] => [path.split('/').at(-2) ?? '', value])
  .sort(([a], [b]) => Number(b === 'standard') - Number(a === 'standard') || a.localeCompare(b)));

/** The server may name a design that this version does not have. */
export const knownDesign = (name: string | null): string => name !== null && designs.has(name) ? name : 'standard';

function remembered(): string | null {
  try { return localStorage.getItem('subsman.design'); } catch { return null; }
}
/** The server decides. The copy in the browser only avoids a change of colours while the page loads. */
export const design = writable(knownDesign(remembered()));
design.subscribe(name => { document.documentElement.dataset.design = name; });
export function showDesign(name: string) {
  design.set(knownDesign(name));
  try { localStorage.setItem('subsman.design', knownDesign(name)); } catch { /* Session only. */ }
}
