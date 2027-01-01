<script lang="ts">
  import {weakPairs, type Pair} from '../src/lib/contrast';
  import type {Design} from '../src/lib/design';
  import {fill, locale, selectLanguage} from '../src/lib/i18n';
  import {complete, cornerOf, filesOf, folderName, groups, hex, imageAddress, writeCss, type Draft} from './draft';
  import IconEditor from './IconEditor.svelte';
  import type {Look} from './preview';
  import {words} from './text';

  const styles = import.meta.glob<string>('../src/designs/*/design.css', {eager: true, query: '?raw', import: 'default'});
  const labels = import.meta.glob<Design>('../src/designs/*/design.json', {eager: true, import: 'default'});
  const drawings = import.meta.glob<string>('../src/designs/*/icons/*.svg', {eager: true, query: '?raw', import: 'default'});
  const names = Object.keys(labels).map(path => path.split('/').at(-2) ?? '');
  const pathOf = (name: string, file: string) => `../src/designs/${name}/${file}`;
  const standard = complete(styles[pathOf('standard', 'design.css')]);
  const memory = 'subsman.designer';

  /** The standard is only a starting point for a new design. */
  function read(name: string): Draft {
    const {label, colors} = structuredClone(labels[pathOf(name, 'design.json')]);
    const own = Object.entries(drawings).filter(([path]) => path.startsWith(pathOf(name, 'icons/'))).map(([path, svg]) => [path.slice(path.lastIndexOf('/') + 1, -4), svg]);
    return {name: name === 'standard' ? '' : name, label: name === 'standard' ? {de: '', en: ''} : label, colors, css: complete(styles[pathOf('standard', 'design.css')], styles[pathOf(name, 'design.css')]), icons: Object.fromEntries(own)};
  }
  /** Saving reloads the page, so the draft outlives it. */
  function remembered(): {opened: string; draft: Draft} {
    try {
      const saved = JSON.parse(localStorage.getItem(memory) ?? '');
      if (names.includes(saved.opened) && saved.draft.css.colors.page) return saved;
    } catch { /* Nothing stored yet. */ }
    return {opened: 'standard', draft: read('standard')};
  }

  const initial = remembered();
  let opened = $state(initial.opened);
  let draft = $state<Draft>(initial.draft);
  let part = $state<'colors' | 'icons'>('colors');
  let mode = $state<'light' | 'dark' | 'both'>('both');
  let width = $state<'desktop' | 'phone'>('desktop');
  let page = $state<'app' | 'signIn'>('app');
  let message = $state('');
  let problem = $state('');
  const frames = $state<Record<string, HTMLIFrameElement | undefined>>({});

  const base = $derived(read(opened));
  const weak = $derived(weakPairs(draft.css.colors));
  const modes = $derived(mode === 'both' ? ['light', 'dark'] as const : [mode]);
  const filters = $derived([...new Set([...Object.keys($words.filters), base.css.filter, draft.css.filter])]);
  const look = $derived<Look>({
    css: writeCss(':root:root[data-design]', draft.css),
    icons: Object.fromEntries(Object.entries(draft.icons).map(([name, svg]) => [name, imageAddress(svg)])),
  });

  function send(frame: HTMLIFrameElement | undefined, content: Look) { frame?.contentWindow?.postMessage(content, location.origin); }
  $effect(() => {
    const content = $state.snapshot(look);
    for (const frame of Object.values(frames)) send(frame, content);
  });
  $effect(() => {
    try { localStorage.setItem(memory, JSON.stringify({opened, draft})); } catch { /* Session only. */ }
  });
  function ready({origin, source, data}: MessageEvent) {
    if (origin !== location.origin || data !== 'ready') return;
    send(Object.values(frames).find(frame => frame?.contentWindow === source), $state.snapshot(look));
  }

  const unsaved = () => JSON.stringify(draft) !== JSON.stringify(base);
  function open(event: Event & {currentTarget: HTMLSelectElement}) {
    const {value} = event.currentTarget;
    if (unsaved() && !window.confirm($words.discard)) { event.currentTarget.value = opened; return; }
    opened = value;
    draft = read(value);
    message = problem = '';
  }
  function setColor(name: string, index: 0 | 1, value: string) {
    const color = hex(value);
    if (!color) return;
    // The choice shows the colours of the buttons unless someone picked others.
    if (name === 'accent-fill' && draft.colors[index] === draft.css.colors[name][index]) draft.colors[index] = color;
    draft.css.colors[name][index] = color;
  }
  async function save(event: SubmitEvent) {
    event.preventDefault();
    message = problem = '';
    const {name, label} = draft;
    if (!folderName(name) || !label.de.trim() || !label.en.trim()) { problem = $words.incomplete; return; }
    const write = async (overwrite: boolean) => (await fetch('/designer/save', {
      method: 'POST', headers: {'Content-Type': 'application/json', 'X-Subsman-Designer': '1'},
      body: JSON.stringify({...filesOf($state.snapshot(draft), standard), overwrite}),
    })).status;
    try {
      let status = await write(name === opened);
      if (status === 409) {
        if (!window.confirm(fill($words.overwrite, {name}))) return;
        status = await write(true);
      }
      if (status !== 200) throw new Error(String(status));
      message = fill($words.saved, {name});
    } catch { problem = $words.failed; }
  }
