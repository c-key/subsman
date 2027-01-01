<script lang="ts">
  import type {Logo} from '../api/types';

  let {name, logos}: {name: string; logos: Logo[]} = $props();
  const image = $derived(logos.find(l => l.name === name)?.image);
</script>
<!-- Decorative, the name of the provider always stands next to it. -->
{#if image}<img class="logo" src={image} alt="">{/if}
