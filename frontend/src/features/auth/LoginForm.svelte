<script>
  let { busy, onLogin } = $props();
  let email = $state('');
  let password = $state('');

  function submit(event) {
    event.preventDefault();
    const credentials = {email, password};
    password = '';
    onLogin(credentials);
  }
</script>

<form class="panel" onsubmit={submit}>
  <h2>Anmelden</h2>
  <label>E-Mail <input type="email" autocomplete="username" required bind:value={email}></label>
  <label>Passwort <input type="password" autocomplete="current-password" required bind:value={password}></label>
  <button disabled={busy}>Anmelden</button>
</form>
