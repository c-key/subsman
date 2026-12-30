import {mount} from 'svelte';
import '@picocss/pico/css/pico.min.css';
import '../src/styles/app.css';
import App from '../App.svelte';
import {design} from '../src/lib/design';
import {replacements} from '../src/lib/icons';
import {theme} from '../src/lib/theme';
import {sampleApi} from './sample';

/** Sent by the editor. `icons` are image addresses by file name. */
export type Look = {css: string; icons: Record<string, string>};

const wanted = new URLSearchParams(location.search);
theme.set(wanted.get('theme') === 'dark' ? 'dark' : 'light');

const answer = sampleApi(!wanted.has('signed-out'));
window.fetch = async (input, options) => {
  const route = new URL(String(input), location.href).pathname.split('/api/')[1] ?? '';
  const {status, data} = answer(route, options?.method ?? 'GET', options?.body ? JSON.parse(String(options.body)) : {});
  return new Response(JSON.stringify(data), {status});
};

const style = document.head.appendChild(document.createElement('style'));
let current = 'draft-0';
let shown = '';
// The application selects the design of the account after signing in, the preview keeps the draft.
design.subscribe(name => { if (name !== current) design.set(current); });
window.addEventListener('message', ({origin, source, data}: MessageEvent<Look>) => {
  if (origin !== location.origin || source !== window.parent) return;
  style.textContent = data.css;
  const icons = JSON.stringify(data.icons);
  if (icons === shown) return;
  shown = icons;
  // A new name makes all icons look up their address again.
  current = `draft-${Number(current.slice(6)) + 1}`;
  for (const [name, url] of Object.entries(data.icons)) replacements[`../designs/${current}/icons/${name}.svg`] = url;
  design.set(current);
});

const target = document.getElementById('app');
if (!target) throw new Error('Missing #app');
mount(App, {target});
window.parent.postMessage('ready', location.origin);
