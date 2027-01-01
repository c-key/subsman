<script lang="ts">
  import type {Budget, Card} from '../../lib/api/types';
  import {editable} from '../../lib/access';
  import {fill, locale, text} from '../../lib/i18n';
  import {amountText, formatPrice, parseAmount} from '../../lib/money';
  import type {Target} from '../../lib/rates';
  import {usage} from './costs';

  interface Props {
    budgets: Budget[]; cards: Card[]; target: Target | null; categories: string[]; busy: boolean;
    onSave: (budget: Budget) => Promise<boolean>; onRemove: (budget: Budget) => void; onInvalid: (field: string) => void;
  }
  let {budgets, cards, target, categories, busy, onSave, onRemove, onInvalid}: Props = $props();
  let draft = $state<{category: string; currency: string; amount: string; existing: boolean} | null>(null);
  const rows = $derived(usage(budgets, cards, target));
  const nameOf = (budget: Pick<Budget, 'category'>) => budget.category || $text.allContracts;

  async function save() {
    if (!draft) return;
    const currency = draft.currency.trim().toUpperCase();
    const minor = parseAmount(draft.amount, currency);
    if (!minor) return onInvalid('minor');
    if (await onSave({category: draft.category, currency, minor})) draft = null;
  }
</script>
<section class="panel" aria-labelledby="budgets-title">
  <div class="heading"><h2 id="budgets-title">{$text.budgets}</h2>
    {#if $editable && !draft}<button class="text" type="button" disabled={busy} onclick={() => { draft = {category: '', currency: target?.currency ?? cards.find(c => c.currency)?.currency ?? 'EUR', amount: '', existing: false}; }}>{$text.add}</button>{/if}</div>
  {#if rows.length}<ul class="bars budgets">
    {#each rows as row (row.currency + row.category)}
      <li class={{over: row.used > row.minor}}>
        <span>{nameOf(row)}</span>
        <span>{fill($text.budgetUsed, {used: formatPrice(row.used, row.currency, $locale), limit: formatPrice(row.minor, row.currency, $locale)})}</span>
        <progress max="100" value={Math.min(100, row.percent)} aria-label="{$text.budget}: {nameOf(row)}, {row.currency}"></progress>
        <small>{fill(row.used > row.minor ? $text.budgetOver : $text.budgetLeft, {amount: formatPrice(Math.abs(row.minor - row.used), row.currency, $locale)})}</small>
        {#if $editable}<span class="controls">
          <button class="text" type="button" disabled={busy} aria-label="{$text.edit}: {nameOf(row)}, {row.currency}"
            onclick={() => { draft = {category: row.category, currency: row.currency, amount: amountText(row.minor, row.currency, $locale), existing: true}; }}>{$text.edit}</button>
          <button class="text danger" type="button" disabled={busy} aria-label="{$text.remove}: {nameOf(row)}, {row.currency}" onclick={() => onRemove(row)}>{$text.remove}</button></span>{/if}
      </li>
    {/each}
  </ul>{:else if !draft}<p>{$text.noBudgets}</p>{/if}
  {#if draft}<form class="inset" aria-label={$text.budget} onsubmit={(event) => { event.preventDefault(); void save(); }}>
    <div class="toolbar">
      <label>{$text.budgetFor}
        <select bind:value={draft.category} disabled={draft.existing}><option value="">{$text.allContracts}</option>
          {#each categories as category}<option value={category}>{category}</option>{/each}</select></label>
      <label>{$text.budgetAmount}<input required inputmode="decimal" autocomplete="off" bind:value={draft.amount}></label>
      <label>{$text.fields.currency}<input class="upper" required maxlength="3" minlength="3" pattern="[A-Za-z]{'{3}'}" autocomplete="off" disabled={draft.existing} bind:value={draft.currency}></label>
    </div>
    <div class="actions"><button disabled={busy}>{$text.save}</button>
      <button class="secondary outline" type="button" onclick={() => { draft = null; }}>{$text.cancel}</button></div>
  </form>{/if}
  <p><small>{$text.budgetHint}</small></p>
</section>
