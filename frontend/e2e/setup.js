import {resolve} from 'node:path';

export const root = resolve(import.meta.dirname, '../..');
export const data = resolve(root, 'build/e2e/data');
export const php = process.env.PHP_BINARY ?? 'php';
/** Answers with made-up rates while the installation is set up. */
export const ratesPort = 8097;
export const env = {...process.env, SUBSMAN_CONFIG: resolve(root, 'build/e2e/config.php')};
/** Accounts of the throwaway installation, created anew for every run. */
export const accounts = {
  first: {email: 'first@example.org', username: 'Erika', password: 'only-for-e2e-tests-1'},
  second: {email: 'second@example.org', username: '', password: 'only-for-e2e-tests-2'},
  third: {email: 'third@example.org', username: '', password: 'only-for-e2e-tests-3'},
  fifth: {email: 'fifth@example.org', username: 'Frida', password: 'only-for-e2e-tests-6'},
  sixth: {email: 'sixth@example.org', username: 'Greta', password: 'only-for-e2e-tests-7'},
  fourth: {email: 'fourth@example.org', username: '', password: 'only-for-e2e-tests-5'},
};
