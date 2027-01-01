<script lang="ts">
  import type {Card} from '../../lib/api/types';
  import {locale, text} from '../../lib/i18n';
  import {formatPrice} from '../../lib/money';
  import {shares, type Grouping} from '../contracts/list';
  import {slicesOf, type Part, type Series} from './costs';
  import Donut from './Donut.svelte';

  interface Props {running: Card[]; currency: string; by: Grouping; groups: Series[]; busy: boolean; onOpen: (id: string) => void}
  let {running, currency, by, groups, busy, onOpen}: Props = $props();
  let active = $state<number | null>(null);
  let opened = $state<string | null>(null);
  const total = $derived(running.reduce((sum, c) => sum + (c.yearlyMinor ?? 0), 0));
  const parts = $derived(shares(running, currency, by).map(share => ({
    ...share, color: groups.find(g => g.labels.includes(share.label))?.color ?? 0, cards: running.filter(c => c[by] === share.label),
  })));
  const slices = $derived(slicesOf(parts.map((p): Part => ({color: p.color, minor: p.yearly}))));
  const shown = $derived(groups.find(g => g.color === active));
  const minor = $derived(slices.find(s => s.color === active));
  const percent = $derived(new Intl.NumberFormat($locale === 'de' ? 'de-DE' : 'en-GB', {style: 'percent', maximumFractionDigits: 1}));
  const monthly = (yearly: number) => formatPrice(Math.round(yearly / 12), currency, $locale);
</script>
<h3>{$text.shares}: {$text.fields[by]}</h3>
<div class="split">
  <Donut {slices} bind:active title={shown ? (shown.rest ? $text.others : shown.labels[0] || $text.unassigned) : $text.total}
    value={monthly(minor?.minor ?? total)} note={minor ? `${$text.perMonth} · ${percent.format(minor.percent / 100)}` : $text.perMonth} />
  <ul class="bars">
    {#each parts as {label, color, cards, yearly, percent: share} (label)}
      <li class={[`tone-${color}`, {active: active === color}]} onpointerenter={() => { active = color; }} onpointerleave={() => { active = null; }}>
        <span class="key"><button class="text" type="button" aria-expanded={opened === label} onfocus={() => { active = color; }} onblur={() => { active = null; }}
          onclick={() => { opened = opened === label ? null : label; }}>{label || $text.unassigned}</button></span>
        <span>{monthly(yearly)} {$text.perMonth} · {percent.format(share / 100)}</span>
        <progress max="100" value={share} aria-label={label || $text.unassigned}></progress>
        {#if opened === label}
          <ul class="amounts">
            {#each cards as card (card.id)}
              <li><button class="text" type="button" disabled={busy} onclick={() => onOpen(card.id)}>{card.name}</button><span>{monthly(card.yearlyMinor ?? 0)}</span></li>
            {/each}
          </ul>
        {/if}
      </li>
    {/each}
  </ul>
</div>
