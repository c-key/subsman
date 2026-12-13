export function apiUrl(route) {
  return `./api.php?route=${encodeURIComponent(route)}`;
}

export async function api(route, method = 'GET', body) {
  const options = method === 'GET' ? {} : {
    method,
    headers: {'Content-Type': 'application/json', 'X-Vertragsplaner': '1'},
    body: JSON.stringify(body ?? {}),
  };
  const response = await fetch(apiUrl(route), options);
  const data = await response.json();
  if (!response.ok) {
    throw Object.assign(new Error(data.error ?? 'Anfrage fehlgeschlagen.'), {status: response.status});
  }
  return data;
}
