<script lang="ts">
  let {tags}: {tags: string[]} = $props();
</script>
{#if tags.length}<span class="tags">{#each tags as tag (tag)}<span class="tag">{tag}</span>{/each}</span>{/if}
