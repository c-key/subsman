<script lang="ts">
  import {locale, text} from '../i18n';
  import {formatPrice} from '../money';
  import type {Total} from '../../features/contracts/list';
  let {totals}: {totals: Total[]} = $props();
</script>
<ul class="totals">
  {#each totals as {currency, yearly} (currency)}
    <li><strong>{formatPrice(Math.round(yearly / 12), currency, $locale)}</strong> {$text.perMonth}
      <small>{formatPrice(yearly, currency, $locale)} {$text.perYear}</small></li>
  {/each}
</ul>
