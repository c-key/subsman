<script lang="ts">
  import type {Entry, EntryIcon as Icon, Overview, Profile} from '../../lib/api/types';
  import {focusHeading} from '../../lib/focus';
  import {fill, locale, text, usesLabel} from '../../lib/i18n';
  import {compareNames} from '../../lib/sort';
  import CaseHint from '../../lib/components/CaseHint.svelte';
  import EntryIcon from '../../lib/components/EntryIcon.svelte';
  import ProfileBadge from '../../lib/components/ProfileBadge.svelte';
  import {groupings, type Grouping} from '../contracts/list';
  import {profileImage} from './image';

  /** `from` is empty for a new entry. */
  type Draft = {kind: Grouping; from: string; to: string; color: string; image: string; icon: string};
  interface Props {
    overview: Overview; busy: boolean;
    /** Resolves to true once everything is stored. */
    onSave: (kind: Grouping, from: string, to: string, look: Profile | Icon | null) => Promise<boolean>;
    onRemove: (kind: Grouping, name: string) => void;
    onProblem: (code: string) => void;
    /** Lists whose open form differs from what is stored. */
    onUnsaved: (kinds: Grouping[]) => void;
  }
  let {overview, busy, onSave, onRemove, onProblem, onUnsaved}: Props = $props();
  let selected = $state<Grouping>(groupings[0]);
  /** One form per list, so switching to another list keeps it. */
  const drafts = $state<Partial<Record<Grouping, Draft>>>({});
  const tabs: Partial<Record<Grouping, HTMLButtonElement>> = {};

  const hasIcon = (kind: Grouping) => kind === 'category' || kind === 'paymentMethod';
  const entries = $derived(Object.fromEntries(groupings.map(kind => [kind,
    overview.labels.filter(l => l.kind === kind).sort((a, b) => compareNames(a.name, b.name)),
  ])) as Record<Grouping, Entry[]>);

  function stored(kind: Grouping, name: string): Draft {
    const look = overview.profiles.find(p => p.name === name);
    return {kind, from: name, to: name, color: look?.color ?? '#445577', image: look?.image ?? '',
      icon: overview.icons.find(i => i.kind === kind && i.name === name)?.icon ?? ''};
  }
  /** Not for an entry that disappeared meanwhile, its form is no longer visible. */
  const unsaved = $derived(groupings.filter(kind => {
    const draft = drafts[kind];
    return draft && (!draft.from || entries[kind].some(e => e.name === draft.from)) && JSON.stringify(draft) !== JSON.stringify(stored(kind, draft.from));
  }));
  $effect(() => { onUnsaved(unsaved); });
  $effect(() => () => onUnsaved([]));

  function edit(kind: Grouping, name: string) {
    if (!unsaved.includes(kind) || window.confirm($text.confirmDiscard)) drafts[kind] = stored(kind, name);
  }
  function switchByKey(event: KeyboardEvent) {
    const last = groupings.length - 1;
    const index = groupings.indexOf(selected);
    const next = {ArrowRight: index === last ? 0 : index + 1, ArrowLeft: index === 0 ? last : index - 1, Home: 0, End: last}[event.key];
    if (next === undefined) return;
    event.preventDefault();
    selected = groupings[next];
    tabs[selected]?.focus();
  }
  async function pick(target: Draft, event: Event & {currentTarget: HTMLInputElement}) {
    const input = event.currentTarget;
    const file = input.files?.[0];
    if (!file) return;
    try { target.image = await profileImage(file); } catch { onProblem('label.image'); }
    input.value = '';
  }
  async function save(draft: Draft) {
    const {kind, from, color, image, icon} = draft;
    const to = draft.to.trim();
    const merges = to !== from && entries[kind].some(e => e.name === to);
    if (merges && !from) return onProblem('label.taken');
    if (merges && !window.confirm(fill($text.confirmMerge, {from, to}))) return;
    // Merged entries keep the appearance of the target.
    const look = merges || kind === 'provider' ? null : kind === 'profile' ? {name: from || to, color, image} : {kind, name: from || to, icon};
    if (await onSave(kind, from, to, look)) delete drafts[kind];
  }
  function focus(node: HTMLInputElement) { node.focus(); }
