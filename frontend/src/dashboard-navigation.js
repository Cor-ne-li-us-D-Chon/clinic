export function getDashboardNavigationTarget(link) {
  const targets = {
    'pharmacy/stock': { page: 'stock' },
    'pharmacy/expiry': { page: 'expiry' },
    'appointments?status=pending': { page: 'appointments', filters: { status: 'pending' } },
    'billing?status=partial': { page: 'billing', filters: { status: 'partial' } },
  };
  return targets[link] || { page: 'dashboard' };
}
