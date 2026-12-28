<script lang="ts">
  import type {Card, Overview} from '../../lib/api/types';
  import {dateLabel, locale, text} from '../../lib/i18n';
  import {formatPrice} from '../../lib/money';
  import type {Snippet} from 'svelte';
  import {groupEvents} from './groups';

  let {overview, busy, children, onOpen, onPaid}: {overview: Overview; busy: boolean; children: Snippet; onOpen: (id: string) => void; onPaid: (card: Card, due: string) => void} = $props();
  const open = $derived(overview.contracts
    .flatMap(card => card.open.map(payment => ({card, ...payment})))
    .sort((a, b) => a.due.localeCompare(b.due)));
  const groups = $derived(groupEvents(overview.upcoming, overview.today));
</script>
{#if open.length}
  <section class="panel">
    <h2>{$text.overdue}</h2>
    <ul class="events">
      {#each open as {card, due, minor, currency} (card.id + due)}
        <li>
          <time datetime={due}>{dateLabel(due, $locale)}</time>
          <button class="text" type="button" disabled={busy} onclick={() => onOpen(card.id)}>{card.name}</button>
          <span>{formatPrice(minor, currency, $locale)}</span>
          <button class="positive" type="button" disabled={busy} aria-label="{$text.markPaid}: {card.name}, {dateLabel(due, $locale)}" onclick={() => onPaid(card, due)}>{$text.paid}</button>
        </li>
      {/each}
    </ul>
  </section>
{/if}
{#each ['next30', 'next90', 'later'] as const as key}
  {#if groups[key].length}
    <section class="panel">
      <h2>{$text[key]}</h2>
      <ul class="events">
        {#each groups[key] as event (event.key)}
          <li>
            <time datetime={event.date}>{dateLabel(event.date, $locale)}</time>
            <button class="text" type="button" disabled={busy} onclick={() => onOpen(event.id)}>{event.name}</button>
            <span>{$text.events[event.kind] ?? event.kind}</span>
          </li>
        {/each}
      </ul>
    </section>
  {/if}
{/each}
{#if !open.length && !overview.upcoming.length}<p>{$text.emptyAgenda}</p>{/if}
{@render children()}
