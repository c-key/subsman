<script lang="ts">
  import type {Card} from '../../lib/api/types';
  import {text} from '../../lib/i18n';
  import {filterKeys, labelsOf, unassigned, withoutFilter, type FilterKey, type Filters} from './list';

  let {id, cards, filters = $bindable()}: {id: string; cards: Card[]; filters: Filters} = $props();
  const states = ['current', 'open', 'cancelled', 'suspended', 'upcoming', 'ended', 'all'] as const;

  // Not bind:group, which would share one group between all fields of the loop.
  function choose(key: FilterKey, value: string, checked: boolean) {
    filters = checked ? {...filters, [key]: [...filters[key], value]} : withoutFilter(filters, {key, value});
  }
</script>
<section class="panel filters" {id} aria-label={$text.filter}>
  <label>{$text.fields.status}
    <select bind:value={filters.state}>{#each states as state}<option value={state}>{$text.stateFilters[state]}</option>{/each}</select></label>
  {#each filterKeys as key}
    <fieldset>
      <legend>{$text.fields[key]}</legend>
      <div class="options">
        {#each [...labelsOf(cards, key), unassigned] as value (value)}
          <label><input type="checkbox" checked={filters[key].includes(value)} onchange={(event) => choose(key, value, event.currentTarget.checked)}>{value === unassigned ? $text.unassigned : value}</label>
        {/each}
      </div>
    </fieldset>
  {/each}
  <small>{$text.filterHint}</small>
</section>
