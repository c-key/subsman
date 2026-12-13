export type Credentials = { email: string; password: string };
export type Price = { minor: number; currency: string; tier: string; description: string };
export type Terms = Price & { from: string; decision: string | null };
export type TermsDraft = Terms & { correction?: boolean };
export interface ContractFields {
  name: string;
  start: string;
  payment?: string | null;
  paymentMonths?: number | null;
  cancelBy?: string | null;
  renewal?: string | null;
  ends?: string | null;
  leadDays: number;
}
export type ContractDraft = ContractFields & Price;
export interface Contract extends ContractFields {
  id: string;
  revision: number;
  terms: Terms[];
  nextPayment: string | null;
}
export interface Overview {
  today: string;
  contracts: Array<{id: string; name: string; ends: string | null; minor: number | null; currency: string | null}>;
  upcoming: Array<{id: string; key: string; name: string; kind: string; date: string}>;
}
