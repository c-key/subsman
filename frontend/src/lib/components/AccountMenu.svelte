<script lang="ts">
  import type {SignedIn} from '../api/types';
  import {editable} from '../access';
  import {apiUrl} from '../api/client.js';
  import {text} from '../i18n';

  type Page = 'account' | 'labels' | 'shares' | 'users';
  let {account, busy, onShow, onLogout}: {account: SignedIn; busy: boolean; onShow: (view: Page) => void; onLogout: () => void} = $props();
  const editor = $derived(account.role !== 'viewer');
  // Entries belong to the contracts on display, so they are missing while shared ones are shown.
  const pages = $derived<[Page, string, boolean][]>([
    ['account', $text.myData, true], ['labels', $text.labels, $editable && editor], ['shares', $text.sharing, editor], ['users', $text.users, account.role === 'admin'],
  ]);
  const name = $derived(account.username || account.email);
  let open = $state(false);
  let root = $state<HTMLElement>();
  let toggle = $state<HTMLButtonElement>();

  function closeOutside(event: Event) {
    if (event.target instanceof Node && !root?.contains(event.target)) open = false;
  }
  function closeOnEscape(event: KeyboardEvent) {
    if (!open || event.key !== 'Escape') return;
    open = false;
    toggle?.focus();
  }
</script>
<svelte:window onclick={closeOutside} onfocusin={closeOutside} onkeydown={closeOnEscape} />
<div class="menu" bind:this={root}>
  <button class="secondary outline" type="button" bind:this={toggle} aria-expanded={open} aria-controls="account-menu"
    aria-label="{$text.menu}: {name}" onclick={() => { open = !open; }}>
    <span class="account">{name}</span> <span aria-hidden="true">☰</span></button>
  <div id="account-menu" class="menu-items" hidden={!open}>
    <p><small>{$text.signedInAs}</small><strong>{name}</strong>{#if account.username}<small>{account.email}</small>{/if}</p>
    {#each pages as [page, title, allowed] (page)}
      {#if allowed}<button class="text" type="button" disabled={busy} onclick={() => { open = false; onShow(page); }}>{title}</button>{/if}
    {/each}
    {#if editor}<a href={apiUrl('export')} download onclick={() => { open = false; }}>{$text.exportDb}</a>{/if}
    <button class="text" type="button" disabled={busy} onclick={onLogout}>{$text.logout}</button>
  </div>
</div>
