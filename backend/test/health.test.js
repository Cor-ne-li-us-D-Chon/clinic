const assert = require('node:assert/strict');
const { after, before, test } = require('node:test');
const { createApp } = require('../src/app');

let server;
let baseUrl;

before(async () => {
  server = createApp().listen(0, '127.0.0.1');
  await new Promise((resolve) => server.once('listening', resolve));
  baseUrl = `http://127.0.0.1:${server.address().port}`;
});

after(async () => {
  await new Promise((resolve, reject) => {
    server.close((error) => (error ? reject(error) : resolve()));
  });
});

test('health endpoint reports the API as available', async () => {
  const response = await fetch(`${baseUrl}/api/health`);

  assert.equal(response.status, 200);
  assert.deepEqual(await response.json(), {
    status: 'ok',
    service: 'clinic-system-api',
  });
});

test('unknown API routes return a JSON 404', async () => {
  const response = await fetch(`${baseUrl}/api/not-found`);

  assert.equal(response.status, 404);
  assert.deepEqual(await response.json(), { error: 'Route not found' });
});

test('configured local frontend is allowed by CORS', async () => {
  const response = await fetch(`${baseUrl}/api/health`, {
    headers: { Origin: 'http://localhost:5173' },
  });

  assert.equal(response.headers.get('access-control-allow-origin'), 'http://localhost:5173');
});

test('CSRF token endpoint issues a cookie and token', async () => {
  const response = await fetch(`${baseUrl}/api/auth/csrf`);
  const body = await response.json();

  assert.equal(response.status, 200);
  assert.equal(typeof body.csrfToken, 'string');
  assert.ok(response.headers.get('set-cookie').includes('clinic_csrf='));
});

test('mutating API requests without a CSRF token are rejected', async () => {
  const response = await fetch(`${baseUrl}/api/auth/logout`, { method: 'POST' });

  assert.equal(response.status, 403);
  assert.deepEqual(await response.json(), { error: 'CSRF token is required' });
});

test('staff login rejects a non-boolean remember option without database access', async () => {
  const csrfResponse = await fetch(`${baseUrl}/api/auth/csrf`);
  const csrfBody = await csrfResponse.json();
  const csrfCookie = csrfResponse.headers.get('set-cookie').split(';', 1)[0];
  const loginResponse = await fetch(`${baseUrl}/api/auth/login`, {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      Cookie: csrfCookie,
      'X-CSRF-Token': csrfBody.csrfToken,
    },
    body: JSON.stringify({ email: 'staff@example.com', password: 'password', remember: 'true' }),
  });

  assert.equal(loginResponse.status, 400);
  assert.deepEqual(await loginResponse.json(), { error: 'Remember me must be a boolean value' });
});

test('clinic data routes require authentication', async () => {
  for (const path of ['/patients', '/doctors/available-users', '/pharmacy/dispense/medicines']) {
    const response = await fetch(`${baseUrl}/api${path}`);

    assert.equal(response.status, 401);
    assert.deepEqual(await response.json(), { error: 'Authentication required' });
  }
});

test('PDF export routes are mounted behind staff authentication', async () => {
  for (const path of ['/patients/export/pdf', '/reports/export/pdf?type=patients']) {
    const response = await fetch(`${baseUrl}/api${path}`);
    assert.equal(response.status, 401);
    assert.deepEqual(await response.json(), { error: 'Authentication required' });
  }
});

test('patient portal routes are mounted and require a portal session', async () => {
  const csrfResponse = await fetch(`${baseUrl}/api/portal/csrf`);
  const csrfBody = await csrfResponse.json();
  assert.equal(csrfResponse.status, 200);
  assert.equal(typeof csrfBody.csrfToken, 'string');

  const profileResponse = await fetch(`${baseUrl}/api/portal/me`);
  assert.equal(profileResponse.status, 401);
  assert.deepEqual(await profileResponse.json(), { error: 'Patient portal authentication required' });

  const scheduleResponse = await fetch(`${baseUrl}/api/portal/appointments/schedule-info?doctor_id=1`);
  assert.equal(scheduleResponse.status, 401);
  assert.deepEqual(await scheduleResponse.json(), { error: 'Patient portal authentication required' });
});

test('patient login rejects a non-boolean remember option without database access', async () => {
  const csrfResponse = await fetch(`${baseUrl}/api/portal/csrf`);
  const csrfBody = await csrfResponse.json();
  const csrfCookie = csrfResponse.headers.get('set-cookie').split(';', 1)[0];
  const loginResponse = await fetch(`${baseUrl}/api/portal/login`, {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      Cookie: csrfCookie,
      'X-CSRF-Token': csrfBody.csrfToken,
    },
    body: JSON.stringify({ email: 'patient@example.com', password: 'password', remember: 'true' }),
  });

  assert.equal(loginResponse.status, 400);
  assert.deepEqual(await loginResponse.json(), { error: 'Remember me must be a boolean value' });
});

test('staff and patient password reset routes reject malformed tokens without database access', async () => {
  for (const path of ['/auth/reset-password', '/portal/reset-password']) {
    const csrfResponse = await fetch(`${baseUrl}/api${path.split('/').slice(0, 2).join('/')}/csrf`);
    const csrfBody = await csrfResponse.json();
    const csrfCookie = csrfResponse.headers.get('set-cookie').split(';', 1)[0];
    const resetResponse = await fetch(`${baseUrl}/api${path}`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        Cookie: csrfCookie,
        'X-CSRF-Token': csrfBody.csrfToken,
      },
      body: JSON.stringify({
        token: 'invalid',
        password: 'StrongPass1!',
        password_confirmation: 'StrongPass1!',
      }),
    });

    assert.equal(resetResponse.status, 400);
    assert.deepEqual(await resetResponse.json(), {
      error: 'A valid reset token and matching strong password are required',
    });
  }
});
