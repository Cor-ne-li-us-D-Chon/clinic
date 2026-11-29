const crypto = require('node:crypto');
const jwt = require('jsonwebtoken');

const rememberCookieName = 'portal_remember';
const rememberMaxAgeMs = 30 * 24 * 60 * 60 * 1000;

function createRememberToken(accountId, secret, issuer, audience) {
  return jwt.sign(
    { sub: String(accountId), typ: 'patient_portal_remember' },
    secret,
    { expiresIn: '30d', issuer, audience, jwtid: crypto.randomBytes(16).toString('hex') },
  );
}

function verifyRememberToken(token, secret, issuer, audience) {
  return jwt.verify(token, secret, { issuer, audience });
}

function hashRememberToken(token) {
  return crypto.createHash('sha256').update(token).digest('hex');
}

function rememberCookieOptions(production = process.env.NODE_ENV === 'production') {
  return {
    httpOnly: true,
    secure: production,
    sameSite: production ? 'none' : 'lax',
    path: '/',
    maxAge: rememberMaxAgeMs,
  };
}

function clearRememberCookie(res) {
  const { maxAge, ...options } = rememberCookieOptions();
  res.clearCookie(rememberCookieName, options);
}

module.exports = {
  clearRememberCookie,
  createRememberToken,
  hashRememberToken,
  rememberCookieName,
  rememberCookieOptions,
  verifyRememberToken,
};
