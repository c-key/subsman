<script lang="ts">
  import type {Card} from '../../lib/api/types';
  import {locale, text} from '../../lib/i18n';
  import {formatPrice} from '../../lib/money';
  import Totals from '../../lib/components/Totals.svelte';
  import {groupings, shares, totals, type Grouping} from '../contracts/list';

  let {cards}: {cards: Card[]} = $props();
  let grouping = $state<Grouping>('category');
  const sums = $derived(totals(cards));
  const percent = $derived(new Intl.NumberFormat($locale === 'de' ? 'de-DE' : 'en-GB', {style: 'percent', maximumFractionDigits: 1}));
</script>
<div class="toolbar">
  <label>{$text.groupBy}
    <select bind:value={grouping}>{#each groupings as key}<option value={key}>{$text.fields[key]}</option>{/each}</select></label>
</div>
{#each sums as total (total.currency)}
  <section class="panel">
    <h2>{total.currency}</h2>
    <Totals totals={[total]} />
    <ul class="bars">
      {#each shares(cards, total.currency, grouping) as {label, yearly, percent: share} (label)}
        <li>
          <span>{label || $text.unassigned}</span>
          <span>{formatPrice(Math.round(yearly / 12), total.currency, $locale)} {$text.perMonth} · {percent.format(share / 100)}</span>
          <progress max="100" value={share} aria-label={label || $text.unassigned}></progress>
        </li>
      {/each}
    </ul>
  </section>
{:else}<p>{$text.emptyStatistics}</p>{/each}
<p><small>{$text.statisticsHint}</small></p>
