export type Pair = [light: string, dark: string];
/** Text and background of a design that must stay readable. */
export const readable = [['accent', 'page'], ['accent', 'surface'], ['on-accent', 'accent-fill'], ['on-accent', 'accent-fill-hover'], ['on-positive', 'positive'], ['on-positive', 'positive-hover']] as const;
/** WCAG AA for normal text. */
export const minimum = 4.5;

function luminance(color: string) {
  const [r, g, b] = [1, 3, 5].map(i => parseInt(color.slice(i, i + 2), 16) / 255).map(c => c <= .04045 ? c / 12.92 : ((c + .055) / 1.055) ** 2.4);
  return .2126 * r + .7152 * g + .0722 * b;
}
export function contrast(a: string, b: string) {
  const [dark, light] = [luminance(a), luminance(b)].toSorted((x, y) => x - y);
  return (light + .05) / (dark + .05);
}

export type Weak = {text: string; background: string; mode: 0 | 1; ratio: number};
export function weakPairs(colors: Record<string, Pair>): Weak[] {
  return readable.flatMap(([text, background]) => ([0, 1] as const).map(mode => ({text, background, mode, ratio: contrast(colors[text][mode], colors[background][mode])})))
    .filter(({ratio}) => ratio < minimum);
}
