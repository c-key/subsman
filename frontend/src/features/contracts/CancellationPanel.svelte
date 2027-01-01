<script lang="ts">
  import {untrack} from 'svelte';
  import type {Contract} from '../../lib/api/types';
  import {dateLabel, locale, text} from '../../lib/i18n';
  import CancellationLetter from './CancellationLetter.svelte';

  type Fields = {sentOn: string; confirmedOn: string | null; ends: string | null};
  interface Props {
    contract: Contract; today: string; sender: string; busy: boolean;
    onSave: (fields: Fields) => void; onWithdraw: () => void; onSender: (sender: string) => void;
  }
  let {contract, today, sender, busy, onSave, onWithdraw, onSender}: Props = $props();
  let draft = $state<Fields | null>(null);
  let writing = $state(false);

  function edit() {
    const {cancellation, ends, earliestEnd} = contract;
    writing = false;
    draft = {sentOn: cancellation?.sentOn ?? today, confirmedOn: cancellation?.confirmedOn ?? null, ends: ends ?? earliestEnd};
  }
  // The panel starts anew with every stored change.
  const recorded = untrack(() => contract.cancellation);
</script>
<section class="panel" aria-labelledby="cancellation-title">
  <h3 id="cancellation-title">{$text.cancellation}</h3>
  {#if recorded}<p>{$text.fields.sentOn} {dateLabel(recorded.sentOn, $locale)},
    {#if recorded.confirmedOn}{$text.fields.confirmedOn} {dateLabel(recorded.confirmedOn, $locale)}{:else}{$text.notConfirmed}{/if}</p>{/if}
  {#if draft}
    <form class="inset" onsubmit={(event) => { event.preventDefault(); if (draft) onSave($state.snapshot(draft)); }}>
      <p><small>{$text.cancellationHint}</small></p>
      <div class="grid">
        <label>{$text.fields.sentOn} <input type="date" required max={today} bind:value={draft.sentOn}></label>
        <label>{$text.fields.confirmedOn} <input type="date" min={draft.sentOn} max={today} bind:value={draft.confirmedOn}></label>
        {#if draft.confirmedOn}<label>{$text.confirmedEnd} <input type="date" required min={contract.start} bind:value={draft.ends}></label>{/if}
      </div>
      <div class="actions">
        <button disabled={busy}>{$text.save}</button>
        <button class="secondary outline" type="button" disabled={busy} onclick={() => { draft = null; }}>{$text.cancel}</button>
      </div>
    </form>
  {:else if writing}
    <CancellationLetter {contract} {today} {sender} {busy} {onSender} onClose={() => { writing = false; }} />
  {:else}
    <div class="actions">
      <button class="outline" type="button" disabled={busy} onclick={edit}>{recorded ? $text.editCancellation : $text.recordCancellation}</button>
      <button class="outline" type="button" disabled={busy} onclick={() => { writing = true; }}>{$text.letter}</button>
      {#if recorded}<button class="outline danger" type="button" disabled={busy} onclick={() => { if (window.confirm($text.confirmWithdrawCancellation)) onWithdraw(); }}>{$text.withdrawCancellation}</button>{/if}
    </div>
  {/if}
</section>
