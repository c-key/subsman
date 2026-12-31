<script lang="ts">
  import type {Card} from '../../lib/api/types';
  import type {MonthlyCosts} from '../../lib/rates';
  import {locale, monthLabel, text} from '../../lib/i18n';
  import {formatPrice} from '../../lib/money';
  import type {Grouping} from '../contracts/list';
  import {axisMax, sumParts, type Column, type Series} from './costs';
  import MonthBands from './MonthBands.svelte';
  import {tick} from './period';

  interface Props {cards: Card[]; costs: MonthlyCosts; data: Column[]; currency: string; by: Grouping; groups: Series[]; busy: boolean; onOpen: (id: string) => void}
  let {cards, costs, data, currency, by, groups, busy, onOpen}: Props = $props();
  const id = $props.id();
  let chosen = $state('');
  const max = $derived(axisMax(Math.max(...data.map(c => c.minor))));
  // A single month needs no summary, its contracts are shown at once.
  const selected = $derived(data.length === 1 ? data[0] : data.find(c => c.month === chosen));
  const summary = $derived(sumParts(data));
  const total = $derived(summary.reduce((sum, p) => sum + p.minor, 0));
  const payments = $derived(costs.payments
    .filter(p => p.month === selected?.month && p.currency === currency)
    .map(p => {
      const card = cards.find(c => c.id === p.id);
      return {...p, name: card?.name ?? '', color: groups.find(g => g.labels.includes(card?.[by] ?? ''))?.color ?? 0};
    })
    .sort((a, b) => b.minor - a.minor));
  const price = (minor: number) => formatPrice(minor, currency, $locale);
  const percent = $derived(new Intl.NumberFormat($locale === 'de' ? 'de-DE' : 'en-GB', {style: 'percent', maximumFractionDigits: 1}));
  const nameOf = (color: number) => {
    const group = groups.find(g => g.color === color);
    return group?.rest ? $text.others : group?.labels[0] || $text.unassigned;
  };
</script>
<section aria-labelledby="{id}-title">
  <h3 id="{id}-title">{$text.paymentsByMonth}</h3>
  <div class="chart">
    <div class="axis" aria-hidden="true"><span>{price(max)}</span><span>{price(max / 2)}</span><span>{price(0)}</span></div>
    <MonthBands months={data.map(c => c.month)} label={$text.paymentsByMonth} name={(i) => `${monthLabel(data[i].month, $locale)}: ${price(data[i].minor)}`}
      selected={selected?.month ?? ''} onSelect={(month) => { chosen = chosen === month ? '' : month; }}>
      {#snippet children(index)}
        <span class="stack">{#each data[index].parts as part (part.color)}<span class="series-{part.color}" data-key={part.color} style:height="{part.minor / max * 100}%"></span>{/each}</span>
        <span class="tick">{tick(data[index].month, data.length, $locale)}</span>
      {/snippet}
      {#snippet details(index, key)}
        <strong>{monthLabel(data[index].month, $locale)}: {price(data[index].minor)}</strong>
        {#each data[index].parts as {color, minor} (color)}
          <span class={['row', `tone-${color}`, {active: key === String(color)}]}><span class="key">{nameOf(color)}</span><span>{price(minor)} · {percent.format(minor / data[index].minor)}</span></span>
        {/each}
      {/snippet}
    </MonthBands>
  </div>
  <div aria-live="polite">
    {#if selected}
      <p><strong>{monthLabel(selected.month, $locale)}: {price(selected.minor)}</strong></p>
      {#if payments.length}<ul class="amounts">
        {#each payments as payment (payment.id)}
          <li class="tone-{payment.color}"><span class="key"><button class="text" type="button" disabled={busy} onclick={() => onOpen(payment.id)}>{payment.name}</button></span><span>{price(payment.minor)}</span></li>
        {/each}
      </ul>{/if}
    {:else}
      <p><strong>{$text.paymentsTotal}: {price(total)}</strong> <small>{$text.pickMonth}</small></p>
      {#if summary.length}<ul class="amounts">
        {#each summary as {color, minor} (color)}
          <li class="tone-{color}"><span class="key">{nameOf(color)}</span><span>{price(minor)} · {percent.format(minor / total)}</span></li>
        {/each}
      </ul>{/if}
    {/if}
  </div>
</section>
