<script lang="ts">
  import {tick, untrack} from 'svelte';
  import type {Contract} from '../../lib/api/types';
  import {dateLabel, locale, text} from '../../lib/i18n';
  import {areaKeys, changeArea, guessArea, letterFor, sentencesOf, toggleSentence, type Area} from './letter';

  interface Props {contract: Contract; today: string; sender: string; busy: boolean; onSender: (sender: string) => void | Promise<void>; onClose: () => void}
  let {contract, today, sender, busy, onSender, onClose}: Props = $props();
  const date = (day: string) => dateLabel(day, $locale);
  let area = $state(untrack(() => guessArea(contract)));
  let letter = $state(untrack(() => ({...letterFor(contract, area, today, $text, date), sender, reference: '', detail: ''})));
  const words = $derived($text.letterAreas[area]);
  const numbers = $derived([[words.reference, letter.reference], [words.detail, letter.detail]].filter(([label, value]) => label && value?.trim()));

  function choose(next: Area) {
    letter.body = changeArea(letter.body, contract, area, next, $text, date);
    // A meter number must not end up as a phone number.
    if ($text.letterAreas[next].detail !== words.detail) letter.detail = '';
    area = next;
  }

  async function print() {
    await onSender(letter.sender.trim());
    await tick();
    window.print();
  }
</script>
<form class="inset" onsubmit={(event) => { event.preventDefault(); void print(); }}>
  <h4>{$text.letter}</h4>
  <p><small>{$text.letterHint}</small></p>
  <label>{$text.letterArea} <select bind:value={() => area, choose}>{#each areaKeys as key (key)}<option value={key}>{$text.letterAreas[key].label}</option>{/each}</select></label>
  <div class="grid">
    <label>{$text.fields.sender} <textarea rows="4" required maxlength="500" autocomplete="street-address" bind:value={letter.sender}></textarea></label>
    <label>{$text.fields.recipient} <textarea rows="4" required maxlength="500" bind:value={letter.recipient}></textarea></label>
  </div>
  <div class="grid">
    <label>{words.reference} <input maxlength="80" autocomplete="off" bind:value={letter.reference}></label>
    {#if words.detail}<label>{words.detail} <input maxlength="80" autocomplete="off" bind:value={letter.detail}></label>{/if}
  </div>
  <label>{$text.fields.subject} <input required maxlength="250" bind:value={letter.subject}></label>
  <label>{$text.fields.letterText} <textarea rows="9" required maxlength="4000" bind:value={letter.body}></textarea></label>
  <fieldset>
    <legend>{$text.letterAdd}</legend>
    <div class="sentences">
      {#each sentencesOf(area).map(key => $text.letterSentences[key]) as sentence (sentence.label)}
        <button class="outline" type="button" title={sentence.text} aria-pressed={letter.body.includes(sentence.text)}
          onclick={() => { letter.body = toggleSentence(letter.body, sentence.text, $text.letterClosing); }}>{sentence.label}</button>
      {/each}
    </div>
    <small>{$text.letterAddHint}</small>
  </fieldset>
  <div class="actions">
    <button disabled={busy}>{$text.print}</button>
    <button class="secondary outline" type="button" onclick={onClose}>{$text.cancel}</button>
  </div>
</form>
<!-- Only visible on paper, everything else is hidden there. -->
<article class="letter">
  <p>{letter.sender}</p>
  <p>{letter.recipient}</p>
  <p class="date">{dateLabel(today, $locale)}</p>
  <p><strong>{letter.subject}</strong>{#each numbers as [label, value] (label)}<br>{label}: {value}{/each}</p>
  <p>{letter.body}</p>
  <p class="signature">{letter.sender.trim().split('\n')[0]}</p>
</article>
