import type {AgendaEvent, AgendaMonth, Card, Contract, Costs, Cycle, EntryIcon, Logo, MonthEvent, Overview, Payment, Profile, SignedIn, State, Terms} from '../src/lib/api/types';
import {addMonths} from '../src/lib/months';

/** Invented contracts that show every state, colour and mark of the interface. All days are at most the 28th. */
export const today = '2026-06-15';
type Seed = {
  name: string; provider: string; category: string; profile: string; method: string; color: string; from: string; prices: [from: string, minor: number][];
  every: number | null; currency?: string; state?: State; tier?: string; ends?: string; suspendedOn?: string; renewal?: string; deadline?: string; decision?: string;
  auto?: boolean; open?: number; skipped?: string; notes?: string; tags?: string[];
};
const seeds: Seed[] = [
  {name: 'Musik', provider: 'Klangwelt', category: 'Unterhaltung', profile: 'Anna', method: 'Kreditkarte', color: '#c2185b', from: '2024-02-03', prices: [['2024-02-03', 1299], ['2025-02-03', 1099], ['2025-11-03', 1499], ['2026-09-03', 1699]], every: 1, tier: 'Familie', open: 1, skipped: '2026-04-03', decision: '2026-08-20', notes: 'Sechs Personen teilen sich den Tarif.', tags: ['Familie', 'Urlaub']},
  {name: 'Filme und Serien', provider: 'Kinobox', category: 'Unterhaltung', profile: 'Familie', method: 'Lastschrift', color: '#7b1fa2', from: '2025-01-18', prices: [['2025-01-18', 1399]], every: 1, auto: true},
  {name: 'Mobilfunk', provider: 'Funknetz', category: 'Telefon und Internet', profile: 'Bernd', method: 'Lastschrift', color: '#1976d2', from: '2024-07-20', prices: [['2024-07-20', 2499]], every: 1, tier: '20 GB', renewal: '2026-07-20', deadline: '2026-06-20', tags: ['Arbeit']},
  {name: 'Strom', provider: 'Stadtwerke', category: 'Wohnen', profile: 'Familie', method: 'Lastschrift', color: '#f9a825', from: '2025-03-01', prices: [['2025-03-01', 8900], ['2026-03-01', 9600]], every: 1, auto: true, renewal: '2027-03-01', deadline: '2027-01-18'},
  {name: 'Haftpflicht', provider: 'Schutzbund', category: 'Versicherung', profile: 'Familie', method: 'Überweisung', color: '#2e7d32', from: '2022-06-10', prices: [['2022-06-10', 7440]], every: 12, open: 1, renewal: '2027-06-10', deadline: '2027-03-10'},
  {name: 'Cloud-Speicher', provider: 'Wolke 7', category: 'Telefon und Internet', profile: 'Anna', method: 'Kreditkarte', color: '#0097a7', from: '2025-09-24', prices: [['2025-09-24', 2997]], every: 3, tier: '2 TB', auto: true},
  {name: 'Fachmagazin', provider: 'Verlag Nord', category: 'Zeitungen', profile: 'Bernd', method: 'Kreditkarte', color: '#5d4037', from: '2025-05-12', prices: [['2025-05-12', 6900]], every: 12, currency: 'USD', auto: true},
  {name: 'Fitnessstudio', provider: 'Kraftraum', category: 'Sport', profile: 'Anna', method: 'Lastschrift', color: '#d84315', from: '2025-01-05', prices: [['2025-01-05', 3490]], every: 1, state: 'suspended', suspendedOn: '2026-05-20'},
  {name: 'Internet', provider: 'Funknetz', category: 'Telefon und Internet', profile: 'Familie', method: 'Lastschrift', color: '#303f9f', from: '2026-07-08', prices: [['2026-07-08', 3999]], every: 1, state: 'upcoming', tier: '250 Mbit/s'},
  {name: 'Tageszeitung', provider: 'Verlag Nord', category: 'Zeitungen', profile: 'Bernd', method: 'Überweisung', color: '#616161', from: '2023-04-02', prices: [['2023-04-02', 2790]], every: 1, state: 'ended', ends: '2026-02-28'},
];
const picture = `data:image/svg+xml,${encodeURIComponent('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 96 96"><path fill="#f6c89f" d="M0 0h96v96H0z"/><circle cx="48" cy="38" r="18" fill="#8a4b2a"/><path fill="#8a4b2a" d="M12 96a36 34 0 0 1 72 0z"/></svg>')}`;
const logos: Logo[] = [{name: 'Stadtwerke', image: `data:image/svg+xml,${encodeURIComponent('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 96 48"><path fill="#0b6e4f" d="M0 0h96v48H0z"/><path fill="#ffd54f" d="M52 6 34 27h12l-4 15 20-21H49z"/></svg>')}`}];
const profiles: Profile[] = [{name: 'Anna', color: '#c2185b', image: picture}, {name: 'Bernd', color: '#1976d2', image: ''}, {name: 'Familie', color: '#2e7d32', image: ''}];
const icons: EntryIcon[] = [
  ...Object.entries({Unterhaltung: 'clapper-board', 'Telefon und Internet': 'mobile-phone', Wohnen: 'house', Versicherung: 'shield', Zeitungen: 'newspaper', Sport: 'person-lifting-weights'}).map(([name, icon]) => ({kind: 'category' as const, name, icon})),
  ...Object.entries({Kreditkarte: 'credit-card', Lastschrift: 'counterclockwise-arrows-button', Überweisung: 'bank'}).map(([name, icon]) => ({kind: 'paymentMethod' as const, name, icon})),
];
export const usedIcons = icons.map(i => i.icon);

