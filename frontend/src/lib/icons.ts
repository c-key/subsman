/** Fluent Emoji by Microsoft, MIT, see THIRD-PARTY-NOTICES.md. The stored name is the file name. */
const files = import.meta.glob<string>('../assets/fluent-emoji/*.svg', {eager: true, query: '?url&no-inline', import: 'default'});
const nameOf = (path: string) => path.slice(path.lastIndexOf('/') + 1, -4);
const urls = new Map(Object.entries(files).map(([path, url]) => [nameOf(path), url]));
/** A design may replace single icons with files of the same name. */
export const replacements = import.meta.glob<string>('../designs/*/icons/*.svg', {eager: true, query: '?url&no-inline', import: 'default'});

/** Undefined for unknown names, for example from a newer version. */
export function iconUrl(name: string | undefined, design: string, replaced = replacements): string | undefined {
  return name && urls.has(name) ? replaced[`../designs/${design}/icons/${name}.svg`] ?? urls.get(name) : undefined;
}
export const replacedIcons = (): string[] => Object.keys(replacements).map(nameOf);
export const iconFiles = (): string[] => [...urls.keys()];
