<script lang="ts">
  let {label, value = $bindable(), known}: {label: string; value: string; known: string[]} = $props();
  const id = $props.id();
</script>
<label>{label} <input maxlength="80" list="{id}-known" autocomplete="off" bind:value></label>
<datalist id="{id}-known">{#each known as option}<option value={option}></option>{/each}</datalist>