const dayBefore = (day: string) => new Date(Date.parse(day) - 86_400_000).toISOString().slice(0, 10);
const cycle = (count: number | null): Cycle | null => count === null ? null : count % 12 ? {count, unit: 'month'} : {count: count / 12, unit: 'year'};
const priceOn = ({prices}: Seed, day: string) => prices.findLast(([from]) => from <= day)?.[1] ?? prices[0][1];
const next = (seed: Seed, day: string) => `${addMonths(day.slice(0, 7), seed.every ?? 0)}${day.slice(7)}`;

function dues(seed: Seed, from: string, to: string): string[] {
  const end = [to, seed.ends, seed.suspendedOn].filter(day => day !== undefined).toSorted()[0];
  const days = [];
  for (let day = seed.from; day <= end; day = next(seed, day)) {
    if (day >= from) days.push(day);
    if (!seed.every) break;
  }
  return days;
}
/** Newest first. */
function payments(seed: Seed): Payment[] {
  const past = dues(seed, '2025-10-01', today).toReversed();
  return past.map(due => ({
    due, coveredUntil: dayBefore(next(seed, due)), minor: priceOn(seed, due), currency: seed.currency ?? 'EUR', tier: seed.tier ?? '',
    status: due === seed.skipped ? 'skipped' : 'paid', paidOn: due === seed.skipped ? null : due, note: due === seed.skipped ? 'Gutschrift' : '', automatic: !!seed.auto,
  }));
}
const idOf = (seed: Seed) => `sample-${seeds.indexOf(seed)}`;

function contractOf(seed: Seed): Contract {
  const {prices, currency = 'EUR', tier = '', state = 'active', open = 0} = seed;
  const every = cycle(seed.every);
  const terms = prices.map(([from, minor], index): Terms => ({
    from, until: prices[index + 1] ? dayBefore(prices[index + 1][0]) : seed.ends ?? null, minor, every, provider: seed.provider, currency, tier, description: '',
    decision: from > today ? seed.decision ?? null : null, billingFrom: null, billingEvery: null,
  }));
  return {
    id: idOf(seed), revision: 1, state, suspendedOn: seed.suspendedOn ?? null, cancellation: null, earliestEnd: null, name: seed.name, start: seed.from, ends: seed.ends ?? null, payment: seed.from, paymentEvery: every,
    renewal: seed.renewal ?? null, renewalEvery: seed.renewal ? {count: 1, unit: 'year'} : null, notice: seed.renewal ? {count: 1, unit: 'month'} : null, cancelBy: null,
    leadDays: [14], reminders: true, tracking: seed.auto ? 'auto' : 'manual', trackedFrom: seed.from,
    category: seed.category, profile: seed.profile, paymentMethod: seed.method, color: seed.color, notes: seed.notes ?? '', link: '', tags: seed.tags ?? [],
    nextPayment: state === 'suspended' ? null : dues(seed, today, '2027-12-31')[0] ?? null, nextDeadline: seed.deadline ?? null, nextRenewal: seed.renewal ?? null,
    terms, open: payments(seed).slice(0, open), payments: payments(seed).slice(open),
  };
}
const contracts = seeds.map(contractOf);

function cardOf(contract: Contract, index: number): Card {
  const seed = seeds[index];
  const {id, revision, name, state, start, ends, paymentEvery, nextPayment, nextDeadline, nextRenewal, category, profile, paymentMethod, color, tags, open} = contract;
  const minor = priceOn(seed, today);
  return {
    id, revision, name, state, start, ends, cancellation: null, paymentEvery, nextPayment, nextDeadline, nextRenewal, category, profile, paymentMethod, color, tags, open, minor,
    provider: seed.provider, currency: seed.currency ?? 'EUR', tier: seed.tier ?? '', yearlyMinor: state === 'active' && seed.every ? Math.round(minor * 12 / seed.every) : null,
  };
}

