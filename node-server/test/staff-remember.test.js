const test = require('node:test');
const assert = require('node:assert/strict');
const {
  createRememberToken,
  hashRememberToken,
  rememberCookieOptions,
  verifyRememberToken,
} = require('../src/services/staffRemember');

test('staff remember tokens are signed, 30-day, and account-specific', () => {
  const secret = 'a-valid-test-signing-secret-with-at-least-32-characters';
  const first = createRememberToken(42, secret);
  const second = createRememberToken(42, secret);
  const claims = verifyRememberToken(first, secret);

  assert.equal(claims.sub, '42');
  assert.equal(claims.typ, 'staff_remember');
  assert.equal(claims.exp - claims.iat, 30 * 24 * 60 * 60);
  assert.notEqual(first, second);
});

test('staff remember token hashes are stable and opaque', () => {
  const token = 'opaque-staff-token';
  assert.equal(hashRememberToken(token), hashRememberToken(token));
  assert.notEqual(hashRememberToken(token), token);
  assert.match(hashRememberToken(token), /^[a-f0-9]{64}$/);
});

test('staff remember cookie uses the secure production attributes', () => {
  const options = rememberCookieOptions(true);
  assert.equal(options.maxAge, 30 * 24 * 60 * 60 * 1000);
  assert.equal(options.httpOnly, true);
  assert.equal(options.secure, true);
  assert.equal(options.sameSite, 'none');
});