</script>
{#snippet editor(kind: Grouping, draft: Draft)}
  <form onsubmit={(event) => { event.preventDefault(); void save(draft); }}>
    <label>{$text.fields.name} <input required maxlength="80" autocomplete="off" bind:value={draft.to} {@attach focus}></label>
    <CaseHint value={draft.to} known={entries[kind].map(e => e.name)} />
    {#if kind === 'profile'}
      <div class="look">
        <label>{$text.fields.color} <input type="color" bind:value={draft.color}></label>
        <label>{$text.fields.image} <input type="file" accept="image/png,image/jpeg,image/webp" onchange={(event) => pick(draft, event)}></label>
      </div>
      {#if draft.image}
        <p class="badge large" style:--badge={draft.color}><img src={draft.image} alt={$text.preview}>
          <button class="text" type="button" onclick={() => { draft.image = ''; }}>{$text.removeImage}</button></p>
      {/if}
    {/if}
    {#if hasIcon(kind)}
      <!-- Loaded on demand, the names of all icons are large. -->
      {#await import('./IconPicker.svelte') then {default: IconPicker}}
        {#if draft}<IconPicker bind:icon={draft.icon} />{/if}
      {:catch}
        <p role="alert">{$text.iconsUnavailable}</p>
      {/await}
    {/if}
    <div class="actions">
      <button disabled={busy}>{$text.save}</button>
      <button class="secondary outline" type="button" disabled={busy} onclick={() => { delete drafts[kind]; }}>{$text.cancel}</button>
    </div>
  </form>
{/snippet}
<section aria-labelledby="labels-title">
  <h2 id="labels-title" {@attach focusHeading}>{$text.labels}</h2>
  <p>{$text.labelsHint}</p>
  <div class="subtabs" role="tablist" tabindex="-1" aria-labelledby="labels-title" onkeydown={switchByKey}>
    {#each groupings as kind (kind)}
      <button type="button" role="tab" id="labels-tab-{kind}" aria-selected={selected === kind} aria-controls="labels-{kind}" tabindex={selected === kind ? 0 : -1}
        bind:this={tabs[kind]} onclick={() => { selected = kind; }}>{$text.labelKinds[kind]} <small>{entries[kind].length}</small>{#if unsaved.includes(kind)} <mark>{$text.unsaved}</mark>{/if}</button>
    {/each}
  </div>
  {#each groupings.map(kind => ({kind, draft: drafts[kind]})) as {kind, draft} (kind)}
    <!-- Hidden lists stay in the page, which keeps their input. -->
    <div class="panel" role="tabpanel" id="labels-{kind}" aria-label={$text.labelKinds[kind]} hidden={selected !== kind}>
      <div class="heading">
        <h3>{$text.labelKinds[kind]}</h3>
        <button class="text" type="button" disabled={busy} aria-label="{$text.add}: {$text.labelKinds[kind]}" onclick={() => edit(kind, '')}>{$text.add}</button>
      </div>
      {#if draft && !draft.from}{@render editor(kind, draft)}{/if}
      <ul class="labels">
        {#each entries[kind] as {name, contracts} (name)}
          <li>
            {#if draft?.from === name}
              {@render editor(kind, draft)}
            {:else}
              <div class="heading">
                {#if kind === 'profile'}<ProfileBadge {name} profiles={overview.profiles} />{:else}<span class="entry">{#if kind !== 'provider'}<EntryIcon {kind} {name} icons={overview.icons} />{/if}{name}</span>{/if}
                <small>{usesLabel(contracts, $locale)}</small>
                <button class="text" type="button" disabled={busy} aria-label="{$text.edit}: {name}" onclick={() => edit(kind, name)}>{$text.edit}</button>
                <button class="text danger" type="button" disabled={busy} aria-label="{$text.remove}: {name}" onclick={() => onRemove(kind, name)}>{$text.remove}</button>
              </div>
            {/if}
          </li>
        {:else}<li><small>{$text.noLabels}</small></li>{/each}
      </ul>
    </div>
  {/each}
</section>
