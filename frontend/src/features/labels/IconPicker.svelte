<script lang="ts">
  import {SvelteSet} from 'svelte/reactivity';
  import {design} from '../../lib/design';
  import {locale, text} from '../../lib/i18n';
  import {findIcons, iconGroups} from '../../lib/iconGroups';
  import {iconUrl} from '../../lib/icons';

  let {icon = $bindable()}: {icon: string} = $props();
  let search = $state('');
  const found = $derived(findIcons(search, $locale));
  /** Only icons that were in view get loaded. loading="lazy" fetches hundreds ahead and holds up saving. */
  const seen = new SvelteSet<string>();
  const observer = new IntersectionObserver(entries => {
    for (const {isIntersecting, target} of entries) if (isIntersecting && target instanceof HTMLElement) {
      seen.add(target.dataset.icon ?? '');
      observer.unobserve(target);
    }
  });
  function whenVisible(node: HTMLElement) {
    observer.observe(node);
    return () => observer.unobserve(node);
  }
</script>
<fieldset>
  <legend>{$text.icon}</legend>
  <!-- Enter would submit the surrounding form. -->
  <input type="search" aria-label={$text.searchIcons} placeholder={$text.searchIcons} autocomplete="off" bind:value={search}
    onkeydown={(event) => { if (event.key === 'Enter') event.preventDefault(); }}>
  <!-- Icons that do not match are only hidden, so the selection is kept. -->
  <div class="icons">
    <label title={$text.noIcon}><input type="radio" name="icon" value="" aria-label={$text.noIcon} bind:group={icon}><span aria-hidden="true">–</span></label>
    {#each iconGroups as group (group.label.en)}
      <strong hidden={!Object.keys(group.icons).some(name => found.has(name))}>{group.label[$locale]}</strong>
      {#each Object.entries(group.icons) as [name, label] (name)}
        <label title={label[$locale]} hidden={!found.has(name)}><input type="radio" name="icon" value={name} aria-label={label[$locale]} bind:group={icon}><img src={seen.has(name) ? iconUrl(name, $design) : undefined} alt="" data-icon={name} {@attach whenVisible}></label>
      {/each}
    {/each}
  </div>
  {#if !found.size}<p role="status">{$text.noIconFound}</p>{/if}
</fieldset>
