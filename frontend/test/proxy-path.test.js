import assert from 'node:assert/strict';
import test from 'node:test';
import { getProxyUpstreamPath } from '../src/proxy-path.js';

test('rewritten upload requests are sent to the backend static upload path', () => {
  assert.equal(
    getProxyUpstreamPath('/api/uploads/patients/photo.jpg?download=1'),
    '/uploads/patients/photo.jpg?download=1',
  );
});

test('ordinary API paths remain unchanged by the upload proxy mapping', () => {
  assert.equal(getProxyUpstreamPath('/api/portal/me'), '/api/portal/me');
});
