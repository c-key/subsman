<script lang="ts">
  import type {Card, Layout, Overview} from '../../lib/api/types';
  import {cycleLabel, dateLabel, fill, locale, text, usesLabel} from '../../lib/i18n';
  import {amountText, formatPrice} from '../../lib/money';
  import {convertCard, targetOf} from '../../lib/rates';
  import CurrencyPicker from '../../lib/components/CurrencyPicker.svelte';
  import Symbol from '../../lib/components/Symbol.svelte';
  import Totals from '../../lib/components/Totals.svelte';
  import ContractCards from './ContractCards.svelte';
  import ContractFilters from './ContractFilters.svelte';
  import ContractTable from './ContractTable.svelte';
  import FilterChips from './FilterChips.svelte';
  import {activeFilters, filterCards, sortCards, sortings, totals, type Filters, type Sorting} from './list';

  interface Props {
    overview: Overview; busy: boolean; filters: Filters; sorting: Sorting; descending: boolean;
    onOpen: (id: string) => void; onPaid: (card: Card, due: string) => void; onLayout: (layout: Layout) => void; onCurrency: (currency: string) => void;
  }
  let {overview, busy, filters = $bindable(), sorting = $bindable(), descending = $bindable(), onOpen, onPaid, onLayout, onCurrency}: Props = $props();
  const {contracts: cards, profiles, icons, logos, layout} = $derived(overview);
  const target = $derived(targetOf(overview));
  let filtering = $state(false);
  let filterButton = $state<HTMLButtonElement>();
  const active = $derived(activeFilters(filters).length);
  /** Everything cards and table show besides the labels, so the search finds it. Amounts also without grouping. */
  function displayed({minor, currency, paymentEvery, state, cancellation, nextPayment, nextDeadline, open}: Card): string[] {
    return [
      ...(minor !== null && currency ? [formatPrice(minor, currency, $locale), amountText(minor, currency, $locale), currency, cycleLabel(paymentEvery, $locale)] : []),
      ...(state === 'active' ? [] : [$text.states[state]]),
      ...(cancellation && state !== 'ended' ? [$text.cancellations[cancellation]] : []),
      ...[nextPayment, nextDeadline].filter(date => date !== null).map(date => dateLabel(date, $locale)),
      ...(open.length ? [fill($text.openCount, {count: open.length}), dateLabel(open[0].due, $locale)] : []),
    ];
  }
  const visible = $derived(sortCards(filterCards(cards, filters, displayed), sorting, descending, card => convertCard(card, target)));
  // Paused contracts stand below all others.
  const groups = $derived([
    {label: $text.contracts, heading: false, cards: visible.filter(c => c.state !== 'suspended')},
    {label: $text.stateFilters.suspended, heading: true, cards: visible.filter(c => c.state === 'suspended')},
  ].filter(group => group.cards.length));
</script>
<section aria-label={$text.contracts}>
  {#if !cards.length}<p>{$text.empty}</p>{:else}
    <div class="toolbar">
      <input type="search" aria-label={$text.search} placeholder={$text.search} bind:value={filters.search}>
      <button type="button" class="outline" bind:this={filterButton} aria-expanded={filtering} aria-controls="contract-filters" onclick={() => { filtering = !filtering; }}><Symbol name="filter" /> {$text.filter}{#if active} <span class="count">{active}</span>{/if}</button>
      <select aria-label={$text.sortBy} bind:value={sorting}>
        {#each sortings as key}<option value={key}>{$text.sortings[key]}</option>{/each}
      </select>
      <button type="button" class="outline" aria-pressed={descending} aria-label={$text.reverse} title={$text.reverse} onclick={() => { descending = !descending; }}><Symbol name={descending ? 'descending' : 'ascending'} /></button>
      <div class="switch" role="group" aria-label={$text.layout}>
        {#each ['cards', 'table'] as const as key}
          <button type="button" class="outline" aria-pressed={layout === key} aria-label={$text.layouts[key]} title={$text.layouts[key]} disabled={busy} onclick={() => { if (layout !== key) onLayout(key); }}><Symbol name={key} /></button>
        {/each}
      </div>
    </div>
    {#if filtering}<ContractFilters id="contract-filters" {cards} bind:filters />{/if}
    <FilterChips bind:filters onRemoved={() => filterButton?.focus()} />
    <Totals totals={totals(visible.map(card => convertCard(card, target)))} />
    <CurrencyPicker {overview} used={cards.map(c => c.currency)} {busy} onSelect={onCurrency} />
    <p aria-live="polite"><small>{visible.length ? usesLabel(visible.length, $locale) : $text.noMatch}</small></p>
    {#each groups as {label, cards, heading} (heading)}
      {#if heading}<h2 class="group">{label}</h2>{/if}
      {#if layout === 'table'}<ContractTable {label} {cards} {profiles} {icons} {logos} {busy} bind:sorting bind:descending {onOpen} {onPaid} />
      {:else}<ContractCards {cards} {profiles} {icons} {logos} {busy} {onOpen} {onPaid} />{/if}
    {/each}
  {/if}
</section>
