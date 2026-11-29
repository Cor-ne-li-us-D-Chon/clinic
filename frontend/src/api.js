const apiBase = '/api';

let csrfToken = '';

export class ApiError extends Error {
  constructor(message, status) {
    super(message);
    this.name = 'ApiError';
    this.status = status;
  }
}

export function photoUrl(photo) {
  if (typeof photo !== 'string') return '';
  const normalized = photo.replace(/^\/+/, '');
  if (!/^(avatars|patients|doctors)\/[A-Za-z0-9._-]+\.(jpe?g|png|gif|webp)$/i.test(normalized)) {
    return '';
  }
  return `/uploads/${normalized.split('/').map(encodeURIComponent).join('/')}`;
}

export async function initializeCsrf(path = '/auth/csrf') {
  const response = await fetch(`${apiBase}${path}`, { credentials: 'include' });
  const data = await response.json().catch(() => ({}));
  if (!response.ok) {
    throw new ApiError(data.error || 'Could not initialize a secure session', response.status);
  }
  csrfToken = data.csrfToken;
  return csrfToken;
}

export async function apiRequest(path, options = {}) {
  const method = (options.method || 'GET').toUpperCase();
  const headers = new Headers(options.headers || {});
  const request = { ...options, method, headers, credentials: 'include' };
  const isFormData = typeof FormData !== 'undefined' && options.body instanceof FormData;

  if (options.body && typeof options.body !== 'string') {
    if (isFormData) {
      headers.delete('Content-Type');
    } else {
      headers.set('Content-Type', 'application/json');
      request.body = JSON.stringify(options.body);
    }
  }
  if (!['GET', 'HEAD', 'OPTIONS'].includes(method)) {
    headers.set('X-CSRF-Token', csrfToken);
  }

  const response = await fetch(`${apiBase}${path}`, request);
  if (response.status === 204) {
    return null;
  }

  const data = await response.json().catch(() => ({}));
  if (!response.ok) {
    throw new ApiError(data.error || `Request failed (${response.status})`, response.status);
  }
  if (data.csrfToken) {
    csrfToken = data.csrfToken;
  }
  return data;
}
