<script lang="ts">
  import type {Budget, Costs, Overview} from '../../lib/api/types';
  import {locale, monthLabel, text} from '../../lib/i18n';
  import {formatPrice} from '../../lib/money';
  import {convertCard, monthlyCosts, targetOf} from '../../lib/rates';
  import CurrencyPicker from '../../lib/components/CurrencyPicker.svelte';
  import Totals from '../../lib/components/Totals.svelte';
  import {groupings, namesOf, totals, type Grouping} from '../contracts/list';
  import BudgetPanel from './BudgetPanel.svelte';
  import CostTrend from './CostTrend.svelte';
  import MonthColumns from './MonthColumns.svelte';
  import {columns, series} from './costs';
  import {monthsBetween, type Period} from './period';
  import PeriodPicker from './PeriodPicker.svelte';
  import Shares from './Shares.svelte';

  interface Props {
    overview: Overview; costs: Costs | null; onCurrency: (currency: string) => void; period: Period; busy: boolean; onOpen: (id: string) => void; onPeriod: (period: Period) => void;
    onSaveBudget: (budget: Budget) => Promise<boolean>; onRemoveBudget: (budget: Budget) => void; onInvalid: (field: string) => void;
  }
  let {overview, costs: loaded, period, busy, onOpen, onPeriod, onSaveBudget, onRemoveBudget, onInvalid, onCurrency}: Props = $props();
  let grouping = $state<Grouping>('category');
  const target = $derived(targetOf(overview));
  const cards = $derived(overview.contracts.map(card => convertCard(card, target)));
  const costs = $derived(loaded && monthlyCosts(loaded, target));
  const used = $derived([...overview.contracts, ...(loaded?.payments ?? [])].map(row => row.currency));
  // The delivered range, a newly chosen one may still be loading.
  const range = $derived(costs ? monthsBetween(costs.from, costs.to) : []);
  const sections = $derived([...new Set([...totals(cards).map(t => t.currency), ...(costs?.payments ?? []).map(p => p.currency)])].sort().map(currency => {
    const running = cards.filter(c => c.currency === currency && c.yearlyMinor !== null).sort((a, b) => (b.yearlyMinor ?? 0) - (a.yearlyMinor ?? 0));
    const groups = series(cards, costs, currency, grouping);
    const data = costs ? columns(range, cards, costs, currency, grouping, groups) : [];
    return {
      currency, running, groups, data,
      yearly: totals(running)[0]?.yearly ?? 0,
      peak: data.length > 1 ? data.reduce((a, b) => b.minor > a.minor ? b : a) : null,
      budget: overview.budgets.find(b => b.currency === currency && !b.category)?.minor ?? null,
    };
  }));
  const price = (minor: number, currency: string) => formatPrice(Math.round(minor), currency, $locale);
</script>
<BudgetPanel budgets={overview.budgets} cards={overview.contracts} {target} categories={namesOf(overview.labels, 'category')} {busy} onSave={onSaveBudget} onRemove={onRemoveBudget} {onInvalid} />
{#if sections.length || costs}
  <div class="toolbar">
    <PeriodPicker {period} today={overview.today} {busy} onSelect={onPeriod} />
    <label>{$text.groupBy}
      <select bind:value={grouping}>{#each groupings as key}<option value={key}>{$text.fields[key]}</option>{/each}</select></label>
  </div>
  <CurrencyPicker {overview} {used} {busy} onSelect={onCurrency} />
{/if}
{#each sections as {currency, running, groups, data, yearly, peak, budget} (currency)}
  <section class="panel statistics" aria-label={currency}>
    <h2>{currency}</h2>
    <Totals totals={[{currency, yearly}]} />
    <dl class="facts">
      <div><dt>{$text.runningContracts}</dt><dd>{running.length}</dd></div>
      <div><dt>{$text.perDay}</dt><dd>{price(yearly / 365, currency)}</dd></div>
      {#if peak?.minor}<div><dt>{$text.peakMonth}</dt><dd>{monthLabel(peak.month, $locale)}: {price(peak.minor, currency)}</dd></div>{/if}
    </dl>
    {#if running.length}<Shares {running} {currency} by={grouping} {groups} {busy} {onOpen} />{/if}
    {#if costs}
      <MonthColumns {cards} {costs} {data} {currency} by={grouping} {groups} {busy} {onOpen} />
      <CostTrend {costs} {range} today={overview.today} {currency} {budget} />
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
