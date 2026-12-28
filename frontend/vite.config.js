import {svelte} from '@sveltejs/vite-plugin-svelte';
import {defineConfig} from 'vite';

// Only in the build: the dev server needs inline scripts. frame-ancestors is not possible here, see public/.htaccess.
const policy = [
  "default-src 'none'", "script-src 'self'", "style-src 'self'", "img-src 'self' data:", "connect-src 'self'", "form-action 'self'", "base-uri 'none'",
].join('; ');
const csp = {
  name: 'csp', apply: /** @type {const} */ ('build'),
  transformIndexHtml: () => [{tag: 'meta', attrs: {'http-equiv': 'Content-Security-Policy', content: policy}, injectTo: /** @type {const} */ ('head-prepend')}],
};

export default defineConfig({
  base: './',
  plugins: [svelte(), csp],
  build: {outDir: '../public', emptyOutDir: false},
  server: {proxy: {'/api.php': 'http://127.0.0.1:8080'}},
});
