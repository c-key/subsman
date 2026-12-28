<script lang="ts">
  import type {Card, EntryIcon as Icon, Profile} from '../../lib/api/types';
  import {cycleLabel, dateLabel, fill, locale, text} from '../../lib/i18n';
  import {formatPrice} from '../../lib/money';
  import EntryIcon from '../../lib/components/EntryIcon.svelte';
  import ProfileBadge from '../../lib/components/ProfileBadge.svelte';
  import Totals from '../../lib/components/Totals.svelte';
  import {filterCards, groupings, labelsOf, noFilters, sortCards, sortings, totals, unassigned, type Filters, type Sorting} from './list';

  interface Props {
    cards: Card[]; profiles: Profile[]; icons: Icon[]; busy: boolean; filters: Filters; sorting: Sorting; descending: boolean;
    onOpen: (id: string) => void; onPaid: (card: Card, due: string) => void;
  }
  let {cards, profiles, icons, busy, filters = $bindable(), sorting = $bindable(), descending = $bindable(), onOpen, onPaid}: Props = $props();
  const states = ['current', 'open', 'suspended', 'upcoming', 'ended', 'all'] as const;
  const visible = $derived(sortCards(filterCards(cards, filters), sorting, descending));
  const labels = (card: Card) => [card.provider, card.tier].filter(Boolean).join(' · ');
  const iconKinds = ['category', 'paymentMethod'] as const;
</script>
<section aria-label={$text.contracts}>
  {#if !cards.length}<p>{$text.empty}</p>{:else}
    <div class="toolbar">
      <input type="search" aria-label={$text.search} placeholder={$text.search} bind:value={filters.search}>
      <select aria-label={$text.sortBy} bind:value={sorting}>
        {#each sortings as key}<option value={key}>{$text.sortings[key]}</option>{/each}
      </select>
      <button type="button" class="outline" aria-pressed={descending} aria-label={$text.reverse} title={$text.reverse} onclick={() => { descending = !descending; }}>{descending ? '↓' : '↑'}</button>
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
    <ul class="cards">
      {#each visible as card (card.id)}
        <li class={['tinted', {muted: card.state !== 'active'}]} style:--tint={card.color}>
          <div class="heading">
            <h3><button class="text cover" type="button" disabled={busy} onclick={() => onOpen(card.id)}>{card.name}</button></h3>
            <strong>{card.minor !== null && card.currency ? formatPrice(card.minor, card.currency, $locale) : '–'}</strong>
          </div>
          <div class="heading"><span>{labels(card)}</span>
            {#if card.minor !== null}<small>{cycleLabel(card.paymentEvery, $locale)}</small>{/if}</div>
          {#if card.category || card.paymentMethod}
            <div class="entries">{#each iconKinds as kind}{#if card[kind]}<span class="entry"><EntryIcon {kind} name={card[kind]} {icons} />{card[kind]}</span>{/if}{/each}</div>
          {/if}
          {#if card.profile}<div><ProfileBadge name={card.profile} {profiles} /></div>{/if}
          <small>
            {#if card.state !== 'active'}<mark>{$text.states[card.state]}</mark>{/if}
            {#if card.nextPayment}{$text.nextPayment}: {dateLabel(card.nextPayment, $locale)}{/if}
            {#if card.nextDeadline}<br>{$text.nextDeadline}: {dateLabel(card.nextDeadline, $locale)}{/if}
          </small>
          {#if card.open.length}
            <div class="heading open">
              <mark>{fill($text.openCount, {count: card.open.length})}: {dateLabel(card.open[0].due, $locale)}</mark>
              <button class="positive" type="button" disabled={busy} aria-label="{$text.markPaid}: {card.name}, {dateLabel(card.open[0].due, $locale)}"
                onclick={() => onPaid(card, card.open[0].due)}>{$text.paid}</button>
            </div>
          {/if}
        </li>
      {/each}
    </ul>
  {/if}
</section>
