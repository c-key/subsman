<script lang="ts">
  import type {Contract, Terms} from '../../lib/api/types';
  import {editable} from '../../lib/access';
  import {cycleLabel, dateLabel, fill, locale, text} from '../../lib/i18n';
  import {formatPrice} from '../../lib/money';
  import CycleField from '../../lib/components/CycleField.svelte';
  import PriceTimeline from './PriceTimeline.svelte';
  import TermsFields from './TermsFields.svelte';
  import {currentTerms, type TermsDraft} from './drafts';

  interface Props {
    contract: Contract; today: string; busy: boolean; providers: string[]; draft: TermsDraft | null;
    onEdit: (terms: Terms | null) => void; onWithdraw: (from: string) => void; onSave: () => void; onCancel: () => void;
  }
  let {contract, today, busy, providers, draft = $bindable(), onEdit, onWithdraw, onSave, onCancel}: Props = $props();
  const current = $derived(contract.state === 'active' || contract.state === 'suspended' ? currentTerms(contract, today).from : null);

  function period({from, until}: Terms) {
    if (until) return `${dateLabel(from, $locale)} – ${dateLabel(until, $locale)}`;
    return fill(from > today ? $text.fromDate : $text.since, {date: dateLabel(from, $locale)});
  }
</script>
<section class="panel" aria-labelledby="terms-title">
  <div class="heading">
    <h3 id="terms-title">{$text.terms}</h3>
    {#if $editable}<button type="button" disabled={busy} onclick={() => onEdit(null)}>{$text.change}</button>{/if}
  </div>
  {#if draft}
    <form class="inset" onsubmit={(event) => { event.preventDefault(); onSave(); }}>
      <h4>{draft.correction ? $text.correction : $text.changeTitle}</h4>
      <div class="grid">
        <label>{$text.fields.from} <input type="date" required min={contract.start} max={contract.ends} disabled={draft.correction} bind:value={draft.from}></label>
        <label>{$text.fields.decision} <input type="date" max={draft.from} bind:value={draft.decision}></label>
      </div>
      <TermsFields bind:draft {providers} />
      <details open={!!draft.billingFrom}>
        <summary>{$text.billingChange}</summary>
        <div class="grid">
          <label>{$text.fields.billingFrom} <input type="date" min={draft.from} bind:value={draft.billingFrom}></label>
          <CycleField label={$text.fields.billingEvery} bind:value={draft.billingEvery} empty={$text.once} disabled={!draft.billingFrom} />
        </div>
      </details>
      <div class="actions">
        <button disabled={busy}>{$text.save}</button>
        <button class="secondary outline" type="button" disabled={busy} onclick={onCancel}>{$text.cancel}</button>
      </div>
    </form>
  {/if}
  <PriceTimeline {contract} {today} />
  <table class="stacked">
    <thead><tr>
      <th scope="col">{$text.period}</th><th scope="col">{$text.fields.provider}</th><th scope="col">{$text.fields.tier}</th>
      <th scope="col">{$text.price}</th>{#if $editable}<th scope="col">{$text.actions}</th>{/if}
    </tr></thead>
    <tbody>
      {#each contract.terms.toReversed() as terms (terms.from)}
        <tr class={{current: terms.from === current}}>
          <td data-label={$text.period}>{period(terms)}
            {#if terms.from === current}<mark>{$text.now}</mark>{:else if terms.from > today}<mark>{$text.planned}</mark>{/if}
            {#if terms.decision}<small>{$text.fields.decision} {dateLabel(terms.decision, $locale)}</small>{/if}</td>
          <td data-label={$text.fields.provider}>{terms.provider || '–'}</td>
          <td data-label={$text.fields.tier}>{terms.tier || '–'}{#if terms.description}<small class="prose">{terms.description}</small>{/if}</td>
          <td data-label={$text.price}>{formatPrice(terms.minor, terms.currency, $locale)} <small>{cycleLabel(terms.every, $locale)}</small></td>
          {#if $editable}<td data-label={$text.actions}>
            <button class="text" type="button" disabled={busy} onclick={() => onEdit(terms)}>{$text.correct}</button>
            {#if terms.from > today && terms.from !== contract.start}
              <button class="text" type="button" disabled={busy} onclick={() => onWithdraw(terms.from)}>{$text.withdraw}</button>
            {/if}
          </td>{/if}
        </tr>
      {/each}
    </tbody>
  </table>
</section>
