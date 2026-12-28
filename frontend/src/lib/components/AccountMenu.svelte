<script lang="ts">
  import type {Account} from '../api/types';
  import {apiUrl} from '../api/client.js';
  import {text} from '../i18n';

  let {account, busy, onAccount, onLabels, onLogout}: {account: Account; busy: boolean; onAccount: () => void; onLabels: () => void; onLogout: () => void} = $props();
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
    <button class="text" type="button" disabled={busy} onclick={() => { open = false; onAccount(); }}>{$text.myData}</button>
    <button class="text" type="button" disabled={busy} onclick={() => { open = false; onLabels(); }}>{$text.labels}</button>
    <a href={apiUrl('export')} onclick={() => { open = false; }}>{$text.exportDb}</a>
    <button class="text" type="button" disabled={busy} onclick={onLogout}>{$text.logout}</button>
  </div>
</div>
