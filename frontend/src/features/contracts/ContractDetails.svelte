<script lang="ts">
  import {formatPrice} from './formatPrice.js';
  import TermsFields from './TermsFields.svelte';
  import {text, locale, dateLabel} from '../../lib/i18n';
  import type {Contract, Terms, TermsDraft} from '../../lib/api/types';
  interface Props {
    contract: Contract; today: string; busy: boolean; draft: TermsDraft | null;
    onEdit: () => void; onClose: () => void; onEditTerms: (terms: Terms | null) => void;
    onWithdrawTerms: (from: string) => void; onSaveTerms: () => void; onCancelTerms: () => void;
  }
  let {contract, today, busy, draft = $bindable(), onEdit, onClose, onEditTerms, onWithdrawTerms, onSaveTerms, onCancelTerms}: Props = $props();
</script>
<section class="panel">
  <h2>{contract.name}</h2>
  <p>{$text.nextPayment}: {dateLabel(contract.nextPayment,$locale)} · {$text.cancelBy}: {dateLabel(contract.cancelBy ?? null,$locale)}</p>
  <div class="actions">
    <button type="button" disabled={busy} onclick={onEdit}>{$text.edit}</button>
    <button type="button" disabled={busy} onclick={() => onEditTerms(null)}>{$text.change}</button>
    <button class="secondary outline" type="button" disabled={busy} onclick={onClose}>{$text.close}</button>
  </div>
  <h3>{$text.terms}</h3>
  <ul>
    {#each contract.terms as terms (terms.from)}
      <li><strong>{terms.from > today ? $text.planned : $text.from} {dateLabel(terms.from,$locale)}:</strong>
        {formatPrice(terms.minor,terms.currency,$locale)} {terms.tier}<br>
        {terms.description}
        {#if terms.decision}<br>{$text.decision}: {dateLabel(terms.decision,$locale)}{/if}
        <button class="text" type="button" disabled={busy} onclick={() => onEditTerms(terms)}>{$text.correct}</button>
        {#if terms.from > today && terms.from !== contract.start}
          <button class="text" type="button" disabled={busy} onclick={() => onWithdrawTerms(terms.from)}>{$text.withdraw}</button>
        {/if}
      </li>
    {/each}
  </ul>
  {#if draft}
    <form onsubmit={(event) => { event.preventDefault(); onSaveTerms(); }}>
      <h3>{draft.correction ? $text.correction : $text.change}</h3>
      <label>{$text.effective} <input type="date" required disabled={draft.correction} bind:value={draft.from}></label>
      <label>{$text.decision} <input type="date" bind:value={draft.decision}></label>
      <TermsFields bind:draft change />
      <div class="actions">
        <button disabled={busy}>{$text.save}</button>
        <button class="secondary outline" type="button" disabled={busy} onclick={onCancelTerms}>{$text.cancel}</button>
      </div>
    </form>
  {/if}
</section>
