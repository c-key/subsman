<script lang="ts" module>
  export type Registration = {email: string; username: string; password: string};
</script>
<script lang="ts">
  import type {OpenedLink} from '../../lib/api/types';
  import {focusHeading} from '../../lib/focus';
  import {fill, text} from '../../lib/i18n';

  let {link, busy, onRedeem, onCancel}: {link: OpenedLink; busy: boolean; onRedeem: (data: Registration, repeated: string) => void; onCancel: () => void} = $props();
  const id = $props.id();
  let draft = $state<Registration>({email: '', username: '', password: ''});
  let repeated = $state('');
  const inviting = $derived(link.purpose === 'invite');
</script>
<form class="panel login" onsubmit={(event) => { event.preventDefault(); onRedeem($state.snapshot(draft), repeated); }}>
  <h2 {@attach focusHeading}>{fill(inviting ? $text.welcome : $text.resetTitle, {name: link.name})}</h2>
  {#if inviting}
    <p>{fill($text.welcomeHint, {role: $text.roles[link.role], hint: $text.roleHints[link.role]})}</p>
    <label for="{id}-email">{$text.fields.email}</label>
    <input id="{id}-email" type="email" autocomplete="email" required maxlength="254" bind:value={draft.email}>
    <label for="{id}-username">{$text.fields.username}</label>
    <input id="{id}-username" aria-describedby="{id}-username-hint" autocomplete="username" autocapitalize="none" spellcheck="false" maxlength="40" bind:value={draft.username}>
    <small id="{id}-username-hint">{$text.usernameHint}</small>
  {:else}
    <!-- Tells password managers which entry they should update. -->
    <input hidden autocomplete="username" readonly value={link.name}>
  {/if}
  <label for="{id}-password">{$text.fields.newPassword}</label>
  <input id="{id}-password" aria-describedby="{id}-password-hint" type="password" autocomplete="new-password" required minlength="12" maxlength="72" bind:value={draft.password}>
  <small id="{id}-password-hint">{$text.newPasswordHint}</small>
  <label>{$text.repeatPassword} <input type="password" autocomplete="new-password" required maxlength="72" bind:value={repeated}></label>
  <button disabled={busy}>{inviting ? $text.createAccount : $text.save}</button>
  <button class="text" type="button" disabled={busy} onclick={onCancel}>{$text.cancel}</button>
</form>
