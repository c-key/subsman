const collator = new Intl.Collator(['de', 'en'], {numeric: true});

/** Alphanumeric order: umlauts next to their vowel, "Tarif 2" before "Tarif 10". */
export const compareNames = (a: string, b: string): number => collator.compare(a, b);
