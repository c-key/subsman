// Calls every route once with valid data and writes the requests to build/zap/requests.har for ZAP.
import {execFileSync} from 'node:child_process';
import {existsSync, mkdirSync, readFileSync, writeFileSync} from 'node:fs';
import {resolve} from 'node:path';
import {accounts, data, env, php, root} from '../../frontend/e2e/setup.js';

const site = 'http://127.0.0.1:8099/';
const entries = [];

async function call(method, path, {session, body, expected = [200, 201]} = {}, keep = true) {
  const headers = {
    Accept: 'application/json',
    ...(session ? {Cookie: session} : {}),
    ...(body ? {'Content-Type': 'application/json', 'X-Vertragsplaner': '1'} : {}),
  };
  const text = body ? JSON.stringify(body) : '';
  const started = new Date();
  const response = await fetch(site + path, {method, headers, ...(body ? {body: text} : {})});
  const content = Buffer.from(await response.arrayBuffer());
  if (![expected].flat().includes(response.status)) throw new Error(`${method} ${path}: ${response.status} ${content}`);
  if (keep) entries.push({
    startedDateTime: started.toISOString(),
    time: Date.now() - started.getTime(),
    request: {
      method, url: site + path, httpVersion: 'HTTP/1.1', cookies: [], queryString: [], headersSize: -1, bodySize: text.length,
      headers: list({Host: '127.0.0.1:8099', ...headers, ...(body ? {'Content-Length': Buffer.byteLength(text)} : {})}),
      postData: {mimeType: body ? 'application/json' : '', params: [], text},
    },
    response: {
      status: response.status, statusText: response.statusText || 'OK', httpVersion: 'HTTP/1.1', cookies: [], redirectURL: '', headersSize: -1, bodySize: content.length,
      // fetch has already unpacked the body.
      headers: [...response.headers].filter(([name]) => !['content-encoding', 'transfer-encoding', 'content-length'].includes(name)).map(([name, value]) => ({name, value})),
      content: {size: content.length, mimeType: response.headers.get('content-type') ?? '', text: content.toString('base64'), encoding: 'base64'},
    },
    cache: {},
    timings: {send: 0, wait: 0, receive: 0},
  });
  const json = response.headers.get('content-type')?.startsWith('application/json') ? JSON.parse(content.toString()) : null;
  return {json, session: response.headers.getSetCookie().at(-1)?.split(';')[0]};
}
const list = values => Object.entries(values).map(([name, value]) => ({name, value: String(value)}));
const sql = (file, statement) => execFileSync(php, ['-r', '(new PDO("sqlite:" . $argv[1]))->exec($argv[2]);', file, statement], {cwd: root, env});
const signIn = async ({email, password}, keep = false) => (await call('POST', 'api/login', {body: {login: email, password}}, keep)).session;

// Without these two changes to the test data, ZAP would only see "too many attempts" and "outdated revision".
sql(resolve(data, 'accounts.sqlite'), 'CREATE TRIGGER scan_attempts AFTER INSERT ON login_attempts BEGIN DELETE FROM login_attempts; END');
const keepRevision = id => {
  const file = resolve(data, `user-${id}.sqlite`);
  if (!existsSync(file)) throw new Error(`No database for account ${id}`);
  sql(file, 'CREATE TRIGGER scan_revision AFTER UPDATE OF revision ON contracts WHEN NEW.revision <> 1 BEGIN UPDATE contracts SET revision = 1 WHERE id = NEW.id; END');
};

const html = readFileSync(resolve(root, 'public/index.html'), 'utf8');
await call('GET', '');
for (const [, file] of html.matchAll(/(?:src|href)="\.?\/?(assets\/[^"]+)"/g)) await call('GET', file);
await call('GET', 'api/design');
await signIn(accounts.third, true);

const session = await signIn(accounts.first);
const users = (await call('GET', 'api/users', {session})).json.users;
const id = account => users.find(user => user.email === account.email).id;
const own = id(accounts.first);

const contract = {
  name: 'Strom', start: '2026-01-01', minor: 999, currency: 'EUR', provider: 'Stadtwerk', tier: 'Basis', description: 'Test', payment: '2026-01-01', paymentEvery: {count: 1, unit: 'month'},
  renewal: '2027-01-01', renewalEvery: {count: 1, unit: 'year'}, notice: {count: 1, unit: 'month'}, leadDays: [30, 7], reminders: true, tracking: 'manual', trackedFrom: '2026-01-01',
  category: 'Haushalt', profile: 'Familie', paymentMethod: 'Lastschrift', color: '#336699', notes: 'Notiz', link: 'https://example.org/',
};
const add = async (keep = false) => `api/contracts/${(await call('POST', 'api/contracts', {session, body: contract}, keep)).json.id}`;
const main = await add(true);
keepRevision(own);
const revision = 1;
await call('PUT', main, {session, body: {...contract, revision}});
const terms = {revision, from: '2027-02-01', minor: 1099, currency: 'EUR', provider: 'Stadtwerk', tier: 'Plus', description: 'Test', decision: '2027-01-15', billingFrom: '2027-02-01', billingEvery: {count: 1, unit: 'month'}};
await call('POST', `${main}/terms`, {session, body: terms});
await call('PUT', `${main}/terms`, {session, body: {revision, from: '2027-02-01', minor: 1199, currency: 'EUR', provider: 'Stadtwerk', tier: 'Plus', description: 'Test'}});
await call('PUT', `${main}/payments`, {session, body: {revision, due: '2026-01-01', status: 'paid', minor: 999, currency: 'EUR', paidOn: '2026-01-02', note: 'Notiz'}});
await call('GET', main, {session});
// Requests that undo each other get data of their own. ZAP sends them at the same time and takes changing answers for SQL injection.
const planned = await add();
await call('POST', `${planned}/terms`, {session, body: terms}, false);
await call('DELETE', `${planned}/terms`, {session, body: {revision, from: terms.from}});
const payment = {revision, due: '2026-01-01', minor: 999};
const paid = await add();
await call('PUT', `${paid}/payments`, {session, body: payment}, false);
await call('DELETE', `${paid}/payments`, {session, body: {revision, due: payment.due}});
const cancellation = {revision, sentOn: '2026-01-02', confirmedOn: '2026-01-03', ends: '2026-12-31'};
await call('PUT', `${await add()}/cancellation`, {session, body: cancellation});
const cancelled = await add();
await call('PUT', `${cancelled}/cancellation`, {session, body: cancellation}, false);
await call('DELETE', `${cancelled}/cancellation`, {session, body: {revision}});
await call('POST', `${await add()}/suspend`, {session, body: {revision}});
const paused = await add();
await call('POST', `${paused}/suspend`, {session, body: {revision}}, false);
await call('POST', `${paused}/resume`, {session, body: {revision}});
await call('DELETE', await add(), {session, body: {revision}});

