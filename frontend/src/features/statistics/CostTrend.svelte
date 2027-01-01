<script lang="ts">
  import type {MonthlyCosts} from '../../lib/rates';
  import {fill, locale, monthLabel, text} from '../../lib/i18n';
  import {formatPrice} from '../../lib/money';
  import {axisMax, monthlyTrend} from './costs';
  import MonthBands from './MonthBands.svelte';

  let {costs, range, today, currency, budget}: {costs: MonthlyCosts; range: string[]; today: string; currency: string; budget: number | null} = $props();
  const id = $props.id();
  const values = $derived(monthlyTrend(range, costs, currency));
  const max = $derived(axisMax(Math.max(...values, budget ?? 0)));
  /** Number of months up to and including the current one, the rest is planned. */
  const past = $derived(range.filter(month => month <= today.slice(0, 7)).length);
  const price = (minor: number) => formatPrice(minor, currency, $locale);
  const x = (index: number) => index / range.length * 100;
  const y = (minor: number) => 100 - minor / max * 100;
  /** Steps, because a price applies until the next change. */
  const steps = (from: number, to: number) => values.slice(from, to).map((value, i) => `V${y(value)}H${x(from + i + 1)}`).join('');
  const change = $derived(values.length > 1 && values[0] ? values[values.length - 1] / values[0] - 1 : null);
  const percent = $derived(new Intl.NumberFormat($locale === 'de' ? 'de-DE' : 'en-GB', {style: 'percent', maximumFractionDigits: 1, signDisplay: 'exceptZero'}));
  const difference = (index: number) => index ? values[index] - values[index - 1] : 0;
</script>
<section aria-labelledby="{id}-title">
  <h3 id="{id}-title">{$text.costTrend}</h3>
  <div class="chart">
    <div class="axis" aria-hidden="true"><span>{price(max)}</span><span>{price(max / 2)}</span><span>{price(0)}</span></div>
    <div class="line">
      <svg viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true">
        <path class="area" d="M0 100{steps(0, range.length)}V100Z" />
        {#if past}<path class="run" d="M0 {y(values[0])}{steps(0, past)}" />{/if}
        {#if past < range.length}<path class="run ahead" d="M{x(past)} {y(values[Math.max(past - 1, 0)])}{steps(past, range.length)}" />{/if}
        {#if budget !== null}<path class="limit" d="M0 {y(budget)}H100" />{/if}
      </svg>
      <MonthBands months={range} label={$text.costTrend} name={(i) => `${monthLabel(range[i], $locale)}: ${price(values[i])}`}>
        {#snippet details(index)}
          <strong>{monthLabel(range[index], $locale)}: {price(values[index])}</strong>
          {#if index >= past}<span>{$text.planned}</span>{/if}
          {#if difference(index)}<span>{fill($text.sinceLastMonth, {amount: (difference(index) > 0 ? '+' : '−') + price(Math.abs(difference(index)))})}</span>{/if}
          {#if budget !== null}<span>{fill(values[index] > budget ? $text.budgetOver : $text.budgetLeft, {amount: price(Math.abs(budget - values[index]))})}</span>{/if}
        {/snippet}
      </MonthBands>
      <div class="scale" aria-hidden="true"><span>{monthLabel(range[0], $locale, 'short')}</span>{#if range.length > 1}<span>{monthLabel(range[range.length - 1], $locale, 'short')}</span>{/if}</div>
    </div>
  </div>
  <p><small>{$text.costTrendHint}{#if budget !== null}{' '}{$text.budgetLine}{/if}
    {#if change !== null}<strong>{percent.format(change)}</strong> {fill($text.fromTo, {from: monthLabel(range[0], $locale), to: monthLabel(range[range.length - 1], $locale)})}{/if}</small></p>
  <details>
    <summary>{$text.values}</summary>
    <ul class="amounts">{#each range as month, i (month)}<li><span>{monthLabel(month, $locale)}</span><span>{price(values[i])}</span></li>{/each}</ul>
  </details>
</section>
