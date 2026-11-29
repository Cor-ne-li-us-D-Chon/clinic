import assert from 'node:assert/strict';
import test from 'node:test';
import { parseVitalSignsInput } from '../src/form-values.js';

test('empty vital signs become null for the API', () => {
  assert.equal(parseVitalSignsInput(''), null);
  assert.equal(parseVitalSignsInput('   '), null);
});

test('valid vital signs JSON becomes an object', () => {
  assert.deepEqual(parseVitalSignsInput('{"bp":"120/80","pulse":72}'), { bp: '120/80', pulse: 72 });
});

test('invalid vital signs JSON reports a validation message', () => {
  assert.throws(() => parseVitalSignsInput('{invalid'), /valid JSON/);
});

test('vital signs must be a JSON object, not a primitive or array', () => {
  assert.throws(() => parseVitalSignsInput('null'), /JSON object/);
  assert.throws(() => parseVitalSignsInput('["120/80"]'), /JSON object/);
});
