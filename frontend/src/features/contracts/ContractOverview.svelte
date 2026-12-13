<script>
  import {formatPrice} from './formatPrice.js';
  let { overview, busy, onOpen } = $props();
</script>

<section class="panel">
  <h2>Als Nächstes</h2>
  <ul>
    {#each overview.upcoming as event (event.key)}
      <li><time datetime={event.date}>{event.date}</time> · {event.kind}: <button type="button" class="text" disabled={busy} onclick={() => onOpen(event.id)}>{event.name}</button></li>
    {:else}
      <li>Keine nächsten Termine.</li>
    {/each}
  </ul>
</section>
<section class="panel">
  <h2>Verträge</h2>
  <ul>
    {#each overview.contracts as item (item.id)}
      <li><button type="button" class="text" disabled={busy} onclick={() => onOpen(item.id)}>{item.name}</button> · {item.minor == null ? 'Kein aktueller Preis' : formatPrice(item.minor, item.currency)}{#if item.ends && item.ends < overview.today} · Beendet{/if}</li>
    {:else}
      <li>Noch keine Verträge.</li>
    {/each}
  </ul>
</section>
