<script lang="ts">
  import type {Overview} from '../api/types';
  import {dateLabel, fill, locale, text} from '../i18n';
  import {currenciesOf, targetOf} from '../rates';

  /** `used` are the currencies of the shown contracts. A single one needs no conversion. */
  let {overview, used, busy, onSelect}: {overview: Overview; used: (string | null)[]; busy: boolean; onSelect: (currency: string) => void} = $props();
  const target = $derived(targetOf(overview));
  const needed = $derived(!!target || new Set(used.filter(Boolean)).size > 1);
</script>
{#if overview.rates && needed}
  <div class="conversion">
    <label>{$text.totalsIn}
      <select disabled={busy} value={target?.currency ?? ''} onchange={(e) => onSelect(e.currentTarget.value)}>
        <option value="">{$text.eachCurrency}</option>
        {#each currenciesOf(overview.rates) as currency (currency)}<option>{currency}</option>{/each}
      </select></label>
    {#if target}<small>{fill($text.convertedHint, {date: dateLabel(overview.rates.day, $locale)})}</small>{/if}
  </div>
{/if}
