export function startsLowercase(value: string): boolean {
  const [first = ''] = value.trim();
  return first !== first.toUpperCase();
}
