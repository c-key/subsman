<script lang="ts">
  import type {Entry, EntryIcon as Icon, Overview, Profile} from '../../lib/api/types';
  import {focusHeading} from '../../lib/focus';
  import {fill, locale, text, usesLabel} from '../../lib/i18n';
  import {compareNames} from '../../lib/sort';
  import {icons, iconUrl} from '../../lib/icons';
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
  }
  let {overview, busy, onSave, onRemove, onProblem}: Props = $props();
  let draft = $state<Draft | null>(null);

  const hasIcon = (kind: Grouping) => kind === 'category' || kind === 'paymentMethod';
  const entries = $derived(Object.fromEntries(groupings.map(kind => [kind,
    overview.labels.filter(l => l.kind === kind).sort((a, b) => compareNames(a.name, b.name)),
  ])) as Record<Grouping, Entry[]>);

  function edit(kind: Grouping, name: string) {
    const look = overview.profiles.find(p => p.name === name);
    draft = {kind, from: name, to: name, color: look?.color ?? '#445577', image: look?.image ?? '',
      icon: overview.icons.find(i => i.kind === kind && i.name === name)?.icon ?? ''};
  }
  async function pick(event: Event & {currentTarget: HTMLInputElement}) {
    const input = event.currentTarget;
    const file = input.files?.[0];
    const target = draft;
    if (!file || !target) return;
    try { target.image = await profileImage(file); } catch { onProblem('label.image'); }
    input.value = '';
  }
  async function save(event: SubmitEvent) {
    event.preventDefault();
    if (!draft) return;
    const {kind, from, color, image, icon} = draft;
    const to = draft.to.trim();
    const merges = to !== from && entries[kind].some(e => e.name === to);
    if (merges && !from) return onProblem('label.taken');
    if (merges && !window.confirm(fill($text.confirmMerge, {from, to}))) return;
    // Merged entries keep the appearance of the target.
    const look = merges || kind === 'provider' ? null : kind === 'profile' ? {name: from || to, color, image} : {kind, name: from || to, icon};
    if (await onSave(kind, from, to, look)) draft = null;
  }
  function focus(node: HTMLInputElement) { node.focus(); }
</script>
{#snippet editor(kind: Grouping)}{#if draft}
  <form onsubmit={save}>
    <label>{$text.fields.name} <input required maxlength="80" autocomplete="off" bind:value={draft.to} {@attach focus}></label>
    {#if kind === 'profile'}
      <div class="look">
        <label>{$text.fields.color} <input type="color" bind:value={draft.color}></label>
        <label>{$text.fields.image} <input type="file" accept="image/png,image/jpeg,image/webp" onchange={pick}></label>
      </div>
      {#if draft.image}
        <p class="badge large" style:--badge={draft.color}><img src={draft.image} alt={$text.preview}>
          <button class="text" type="button" onclick={() => { if (draft) draft.image = ''; }}>{$text.removeImage}</button></p>
      {/if}
    {/if}
    {#if hasIcon(kind)}
      <fieldset class="icons">
        <legend>{$text.icon}</legend>
        <label title={$text.noIcon}><input type="radio" name="icon" value="" aria-label={$text.noIcon} bind:group={draft.icon}><span aria-hidden="true">–</span></label>
        {#each Object.entries(icons) as [icon, label] (icon)}
          <label title={label[$locale]}><input type="radio" name="icon" value={icon} aria-label={label[$locale]} bind:group={draft.icon}><img src={iconUrl(icon)} alt=""></label>
        {/each}
      </fieldset>
    {/if}
    <div class="actions">
      <button disabled={busy}>{$text.save}</button>
      <button class="secondary outline" type="button" disabled={busy} onclick={() => { draft = null; }}>{$text.cancel}</button>
    </div>
  </form>
{/if}{/snippet}
<section aria-labelledby="labels-title">
  <h2 id="labels-title" {@attach focusHeading}>{$text.labels}</h2>
  <p>{$text.labelsHint}</p>
  <div class="label-groups">
    {#each groupings as kind (kind)}
      <section class="panel" aria-labelledby="labels-{kind}">
        <div class="heading">
          <h3 id="labels-{kind}">{$text.labelKinds[kind]}</h3>
          <button class="text" type="button" disabled={busy} aria-label="{$text.add}: {$text.labelKinds[kind]}" onclick={() => edit(kind, '')}>{$text.add}</button>
        </div>
        {#if draft?.kind === kind && !draft.from}{@render editor(kind)}{/if}
        <ul class="labels">
          {#each entries[kind] as {name, contracts} (name)}
            <li>
              {#if draft?.kind === kind && draft.from === name}
                {@render editor(kind)}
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
      </section>
    {/each}
  </div>
</section>
