<script lang="ts">
  import type {AgendaMonth, MonthEvent} from '../../lib/api/types';
  import {dateLabel, eventsLabel, locale, monthLabel, text} from '../../lib/i18n';
  import {formatPrice} from '../../lib/money';
  import {addMonths} from '../../lib/months';
  import {byDay, byUrgency, tone, weekdays, weeksOf} from './month';

  let {data, today, busy, onOpen, onMonth}: {data: AgendaMonth; today: string; busy: boolean; onOpen: (id: string) => void; onMonth: (month: string) => void} = $props();
  /** More events of a day are only counted, the list below shows them all. */
  const LIMIT = 3;
  let picked = $state('');
  const month = $derived(data.month);
  const day = $derived(picked.startsWith(month) ? picked : '');
  const days = $derived(byDay(data.events));
  const listed = $derived(day ? days.get(day) ?? [] : data.events);
  const states: Record<string, string> = $derived({paid: $text.paid, skipped: $text.skipped, open: $text.openState});

  function details({kind, state, minor, currency}: MonthEvent): string {
    return [$text.events[kind] ?? kind, minor !== null && currency ? formatPrice(minor, currency, $locale) : '', state ? states[state] : ''].filter(Boolean).join(', ');
  }
</script>
<section class="panel" aria-label={$text.agendaLayouts.calendar}>
  <div class="heading">
    <div class="stepper" role="group" aria-label={$text.month}>
      <button type="button" class="outline" disabled={busy || month <= '1970-01'} aria-label={$text.previousMonth} onclick={() => onMonth(addMonths(month, -1))}>‹</button>
      <strong aria-live="polite">{monthLabel(month, $locale)}</strong>
      <button type="button" class="outline" disabled={busy || month >= '2199-12'} aria-label={$text.nextMonth} onclick={() => onMonth(addMonths(month, 1))}>›</button>
    </div>
    <button type="button" class="outline compact" disabled={busy || month === today.slice(0, 7)} onclick={() => onMonth(today.slice(0, 7))}>{$text.today}</button>
  </div>
  <table class="month">
    <thead><tr>{#each weekdays($locale) as {short, long} (long)}<th scope="col"><abbr title={long}>{short}</abbr></th>{/each}</tr></thead>
    <tbody>
      {#each weeksOf(month) as week (week[0])}
        <tr>
          {#each week.map(date => ({date, events: days.get(date) ?? []})) as {date, events} (date)}
            {#if date.startsWith(month)}
              <td class={{today: date === today, picked: date === day}}>
                <button type="button" class="day" aria-pressed={date === day} aria-current={date === today ? 'date' : undefined} aria-label="{dateLabel(date, $locale)}, {eventsLabel(events.length, $locale)}"
                  onclick={() => { picked = date === day ? '' : date; }}>{Number(date.slice(8))}</button>
                {#if events.length}
                  <ul>
                    {#each byUrgency(events).slice(0, LIMIT) as event (event.key)}
                      <li><button type="button" class={['event', tone(event.kind), event.state]} disabled={busy} title={`${event.name}: ${details(event)}`} onclick={() => onOpen(event.id)}><span>{event.name}</span></button></li>
                    {/each}
                    {#if events.length > LIMIT}<li class="more">+{events.length - LIMIT}</li>{/if}
                  </ul>
                {/if}
              </td>
            {:else}<td class="outside">{Number(date.slice(8))}</td>{/if}
          {/each}
        </tr>
      {/each}
    </tbody>
  </table>
  <h3 aria-live="polite">{day ? dateLabel(day, $locale) : $text.wholeMonth}</h3>
  {#if listed.length}
    <ul class="events">
      {#each listed as event (event.key)}
        <li>
          <time datetime={event.date}>{dateLabel(event.date, $locale)}</time>
          <button class="text" type="button" disabled={busy} onclick={() => onOpen(event.id)}>{event.name}</button>
          <span class={['kind', tone(event.kind)]}>{details(event)}</span>
        </li>
      {/each}
    </ul>
  {:else}<p>{$text.noEvents}</p>{/if}
</section>
