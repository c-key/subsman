import {resolve} from 'node:path';

export const root = resolve(import.meta.dirname, '../..');
/** Runs with different slots do not share ports or data, so parts of the suite can run side by side. */
const slot = Number(process.env.E2E_SLOT ?? 0);
export const workspace = resolve(root, slot ? `build/e2e-${slot}` : 'build/e2e');
export const ports = {web: 8099 + 100 * slot, designer: 8098 + 100 * slot};
export const data = resolve(workspace, 'data');
export const php = process.env.PHP_BINARY ?? 'php';
/** Answers with made-up rates while the installation is set up. */
export const ratesPort = 8097 + 100 * slot;
export const env = {...process.env, SUBSMAN_CONFIG: resolve(workspace, 'config.php')};
/** Accounts of the throwaway installation, created anew for every run. */
export const accounts = {
  first: {email: 'first@example.org', username: 'Erika', password: 'only-for-e2e-tests-1'},
  second: {email: 'second@example.org', username: '', password: 'only-for-e2e-tests-2'},
  third: {email: 'third@example.org', username: '', password: 'only-for-e2e-tests-3'},
  fifth: {email: 'fifth@example.org', username: 'Frida', password: 'only-for-e2e-tests-6'},
  sixth: {email: 'sixth@example.org', username: 'Greta', password: 'only-for-e2e-tests-7'},
  fourth: {email: 'fourth@example.org', username: '', password: 'only-for-e2e-tests-5'},
};
