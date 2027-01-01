<script lang="ts">
  import {fill, text} from '../../lib/i18n';
  import {activeFilters, noFilters, unassigned, withoutFilter, type ActiveFilter, type Filters} from './list';

  /** `onRemoved` can move the focus, because the pressed button disappears. */
  let {filters = $bindable(), onRemoved}: {filters: Filters; onRemoved: () => void} = $props();
  const chips = $derived(activeFilters(filters).map(filter => ({
    filter,
    field: filter.key === 'state' ? $text.fields.status : $text.fields[filter.key],
    name: label(filter, $text.unassigned, $text.stateFilters),
  })));
  function label({key, value}: ActiveFilter, none: string, states: Record<string, string>) {
    if (key === 'state') return states[value];
    return value === unassigned ? none : value;
  }
  function change(next: Filters) {
    filters = next;
    onRemoved();
  }
</script>
{#if chips.length}
  <div class="chips">
    <ul aria-label={$text.activeFilters}>
      {#each chips as {filter, field, name} (filter.key + filter.value)}
        <li><span><small>{field}:</small> {name}</span>
          <button type="button" aria-label={fill($text.removeFilter, {name: `${field} ${name}`})} title={fill($text.removeFilter, {name: `${field} ${name}`})} onclick={() => change(withoutFilter(filters, filter))}>×</button></li>
      {/each}
    </ul>
    <button class="text" type="button" onclick={() => change({...noFilters(), search: filters.search})}>{$text.resetFilters}</button>
  </div>
{/if}