</script>
<svelte:window onmessage={ready} />
{#snippet field(label: string, value: string, onPick: (value: string) => void)}
  <div>
    <input type="color" aria-label={label} {value} oninput={(event) => onPick(event.currentTarget.value)}>
    <input type="text" aria-label="{label}, Hex" maxlength="7" spellcheck="false" autocomplete="off" {value} onchange={(event) => { onPick(event.currentTarget.value); if (!hex(event.currentTarget.value)) event.currentTarget.value = value; }}>
  </div>
{/snippet}
{#snippet choice(label: string, keys: readonly string[], current: string, onPick: (key: string) => void)}
  <div class="switch" role="group" aria-label={label}>
    {#each keys as key (key)}
      <button type="button" class="outline" aria-pressed={current === key} onclick={() => onPick(key)}>{$words[key as 'light']}</button>
    {/each}
  </div>
{/snippet}
<main class="designer">
  <form class="editor" onsubmit={save}>
    <div class="body">
      <div class="heading"><h1>{$words.title}</h1>
        <select aria-label="Sprache / Language" value={$locale} onchange={(event) => selectLanguage(event.currentTarget.value)}><option value="de">Deutsch</option><option value="en">English</option></select></div>
      <label>{$words.open}
        <select value={opened} onchange={open}>
          {#each names as name (name)}<option value={name}>{labels[pathOf(name, 'design.json')].label[$locale]}</option>{/each}
        </select></label>
      <label>{$words.folder} <input maxlength="40" autocomplete="off" spellcheck="false" bind:value={draft.name}><small>{$words.folderHint}</small></label>
      <div class="columns-head">
        <label>{$words.labels.de} <input maxlength="40" autocomplete="off" bind:value={draft.label.de}></label>
        <label>{$words.labels.en} <input maxlength="40" autocomplete="off" bind:value={draft.label.en}></label>
      </div>
      {@render choice($words.parts, ['colors', 'icons'], part, key => { part = key as typeof part; })}
      {#if part === 'icons'}
        <IconEditor bind:icons={draft.icons} />
      {:else}
        <h2>{$words.readable}</h2>
        {#if weak.length}<ul class="weak" role="status">
          {#each weak as {text, background, mode, ratio} (text + background + mode)}
            <li>{fill($words.weak, {text: $words.names[text], background: $words.names[background], mode: mode ? $words.dark : $words.light, ratio: (Math.floor(ratio * 10) / 10).toLocaleString($locale)})}</li>
          {/each}
        </ul>{:else}<p role="status">{$words.allReadable}</p>{/if}
        {#each Object.entries(groups) as [key, members] (key)}
          <h2>{$words.groups[key as keyof typeof groups]}</h2>
          <div class="columns-head" aria-hidden="true"><small>{$words.light}</small><small>{$words.dark}</small></div>
          {#each members as name (name)}
            <div class="color">
              <span>{$words.names[name]}{#if draft.css.colors[name].join() !== base.css.colors[name].join()}
                <button class="text" type="button" aria-label="{$words.reset}: {$words.names[name]}" onclick={() => { for (const at of [0, 1] as const) setColor(name, at, base.css.colors[name][at]); }}>{$words.reset}</button>{/if}</span>
              {@render field(`${$words.names[name]}, ${$words.light}`, draft.css.colors[name][0], value => setColor(name, 0, value))}
              {@render field(`${$words.names[name]}, ${$words.dark}`, draft.css.colors[name][1], value => setColor(name, 1, value))}
            </div>
          {/each}
        {/each}
        <h2>{$words.shape}</h2>
        <label>{$words.corner}: {draft.css.corner}
          <input type="range" min="0" max="1.5" step="0.05" value={parseFloat(draft.css.corner)} oninput={(event) => { draft.css.corner = cornerOf(event.currentTarget.valueAsNumber); }}></label>
        <label>{$words.filter}
          <select bind:value={draft.css.filter}>{#each filters as filter (filter)}<option value={filter}>{$words.filters[filter] ?? filter}</option>{/each}</select></label>
        <h2>{$words.swatch}</h2>
        <div class="color">
          {#each [$words.first, $words.second] as label, index (index)}
            {@render field(`${$words.swatch}, ${label}`, draft.colors[index], value => { const color = hex(value); if (color) (draft.colors as Pair)[index] = color; })}
          {/each}
        </div>
      {/if}
    </div>
    <footer>
      {#if problem}<p role="alert">{problem}</p>{/if}
      {#if message}<p role="status">{message}</p>{/if}
      <button type="submit">{$words.save}</button>
    </footer>
  </form>
  <section class="stage" aria-label={$words.preview}>
    <header>
      {@render choice($words.mode, ['light', 'dark', 'both'], mode, key => { mode = key as typeof mode; })}
      {@render choice($words.width, ['desktop', 'phone'], width, key => { width = key as typeof width; })}
      {@render choice($words.page, ['app', 'signIn'], page, key => { page = key as typeof page; })}
      <small>{$words.sampleHint}</small>
    </header>
    <div class={['frames', {phone: width === 'phone'}]}>
      {#each modes as theme (theme)}
        <iframe title="{$words.preview}, {$words[theme]}" src="/designer/preview.html?theme={theme}{page === 'signIn' ? '&signed-out' : ''}" bind:this={frames[theme]}></iframe>
      {/each}
    </div>
  </section>
</main>
