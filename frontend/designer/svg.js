const limit = 200_000;
const active = /<(script|foreignObject|iframe|animate|set|style|image)\b|\son\w+\s*=|javascript:|<!ENTITY|@import/i;
/** Links may only point into the same file. */
const outside = /href\s*=\s*["']\s*(?!#)|url\(\s*["']?\s*(?!["']?#)/i;

/**
 * Returns the drawing without prolog. Null if it is no SVG, too large or contains scripts or external parts,
 * because the file is later served from the address of the application.
 * @param {string} source
 * @returns {string | null}
 */
export function cleanSvg(source) {
  const start = source.search(/<svg[\s>]/i);
  const end = source.lastIndexOf('</svg>');
  if (start < 0 || end < start || source.length > limit) return null;
  const drawing = source.slice(start, end + 6);
  if (active.test(source) || outside.test(drawing) || !drawing.includes('http://www.w3.org/2000/svg')) return null;
  return drawing + '\n';
}
