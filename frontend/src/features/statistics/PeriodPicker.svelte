<script lang="ts">
  import {locale, monthLabel, text} from '../../lib/i18n';
  import {choose, periodLabel, presets, step, type Period, type Preset} from './period';

  let {period, today, busy, onSelect}: {period: Period; today: string; busy: boolean; onSelect: (period: Period) => void} = $props();
  // The form for an own period opens before anything is loaded.
  let editing = $state(false);
  let draft = $state({from: {year: 0, month: ''}, to: {year: 0, month: ''}});
  const numbers = Array.from({length: 12}, (_, i) => String(i + 1).padStart(2, '0'));
  const split = (month: string) => ({year: Number(month.slice(0, 4)), month: month.slice(5)});
  const label = $derived(periodLabel(period, $locale));

  function change(event: Event & {currentTarget: HTMLSelectElement}) {
    const preset = event.currentTarget.value as Preset;
    editing = preset === 'custom';
    if (preset === 'custom') draft = {from: split(period.from), to: split(period.to)};
    else onSelect(choose(preset, today.slice(0, 7)));
  }
  function move(direction: -1 | 1) {
    const next = step(period, direction);
    if (next) onSelect(next);
  }
  function submit(event: SubmitEvent) {
    event.preventDefault();
    onSelect({preset: 'custom', from: `${draft.from.year}-${draft.from.month}`, to: `${draft.to.year}-${draft.to.month}`});
  }
</script>
<label>{$text.period}
  <select value={editing ? 'custom' : period.preset} disabled={busy} onchange={change}>{#each presets as key}<option value={key}>{$text.chartPeriods[key]}</option>{/each}</select></label>
{#if editing || period.preset === 'custom'}
  <form class="range" onsubmit={submit}>
    {#each ['from', 'to'] as const as end}
      <fieldset>
        <legend>{$text.range[end]}</legend>
        <select aria-label="{$text.range[end]}: {$text.month}" bind:value={draft[end].month}>{#each numbers as number}<option value={number}>{monthLabel(`2000-${number}`, $locale, 'month')}</option>{/each}</select>
        <input type="number" required min="1970" max="2199" aria-label="{$text.range[end]}: {$text.year}" bind:value={draft[end].year}>
      </fieldset>
    {/each}
    <button disabled={busy}>{$text.show}</button>
  </form>
{:else if step(period, 1)}
  <div class="stepper" role="group" aria-label={$text.period}>
    <button type="button" class="outline" disabled={busy} aria-label={$text.earlier} onclick={() => move(-1)}>‹</button>
    <strong aria-live="polite">{label}</strong>
    <button type="button" class="outline" disabled={busy} aria-label={$text.laterPeriod} onclick={() => move(1)}>›</button>
  </div>
{:else}<strong class="chosen">{label}</strong>{/if}
