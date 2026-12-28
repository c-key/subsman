import {readdirSync, readFileSync} from 'node:fs';
import {svelte} from '@sveltejs/vite-plugin-svelte';
import {defineConfig} from 'vite';
import {saveDesigns} from './designer/plugin.js';

// Only in the build: the dev server needs inline scripts. frame-ancestors is not possible here, see public/.htaccess.
const policy = [
  "default-src 'none'", "script-src 'self'", "style-src 'self'", "img-src 'self' data:", "connect-src 'self'", "form-action 'self'", "base-uri 'none'",
].join('; ');
const csp = {
  name: 'csp', apply: /** @type {const} */ ('build'),
  transformIndexHtml: () => [{tag: 'meta', attrs: {'http-equiv': 'Content-Security-Policy', content: policy}, injectTo: /** @type {const} */ ('head-prepend')}],
};

const notices = {
  name: 'notices', apply: /** @type {const} */ ('build'),
  /** @this {import('vite').Rollup.PluginContext} */
  generateBundle() {
    this.emitFile({type: 'asset', fileName: 'assets/third-party-notices.txt', source: readFileSync(new URL('../THIRD-PARTY-NOTICES.md', import.meta.url), 'utf8')});
  },
};

// The dev server would load every icon as a module of its own, more than a thousand requests per page. The build and the tests keep the glob.
const iconList = {
  name: 'icon-list', enforce: /** @type {const} */ ('pre'),
  apply: (/** @type {unknown} */ _, /** @type {{command: string}} */ {command}) => command === 'serve' && !process.env.VITEST,
  transform(/** @type {string} */ code, /** @type {string} */ id) {
    if (!id.endsWith('/src/lib/icons.ts')) return;
    const glob = /import\.meta\.glob<string>\('\.\.\/assets\/fluent-emoji\/\*\.svg', \{[^}]*\}\)/;
    if (!glob.test(code)) throw new Error('icons.ts no longer contains the expected glob.');
    const files = readdirSync(new URL('src/assets/fluent-emoji/', import.meta.url)).map(name => ['../assets/fluent-emoji/' + name, '/src/assets/fluent-emoji/' + name]);
    return {code: code.replace(glob, () => JSON.stringify(Object.fromEntries(files))), map: null};
  },
};

export default defineConfig({
  base: './',
  plugins: [svelte(), csp, notices, iconList, saveDesigns()],
  build: {outDir: '../public', emptyOutDir: false},
  server: {proxy: {'/api.php': 'http://127.0.0.1:8080'}},
});
