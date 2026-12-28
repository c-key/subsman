<script lang="ts">
  import type {Snippet} from 'svelte';
  import type {Entry} from '../../lib/api/types';
  import {text} from '../../lib/i18n';
  import {focusHeading} from '../../lib/focus';
  import CaseHint from '../../lib/components/CaseHint.svelte';
  import CycleField from '../../lib/components/CycleField.svelte';
  import LabelField from '../../lib/components/LabelField.svelte';
  import TermsFields from './TermsFields.svelte';
  import type {ContractDraft} from './drafts';
  import {namesOf} from './list';

  interface Props {
    draft: ContractDraft; labels: Entry[]; editing: boolean; busy: boolean; alert: Snippet;
    onSave: () => void; onCancel: () => void;
  }
  let {draft = $bindable(), labels, editing, busy, alert, onSave, onCancel}: Props = $props();

  const untouched = JSON.stringify($state.snapshot(draft));

  function modal(node: HTMLDialogElement) {
    node.showModal();
    return () => node.close();
  }
  function cancel() {
    if (JSON.stringify($state.snapshot(draft)) === untouched || window.confirm($text.confirmDiscard)) onCancel();
  }
  function changeStart(value: string) {
    if (draft.payment === draft.start) draft.payment = value;
    draft.start = value;
  }
</script>
<dialog aria-labelledby="contract-form-title" {@attach modal} oncancel={(event) => { event.preventDefault(); if (!busy) cancel(); }}>
<form class="panel sheet" onsubmit={(event) => { event.preventDefault(); onSave(); }}>
  <h2 id="contract-form-title" {@attach focusHeading}>{editing ? $text.editTitle : $text.create}</h2>
  <fieldset>
    <legend>{$text.basics}</legend>
    <div class="name-row">
      <label>{$text.fields.name} <input required maxlength="180" bind:value={draft.name}></label>
      <label>{$text.fields.color} <input type="color" bind:value={draft.color}></label>
    </div>
    <CaseHint value={draft.name} />
    <div class="grid">
      <label>{$text.fields.start}
        <input type="date" required disabled={editing} value={draft.start} onchange={(e) => changeStart(e.currentTarget.value)}></label>
      <label>{$text.fields.ends} <input type="date" min={draft.start} bind:value={draft.ends}></label>
    </div>
  </fieldset>
  <fieldset>
    <legend>{$text.terms}</legend>
    {#if editing}<p><small>{$text.priceHint}</small></p>
    {:else}<TermsFields bind:draft={draft.terms} providers={namesOf(labels, 'provider')} />{/if}
  </fieldset>
  <fieldset>
    <legend>{$text.billing}</legend>
    <div class="grid">
      <label>{$text.fields.payment} <input type="date" min={draft.start} bind:value={draft.payment}></label>
      <CycleField label={$text.fields.paymentEvery} bind:value={draft.paymentEvery} empty={$text.once} disabled={!draft.payment} />
    </div>
    <div class="grid">
      <LabelField label={$text.fields.paymentMethod} bind:value={draft.paymentMethod} known={namesOf(labels, 'paymentMethod')} />
      <label>{$text.fields.tracking}
        <select bind:value={draft.tracking}>
          <option value="manual">{$text.tracking.manual}</option><option value="auto">{$text.tracking.auto}</option>
        </select></label>
      <label>{$text.fields.trackedFrom} <input type="date" required bind:value={draft.trackedFrom}></label>
    </div>
  </fieldset>
  <fieldset>
    <legend>{$text.renewalAndNotice}</legend>
    <div class="grid">
      <label>{$text.fields.renewal} <input type="date" min={draft.start} bind:value={draft.renewal}></label>
      <CycleField label={$text.fields.renewalEvery} bind:value={draft.renewalEvery} empty={$text.none} disabled={!draft.renewal} />
    </div>
    <div class="grid">
      <CycleField label={$text.fields.notice} bind:value={draft.notice} empty={$text.none} disabled={!draft.renewal} />
      <label>{$text.fields.cancelBy} <input type="date" max={draft.renewal} bind:value={draft.cancelBy}></label>
    </div>
    <p><small>{$text.renewalHint}</small></p>
  </fieldset>
  <fieldset>
    <legend>{$text.reminder}</legend>
    <div class="grid">
      <label class="check"><input type="checkbox" role="switch" bind:checked={draft.reminders}> {$text.fields.reminders}</label>
      <label>{$text.fields.leadDays} <input type="number" required min="0" max="365" disabled={!draft.reminders} bind:value={draft.leadDays}></label>
    </div>
  </fieldset>
  <fieldset>
    <legend>{$text.assignment}</legend>
    <div class="grid">
      <LabelField label={$text.fields.category} bind:value={draft.category} known={namesOf(labels, 'category')} />
      <LabelField label={$text.fields.profile} bind:value={draft.profile} known={namesOf(labels, 'profile')} />
    </div>
    <label>{$text.fields.link} <input type="url" maxlength="2000" placeholder="https://" pattern="https?://.+" bind:value={draft.link}></label>
    <label>{$text.fields.notes} <textarea rows="3" maxlength="4000" bind:value={draft.notes}></textarea></label>
  </fieldset>
  <div class="sheet-actions">
    {@render alert()}
    <div class="actions">
    <button disabled={busy}>{$text.save}</button>
    <button class="secondary outline" type="button" disabled={busy} onclick={cancel}>{$text.cancel}</button>
    </div>
  </div>
</form>
</dialog>
