<script lang="ts">
  import type {Card, EntryIcon as Icon, Layout, Profile} from '../../lib/api/types';
  import {fill, text} from '../../lib/i18n';
  import Totals from '../../lib/components/Totals.svelte';
  import ContractCards from './ContractCards.svelte';
  import ContractTable from './ContractTable.svelte';
  import {filterCards, groupings, labelsOf, noFilters, sortCards, sortings, totals, unassigned, type Filters, type Sorting} from './list';

  interface Props {
    cards: Card[]; profiles: Profile[]; icons: Icon[]; busy: boolean; layout: Layout; filters: Filters; sorting: Sorting; descending: boolean;
    onOpen: (id: string) => void; onPaid: (card: Card, due: string) => void; onLayout: (layout: Layout) => void;
  }
  let {cards, profiles, icons, busy, layout, filters = $bindable(), sorting = $bindable(), descending = $bindable(), onOpen, onPaid, onLayout}: Props = $props();
  const states = ['current', 'open', 'suspended', 'upcoming', 'ended', 'all'] as const;
  const visible = $derived(sortCards(filterCards(cards, filters), sorting, descending));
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
      <select aria-label={$text.sortBy} bind:value={sorting}>
        {#each sortings as key}<option value={key}>{$text.sortings[key]}</option>{/each}
      </select>
      <button type="button" class="outline" aria-pressed={descending} aria-label={$text.reverse} title={$text.reverse} onclick={() => { descending = !descending; }}>{descending ? '↓' : '↑'}</button>
      <div class="switch" role="group" aria-label={$text.layout}>
        {#each ['cards', 'table'] as const as key}
          <button type="button" class="outline" aria-pressed={layout === key} disabled={busy} onclick={() => { if (layout !== key) onLayout(key); }}>{$text.layouts[key]}</button>
        {/each}
      </div>
    </div>
    <details class="filters">
      <summary>{$text.filter}</summary>
      <div class="toolbar">
        <label>{$text.fields.status}
          <select bind:value={filters.state}>{#each states as state}<option value={state}>{$text.stateFilters[state]}</option>{/each}</select></label>
        {#each groupings as key}
          <label>{$text.fields[key]}
            <select bind:value={filters[key]}>
              <option value="">{$text.all}</option>
              {#each labelsOf(cards, key) as label}<option value={label}>{label}</option>{/each}
              <option value={unassigned}>{$text.unassigned}</option>
            </select></label>
        {/each}
      </div>
      <button class="text" type="button" onclick={() => { filters = noFilters(); }}>{$text.resetFilters}</button>
    </details>
    <Totals totals={totals(visible)} />
    <p aria-live="polite"><small>{visible.length ? fill($text.shown, {count: visible.length}) : $text.noMatch}</small></p>
    {#each groups as {label, cards, heading} (heading)}
      {#if heading}<h2 class="group">{label}</h2>{/if}
      {#if layout === 'table'}<ContractTable {label} {cards} {profiles} {icons} {busy} bind:sorting bind:descending {onOpen} {onPaid} />
      {:else}<ContractCards {cards} {profiles} {icons} {busy} {onOpen} {onPaid} />{/if}
    {/each}
  {/if}
</section>
