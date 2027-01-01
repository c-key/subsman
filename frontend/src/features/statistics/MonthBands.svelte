<script lang="ts">
  import type {Snippet} from 'svelte';

  interface Props {
    months: string[]; label: string;
    /** Accessible name of a month, holds the most important value. */
    name: (index: number) => string;
    /** Details of a month. The second value is the data-key of the part below the pointer. */
    details: Snippet<[number, string]>;
    children?: Snippet<[number]>;
    selected?: string; onSelect?: (month: string) => void;
  }
  let {months, label, name, details, children, selected, onSelect}: Props = $props();
  const id = $props.id();
  let bands: HTMLElement;
  let hovered = $state<{month: string; key: string} | null>(null);
  let focused = $state('');
  /** All months share one tab stop, the arrow keys move between them. */
  let current = $state('');
  const stop = $derived(months.includes(current) ? current : months.find(m => m === selected) ?? months[0]);
  const active = $derived(months.indexOf(hovered?.month ?? focused));
  const place = $derived((active + .5) / months.length * 100);

  function point(event: PointerEvent, month: string) {
    const part = event.target instanceof Element ? event.target.closest<HTMLElement>('[data-key]') : null;
    hovered = {month, key: part?.dataset.key ?? ''};
  }
  // A finger has no way to hover, so the details stay until it taps elsewhere.
  function leave(event: PointerEvent) { if (event.pointerType !== 'touch') hovered = null; }
  function outside(event: PointerEvent) { if (event.target instanceof Node && !bands.contains(event.target)) hovered = null; }
  function press(event: KeyboardEvent, index: number) {
    if (event.key === 'Escape') { hovered = null; focused = ''; return; }
    const target = {ArrowLeft: index - 1, ArrowRight: index + 1, Home: 0, End: months.length - 1}[event.key];
    if (target === undefined) return;
    event.preventDefault();
    bands.querySelectorAll('button')[Math.max(0, Math.min(target, months.length - 1))].focus();
  }
  function focus(event: FocusEvent & {currentTarget: HTMLElement}, month: string) {
    current = month;
    if (event.currentTarget.matches(':focus-visible')) { hovered = null; focused = month; }
  }
</script>
<svelte:document onpointerdown={outside} />
<div class={{columns: true, dense: months.length > 24}} role="group" aria-label={label} bind:this={bands}>
  {#each months as month, index (month)}
    <button type="button" class={{active: index === active}} aria-label={name(index)} aria-pressed={onSelect && selected === month} aria-describedby={index === active ? id : undefined} tabindex={month === stop ? 0 : -1}
      onpointermove={(event) => point(event, month)} onpointerdown={(event) => point(event, month)} onpointerleave={leave} onpointercancel={() => { hovered = null; }}
      onfocus={(event) => focus(event, month)} onblur={() => { focused = ''; }} onkeydown={(event) => press(event, index)} onclick={() => onSelect?.(month)}>{@render children?.(index)}</button>
  {/each}
  {#if active >= 0}<div class="tip" role="tooltip" {id} style:--place="{place}%">{@render details(active, hovered?.key ?? '')}</div>{/if}
</div>
