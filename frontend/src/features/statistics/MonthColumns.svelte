<script lang="ts">
  import type {Card, Costs} from '../../lib/api/types';
  import {locale, monthLabel, text} from '../../lib/i18n';
  import {formatPrice} from '../../lib/money';
  import type {Grouping} from '../contracts/list';
  import {axisMax, columns, months, reach, type Series} from './costs';

  interface Props {cards: Card[]; costs: Costs; today: string; currency: string; by: Grouping; groups: Series[]; busy: boolean; onOpen: (id: string) => void}
  let {cards, costs, today, currency, by, groups, busy, onOpen}: Props = $props();
  const id = $props.id();
  let period = $state<'next' | 'last'>('next');
  let chosen = $state('');
  const data = $derived(columns(period === 'next' ? months(today, 0, reach) : months(today, -reach, 0), cards, costs, currency, by, groups));
  const max = $derived(axisMax(Math.max(...data.map(c => c.minor))));
  const selected = $derived(data.find(c => c.month === chosen) ?? data.find(c => c.month === today.slice(0, 7)) ?? data[0]);
  const payments = $derived(costs.payments
    .filter(p => p.month === selected.month && p.currency === currency)
    .map(p => {
      const card = cards.find(c => c.id === p.id);
      return {...p, name: card?.name ?? '', color: groups.find(g => g.labels.includes(card?.[by] ?? ''))?.color ?? 0};
    })
    .sort((a, b) => b.minor - a.minor));
  const price = (minor: number) => formatPrice(minor, currency, $locale);
</script>
<section aria-labelledby="{id}-title">
  <div class="heading">
    <h3 id="{id}-title">{$text.paymentsByMonth}</h3>
    <div class="switch small" role="group" aria-label={$text.period}>
      {#each ['last', 'next'] as const as key}
        <button type="button" class="outline" aria-pressed={period === key} onclick={() => { period = key; }}>{$text.chartPeriods[key]}</button>
      {/each}
    </div>
  </div>
  <div class="chart">
    <div class="axis" aria-hidden="true"><span>{price(max)}</span><span>{price(max / 2)}</span><span>{price(0)}</span></div>
    <div class="columns">
      {#each data as {month, minor, parts} (month)}
        <button type="button" aria-pressed={selected.month === month} aria-label="{monthLabel(month, $locale)}: {price(minor)}" title="{monthLabel(month, $locale)}: {price(minor)}" onclick={() => { chosen = month; }}>
          <span class="stack">{#each parts as part (part.color)}<span class="series-{part.color}" style:height="{part.minor / max * 100}%"></span>{/each}</span>
          <span class="tick">{monthLabel(month, $locale, 'narrow')}</span></button>
      {/each}
    </div>
  </div>
  <div aria-live="polite">
    <p><strong>{monthLabel(selected.month, $locale)}: {price(selected.minor)}</strong></p>
    {#if payments.length}<ul class="amounts">
      {#each payments as payment (payment.id)}
        <li class="tone-{payment.color}"><span class="key"><button class="text" type="button" disabled={busy} onclick={() => onOpen(payment.id)}>{payment.name}</button></span><span>{price(payment.minor)}</span></li>
      {/each}
    </ul>{/if}
  </div>
</section>
