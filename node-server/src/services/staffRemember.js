const crypto = require('node:crypto');
const jwt = require('jsonwebtoken');

const rememberCookieName = 'remember_token';
const rememberMaxAgeMs = 30 * 24 * 60 * 60 * 1000;
const rememberIssuer = 'clinic-management';
const rememberAudience = 'clinic-users';

function createRememberToken(accountId, secret) {
  return jwt.sign(
    { sub: String(accountId), typ: 'staff_remember' },
    secret,
    { expiresIn: '30d', issuer: rememberIssuer, audience: rememberAudience, jwtid: crypto.randomBytes(16).toString('hex') },
  );
}

function verifyRememberToken(token, secret) {
  return jwt.verify(token, secret, { issuer: rememberIssuer, audience: rememberAudience });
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
  rememberAudience,
  rememberCookieName,
  rememberCookieOptions,
  rememberIssuer,
  verifyRememberToken,
};
