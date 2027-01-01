<script lang="ts">
  import type {State} from '../api/types';
  import {text} from '../i18n';

  let {state, cancellation = null}: {state: State; cancellation?: 'sent' | 'confirmed' | null} = $props();
</script>
{#if state === 'suspended'}
  <mark class="paused" title={$text.states.suspended}><svg role="img" aria-label={$text.states.suspended} viewBox="0 0 16 16"><path d="M3 2h4v12H3zM9 2h4v12H9z" /></svg></mark>
{:else if state !== 'active'}<mark>{$text.states[state]}</mark>{/if}
{#if cancellation && state !== 'ended'} <mark>{$text.cancellations[cancellation]}</mark>{/if}
