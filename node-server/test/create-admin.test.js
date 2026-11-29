const test = require('node:test');
const assert = require('node:assert/strict');
const bcrypt = require('bcryptjs');
const { createInitialAdmin } = require('../scripts/create-admin');
const { validateAdminInput } = require('../scripts/create-admin');

const validAdminInput = {
  name: 'Clinic Administrator',
  email: 'admin@clinic.test',
  password: 'StrongPass1!',
  passwordConfirmation: 'StrongPass1!',
};

test('validates and normalizes initial administrator details', () => {
  assert.deepEqual(
    validateAdminInput({
      name: '  Clinic Administrator  ',
      email: '  ADMIN@CLINIC.TEST ',
      password: 'StrongPass1!',
      passwordConfirmation: 'StrongPass1!',
    }),
    {
      name: 'Clinic Administrator',
      email: 'admin@clinic.test',
      password: 'StrongPass1!',
    },
  );
});

test('creates the first administrator with a password hash in a transaction', async () => {
  const calls = [];
  const connection = {
    async beginTransaction() {
      calls.push('begin');
    },
    async execute(sql, values) {
      calls.push({ sql, values });
      if (sql.includes('FROM roles')) return [[{ id: 1 }]];
      if (sql.includes('FROM users')) return [[]];
      if (sql.includes('INSERT INTO users')) return [{ insertId: 7 }];
      throw new Error('Unexpected query');
    },
    async commit() {
      calls.push('commit');
    },
    async rollback() {
      calls.push('rollback');
    },
    release() {
      calls.push('release');
    },
  };
  const pool = { getConnection: async () => connection };

  const admin = await createInitialAdmin(validAdminInput, pool);
  const insert = calls.find((call) => typeof call === 'object' && call.sql.includes('INSERT INTO users'));

  assert.deepEqual(admin, { id: 7, name: validAdminInput.name, email: validAdminInput.email });
  assert.equal(await bcrypt.compare(validAdminInput.password, insert.values[3]), true);
  assert.deepEqual(calls.filter((call) => typeof call === 'string'), ['begin', 'commit', 'release']);
});

test('refuses to create a second administrator and rolls back', async () => {
  const calls = [];
  const connection = {
    async beginTransaction() {
      calls.push('begin');
    },
    async execute(sql) {
      if (sql.includes('FROM roles')) return [[{ id: 1 }]];
      if (sql.includes('FROM users')) return [[{ id: 2 }]];
      throw new Error('Unexpected query');
    },
    async commit() {
      calls.push('commit');
    },
    async rollback() {
      calls.push('rollback');
    },
    release() {
      calls.push('release');
    },
  };

  await assert.rejects(
    createInitialAdmin(validAdminInput, { getConnection: async () => connection }),
    /initial setup can only be used once/,
  );
  assert.deepEqual(calls, ['begin', 'rollback', 'release']);
});

test('rejects weak or mismatched initial administrator passwords', () => {
  assert.throws(
    () => validateAdminInput({
      name: 'Admin',
      email: 'admin@clinic.test',
      password: 'weak',
      passwordConfirmation: 'weak',
    }),
    /Password must be at least 8 characters/,
  );
  assert.throws(
    () => validateAdminInput({
      name: 'Admin',
      email: 'admin@clinic.test',
      password: 'StrongPass1!',
      passwordConfirmation: 'DifferentPass1!',
    }),
    /Password confirmation does not match/,
  );
});
