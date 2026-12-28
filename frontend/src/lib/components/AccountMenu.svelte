<script lang="ts">
  import type {Account} from '../api/types';
  import {apiUrl} from '../api/client.js';
  import {text} from '../i18n';

  let {account, busy, onLogout}: {account: Account; busy: boolean; onLogout: () => void} = $props();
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
    aria-label="{$text.menu}: {account.name}" onclick={() => { open = !open; }}>
    <span class="account">{account.name}</span> <span aria-hidden="true">☰</span></button>
  <div id="account-menu" class="menu-items" hidden={!open}>
    <p><small>{$text.signedInAs}</small><strong>{account.name}</strong>{#if account.email !== account.name}<small>{account.email}</small>{/if}</p>
    <a href={apiUrl('export')} onclick={() => { open = false; }}>{$text.exportDb}</a>
    <button class="text" type="button" disabled={busy} onclick={onLogout}>{$text.logout}</button>
  </div>
</div>
