const jwt = require('jsonwebtoken');
const { getPool } = require('../config/database');
const { clearCsrfCookie } = require('./csrf');

function getJwtSecret() {
  const secret = process.env.JWT_SECRET;
  if (!secret || secret.length < 32) {
    throw new Error('JWT_SECRET must be configured with at least 32 characters');
  }
  return secret;
}

async function authenticate(req, res, next) {
  const token = req.cookies.clinic_token;
  if (!token) {
    return res.status(401).json({ error: 'Authentication required' });
  }

  try {
    const claims = jwt.verify(token, getJwtSecret());
    const [rows] = await getPool().execute(
      `SELECT u.id, u.name, u.email, u.phone, u.photo, u.status, r.slug AS role_slug, r.name AS role_name
       FROM users u
       JOIN roles r ON r.id = u.role_id
       WHERE u.id = ? AND u.status = 'active' AND u.deleted_at IS NULL
       LIMIT 1`,
      [claims.sub],
    );

    if (rows.length === 0) {
      clearAuthCookie(res);
      return res.status(401).json({ error: 'Account is unavailable' });
    }

    req.user = rows[0];
    return next();
  } catch (error) {
    if (error.name === 'JsonWebTokenError' || error.name === 'TokenExpiredError') {
      clearAuthCookie(res);
      clearCsrfCookie(res);
      return res.status(401).json({ error: 'Authentication required' });
    }
    return next(error);
  }
}

function authorize(...roles) {
  return (req, res, next) => {
    if (req.user.role_slug === 'admin' || roles.includes(req.user.role_slug)) {
      return next();
    }
    return res.status(403).json({ error: 'You do not have permission to access this resource' });
  };
}

function authCookieOptions() {
  const isProduction = process.env.NODE_ENV === 'production';
  return {
    httpOnly: true,
    secure: isProduction,
    sameSite: isProduction ? 'none' : 'lax',
    path: '/',
    maxAge: 12 * 60 * 60 * 1000,
  };
}

function clearAuthCookie(res) {
  const { maxAge, ...options } = authCookieOptions();
  res.clearCookie('clinic_token', options);
}

module.exports = { authenticate, authorize, authCookieOptions, clearAuthCookie, getJwtSecret };
