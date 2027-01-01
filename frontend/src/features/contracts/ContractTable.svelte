<script lang="ts">
  import type {Card, EntryIcon as Icon, Logo, Profile} from '../../lib/api/types';
  import {editable} from '../../lib/access';
  import {cycleLabel, dateLabel, fill, locale, text} from '../../lib/i18n';
  import {formatPrice} from '../../lib/money';
  import EntryIcon from '../../lib/components/EntryIcon.svelte';
  import ProfileBadge from '../../lib/components/ProfileBadge.svelte';
  import ProviderLogo from '../../lib/components/ProviderLogo.svelte';
  import TagList from '../../lib/components/TagList.svelte';
  import StateMark from '../../lib/components/StateMark.svelte';
  import Symbol from '../../lib/components/Symbol.svelte';
  import {iconKinds, planOf, type Sorting} from './list';

  interface Props {
    label: string; cards: Card[]; profiles: Profile[]; icons: Icon[]; logos: Logo[]; busy: boolean; sorting: Sorting; descending: boolean;
    onOpen: (id: string) => void; onPaid: (card: Card, due: string) => void;
  }
  let {label, cards, profiles, icons, logos, busy, sorting = $bindable(), descending = $bindable(), onOpen, onPaid}: Props = $props();
  const columns = $derived<[Sorting, string][]>([
    ['name', $text.fields.name], ['category', $text.fields.category], ['paymentMethod', $text.fields.paymentMethod], ['profile', $text.fields.profile],
    ['price', $text.price], ['nextPayment', $text.nextPayment], ['nextDeadline', $text.nextDeadline],
  ]);

  function sort(by: Sorting) {
    descending = sorting === by && !descending;
    sorting = by;
  }
</script>
<div class="wide">
  <table class="stacked contracts" aria-label={label}>
    <thead><tr>
      {#each columns as [key, title] (key)}
        <th scope="col" aria-sort={sorting !== key ? undefined : descending ? 'descending' : 'ascending'}>
          <button class="text" type="button" onclick={() => sort(key)}>{title}</button>{#if sorting === key} <Symbol name={descending ? 'descending' : 'ascending'} />{/if}</th>
      {/each}
      <th scope="col">{$text.open}</th>
    </tr></thead>
    <tbody>
      {#each cards as card (card.id)}
        <tr class={{resting: card.state === 'suspended'}} style:--tint={card.color}>
          <td data-label={$text.fields.name}>
            <span><button class="text" type="button" disabled={busy} onclick={() => onOpen(card.id)}>{card.name}</button><StateMark state={card.state} cancellation={card.cancellation} /></span>
            {#if planOf(card)}<small class="provider"><ProviderLogo name={card.provider} {logos} />{planOf(card)}</small>{/if}<TagList tags={card.tags} /></td>
          {#each iconKinds as kind}
            <td data-label={$text.fields[kind]}>{#if card[kind]}<span class="entry"><EntryIcon {kind} name={card[kind]} {icons} />{card[kind]}</span>{:else}–{/if}</td>
          {/each}
          <td data-label={$text.fields.profile}>{#if card.profile}<ProfileBadge name={card.profile} {profiles} />{:else}–{/if}</td>
          <td data-label={$text.price}>{#if card.minor !== null && card.currency}
            <span>{formatPrice(card.minor, card.currency, $locale)}</span><small>{cycleLabel(card.paymentEvery, $locale)}</small>{:else}–{/if}</td>
          <td data-label={$text.nextPayment}>{dateLabel(card.nextPayment, $locale)}</td>
          <td data-label={$text.nextDeadline}>{dateLabel(card.nextDeadline, $locale)}</td>
          <td data-label={$text.open}>{#if card.open.length}
            <small>{fill($text.openCount, {count: card.open.length})}: {dateLabel(card.open[0].due, $locale)}</small>
            {#if $editable}<button class="positive" type="button" disabled={busy} aria-label="{$text.markPaid}: {card.name}, {dateLabel(card.open[0].due, $locale)}"
              onclick={() => onPaid(card, card.open[0].due)}>{$text.paid}</button>{/if}{:else}–{/if}</td>
        </tr>
      {/each}
    </tbody>
  </table>
</div>
