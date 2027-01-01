import {execFileSync, spawn} from 'node:child_process';
import {once} from 'node:events';
import {mkdirSync, rmSync, writeFileSync} from 'node:fs';
import {createServer} from 'node:http';
import {accounts, data, env, php, ports, ratesPort, root} from './setup.js';

rmSync(data, {recursive: true, force: true});
mkdirSync(data, {recursive: true});
writeFileSync(env.SUBSMAN_CONFIG, `<?php return ${
  `['data' => '${data.replaceAll('\\', '/')}', 'timezone' => 'Europe/Berlin', 'allow_http_local' => true, 'mail_transport' => 'file', 'design' => 'forest', 'rates_url' => 'http://127.0.0.1:${ratesPort}/', 'url' => 'http://127.0.0.1:${ports.web}/']`};\n`);
for (const {email, username, password} of Object.values(accounts)) {
  execFileSync(php, ['bin/console.php', 'add-user', email, ...(username ? [username] : [])], {cwd: root, env, input: password + '\n', stdio: ['pipe', 'ignore', 'pipe']});
}
// The last day of each requested period gets the same rates.
const rates = createServer((request, response) => {
  const [start, end] = (new URL(request.url ?? '', 'http://localhost').searchParams.get('date') ?? '').split('..');
  response.end(JSON.stringify({base: 'EUR', start_date: start, end_date: end, rates: {[end]: {USD: '1.25', CHF: '0.90'}}}));
}).listen(ratesPort, '127.0.0.1');
await once(rates, 'listening');
const [code] = await once(spawn(php, ['bin/console.php', 'rates'], {cwd: root, env, stdio: ['ignore', 'ignore', 'inherit']}), 'exit');
rates.close();
if (code !== 0) throw new Error('The rates could not be loaded.');
// Apache checks the .htaccess files as well. The container may only write to the test data.
const apache = process.env.E2E_APACHE_IMAGE;
const [command, args] = apache
  ? ['docker', ['run', '--rm', '--init', '--name', 'subsman-e2e', '--network', 'host', '--user', `${process.getuid?.()}:${process.getgid?.()}`,
    '--env', 'SUBSMAN_CONFIG', '--env', `SUBSMAN_ROOT=${root}`, '--volume', `${root}:${root}:ro`, '--volume', `${data}:${data}`, apache]]
  : [php, ['-S', `127.0.0.1:${ports.web}`, '-t', 'public']];
const server = spawn(command, args, {cwd: root, env, stdio: 'inherit'});
server.on('exit', code => process.exit(code ?? 1));
for (const signal of ['SIGINT', 'SIGTERM']) process.on(signal, () => server.kill());
