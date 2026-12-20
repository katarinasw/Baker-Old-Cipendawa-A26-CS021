// Only the public PHP origin belongs in a browser build.
export function endpoints(env) {
  const raw = env.VITE_API_BASE || env.VITE_API_URL || (env.DEV ? 'http://127.0.0.1:8080' : '');
  if (!raw) throw Error('Set VITE_API_BASE to the public PHP API URL');
  const api = new URL(raw);
  const site = new URL(env.VITE_SITE_URL || api.origin);
  for (const url of [api, site]) {
    if (url.hostname.endsWith('.railway.internal') || (!env.DEV && url.protocol !== 'https:') ||
        url.username || url.password || url.search || url.hash) throw Error('Use a public HTTPS URL');
  }
  const base = api.href.replace(/\/+$/, '');
  return { apiBase: base.endsWith('/api/v1') ? base : base + '/api/v1', site: site.href.replace(/\/+$/, '') };
}
