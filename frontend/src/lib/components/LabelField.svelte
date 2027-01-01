<script lang="ts">
  import {fill, text} from '../i18n';
  import {compareNames} from '../sort';
  import CaseHint from './CaseHint.svelte';

  /** With `onCommit` the field collects values: every finished one is handed over instead of staying in the field. */
  let {label, value = $bindable(), known, onCommit}: {label: string; value: string; known: string[]; onCommit?: (value: string) => void} = $props();
  const id = $props.id();
  let open = $state(false);
  let typed = $state(false);
  let active = $state(-1);
  const sorted = $derived(known.toSorted(compareNames));
  // A stored value must not hide the alternatives, so filtering starts with the first keystroke.
  const options = $derived(typed ? sorted.filter(k => k.toLocaleLowerCase().includes(value.trim().toLocaleLowerCase())) : sorted);
  const visible = $derived(open && options.length > 0);

  function show() { open = true; typed = false; active = -1; }
  function choose(option: string) {
    value = option;
    open = false;
    commit();
  }
  function commit() { if (onCommit && value.trim()) onCommit(value.trim()); }
  function move(event: KeyboardEvent) {
    if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
      event.preventDefault();
      if (!visible) return show();
      active = (active + (event.key === 'ArrowDown' ? 1 : active < 0 ? 0 : -1) + options.length) % options.length;
    } else if (event.key === 'Enter' && visible && active >= 0) {
      event.preventDefault();
      choose(options[active]);
    } else if (event.key === 'Enter' && onCommit && value.trim()) {
      event.preventDefault();
      commit();
      show();
    } else if (event.key === 'Escape' && visible) {
      // Closes the list only, not the surrounding dialog.
      event.preventDefault();
      open = false;
    }
  }
  function reveal(node: HTMLElement) { node.scrollIntoView({block: 'nearest'}); }
</script>
<div class="combo">
  <label for={id}>{label}</label>
  <input {id} maxlength="80" autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded={visible} aria-controls="{id}-list"
    aria-activedescendant={visible && active >= 0 ? `${id}-${active}` : undefined}
    bind:value onfocus={show} onclick={() => { if (!open) show(); }} onblur={() => { open = false; commit(); }}
    oninput={() => { open = true; typed = true; active = -1; }} onkeydown={move}>
  <CaseHint {value} {known} />
  {#if visible}
    <ul id="{id}-list" role="listbox" aria-label={fill($text.knownValues, {field: label})} {@attach reveal}>
      {#each options as option, index (option)}
        <!-- The input keeps the focus and handles the keyboard. -->
        <!-- svelte-ignore a11y_click_events_have_key_events -->
        <li id="{id}-{index}" role="option" aria-selected={index === active} onmousedown={(e) => e.preventDefault()} onclick={() => choose(option)}
          {@attach (node) => { if (index === active) reveal(node); }}>{option}</li>
      {/each}
    </ul>
  {/if}
</div>