await call('POST', 'api/labels', {session, body: {kind: 'category', name: 'Freizeit'}});
for (const name of ['Sport', 'Reise']) await call('POST', 'api/labels', {session, body: {kind: 'category', name}}, false);
await call('PUT', 'api/labels', {session, body: {kind: 'category', from: 'Sport', to: 'Hobby'}});
await call('DELETE', 'api/labels', {session, body: {kind: 'category', name: 'Reise'}});
await call('PUT', 'api/icons', {session, body: {kind: 'category', name: 'Haushalt', icon: ''}});
await call('PUT', 'api/profiles', {session, body: {name: 'Familie', color: '#336699', image: ''}});
await call('PUT', 'api/logos', {session, body: {name: 'Stadtwerk', image: ''}});
await call('PUT', 'api/templates', {session, body: contract});
await call('PUT', 'api/templates', {session, body: {...contract, name: 'Gas'}}, false);
await call('DELETE', 'api/templates', {session, body: {name: 'Gas'}});
await call('PUT', 'api/preferences', {session, body: {layout: 'table'}});
await call('PUT', 'api/preferences', {session, body: {agendaLayout: 'calendar'}});
await call('PUT', 'api/preferences', {session, body: {sender: 'Erika Muster, Musterweg 1'}});
await call('PUT', 'api/preferences', {session, body: {design: 'forest'}});
await call('PUT', 'api/preferences', {session, body: {currency: 'EUR'}});
await call('PUT', 'api/budgets', {session, body: {category: 'Haushalt', currency: 'EUR', minor: 5000}});
await call('DELETE', 'api/budgets', {session, body: {category: 'Haushalt', currency: 'EUR'}});
for (const path of ['contracts', 'account', 'statistics/2026-01/2026-12', 'agenda/2026-01', 'calendar?lang=en', 'export', 'shares']) await call('GET', `api/${path}`, {session});
await call('POST', 'api/calendar', {session, body: {}});
// A key of another account, because each new key of an account replaces the previous one.
const {key} = (await call('POST', 'api/calendar', {session: await signIn(accounts.third), body: {}}, false)).json;
await call('GET', `api/calendar/${key}?lang=en`);
await call('DELETE', 'api/calendar', {session: await signIn(accounts.sixth), body: {}});
// The test installation writes mails and messages to files, so nothing leaves the machine.
await call('PUT', 'api/channel', {session, body: {kind: 'ntfy', address: 'https://ntfy.example.org/erika'}});

await call('POST', 'api/shares', {session, body: {login: accounts.fourth.email}});
const viewer = await signIn(accounts.fourth);
await call('GET', `api/contracts?owner=${own}`, {session: viewer});
await call('PUT', 'api/reminders', {session: viewer, body: {owner: own, reminders: true}});
await call('DELETE', `api/shares/${id(accounts.third)}`, {session, body: {}});
await call('PUT', `api/users/${id(accounts.third)}`, {session, body: {role: 'editor', blocked: false}});
await call('POST', `api/users/${id(accounts.third)}/reset`, {session, body: {}});
await call('DELETE', `api/users/${id(accounts.fifth)}`, {session, body: {}});
const invite = async (name, keep) => (await call('POST', 'api/invitations', {session, body: {name, role: 'viewer', days: 7, share: false}}, keep)).json.key;
const open = await invite('Zoe', true);
await call('POST', 'api/invitations', {session, body: {name: 'Xaver', role: 'viewer', days: 7, share: false, email: 'xaver@example.org'}});
await call('POST', 'api/link', {body: {key: open}});
await call('POST', 'api/redeem', {body: {key: await invite('Yan', false), email: 'yan@example.org', username: 'Yan', password: 'only-for-e2e-tests-7'}});
await call('DELETE', `api/invitations/${'0'.repeat(64)}`, {session, body: {}});
// A correct password would end the session with the first attack, so this route is checked up to the confirmation.
await call('PUT', 'api/account', {session: await signIn(accounts.second), expected: [401, 403, 422], body: {email: accounts.second.email, username: 'Berta', newPassword: 'only-for-e2e-tests-8', currentPassword: 'wrong'}});

mkdirSync(resolve(root, 'build/zap'), {recursive: true});
writeFileSync(resolve(root, 'build/zap/requests.har'), JSON.stringify({log: {version: '1.2', creator: {name: 'subsman', version: '1'}, entries}}));
console.log(`${entries.length} requests recorded.`);
