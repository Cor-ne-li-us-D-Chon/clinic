const bcrypt = require('bcryptjs');
const crypto = require('node:crypto');
const express = require('express');
const jwt = require('jsonwebtoken');
const { rateLimit } = require('express-rate-limit');
const { getPool } = require('../config/database');
const { authenticate, authCookieOptions, clearAuthCookie, getJwtSecret } = require('../middleware/auth');
const { clearCsrfCookie, issueCsrfToken } = require('../middleware/csrf');
const {
  createResetUrl,
  isPasswordResetConfigured,
  sendPasswordResetEmail,
} = require('../services/mailer');
const {
  clearRememberCookie,
  createRememberToken,
  hashRememberToken,
  rememberCookieName,
  rememberCookieOptions,
} = require('../services/staffRemember');

const router = express.Router();
const loginLimiter = rateLimit({
  windowMs: 15 * 60 * 1000,
  limit: 10,
  standardHeaders: 'draft-7',
  legacyHeaders: false,
  message: { error: 'Too many login attempts. Please try again later.' },
});
const resetLimiter = rateLimit({
  windowMs: 15 * 60 * 1000,
  limit: 5,
  standardHeaders: 'draft-7',
  legacyHeaders: false,
  message: { error: 'Too many password reset attempts. Please try again later.' },
});

router.get('/csrf', (req, res) => {
  res.json({ csrfToken: issueCsrfToken(res) });
});

router.post('/login', loginLimiter, async (req, res, next) => {
  try {
    const email = typeof req.body.email === 'string' ? req.body.email.trim().toLowerCase() : '';
    const password = typeof req.body.password === 'string' ? req.body.password : '';
    if (req.body.remember !== undefined && typeof req.body.remember !== 'boolean') {
      return res.status(400).json({ error: 'Remember me must be a boolean value' });
    }
    const remember = req.body.remember === true;

    if (!email || !password) {
      return res.status(400).json({ error: 'Email and password are required' });
    }

    const [rows] = await getPool().execute(
      `SELECT u.id, u.name, u.email, u.password, u.photo, u.status, r.slug AS role_slug, r.name AS role_name
       FROM users u
       JOIN roles r ON r.id = u.role_id
       WHERE u.email = ? AND u.deleted_at IS NULL
       LIMIT 1`,
      [email],
    );
    const user = rows[0];

    if (!user || !(await bcrypt.compare(password, user.password))) {
      return res.status(401).json({ error: 'Invalid email or password' });
    }
    if (user.status !== 'active') {
      return res.status(403).json({ error: 'Account is inactive. Contact an administrator.' });
    }

    const token = jwt.sign({ sub: String(user.id) }, getJwtSecret(), { expiresIn: '12h' });
    const [result] = await getPool().execute(
      'UPDATE users SET last_login_at = NOW(), last_login_ip = ? WHERE id = ?',
      [req.ip, user.id],
    );
    if (result.affectedRows !== 1) {
      throw new Error('Could not update last login information');
    }

    res.cookie('clinic_token', token, authCookieOptions());
    if (remember) {
      const rememberToken = createRememberToken(user.id, getJwtSecret());
      await getPool().execute(
        'UPDATE users SET remember_token = ?, updated_at = NOW() WHERE id = ?',
        [hashRememberToken(rememberToken), user.id],
      );
      res.cookie(rememberCookieName, rememberToken, rememberCookieOptions());
    } else {
      await getPool().execute('UPDATE users SET remember_token = NULL, updated_at = NOW() WHERE id = ?', [user.id]);
      clearRememberCookie(res);
    }
    const csrfToken = issueCsrfToken(res);
    return res.json({
      user: {
        id: user.id,
        name: user.name,
        email: user.email,
        photo: user.photo,
        role: user.role_slug,
        roleName: user.role_name,
      },
      csrfToken,
    });
  } catch (error) {
    return next(error);
  }
});

router.post('/forgot-password', resetLimiter, forgotPassword);
router.post('/reset-password', resetLimiter, resetPassword);

