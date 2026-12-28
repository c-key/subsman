<script lang="ts">
  import {untrack} from 'svelte';
  import {startsLowercase} from '../casing';
  import {text} from '../i18n';

  let {value, known = []}: {value: string; known?: string[]} = $props();
  // Nobody is asked again about a name that is already stored.
  const initial = untrack(() => value);
  const visible = $derived(startsLowercase(value) && value !== initial && !known.includes(value.trim()));
</script>
<!-- Only a question, saving stays possible. -->
<div class="case-hint" aria-live="polite">{#if visible}<small>{$text.lowercaseHint}</small>{/if}</div>
