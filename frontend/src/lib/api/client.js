import {ownerFor} from '../access';

/** @param {string} route */
export function apiUrl(route) {
  const owner = ownerFor(route);
  return `./api.php?route=${encodeURIComponent(route)}${owner && `&owner=${encodeURIComponent(owner)}`}`;
}

/**
 * @template [T=unknown]
 * @param {string} route
 * @param {string} [method]
 * @param {unknown} [body]
 * @returns {Promise<T>}
 */
export async function api(route, method = 'GET', body) {
  const options = method === 'GET' ? {} : {
    method,
    headers: {'Content-Type': 'application/json', 'X-Vertragsplaner': '1'},
    body: JSON.stringify(body ?? {}),
  };
  const response = await fetch(apiUrl(route), options);
  const data = await response.json();
  if (!response.ok) {
    const code = typeof data?.error?.code === 'string' ? data.error.code : 'unknown';
    throw Object.assign(new Error(code), {status: response.status, code, field: data?.error?.field ?? ''});
  }
  return data;
}
