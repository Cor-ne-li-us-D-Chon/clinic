import assert from 'node:assert/strict';
import test from 'node:test';
import { getDashboardNavigationTarget } from '../src/dashboard-navigation.js';

test('appointment review shortcut preserves the pending filter', () => {
  assert.deepEqual(getDashboardNavigationTarget('appointments?status=pending'), {
    page: 'appointments',
    filters: { status: 'pending' },
  });
});

test('outstanding invoice shortcut preserves the partial filter', () => {
  assert.deepEqual(getDashboardNavigationTarget('billing?status=partial'), {
    page: 'billing',
    filters: { status: 'partial' },
  });
});

test('stock alert shortcuts open their matching inventory screens', () => {
  assert.deepEqual(getDashboardNavigationTarget('pharmacy/stock'), { page: 'stock' });
  assert.deepEqual(getDashboardNavigationTarget('pharmacy/expiry'), { page: 'expiry' });
});
