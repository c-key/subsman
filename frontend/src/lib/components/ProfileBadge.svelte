<script lang="ts">
  import type {Profile} from '../api/types';

  let {name, profiles}: {name: string; profiles: Profile[]} = $props();
  const look = $derived(profiles.find(p => p.name === name));
</script>
<span class="badge" style:--badge={look?.color}>
  {#if look?.image}<img src={look.image} alt="">{:else if look}<span class="dot"></span>{/if}
  {name}
</span>
