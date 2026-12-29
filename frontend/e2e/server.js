import {execFileSync, spawn} from 'node:child_process';
import {mkdirSync, rmSync, writeFileSync} from 'node:fs';
import {accounts, data, env, php, root} from './setup.js';

rmSync(data, {recursive: true, force: true});
mkdirSync(data, {recursive: true});
writeFileSync(env.SUBSMAN_CONFIG, `<?php return ${
  `['data' => '${data.replaceAll('\\', '/')}', 'timezone' => 'Europe/Berlin', 'allow_http_local' => true, 'mail_transport' => 'file', 'design' => 'forest', 'url' => 'http://127.0.0.1:8099/']`};\n`);
for (const {email, username, password} of Object.values(accounts)) {
  execFileSync(php, ['bin/console.php', 'add-user', email, ...(username ? [username] : [])], {cwd: root, env, input: password + '\n', stdio: ['pipe', 'ignore', 'pipe']});
}
const server = spawn(php, ['-S', '127.0.0.1:8099', '-t', 'public'], {cwd: root, env, stdio: 'inherit'});
server.on('exit', code => process.exit(code ?? 1));
for (const signal of ['SIGINT', 'SIGTERM']) process.on(signal, () => server.kill());
