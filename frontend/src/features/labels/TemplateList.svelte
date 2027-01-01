<script lang="ts">
  import type {Template} from '../../lib/api/types';
  import {text} from '../../lib/i18n';
  import {compareNames} from '../../lib/sort';

  let {templates, busy, onRemove}: {templates: Template[]; busy: boolean; onRemove: (name: string) => void} = $props();
</script>
<section class="panel" aria-labelledby="templates-title">
  <h3 id="templates-title">{$text.templates}</h3>
  <p><small>{$text.templatesHint}</small></p>
  <ul class="labels">
    {#each templates.toSorted((a, b) => compareNames(a.name, b.name)) as template (template.name)}
      <li><div class="heading">
        <span>{template.name}</span>
        <button class="text danger" type="button" disabled={busy} aria-label="{$text.remove}: {template.name}" onclick={() => onRemove(template.name)}>{$text.remove}</button>
      </div></li>
    {:else}<li><small>{$text.noTemplates}</small></li>{/each}
  </ul>
</section>
