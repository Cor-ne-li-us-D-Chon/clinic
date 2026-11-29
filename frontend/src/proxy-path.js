export function getProxyUpstreamPath(requestUrl) {
  const url = new URL(requestUrl, 'http://vercel.local');
  if (url.pathname === '/api/uploads' || url.pathname.startsWith('/api/uploads/')) {
    url.pathname = url.pathname.replace(/^\/api\/uploads(?=\/|$)/, '/uploads');
  }
  return `${url.pathname}${url.search}`;
}
