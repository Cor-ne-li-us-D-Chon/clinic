const assert = require('node:assert/strict');
const { test } = require('node:test');
const { csvDocument } = require('../src/services/csv');

test('CSV documents quote fields and prevent formula execution in text values', () => {
  const csv = csvDocument(['Name', 'Phone'], [['=1+1', '+250 123 456']]);

  assert.equal(csv, `\uFEFF"Name","Phone"\r\n"'=1+1","'+250 123 456"`);
});
