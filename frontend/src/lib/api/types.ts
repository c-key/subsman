export type Credentials = {login: string; password: string};
export type Account = {username: string; email: string};
export type Role = 'viewer' | 'editor' | 'admin';
/** Another account by its username or email address. */
export type Person = {id: string; name: string};
/** Another account whose contracts this one may see, with its choice to be reminded of their dates. */
export type Stock = Person & {reminders: boolean};
/** Only admins get the numbers. */
export type ReminderRun = {finished: string; sent?: number; failed?: number};
/** An empty kind stands for mails. */
export type Channel = {kind: '' | 'ntfy' | 'webhook'; address: string};
export type SignedIn = Account & {role: Role; calendar: boolean; design: string; shared: Stock[]; channel: Channel; reminderRun: ReminderRun | null};
export type User = Account & {id: string; role: Role; blocked: boolean; invited: {by: string; on: string} | null};
export type Invitation = {id: string; name: string; role: Role; share: boolean; by: string; expires: string};
export type OpenedLink = {purpose: 'invite' | 'reset'; name: string; role: Role};
export type AccountChange = Account & {newPassword: string; currentPassword: string};
export type Unit = 'day' | 'week' | 'month' | 'year';
export type Cycle = {count: number; unit: Unit};
export type State = 'active' | 'upcoming' | 'suspended' | 'ended';
export type Tracking = 'manual' | 'auto';

export interface Labels {
  category: string; profile: string; paymentMethod: string;
  color: string; notes: string; link: string; tags: string[];
}
export interface ContractFields extends Labels {
  name: string; start: string; ends: string | null;
  payment: string | null; paymentEvery: Cycle | null;
  renewal: string | null; renewalEvery: Cycle | null; notice: Cycle | null; cancelBy: string | null;
  leadDays: number[]; reminders: boolean; tracking: Tracking; trackedFrom: string;
}
export interface TermsFields {
  provider: string; currency: string; tier: string; description: string;
  decision: string | null; billingFrom: string | null; billingEvery: Cycle | null;
}
export interface Terms extends TermsFields {from: string; until: string | null; minor: number; every: Cycle | null}
export interface OpenPayment {due: string; coveredUntil: string | null; minor: number; currency: string; tier: string}
export interface Payment extends OpenPayment {status: 'paid' | 'skipped'; paidOn: string | null; note: string; automatic: boolean}
/** `confirmedOn` is null until the provider has answered. */
export interface Cancellation {sentOn: string; confirmedOn: string | null}
/** `earliestEnd` is the last day if the contract is cancelled today or was on the recorded day, null without a known notice period. */
export interface Contract extends ContractFields {
  id: string; revision: number; state: State; suspendedOn: string | null; cancellation: Cancellation | null; earliestEnd: string | null;
  nextPayment: string | null; nextDeadline: string | null; nextRenewal: string | null;
  terms: Terms[]; open: OpenPayment[]; payments: Payment[];
}
export interface Card extends Pick<Labels, 'category' | 'profile' | 'paymentMethod' | 'color' | 'tags'> {
  id: string; provider: string; revision: number; name: string; state: State; start: string; ends: string | null; cancellation: 'sent' | 'confirmed' | null;
  minor: number | null; currency: string | null; tier: string | null; paymentEvery: Cycle | null;
  nextPayment: string | null; nextDeadline: string | null; nextRenewal: string | null; yearlyMinor: number | null;
  open: Array<Pick<OpenPayment, 'due' | 'minor' | 'currency'>>;
}
/** Appearance of a profile, `image` is a data URL or empty. */
export interface Profile {name: string; color: string; image: string}
/** Logo of a provider as a data URL. */
export interface Logo {name: string; image: string}
/** Prepared values for new contracts, without any day. */
export type Template = Labels & Pick<ContractFields, 'name' | 'paymentEvery' | 'renewalEvery' | 'notice' | 'leadDays' | 'reminders' | 'tracking'>
  & Pick<TermsFields, 'provider' | 'currency' | 'tier' | 'description'> & {minor: number};
export interface EntryIcon {kind: 'category' | 'paymentMethod'; name: string; icon: string}
export interface AgendaEvent {id: string; key: string; name: string; kind: string; date: string}
/** `state` is null for planned payments, untracked ones and deadlines. */
export interface MonthEvent extends AgendaEvent {state: 'paid' | 'skipped' | 'open' | null; minor: number | null; currency: string | null}
export interface AgendaMonth {month: string; events: MonthEvent[]}
/** Managed entry, `contracts` counts the contracts using it in any period. */
export interface Entry {kind: 'provider' | 'category' | 'paymentMethod' | 'profile' | 'tag'; name: string; contracts: number}
/** Monthly limit, an empty category means all contracts. */
export interface Budget {category: string; currency: string; minor: number}
/** Costs of whole months, `from` and `to` included. */
export interface Costs {
  from: string; to: string;
  payments: {id: string; day: string; currency: string; minor: number}[];
  /** Recurring cost per year at the end of each month, `day` is the day of the month the contracts are charged on. */
  trend: {day: string; currency: string; yearlyMinor: number}[];
  /** Rates of the days above as far as known. */
  rates: Record<string, Record<string, string>>;
}
/** Price of one euro by currency. */
export interface Rates {day: string; rates: Record<string, string>}
export type Layout = 'cards' | 'table';
export type AgendaLayout = 'list' | 'calendar';
export interface Overview {today: string; layout: Layout; agendaLayout: AgendaLayout; currency: string; /** Name and address for letters. */ sender: string; rates: Rates | null; contracts: Card[]; budgets: Budget[]; labels: Entry[]; profiles: Profile[]; icons: EntryIcon[]; logos: Logo[]; /** Always those of the signed-in account. */ templates: Template[]; upcoming: AgendaEvent[]}
