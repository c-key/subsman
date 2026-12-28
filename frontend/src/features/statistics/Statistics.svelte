<script lang="ts">
  import type {Budget, Costs, Overview} from '../../lib/api/types';
  import {locale, monthLabel, text} from '../../lib/i18n';
  import {formatPrice} from '../../lib/money';
  import Totals from '../../lib/components/Totals.svelte';
  import {groupings, namesOf, shares, totals, type Grouping} from '../contracts/list';
  import BudgetPanel from './BudgetPanel.svelte';
  import CostTrend from './CostTrend.svelte';
  import Donut from './Donut.svelte';
  import MonthColumns from './MonthColumns.svelte';
  import {columns, months, reach, series} from './costs';

  interface Props {
    overview: Overview; costs: Costs | null; busy: boolean; onOpen: (id: string) => void;
    onSaveBudget: (budget: Budget) => Promise<boolean>; onRemoveBudget: (budget: Budget) => void; onInvalid: (field: string) => void;
  }
  let {overview, costs, busy, onOpen, onSaveBudget, onRemoveBudget, onInvalid}: Props = $props();
  let grouping = $state<Grouping>('category');
  const cards = $derived(overview.contracts);
  const percent = $derived(new Intl.NumberFormat($locale === 'de' ? 'de-DE' : 'en-GB', {style: 'percent', maximumFractionDigits: 1}));
  const sections = $derived([...new Set([...totals(cards).map(t => t.currency), ...(costs?.payments ?? []).map(p => p.currency)])].sort().map(currency => {
    const running = cards.filter(c => c.currency === currency && c.yearlyMinor !== null).sort((a, b) => (b.yearlyMinor ?? 0) - (a.yearlyMinor ?? 0));
    const groups = series(cards, costs, currency, grouping);
    const parts = shares(cards, currency, grouping).map(share => ({...share, color: groups.find(g => g.labels.includes(share.label))?.color ?? 0}));
    return {
      currency, running, groups, parts,
      yearly: totals(running)[0]?.yearly ?? 0,
      slices: groups.map(({color}) => ({color, percent: parts.filter(p => p.color === color).reduce((sum, p) => sum + p.percent, 0)})),
      peak: costs ? columns(months(overview.today, 0, reach), cards, costs, currency, grouping, []).reduce((a, b) => b.minor > a.minor ? b : a) : null,
      budget: overview.budgets.find(b => b.currency === currency && !b.category)?.minor ?? null,
    };
  }));
  const price = (minor: number, currency: string) => formatPrice(Math.round(minor), currency, $locale);
</script>
<BudgetPanel budgets={overview.budgets} {cards} categories={namesOf(overview.labels, 'category')} {busy} onSave={onSaveBudget} onRemove={onRemoveBudget} {onInvalid} />
{#if sections.length}
  <div class="toolbar">
    <label>{$text.groupBy}
      <select bind:value={grouping}>{#each groupings as key}<option value={key}>{$text.fields[key]}</option>{/each}</select></label>
  </div>
{/if}
{#each sections as {currency, running, groups, parts, yearly, slices, peak, budget} (currency)}
  <section class="panel statistics" aria-label={currency}>
    <h2>{currency}</h2>
    <Totals totals={[{currency, yearly}]} />
    <dl class="facts">
      <div><dt>{$text.runningContracts}</dt><dd>{running.length}</dd></div>
      <div><dt>{$text.perDay}</dt><dd>{price(yearly / 365, currency)}</dd></div>
      {#if peak?.minor}<div><dt>{$text.peakMonth}</dt><dd>{monthLabel(peak.month, $locale)}: {price(peak.minor, currency)}</dd></div>{/if}
    </dl>
    {#if parts.length}
      <h3>{$text.shares}: {$text.fields[grouping]}</h3>
      <div class="split">
        <Donut {slices} />
        <ul class="bars">
          {#each parts as {label, yearly: part, percent: share, color} (label)}
            <li class="tone-{color}">
              <span class="key">{label || $text.unassigned}</span>
              <span>{price(part / 12, currency)} {$text.perMonth} · {percent.format(share / 100)}</span>
              <progress max="100" value={share} aria-label={label || $text.unassigned}></progress>
            </li>
          {/each}
        </ul>
      </div>
    {/if}
    {#if costs}
      <MonthColumns {cards} {costs} today={overview.today} {currency} by={grouping} {groups} {busy} {onOpen} />
      <CostTrend {costs} today={overview.today} {currency} {budget} />
    {/if}
    {#if running.length > 1}
      <h3>{$text.mostExpensive}</h3>
      <ol class="amounts">
        {#each running.slice(0, 5) as card (card.id)}
          <li><button class="text" type="button" disabled={busy} onclick={() => onOpen(card.id)}>{card.name}</button><span>{price(card.yearlyMinor ?? 0, currency)} {$text.perYear}</span></li>
        {/each}
      </ol>
    {/if}
  </section>
{:else}<p>{$text.emptyStatistics}</p>{/each}
{#if !costs}<p aria-busy="true">{$text.loading}</p>{/if}
<p><small>{$text.statisticsHint}</small></p>
