<script lang="ts">
  import type {AgendaLayout, AgendaMonth, Card, Overview} from '../../lib/api/types';
  import {editable} from '../../lib/access';
  import {dateLabel, locale, text} from '../../lib/i18n';
  import {formatPrice} from '../../lib/money';
  import Symbol from '../../lib/components/Symbol.svelte';
  import type {Snippet} from 'svelte';
  import {groupEvents} from './groups';
  import MonthCalendar from './MonthCalendar.svelte';

  interface Props {
    overview: Overview; month: AgendaMonth | null; busy: boolean; children: Snippet;
    onOpen: (id: string) => void; onPaid: (card: Card, due: string) => void; onLayout: (layout: AgendaLayout) => void; onMonth: (month: string) => void;
  }
  let {overview, month, busy, children, onOpen, onPaid, onLayout, onMonth}: Props = $props();
  const layout = $derived(overview.agendaLayout);
  const open = $derived(overview.contracts
    .flatMap(card => card.open.map(payment => ({card, ...payment})))
    .sort((a, b) => a.due.localeCompare(b.due)));
  const groups = $derived(groupEvents(overview.upcoming, overview.today));
</script>
<div class="switch end" role="group" aria-label={$text.agendaLayout}>
  {#each ['list', 'calendar'] as const as key}
    <button type="button" class="outline" aria-pressed={layout === key} aria-label={$text.agendaLayouts[key]} title={$text.agendaLayouts[key]} disabled={busy} onclick={() => { if (layout !== key) onLayout(key); }}><Symbol name={key} /></button>
  {/each}
</div>
{#if open.length}
  <section class="panel">
    <h2>{$text.overdue}</h2>
    <ul class="events">
      {#each open as {card, due, minor, currency} (card.id + due)}
        <li>
          <time datetime={due}>{dateLabel(due, $locale)}</time>
          <button class="text" type="button" disabled={busy} onclick={() => onOpen(card.id)}>{card.name}</button>
          <span>{formatPrice(minor, currency, $locale)}</span>
          {#if $editable}<button class="positive" type="button" disabled={busy} aria-label="{$text.markPaid}: {card.name}, {dateLabel(due, $locale)}" onclick={() => onPaid(card, due)}>{$text.paid}</button>{/if}
        </li>
      {/each}
    </ul>
  </section>
{/if}
{#if layout === 'calendar'}
  {#if month}<MonthCalendar data={month} today={overview.today} {busy} {onOpen} {onMonth} />{/if}
{:else}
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
{/if}
{@render children()}
