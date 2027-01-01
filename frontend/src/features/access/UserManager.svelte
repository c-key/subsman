<script lang="ts">
  import {onMount} from 'svelte';
  import {linkAddress} from '../../lib/access';
  import {api} from '../../lib/api/client.js';
  import type {Account, Invitation, Role, User} from '../../lib/api/types';
  import CopyField from '../../lib/components/CopyField.svelte';
  import {focusHeading} from '../../lib/focus';
  import {dateLabel, fill, locale, text} from '../../lib/i18n';

  let {account, busy, run}: {account: Account; busy: boolean; run: (task: () => Promise<void>) => Promise<void>} = $props();
  const roles: Role[] = ['viewer', 'editor', 'admin'];
  const empty = () => ({name: '', role: 'editor' as Role, days: 7, share: false, email: ''});
  let data = $state<{users: User[]; invitations: Invitation[]} | null>(null);
  let draft = $state(empty());
  let created = $state<{name: string; address: string} | null>(null);
  let sentTo = $state('');
  let invitedTo = $state('');
  const nameOf = (user: User) => user.username || user.email;
  /** The server names a moment, the reader thinks in days of the own time zone. */
  const localDay = (moment: string) => new Date(moment).toLocaleDateString('sv');

  async function load() { data = await api<{users: User[]; invitations: Invitation[]}>('users'); }
  function change(user: User, role: Role, blocked: boolean) {
    sentTo = '';
    return run(async () => {
      // Also after an error, so the list shows what is stored.
      try { await api('users/' + user.id, 'PUT', {role, blocked}); } finally { await load(); }
    });
  }
  function changeRole(user: User, select: HTMLSelectElement) {
    const role = select.value as Role;
    const question = $text.confirmRole[role];
    if (question && !window.confirm(fill(question, {name: nameOf(user)}))) { select.value = user.role; return; }
    return change(user, role, user.blocked);
  }
  function toggleBlock(user: User) {
    if (!user.blocked && !window.confirm(fill($text.confirmBlock, {name: nameOf(user)}))) return;
    return change(user, user.role, !user.blocked);
  }
  function remove(user: User) {
    const name = nameOf(user);
    const typed = window.prompt(fill($text.confirmRemoveUser, {name}));
    if (typed === null) return;
    sentTo = '';
    return run(async () => {
      if (typed.trim() !== name) throw {code: 'user.mismatch'};
      try { await api('users/' + user.id, 'DELETE'); } finally { await load(); }
    });
  }
  function resetPassword({id, email}: User) {
    if (!window.confirm(fill($text.confirmReset, {email}))) return;
    sentTo = '';
    return run(async () => { await api(`users/${id}/reset`, 'POST'); sentTo = email; });
  }
  function invite() {
    created = null;
    invitedTo = '';
    return run(async () => {
      const {name, email} = draft;
      const {key} = await api<{key: string | null}>('invitations', 'POST', $state.snapshot(draft));
      if (key) created = {name, address: linkAddress({purpose: 'invite', key}, window.location.href)};
      else invitedTo = email;
      draft = empty();
      await load();
    });
  }
  function withdraw({id, name}: Invitation) {
    if (!window.confirm(fill($text.confirmWithdrawInvite, {name}))) return;
    return run(async () => { await api('invitations/' + id, 'DELETE'); created = null; invitedTo = ''; await load(); });
  }
  onMount(() => { void run(load); });
</script>
<section class="panel" aria-labelledby="users-title">
  <h2 id="users-title" {@attach focusHeading}>{$text.users}</h2>
  <p>{$text.usersHint}</p>
  {#if sentTo}<p role="status"><mark>{fill($text.resetSent, {email: sentTo})}</mark></p>{/if}
  <ul class="people">
    {#each data?.users ?? [] as user (user.id)}
      <li>
        <span class="who"><strong>{nameOf(user)}</strong>{#if user.blocked} <mark>{$text.blocked}</mark>{/if}{#if user.username}<small>{user.email}</small>{/if}
          {#if user.invited}<small>{fill($text.invitedBy, {name: user.invited.by})}, {fill($text.joinedOn, {date: dateLabel(localDay(user.invited.on), $locale)})}</small>{/if}</span>
        {#if user.email === account.email}<span>{$text.roles[user.role]} <small>({$text.you})</small></span>
        {:else}
          <select aria-label="{$text.role}: {nameOf(user)}" disabled={busy} value={user.role} onchange={(e) => changeRole(user, e.currentTarget)}>
            {#each roles as role}<option value={role}>{$text.roles[role]}</option>{/each}
          </select>
          <button class="text" type="button" disabled={busy || user.blocked} aria-label="{$text.sendReset}: {nameOf(user)}" onclick={() => resetPassword(user)}>{$text.sendReset}</button>
          <button class={['text', {danger: !user.blocked}]} type="button" disabled={busy} aria-label="{user.blocked ? $text.unblock : $text.block}: {nameOf(user)}" onclick={() => toggleBlock(user)}>{user.blocked ? $text.unblock : $text.block}</button>
          <button class="text danger" type="button" disabled={busy} aria-label="{$text.remove}: {nameOf(user)}" onclick={() => remove(user)}>{$text.remove}</button>
        {/if}
      </li>
    {/each}
  </ul>
  <small>{#each roles as role}{$text.roles[role]}: {$text.roleHints[role]}.{' '}{/each}</small>
</section>
<section class="panel" aria-labelledby="invitations-title">
  <h2 id="invitations-title">{$text.invitations}</h2>
  {#if created}<div class="inset"><CopyField label={fill($text.inviteLink, {name: created.name})} value={created.address} hint={$text.inviteSecret} /></div>{/if}
  {#if invitedTo}<p role="status"><mark>{fill($text.inviteSent, {email: invitedTo})}</mark></p>{/if}
  {#if data?.invitations.length}<ul class="people">
    {#each data.invitations as invitation (invitation.id)}
      <li>
        <span class="who"><strong>{invitation.name}</strong><small>{$text.roles[invitation.role]}, {fill($text.validUntil, {date: dateLabel(localDay(invitation.expires), $locale)})}, {fill($text.invitedBy, {name: invitation.by})}{#if invitation.share}, {$text.seesYours}{/if}</small></span>
        <button class="text danger" type="button" disabled={busy} aria-label="{$text.withdraw}: {invitation.name}" onclick={() => withdraw(invitation)}>{$text.withdraw}</button>
      </li>
    {/each}
  </ul>{:else if data}<p>{$text.noInvitations}</p>{/if}
  <form aria-label={$text.invite} onsubmit={(event) => { event.preventDefault(); void invite(); }}>
    <div class="grid">
      <label>{$text.inviteName} <input required maxlength="80" autocomplete="off" bind:value={draft.name}></label>
      <label>{$text.role} <select bind:value={draft.role}>{#each roles as role}<option value={role}>{$text.roles[role]}</option>{/each}</select></label>
      <label>{$text.duration} <select bind:value={draft.days}>{#each [1, 7, 30] as days}<option value={days}>{$text.days[days]}</option>{/each}</select></label>
    </div>
    <label>{$text.inviteEmail} <input type="email" maxlength="254" autocomplete="off" aria-describedby="invite-email-hint" bind:value={draft.email}><small id="invite-email-hint">{$text.inviteEmailHint}</small></label>
    <label class="toggle"><input type="checkbox" role="switch" bind:checked={draft.share}> {$text.inviteShare}</label>
    <div class="actions"><button disabled={busy}>{$text.invite}</button></div>
  </form>
</section>
