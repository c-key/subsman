<script lang="ts">
  import type {EntryIcon as Icon, Overview, Profile} from '../../lib/api/types';
  import {focusHeading} from '../../lib/focus';
  import {fill, locale, text} from '../../lib/i18n';
  import {compareNames} from '../../lib/sort';
  import {icons, iconUrl} from '../../lib/icons';
  import EntryIcon from '../../lib/components/EntryIcon.svelte';
  import ProfileBadge from '../../lib/components/ProfileBadge.svelte';
  import {groupings, labelsOf, type Grouping} from '../contracts/list';
  import {profileImage} from './image';

  type Draft = {kind: Grouping; from: string; to: string; color: string; image: string; icon: string};
  interface Props {
    overview: Overview; busy: boolean;
    /** Resolves to true once everything is stored. */
    onSave: (kind: Grouping, from: string, to: string, look: Profile | Icon | null) => Promise<boolean>;
    onImageError: () => void;
  }
  let {overview, busy, onSave, onImageError}: Props = $props();
  let draft = $state<Draft | null>(null);

  const hasIcon = (kind: Grouping) => kind === 'category' || kind === 'paymentMethod';
  const entries = $derived(Object.fromEntries(groupings.map(kind => [kind,
    kind === 'provider' ? overview.providers.toSorted(compareNames) : labelsOf(overview.contracts, kind),
  ])) as Record<Grouping, string[]>);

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
    try { target.image = await profileImage(file); } catch { onImageError(); }
    input.value = '';
  }
  async function save(event: SubmitEvent) {
    event.preventDefault();
    if (!draft) return;
    const {kind, from, color, image, icon} = draft;
    const to = draft.to.trim();
    const merges = to !== from && entries[kind].includes(to);
    if (merges && !window.confirm(fill($text.confirmMerge, {from, to}))) return;
    // Merged entries keep the appearance of the target.
    const look = merges || kind === 'provider' ? null : kind === 'profile' ? {name: from, color, image} : {kind, name: from, icon};
    if (await onSave(kind, from, to, look)) draft = null;
  }
  function focus(node: HTMLInputElement) { node.focus(); }
</script>
<section aria-labelledby="labels-title">
  <h2 id="labels-title" {@attach focusHeading}>{$text.labels}</h2>
  <p>{$text.labelsHint}</p>
  <div class="label-groups">
    {#each groupings as kind (kind)}
      <section class="panel" aria-labelledby="labels-{kind}">
        <h3 id="labels-{kind}">{$text.labelKinds[kind]}</h3>
        <ul class="labels">
          {#each entries[kind] as name (name)}
            <li>
              {#if draft?.kind === kind && draft.from === name}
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
              {:else}
                <div class="heading">
                  {#if kind === 'profile'}<ProfileBadge {name} profiles={overview.profiles} />{:else}<span class="entry">{#if kind !== 'provider'}<EntryIcon {kind} {name} icons={overview.icons} />{/if}{name}</span>{/if}
                  <button class="text" type="button" disabled={busy} aria-label="{$text.edit}: {name}" onclick={() => edit(kind, name)}>{$text.edit}</button>
                </div>
              {/if}
            </li>
          {:else}<li><small>{$text.noLabels}</small></li>{/each}
        </ul>
      </section>
    {/each}
  </div>
</section>
