import {derived, get, writable} from 'svelte/store';

/** Account whose contracts are shown, empty for the own ones. */
export const owner = writable('');
/** Shared contracts are read-only. The server checks this again. */
export const editable = derived(owner, id => id === '');

const ownRoutes = new Set(['account', 'preferences', 'reminders', 'shares', 'users', 'invitations', 'design', 'export', 'login', 'logout', 'link', 'redeem']);
/** Changes carry the owner as well, so the server refuses them instead of changing the own contracts by mistake. */
export function ownerFor(route: string) {
  return ownRoutes.has(route.split('/')[0]) ? '' : get(owner);
}

export type LinkKey = {purpose: 'invite' | 'reset'; key: string};
/** The key stands behind the "#", which browsers do not send, so it never reaches the log of a web server. */
export function linkAddress({purpose, key}: LinkKey, page: string) {
  const address = new URL(page);
  address.hash = `${purpose}=${key}`;
  return address.href;
}
export function readLink(hash: string): LinkKey | null {
  const match = /^#(invite|reset)=([a-f0-9]{64})$/.exec(hash);
  return match && {purpose: match[1] as LinkKey['purpose'], key: match[2]};
}