function eventsBetween(from: string, to: string): MonthEvent[] {
  return contracts.flatMap((contract, index) => {
    const seed = seeds[index];
    const currency = seed.currency ?? 'EUR';
    const event = (kind: string, date: string, rest: Pick<MonthEvent, 'state' | 'minor' | 'currency'> = {state: null, minor: null, currency: null}): MonthEvent =>
      ({id: contract.id, key: `${contract.id}:${kind}:${date}:`, name: contract.name, kind, date, ...rest});
    const paid = new Map(contract.payments.map(p => [p.due, p.status]));
    const open = new Set(contract.open.map(p => p.due));
    return [
      ...dues(seed, from, to).map(due => event('Zahlung', due, {state: open.has(due) ? 'open' : paid.get(due) ?? null, minor: priceOn(seed, due), currency})),
      ...[['Kündigungsfrist', seed.deadline], ['Verlängerung', seed.renewal], ['Entscheidungsfrist', seed.decision], ...seed.prices.slice(1).map(([day]) => ['Tarifänderung', day])]
        .flatMap(([kind = '', day]) => day && day >= from && day <= to ? [event(kind, day)] : []),
    ];
  }).sort((a, b) => a.date.localeCompare(b.date) || a.name.localeCompare(b.name));
}
const upcoming: AgendaEvent[] = eventsBetween(today, '2026-10-31').map(({id, key, name, kind, date}) => ({id, key, name, kind, date}));

function costs(from: string, to: string): Costs {
  const months = [];
  for (let month = from; month <= to; month = addMonths(month, 1)) months.push(month);
  const trend = months.flatMap(month => ['EUR', 'USD'].map(currency => {
    const day = `${month}-28`;
    const running = seeds.filter(s => (s.currency ?? 'EUR') === currency && s.every && s.from <= day && (s.ends ?? day) >= day && (s.suspendedOn ?? '9') > day);
    return {day, currency, yearlyMinor: running.reduce((sum, s) => sum + Math.round(priceOn(s, day) * 12 / (s.every ?? 12)), 0)};
  }));
  return {from, to, trend, rates: {}, payments: seeds.flatMap(seed => dues(seed, `${from}-01`, `${to}-28`).map(due => ({id: idOf(seed), day: due, currency: seed.currency ?? 'EUR', minor: priceOn(seed, due)})))};
}

const kinds = {provider: 'provider', category: 'category', paymentMethod: 'method', profile: 'profile'} as const;
const overview: Overview = {
  today, layout: 'cards', agendaLayout: 'calendar', currency: '', sender: '', rates: {day: '2026-06-12', rates: {CHF: '0.92', GBP: '0.86', USD: '1.15'}}, contracts: contracts.map(cardOf), profiles, icons, logos, templates: [], upcoming,
  budgets: [{category: '', currency: 'EUR', minor: 20_000}, {category: 'Unterhaltung', currency: 'EUR', minor: 2500}],
  labels: [...[...new Set(seeds.flatMap(s => s.tags ?? []))].map(name => ({kind: 'tag' as const, name, contracts: seeds.filter(s => s.tags?.includes(name)).length})), ...(Object.keys(kinds) as (keyof typeof kinds)[]).flatMap(kind => [...new Set(seeds.map(s => s[kinds[kind]]))]
    .map(name => ({kind, name, contracts: seeds.filter(s => s[kinds[kind]] === name).length})))],
};
const account: SignedIn = {username: 'Anna', email: 'anna@example.org', role: 'admin', calendar: true, design: 'standard', shared: [], channel: {kind: '', address: ''}, reminderRun: null};

/** Answers like the API. Only the layouts and the sign-in change something, the data stays as it is. */
export function sampleApi(signedIn = true) {
  return (route: string, method: string, body: Record<string, unknown> = {}): {status: number; data: unknown} => {
    const [area, id = '', until = ''] = route.split('/');
    if (area === 'login') signedIn = true;
    if (area === 'logout') signedIn = false;
    if (area === 'design') return {status: 200, data: {design: 'standard'}};
    if (!signedIn) return {status: 401, data: {error: {code: 'auth.required'}}};
    if (area === 'preferences') Object.assign(overview, body);
    if (method === 'POST' && route === 'contracts') return {status: 200, data: {id: contracts[0].id}};
    if (method === 'POST' && area === 'calendar') return {status: 200, data: {key: 'beispiel'}};
    if (method !== 'GET') return {status: 200, data: {}};
    if (area === 'shares') return {status: 200, data: {viewers: [{id: 'v1', name: 'Bernd'}]}};
    if (area === 'users') return {status: 200, data: {
      users: [{id: 'u1', ...account, blocked: false}, {id: 'u2', username: 'Bernd', email: 'bernd@example.org', role: 'viewer', blocked: false}, {id: 'u3', username: '', email: 'carla@example.org', role: 'editor', blocked: true}],
      invitations: [{id: 'i1', name: 'Dora', role: 'editor', share: true, expires: addMonths(today.slice(0, 7), 1) + '-01T12:00:00Z'}],
    }};
    if (area === 'account') return {status: 200, data: account};
    if (area === 'statistics') return {status: 200, data: costs(id, until)};
    if (area === 'agenda') return {status: 200, data: {month: id, events: eventsBetween(`${id}-01`, `${id}-31`)} satisfies AgendaMonth};
    return {status: 200, data: id ? contracts.find(c => c.id === id) : overview};
  };
}
