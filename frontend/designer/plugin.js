import {existsSync, mkdirSync, readdirSync, rmSync, writeFileSync} from 'node:fs';
import {fileURLToPath} from 'node:url';
import {join} from 'node:path';
import {cleanSvg} from './svg.js';

const designs = fileURLToPath(new URL('../src/designs/', import.meta.url));
const limit = 8_000_000;

/** @typedef {{name: string, css: string, json: string, icons: Record<string, string>, overwrite: boolean}} Files */

/**
 * @param {Files} files
 * @param {string} [folder]
 * @returns {'saved' | 'exists' | 'invalid'}
 */
export function store({name, css, json, icons, overwrite}, folder = designs) {
  // The standard holds the comments and the values all others fall back to, it is edited by hand.
  if (!/^[a-z0-9-]{1,40}$/.test(name) || name === 'standard' || typeof css !== 'string' || typeof json !== 'string') return 'invalid';
  const drawings = Object.entries(icons).map(([icon, svg]) => /** @type {const} */ ([icon, cleanSvg(svg)]));
  if (drawings.some(([icon, svg]) => !/^[a-z0-9-]+$/.test(icon) || !svg)) return 'invalid';
  const target = join(folder, name);
  if (existsSync(target) && !overwrite) return 'exists';
  const iconFolder = join(target, 'icons');
  mkdirSync(target, {recursive: true});
  writeFileSync(join(target, 'design.css'), css);
  writeFileSync(join(target, 'design.json'), json);
  if (existsSync(iconFolder)) for (const file of readdirSync(iconFolder)) {
    if (file.endsWith('.svg') && !Object.hasOwn(icons, file.slice(0, -4))) rmSync(join(iconFolder, file));
  }
  if (drawings.length) mkdirSync(iconFolder, {recursive: true});
  for (const [icon, svg] of drawings) writeFileSync(join(iconFolder, `${icon}.svg`), svg ?? '');
  return 'saved';
}

/**
 * Lets the design editor write into src/designs. Only in the development server, the build contains neither editor nor plugin.
 * @returns {import('vite').Plugin}
 */
export function saveDesigns() {
  return {
    name: 'save-designs', apply: 'serve',
    configureServer(server) {
      server.middlewares.use('/designer/save', async (request, response) => {
        const reply = (/** @type {number} */ status, /** @type {string} */ result) => {
          response.writeHead(status, {'Content-Type': 'application/json'}).end(JSON.stringify({result}));
        };
        // Other sites cannot send this header without a CORS preflight, and that one is refused.
        const own = !request.headers.origin || new URL(request.headers.origin).host === request.headers.host;
        if (request.method !== 'POST' || request.headers['x-subsman-designer'] !== '1' || !own) return reply(403, 'invalid');
        try {
          let body = '';
          for await (const part of request.setEncoding('utf8')) {
            body += part;
            if (body.length > limit) return reply(413, 'invalid');
          }
          const result = store(JSON.parse(body));
          reply(result === 'saved' ? 200 : result === 'exists' ? 409 : 422, result);
        } catch { reply(422, 'invalid'); }
      });
    },
  };
}
