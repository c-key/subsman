<script lang="ts">
  import {untrack} from 'svelte';
  import type {Account, AccountChange} from '../../lib/api/types';
  import {focusHeading} from '../../lib/focus';
  import {text} from '../../lib/i18n';

  interface Props {account: Account; busy: boolean; saved: boolean; onSave: (change: AccountChange, repeated: string) => void}
  let {account, busy, saved, onSave}: Props = $props();
  const id = $props.id();
  let draft = $state<AccountChange>(untrack(() => ({...account, newPassword: '', currentPassword: ''})));
  let repeated = $state('');

  // Passwords stay in the form only until they have been accepted.
  $effect(() => { if (saved) { draft.newPassword = ''; draft.currentPassword = ''; repeated = ''; } });
</script>
<form class="panel account-form" onsubmit={(event) => { event.preventDefault(); onSave($state.snapshot(draft), repeated); }}>
  <h2 {@attach focusHeading}>{$text.myData}</h2>
  {#if saved}<p role="status"><mark>{$text.accountSaved}</mark></p>{/if}
  <fieldset>
    <legend>{$text.signIn}</legend>
    <label for="{id}-username">{$text.fields.username}</label>
    <input id="{id}-username" aria-describedby="{id}-username-hint" autocomplete="username" autocapitalize="none" spellcheck="false" maxlength="40" bind:value={draft.username}>
    <small id="{id}-username-hint">{$text.usernameHint}</small>
    <label for="{id}-email">{$text.fields.email}</label>
    <input id="{id}-email" aria-describedby="{id}-email-hint" type="email" autocomplete="email" required maxlength="254" bind:value={draft.email}>
    <small id="{id}-email-hint">{$text.emailHint}</small>
  </fieldset>
  <fieldset>
    <legend>{$text.changePassword}</legend>
    <label for="{id}-newPassword">{$text.fields.newPassword}</label>
    <input id="{id}-newPassword" aria-describedby="{id}-newPassword-hint" type="password" autocomplete="new-password" minlength="12" maxlength="72" bind:value={draft.newPassword}>
    <small id="{id}-newPassword-hint">{$text.passwordHint}</small>
    <label>{$text.repeatPassword}
      <input type="password" autocomplete="new-password" maxlength="72" required={!!draft.newPassword} bind:value={repeated}></label>
  </fieldset>
  <label for="{id}-currentPassword">{$text.fields.currentPassword}</label>
    <input id="{id}-currentPassword" aria-describedby="{id}-currentPassword-hint" type="password" autocomplete="current-password" required bind:value={draft.currentPassword}>
    <small id="{id}-currentPassword-hint">{$text.currentPasswordHint}</small>
  <div class="actions"><button disabled={busy}>{$text.save}</button></div>
</form>
