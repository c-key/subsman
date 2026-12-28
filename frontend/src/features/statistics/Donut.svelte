<script lang="ts">
  let {slices}: {slices: {color: number; percent: number}[]} = $props();
  const arcs = $derived(slices.map((slice, i) => ({...slice, start: slices.slice(0, i).reduce((sum, s) => sum + s.percent, 0)})));
</script>
<!-- The list beside it names the same values. -->
<svg class="donut" viewBox="0 0 42 42" aria-hidden="true">
  {#each arcs as {color, percent, start} (color)}
    <circle class="arc-{color}" cx="21" cy="21" r="15.9" pathLength="100" stroke-dasharray="{percent} {100 - percent}" stroke-dashoffset={-start} />
  {/each}
</svg>
