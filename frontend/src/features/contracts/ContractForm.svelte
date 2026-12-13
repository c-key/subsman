<script lang="ts">
  import type { ContractDraft } from '../../lib/api/types';
  import { text } from '../../lib/i18n';
  import TermsFields from './TermsFields.svelte';
  interface Props {
    draft: ContractDraft; editing: boolean; busy: boolean;
    onSave: () => void; onCancel: () => void;
  }
  let { draft = $bindable(), editing, busy, onSave, onCancel }: Props = $props();
</script>
<form class="panel" onsubmit={(event) => { event.preventDefault(); onSave(); }}>
  <h2>{editing ? $text.edit : $text.create}</h2>
  <div class="grid">
    <label>{$text.name} <input required maxlength="180" bind:value={draft.name}></label>
    <label>{$text.start} <input type="date" required disabled={editing} bind:value={draft.start}></label>
  </div>
  <div class="grid">
    <label>{$text.payment} <input type="date" bind:value={draft.payment}></label>
    <label>{$text.interval} <input type="number" min="1" max="60" bind:value={draft.paymentMonths}></label>
  </div>
  <div class="grid">
    <label>{$text.cancelBy} <input type="date" bind:value={draft.cancelBy}></label>
    <label>{$text.renewal} <input type="date" bind:value={draft.renewal}></label>
  </div>
  <div class="grid">
    <label>{$text.ends} <input type="date" bind:value={draft.ends}></label>
    <label>{$text.lead} <input type="number" required min="0" max="365" bind:value={draft.leadDays}></label>
  </div>
  {#if !editing}<TermsFields bind:draft />{/if}
  <div class="actions">
    <button disabled={busy}>{$text.save}</button>
    <button class="secondary outline" type="button" disabled={busy} onclick={onCancel}>{$text.cancel}</button>
  </div>
</form>
