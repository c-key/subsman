<script lang="ts">
  import { text } from '../../lib/i18n';
  import type { Credentials } from '../../lib/api/types';
  let { busy, onLogin }: {busy: boolean; onLogin: (data: Credentials) => void} = $props();
  let login = $state('');
  let password = $state('');

  function submit(event: SubmitEvent) {
    event.preventDefault();
    const credentials = {login, password};
    password = '';
    onLogin(credentials);
  }
</script>
<form class="panel login" onsubmit={submit}>
  <h2>{$text.login}</h2>
  <label>{$text.loginName} <input autocomplete="username" autocapitalize="none" spellcheck="false" maxlength="254" required bind:value={login}></label>
  <label>{$text.password} <input type="password" autocomplete="current-password" required bind:value={password}></label>
  <button disabled={busy}>{$text.login}</button>
</form>
