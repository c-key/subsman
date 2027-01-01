/** Puts values into a text, `{name}` is replaced by `values.name`. Needs no page, unlike the texts themselves. */
export function fill(template: string, values: Record<string, string | number>) {
  return template.replace(/\{(\w+)\}/g, (match, key: string) => String(values[key] ?? match));
}
