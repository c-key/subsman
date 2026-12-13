<script lang="ts">
  import {formatPrice} from './formatPrice.js';
  import {text, locale, dateLabel, eventLabel} from '../../lib/i18n';
  import type {Overview} from '../../lib/api/types';
  let {overview, busy, onOpen}: {overview: Overview; busy: boolean; onOpen: (id: string) => void} = $props();
</script>
<div class="grid">
  <section class="panel">
    <h2>{$text.upcoming}</h2>
    <ul>
      {#each overview.upcoming as event (event.key)}
        <li><time datetime={event.date}>{dateLabel(event.date,$locale)}</time> · {eventLabel(event.kind,$text.events)}:
          <button type="button" class="text" disabled={busy} onclick={() => onOpen(event.id)}>{event.name}</button></li>
      {:else}<li>{$text.emptyAgenda}</li>{/each}
    </ul>
  </section>
  <section class="panel">
    <h2>{$text.contracts}</h2>
    <ul>
      {#each overview.contracts as item (item.id)}
        <li><button type="button" class="text" disabled={busy} onclick={() => onOpen(item.id)}>{item.name}</button> ·
          {item.minor == null || !item.currency ? $text.noPrice : formatPrice(item.minor,item.currency,$locale)}
          {#if item.ends && item.ends < overview.today} · {$text.ended}{/if}</li>
      {:else}<li>{$text.empty}</li>{/each}
    </ul>
  </section>
</div>
