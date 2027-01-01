<script lang="ts">
  import type {Contract} from '../../lib/api/types';
  import {cycleLabel, dateLabel, fill, locale, text} from '../../lib/i18n';
  import {formatPrice} from '../../lib/money';
  import {timeline, type Segment} from './timeline';

  let {contract, today}: {contract: Contract; today: string} = $props();
  const segments = $derived(timeline(contract, today));
  const ended = $derived(!!contract.ends && contract.ends < today);
  const percent = $derived(new Intl.NumberFormat($locale === 'de' ? 'de-DE' : 'en-GB', {style: 'percent', maximumFractionDigits: 1, signDisplay: 'always'}));

  function note(trend: Segment['trend'], change: Segment['change']) {
    if (trend === 'start') return $text.startPrice;
    if (change === null || trend === 'same') return $text.samePrice[change === null ? 'other' : 'same'];
    return `${trend === 'up' ? '▲' : '▼'} ${percent.format(change)}`;
  }
</script>
{#if segments.length}
  <figure class="timeline">
    <ol aria-label={$text.priceTimeline}>
      {#each segments as {terms, days, trend, change} (terms.from)}
        <li class={trend} style:flex-grow={days}>
          <div><strong>{formatPrice(terms.minor, terms.currency, $locale)}</strong><small>{cycleLabel(terms.every, $locale)}</small></div>
          <small>{fill($text.fromDate, {date: dateLabel(terms.from, $locale)})}<br>{note(trend, change)}</small>
        </li>
      {/each}
    </ol>
    <figcaption><small>{ended ? $text.fields.ends : $text.today}: {dateLabel(ended ? contract.ends : today, $locale)}</small></figcaption>
  </figure>
{/if}
