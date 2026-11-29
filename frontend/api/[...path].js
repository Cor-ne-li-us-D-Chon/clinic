import { getProxyUpstreamPath } from '../src/proxy-path.js';

export const config = {
  api: { bodyParser: false },
};

export default async function handler(req, res) {
  const apiOrigin = process.env.API_ORIGIN;
  if (!apiOrigin) {
    return res.status(500).json({ error: 'API_ORIGIN is not configured' });
  }

  let upstreamUrl;
  try {
    upstreamUrl = new URL(getProxyUpstreamPath(req.url), apiOrigin);
  } catch (error) {
    console.error('Invalid API_ORIGIN configuration:', error);
    return res.status(500).json({ error: 'API proxy configuration is invalid' });
  }

  const headers = new Headers();
  for (const [name, value] of Object.entries(req.headers)) {
    if (value && !['connection', 'content-length', 'host', 'transfer-encoding'].includes(name.toLowerCase())) {
      headers.set(name, Array.isArray(value) ? value.join(', ') : value);
    }
  }

  try {
    const response = await fetch(upstreamUrl, {
      method: req.method,
      headers,
      body: ['GET', 'HEAD'].includes(req.method) ? undefined : req,
      // The request and response streams are passed through to avoid buffering uploads.
      duplex: ['GET', 'HEAD'].includes(req.method) ? undefined : 'half',
      redirect: 'manual',
    });

    res.status(response.status);
    response.headers.forEach((value, name) => {
      if (!['connection', 'content-encoding', 'content-length', 'transfer-encoding'].includes(name.toLowerCase())) {
        res.setHeader(name, value);
      }
    });
    const setCookies = typeof response.headers.getSetCookie === 'function'
      ? response.headers.getSetCookie()
      : splitSetCookie(response.headers.get('set-cookie'));
    if (setCookies.length > 0) {
      res.setHeader('Set-Cookie', setCookies);
    }

    function splitSetCookie(header) {
      if (!header) {
        return [];
      }
      return header.split(/,(?=\s*[^,;\s=]+=[^,;]*)/);
    }

    const body = Buffer.from(await response.arrayBuffer());
    return res.send(body);
  } catch (error) {
    console.error('API proxy request failed:', error);
    return res.status(502).json({ error: 'Backend API is unavailable' });
  }
}
