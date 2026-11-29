const test = require('node:test');
const assert = require('node:assert/strict');
const {
  createRememberToken,
  hashRememberToken,
  rememberCookieOptions,
  verifyRememberToken,
} = require('../src/services/portalRemember');

test('remember tokens expire after 30 days and are stored as hashes', () => {
  const secret = 'a-valid-test-signing-secret-with-at-least-32-characters';
  const firstToken = createRememberToken(123, secret, 'test-issuer', 'test-audience');
  const secondToken = createRememberToken(123, secret, 'test-issuer', 'test-audience');
  const claims = verifyRememberToken(firstToken, secret, 'test-issuer', 'test-audience');

  assert.equal(claims.sub, '123');
  assert.equal(claims.typ, 'patient_portal_remember');
  assert.equal(claims.exp - claims.iat, 30 * 24 * 60 * 60);
  assert.notEqual(firstToken, secondToken);
  assert.match(hashRememberToken(firstToken), /^[a-f0-9]{64}$/);
  assert.notEqual(hashRememberToken(firstToken), firstToken);
  assert.equal(hashRememberToken(firstToken), hashRememberToken(firstToken));
});

test('remember cookie lasts 30 days and uses secure cross-site attributes in production', () => {
  const options = rememberCookieOptions(true);

  assert.equal(options.maxAge, 30 * 24 * 60 * 60 * 1000);
  assert.equal(options.httpOnly, true);
  assert.equal(options.secure, true);
  assert.equal(options.sameSite, 'none');
  assert.equal(options.path, '/');
});
