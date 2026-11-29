const test = require('node:test');
const assert = require('node:assert/strict');
const { normalizeSql } = require('../src/config/database');

test('PostgreSQL SQL adapter converts common MySQL placeholders and functions', () => {
  assert.equal(
    normalizeSql('SELECT `id` FROM `users` WHERE `email` = ? LIMIT ?'),
    'SELECT "id" FROM "users" WHERE "email" = $1 LIMIT $2',
  );
  assert.equal(
    normalizeSql("SELECT DATE_FORMAT(CURDATE(), '%Y-%m') AS month"),
    'SELECT TO_CHAR(CURRENT_DATE::timestamp, \'YYYY-MM\') AS month',
  );
  assert.equal(
    normalizeSql('UPDATE users SET reset_token_expires_at = DATE_ADD(NOW(), INTERVAL 1 HOUR)'),
    'UPDATE users SET reset_token_expires_at = (CURRENT_TIMESTAMP + INTERVAL \'1 hour\')',
  );
});

test('PostgreSQL SQL adapter converts MySQL booleans', () => {
  assert.equal(
    normalizeSql('SELECT * FROM users WHERE is_read = 1 AND deleted_at IS NULL'),
    'SELECT * FROM users WHERE is_read = TRUE AND deleted_at IS NULL',
  );
  assert.equal(
    normalizeSql('WHERE is_read = 0'),
    'WHERE is_read = FALSE',
  );
});
