<script lang="ts">
  import {arc, type Slice} from './costs';

  /** `active` is the colour of the highlighted slice. */
  let {slices, active = $bindable(), title, value, note}: {slices: Slice[]; active: number | null; title: string; value: string; note: string} = $props();
  const arcs = $derived(slices.map((slice, i) => ({...slice, path: arc(slices.slice(0, i).reduce((sum, s) => sum + s.percent, 0), slice.percent)})));
</script>
<!-- The list beside it names the same values and highlights the slices as well. -->
<div class="donut" aria-hidden="true">
  <svg viewBox="0 0 42 42">
    {#each arcs as {color, path} (color)}
      <path role="presentation" class={[`arc-${color}`, {faded: active !== null && active !== color}]} d={path}
        onpointerenter={() => { active = color; }} onpointerleave={(event) => { if (event.pointerType !== 'touch') active = null; }} />
    {/each}
  </svg>
  <p><small>{title}</small><strong>{value}</strong><small>{note}</small></p>
</div>
