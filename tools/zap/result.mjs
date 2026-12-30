// Shows the findings as a note at the workflow run. Fails on high risks, server errors and scans that did not reach the application as intended.
import {appendFileSync, readFileSync} from 'node:fs';
import {resolve} from 'node:path';

const folder = resolve(import.meta.dirname, '../../build/zap');
const read = name => readFileSync(resolve(folder, name), 'utf8');
const alerts = JSON.parse(read('report.json')).site.flatMap(site => site.alerts).sort((a, b) => b.riskcode - a.riskcode);
// Confidence 0 marks the false positives listed in plan.yaml.
const high = alerts.filter(alert => alert.riskcode === '3' && alert.confidence !== '0');
const lines = alerts.map(alert => `${alert.confidence === '0' ? 'Ignored, ' : ''}${alert.riskdesc}: ${alert.name} (${alert.count}, rule ${alert.pluginid})`);

const {entries} = JSON.parse(read('requests.har')).log;
const sessions = new Set(entries.flatMap(({request}) => request.headers.filter(({name}) => name === 'Cookie').map(({value}) => value)));
const ended = [];
for (const Cookie of sessions) {
  const {status} = await fetch('http://127.0.0.1:8099/api/account', {headers: {Cookie}});
  if (status !== 200) ended.push(status);
}
const log = read('server.log').split('\n');
const attacked = log.filter(line => /"(GET|POST|PUT|DELETE) \/api\//.test(line)).length;
const failures = log.filter(line => /API failure|PHP (Fatal|Warning|Deprecated|Notice)/.test(line));
lines.push(`${attacked} requests to the API, ${failures.length} server errors, ${sessions.size - ended.length} of ${sessions.size} sessions still valid`);
lines.push(...new Set(failures.map(line => line.replace(/^.*?(API failure|PHP )/, '$1').slice(0, 200))));

console.log(lines.join('\n'));
if (process.env.GITHUB_STEP_SUMMARY) {
  appendFileSync(process.env.GITHUB_STEP_SUMMARY, `## ZAP\n\n${lines.map(line => `- ${line}`).join('\n')}\n`);
  console.log(`::notice title=ZAP::${lines.join('\n').replaceAll('%', '%25').replaceAll('\n', '%0A')}`);
}
if (ended.length || attacked <= entries.length) {
  console.error('The scan did not test the application with valid sessions.');
  process.exit(1);
}
if (high.length || failures.length) {
  console.error('High risks or server errors found, see report.html and server.log in the artifact.');
  process.exit(1);
}
