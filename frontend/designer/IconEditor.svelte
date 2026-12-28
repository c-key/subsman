<script lang="ts">
  import {fill, locale} from '../src/lib/i18n';
  import {findIcons, iconGroups} from '../src/lib/iconGroups';
  import {iconUrl} from '../src/lib/icons';
  import {imageAddress} from './draft';
  import {usedIcons} from './sample';
  import {cleanSvg} from './svg.js';
  import {words} from './text';

  let {icons = $bindable()}: {icons: Record<string, string>} = $props();
  let search = $state('');
  let refused = $state<string[]>([]);
  const limit = 60;
  const labelOf = (name: string) => labels.get(name)?.[$locale] ?? name;
  const labels = new Map(iconGroups.flatMap(group => Object.entries(group.icons)));
  const found = $derived(search.trim() ? [...findIcons(search, $locale)] : []);
  const sections = $derived([
    {title: $words.results, names: found.slice(0, limit)},
    {title: $words.replaced, names: Object.keys(icons).toSorted()},
    {title: $words.used, names: usedIcons.filter(name => !(name in icons))},
  ].filter(({names}) => names.length));

  /** Without a name the file name decides. */
  async function take(event: Event & {currentTarget: HTMLInputElement}, name = '') {
    const input = event.currentTarget;
    const taken: Record<string, string> = {};
    const problems = [];
    for (const file of input.files ?? []) {
      const icon = name || file.name.replace(/\.svg$/i, '');
      const svg = labels.has(icon) ? cleanSvg(await file.text()) : null;
      if (svg) taken[icon] = svg;
      else problems.push(file.name);
    }
    icons = {...icons, ...taken};
    refused = problems;
    input.value = '';
  }
  function restore(name: string) {
    icons = Object.fromEntries(Object.entries(icons).filter(([key]) => key !== name));
  }
</script>
<p>{$words.iconHint}</p>
<p><label class="file">{$words.many}<input type="file" accept=".svg,image/svg+xml" multiple onchange={(event) => take(event)}></label> <small>{$words.manyHint}</small></p>
{#if refused.length}<p role="alert">{fill($words.refused, {names: refused.join(', ')})}</p>{/if}
<input type="search" aria-label="{$words.icons}: {$words.results}" placeholder={$locale === 'de' ? 'Icon suchen' : 'Search icons'} autocomplete="off" bind:value={search}>
{#each sections as {title, names} (title)}
  <h2>{title}</h2>
  {#if title === $words.results && found.length > limit}<p><small>{fill($words.limited, {count: limit, total: found.length})}</small></p>{/if}
  <ul class="drawings">
    {#each names as name (name)}
      <li>
        <img src={icons[name] ? imageAddress(icons[name]) : iconUrl(name, 'standard')} alt="">
        <span>{labelOf(name)}<small>{name}.svg</small></span>
        <span class="controls">
          <label class="file">{$words.replace}<input type="file" accept=".svg,image/svg+xml" aria-label="{$words.replace}: {labelOf(name)}" onchange={(event) => take(event, name)}></label>
          {#if icons[name]}<button class="text" type="button" aria-label="{$words.reset}: {labelOf(name)}" onclick={() => restore(name)}>{$words.reset}</button>
          {:else}<a href={iconUrl(name, 'standard')} download="{name}.svg" aria-label="{$words.original}: {labelOf(name)}">{$words.original}</a>{/if}
        </span>
      </li>
    {/each}
  </ul>
{/each}
