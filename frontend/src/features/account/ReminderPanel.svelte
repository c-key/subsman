<script lang="ts">
  import type {Channel, SignedIn, Stock} from '../../lib/api/types';
  import ChannelForm from './ChannelForm.svelte';
  import {fill, locale, momentLabel, text} from '../../lib/i18n';

  interface Props {account: SignedIn; busy: boolean; onToggle: (stock: Stock, reminders: boolean) => void; onChannel: (channel: Channel) => Promise<boolean>}
  let {account, busy, onToggle, onChannel}: Props = $props();
  const run = $derived(account.reminderRun);
  /** The job is meant to run every hour, a weekend off is no reason to worry yet. */
  const overdue = $derived(run !== null && Date.now() - Date.parse(run.finished) > 2 * 86_400_000);
</script>
<section class="panel account-form" aria-labelledby="reminders-title">
  <h2 id="reminders-title">{$text.reminders}</h2>
  {#if account.shared.length}
    <p>{$text.sharedRemindersHint}</p>
    {#each account.shared as stock (stock.id)}
      <label class="toggle"><input type="checkbox" role="switch" disabled={busy} checked={stock.reminders} onchange={(event) => onToggle(stock, event.currentTarget.checked)}> {fill($text.contractsOfName, {name: stock.name})}</label>
    {/each}
  {/if}
  {#if run}
    <p>{fill($text.lastRun, {moment: momentLabel(run.finished, $locale)})}
      {#if run.sent !== undefined}{fill($text.runNumbers, {sent: run.sent, failed: run.failed ?? 0})}{/if}</p>
    {#if overdue}<p><mark>{$text.runOverdue}</mark></p>{/if}
  {:else}<p><mark>{$text.noRun}</mark></p>{/if}
  <ChannelForm channel={account.channel} {busy} onSave={onChannel} />
</section>
