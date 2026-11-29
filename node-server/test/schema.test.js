const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');

const schema = fs.readFileSync(
  path.resolve(__dirname, '../../database/clinic_schema.sql'),
  'utf8',
);

test('fresh-install schema includes all core tables without deleting a database', () => {
  const tables = [...schema.matchAll(/^CREATE TABLE `([^`]+)`/gm)].map((match) => match[1]);
  assert.equal(tables.length, 23);
  assert.match(schema, /CREATE DATABASE IF NOT EXISTS `clinic_db`/);
  assert.doesNotMatch(schema, /^\s*DROP\s+DATABASE/im);
  const settingsInsert = schema.split('INSERT INTO `settings`')[1];
  const settingKeys = [...settingsInsert.matchAll(/^\('([^']+)'/gm)].map((match) => match[1]);
  assert.equal(settingKeys.length, 19);
});

test('schema seeds operational defaults but no user or patient records', () => {
  const seededTables = [...schema.matchAll(/^INSERT INTO `([^`]+)`/gm)].map((match) => match[1]);
  assert.deepEqual(seededTables, ['roles', 'departments', 'settings']);
  assert.match(schema, /\('Administrator', 'admin'/);
  assert.match(schema, /\('General Practice',/);
  assert.match(schema, /\('clinic_name', 'Carepoint Clinic'/);
  assert.match(schema, /\('appt_slot_minutes',/);
  assert.doesNotMatch(schema, /^INSERT INTO `(users|patients|doctors|appointments|medical_records|invoices|payments)`/im);
});
