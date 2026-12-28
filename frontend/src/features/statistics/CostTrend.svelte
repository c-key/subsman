<script lang="ts">
  import type {Costs} from '../../lib/api/types';
  import {locale, monthLabel, text} from '../../lib/i18n';
  import {formatPrice} from '../../lib/money';
  import {axisMax, monthlyTrend, months, reach} from './costs';

  let {costs, today, currency, budget}: {costs: Costs; today: string; currency: string; budget: number | null} = $props();
  const id = $props.id();
  const range = $derived(months(today, -reach, reach));
  const values = $derived(monthlyTrend(range, costs, currency));
  const max = $derived(axisMax(Math.max(...values, budget ?? 0)));
  const price = (minor: number) => formatPrice(minor, currency, $locale);
  const x = (index: number) => index / range.length * 100;
  const y = (minor: number) => 100 - minor / max * 100;
  /** Steps, because a price applies until the next change. */
  const steps = (from: number, to: number) => values.slice(from, to)
    .map((value, i) => `${i ? 'V' : `M${x(from)} `}${y(value)}H${x(from + i + 1)}`).join('');
  const change = $derived(values[0] ? values[reach] / values[0] - 1 : null);
  const percent = $derived(new Intl.NumberFormat($locale === 'de' ? 'de-DE' : 'en-GB', {style: 'percent', maximumFractionDigits: 1, signDisplay: 'exceptZero'}));
</script>
<section aria-labelledby="{id}-title">
  <h3 id="{id}-title">{$text.costTrend}</h3>
  <div class="chart">
    <div class="axis" aria-hidden="true"><span>{price(max)}</span><span>{price(max / 2)}</span><span>{price(0)}</span></div>
    <div class="line">
      <svg viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true">
        <path class="area" d="{steps(0, range.length)}V100H0Z" />
        <path class="run" d={steps(0, reach + 1)} />
        <path class="run ahead" d="M{x(reach + 1)} {y(values[reach])}V{y(values[reach + 1])}{steps(reach + 1, range.length).replace(/^M\S+ \S+?H/, 'H')}" />
        {#if budget !== null}<path class="limit" d="M0 {y(budget)}H100" />{/if}
      </svg>
      <div class="scale" aria-hidden="true"><span>{monthLabel(range[0], $locale, 'short')}</span><span>{$text.today}</span><span>{monthLabel(range[range.length - 1], $locale, 'short')}</span></div>
    </div>
  </div>
  <p><small>{$text.costTrendHint}{#if budget !== null}{' '}{$text.budgetLine}{/if}
    {#if change !== null}<strong>{percent.format(change)}</strong> {$text.since.replace('{date}', monthLabel(range[0], $locale))}.{/if}</small></p>
  <details>
    <summary>{$text.values}</summary>
    <ul class="amounts">{#each range as month, i (month)}<li><span>{monthLabel(month, $locale)}</span><span>{price(values[i])}</span></li>{/each}</ul>
  </details>
</section>