router.get('/me', authenticate, (req, res) => {
  res.json({
    user: {
      id: req.user.id,
      name: req.user.name,
      email: req.user.email,
      phone: req.user.phone,
      photo: req.user.photo,
      role: req.user.role_slug,
      roleName: req.user.role_name,
    },
  });
});

router.post('/logout', authenticate, async (req, res, next) => {
  try {
    await getPool().execute('UPDATE users SET remember_token = NULL, updated_at = NOW() WHERE id = ?', [req.user.id]);
  } catch (error) {
    return next(error);
  }
  clearAuthCookie(res);
  clearCsrfCookie(res);
  clearRememberCookie(res);
  res.status(204).end();
});

async function forgotPassword(req, res, next) {
  const email = typeof req.body?.email === 'string' ? req.body.email.trim().toLowerCase() : '';
  if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
    return res.status(400).json({ error: 'A valid email address is required' });
  }
  if (!isPasswordResetConfigured()) {
    return res.status(503).json({ error: 'Password reset email is not configured' });
  }

  try {
    const [rows] = await getPool().execute(
      'SELECT id, name, email FROM users WHERE email = ? AND status = ? AND deleted_at IS NULL LIMIT 1',
      [email, 'active'],
    );
    if (!rows[0]) {
      return res.status(202).json({ message: 'If an active account matches that email, reset instructions will be sent.' });
    }

    const token = crypto.randomBytes(32).toString('hex');
    const tokenHash = crypto.createHash('sha256').update(token).digest('hex');
    await getPool().execute(
      `UPDATE users SET reset_token = ?, reset_token_expires_at = DATE_ADD(NOW(), INTERVAL 1 HOUR)
       WHERE id = ?`,
      [tokenHash, rows[0].id],
    );
    const resetUrl = createResetUrl('/reset-password', token);
    try {
      await sendPasswordResetEmail({ to: rows[0].email, name: rows[0].name, resetUrl });
    } catch (mailError) {
      await clearStaffResetToken(rows[0].id, tokenHash, mailError);
      console.error('Staff password-reset email delivery failed:', mailError);
      return res.status(503).json({ error: 'Password reset email could not be sent. Please try again later.' });
    }
    return res.status(202).json({ message: 'If an active account matches that email, reset instructions will be sent.' });
  } catch (error) {
    return next(error);
  }
}

async function resetPassword(req, res, next) {
  const token = typeof req.body?.token === 'string' ? req.body.token : '';
  const password = typeof req.body?.password === 'string' ? req.body.password : '';
  const confirmation = typeof req.body?.password_confirmation === 'string' ? req.body.password_confirmation : '';
  if (!/^[a-f0-9]{64}$/.test(token) || !isStrongPassword(password) || password !== confirmation) {
    return res.status(400).json({ error: 'A valid reset token and matching strong password are required' });
  }

  try {
    const tokenHash = crypto.createHash('sha256').update(token).digest('hex');
    const passwordHash = await bcrypt.hash(password, 12);
    const [result] = await getPool().execute(
      `UPDATE users
       SET password = ?, remember_token = NULL, reset_token = NULL, reset_token_expires_at = NULL, updated_at = NOW()
       WHERE reset_token = ? AND reset_token_expires_at > NOW() AND deleted_at IS NULL`,
      [passwordHash, tokenHash],
    );
    if (!result.affectedRows) {
      return res.status(400).json({ error: 'Reset link is invalid or has expired' });
    }
    return res.json({ message: 'Password reset successfully. You can now sign in.' });
  } catch (error) {
    return next(error);
  }
}

function isStrongPassword(password) {
  return typeof password === 'string'
    && Buffer.byteLength(password, 'utf8') <= 72
    && /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).{8,}$/.test(password);
}

async function clearStaffResetToken(userId, tokenHash, mailError) {
  try {
    await getPool().execute(
      'UPDATE users SET reset_token = NULL, reset_token_expires_at = NULL WHERE id = ? AND reset_token = ?',
      [userId, tokenHash],
    );
  } catch (cleanupError) {
    console.error('Could not clear undelivered staff password-reset token:', cleanupError, mailError);
  }
}

module.exports = router;
