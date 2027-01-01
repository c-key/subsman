<script lang="ts">
  import {text} from '../../lib/i18n';

  let {days = $bindable(), disabled}: {days: number[]; disabled: boolean} = $props();
  const limit = 5;
  /** The next shorter usual value. Duplicates are dropped when saving. */
  const suggestion = () => [30, 14, 7, 3, 1].find(value => value < Math.min(...days)) ?? 0;
</script>
<div class="toolbar">
  {#each days as value, index}
    <div class="removable">
      <label>{$text.fields.leadDays} <input type="number" required min="0" max="365" {disabled} bind:value={days[index]}></label>
      {#if days.length > 1}<button class="text" type="button" {disabled} aria-label="{$text.remove}: {value} {$text.fields.leadDays}" onclick={() => days.splice(index, 1)}>×</button>{/if}
    </div>
  {/each}
  {#if days.length < limit}<button class="secondary outline" type="button" {disabled} onclick={() => days.push(suggestion())}>{$text.addReminder}</button>{/if}
</div>
