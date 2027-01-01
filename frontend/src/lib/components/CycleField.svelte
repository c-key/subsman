<script lang="ts">
  import type {Cycle, Unit} from '../api/types';
  import {locale, text, unitLabel} from '../i18n';

  let {label, value = $bindable(), empty, disabled = false}: {label: string; value: Cycle | null; empty: string; disabled?: boolean} = $props();
  // Same limits as CycleUnit in PHP.
  const limits: Record<Unit, number> = {day: 366, week: 104, month: 120, year: 10};
  const units = Object.keys(limits) as Unit[];

  function select(unit: string) {
    value = unit ? {count: value?.count ?? 1, unit: unit as Unit} : null;
  }
</script>
<fieldset class="cycle" {disabled}>
  <legend>{label}</legend>
  {#if value}
    <input type="number" aria-label="{label}: {$text.count}" required min="1" max={limits[value.unit]} bind:value={value.count}>
  {/if}
  <select aria-label="{label}: {$text.unit}" value={value?.unit ?? ''} onchange={(e) => select(e.currentTarget.value)}>
    <option value="">{empty}</option>
    {#each units as unit}<option value={unit}>{unitLabel(unit, value?.count ?? 1, $locale)}</option>{/each}
  </select>
</fieldset>
