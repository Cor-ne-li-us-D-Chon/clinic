const { randomBytes, timingSafeEqual } = require('node:crypto');

function csrfCookieOptions() {
  const isProduction = process.env.NODE_ENV === 'production';
  return {
    httpOnly: false,
    secure: isProduction,
    sameSite: isProduction ? 'none' : 'lax',
    path: '/',
    maxAge: 12 * 60 * 60 * 1000,
  };
}

function issueCsrfToken(res) {
  const token = randomBytes(32).toString('hex');
  res.cookie('clinic_csrf', token, csrfCookieOptions());
  return token;
}

function clearCsrfCookie(res) {
  const { maxAge, ...options } = csrfCookieOptions();
  res.clearCookie('clinic_csrf', options);
}

function verifyCsrfToken(req, res, next) {
  if (['GET', 'HEAD', 'OPTIONS'].includes(req.method)) {
    return next();
  }

  const cookieToken = req.cookies.clinic_csrf;
  const headerToken = req.get('x-csrf-token');
  if (!cookieToken || !headerToken) {
    return res.status(403).json({ error: 'CSRF token is required' });
  }

  const cookieBuffer = Buffer.from(cookieToken);
  const headerBuffer = Buffer.from(headerToken);
  if (cookieBuffer.length !== headerBuffer.length || !timingSafeEqual(cookieBuffer, headerBuffer)) {
    return res.status(403).json({ error: 'Invalid CSRF token' });
  }

  return next();
}

module.exports = { clearCsrfCookie, issueCsrfToken, verifyCsrfToken };
