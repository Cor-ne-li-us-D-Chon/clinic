const bcrypt = require('bcryptjs');
const express = require('express');
const { getPool } = require('../config/database');
const { authenticate } = require('../middleware/auth');
const { createImageUpload, removeUploadedImage } = require('../services/uploads');
const { clearRememberCookie } = require('../services/staffRemember');

const router = express.Router();
const uploadAvatar = createImageUpload('avatars', 2 * 1024 * 1024);

router.use(authenticate);

router.get('/', async (req, res, next) => {
  try {
    const pool = getPool();
    const [[users], [activity]] = await Promise.all([
      pool.execute(
        `SELECT u.id, u.name, u.email, u.phone, u.photo, u.gender, u.status,
                u.last_login_at, u.created_at, r.slug AS role_slug, r.name AS role_name
         FROM users u JOIN roles r ON r.id = u.role_id
         WHERE u.id = ? AND u.deleted_at IS NULL LIMIT 1`,
        [req.user.id],
      ),
      pool.execute(
        `SELECT action, module, details, ip_address, created_at
         FROM activity_logs
         WHERE user_id = ?
         ORDER BY created_at DESC
         LIMIT 10`,
        [req.user.id],
      ),
    ]);
    if (!users[0]) {
      return res.status(404).json({ error: 'User profile not found' });
    }
    return res.json({ user: users[0], recentActivity: activity });
  } catch (error) {
    return next(error);
  }
});

router.put('/', async (req, res, next) => {
  const { name, email, phone, gender } = req.body || {};
  if (typeof name !== 'string' || name.trim().length < 2 || name.trim().length > 100) {
    return res.status(400).json({ error: 'Name must be between 2 and 100 characters' });
  }
  if (typeof email !== 'string' || email.trim().length > 150
      || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.trim())) {
    return res.status(400).json({ error: 'A valid email address is required' });
  }
  if (typeof phone !== 'string' || !/^\+?[\d\s\-()]{7,20}$/.test(phone.trim())) {
    return res.status(400).json({ error: 'A valid phone number is required' });
  }
  if (!['male', 'female', 'other'].includes(gender)) {
    return res.status(400).json({ error: 'Gender must be male, female, or other' });
  }

  try {
    const pool = getPool();
    const [duplicates] = await pool.execute(
      'SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1',
      [email.trim(), req.user.id],
    );
    if (duplicates[0]) {
      return res.status(409).json({ error: 'Email is already in use' });
    }
    await pool.execute(
      'UPDATE users SET name = ?, email = ?, phone = ?, gender = ? WHERE id = ? AND deleted_at IS NULL',
      [name.trim(), email.trim(), phone.trim(), gender, req.user.id],
    );
    const [updated] = await pool.execute(
      `SELECT u.id, u.name, u.email, u.phone, u.photo, u.gender, u.status,
              u.last_login_at, u.created_at,
              r.slug AS role_slug, r.name AS role_name
       FROM users u JOIN roles r ON r.id = u.role_id
       WHERE u.id = ? AND u.deleted_at IS NULL LIMIT 1`,
      [req.user.id],
    );
    return res.json({ user: updated[0] });
  } catch (error) {
    if (error.code === 'ER_DUP_ENTRY') {
      return res.status(409).json({ error: 'Email is already in use' });
    }
    return next(error);
  }
});

router.post('/password', async (req, res, next) => {
  const { current_password: currentPassword, new_password: newPassword, new_password_confirmation: confirmation } = req.body || {};
  if (typeof currentPassword !== 'string' || typeof newPassword !== 'string'
      || !/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).{8,}$/.test(newPassword)) {
    return res.status(400).json({
      error: 'Current password is required; new password must be at least 8 characters and include uppercase, lowercase, number, and special character',
    });
  }
  if (newPassword !== confirmation) {
    return res.status(400).json({ error: 'New password confirmation does not match' });
  }

  try {
    const pool = getPool();
    const [rows] = await pool.execute('SELECT password FROM users WHERE id = ? LIMIT 1', [req.user.id]);
    if (!rows[0] || !(await bcrypt.compare(currentPassword, rows[0].password))) {
      return res.status(400).json({ error: 'Current password is incorrect' });
    }
    const password = await bcrypt.hash(newPassword, 12);
    await pool.execute(
      'UPDATE users SET password = ?, remember_token = NULL, updated_at = NOW() WHERE id = ?',
      [password, req.user.id],
    );
    clearRememberCookie(res);
    return res.json({ success: true });
  } catch (error) {
    return next(error);
  }
});

router.post('/avatar', uploadAvatar, async (req, res, next) => {
  const uploadedPhoto = req.uploadedPhoto;
  let photoSaved = false;
  try {
    const pool = getPool();
    const [existing] = await pool.execute(
      'SELECT photo FROM users WHERE id = ? AND deleted_at IS NULL LIMIT 1',
      [req.user.id],
    );
    if (!existing[0]) {
      await removeUploadedImage(uploadedPhoto);
      return res.status(404).json({ error: 'User profile not found' });
    }

    await pool.execute(
      'UPDATE users SET photo = ?, updated_at = NOW() WHERE id = ? AND deleted_at IS NULL',
      [uploadedPhoto, req.user.id],
    );
    photoSaved = true;
    const [updated] = await pool.execute(
      `SELECT u.id, u.name, u.email, u.phone, u.photo, u.gender, u.status,
              u.last_login_at, u.created_at,
              r.slug AS role_slug, r.name AS role_name
       FROM users u JOIN roles r ON r.id = u.role_id
       WHERE u.id = ? AND u.deleted_at IS NULL LIMIT 1`,
      [req.user.id],
    );
    if (existing[0].photo && existing[0].photo !== uploadedPhoto) {
      try {
        await removeUploadedImage(existing[0].photo);
      } catch (cleanupError) {
        console.error('Could not remove previous staff profile image:', cleanupError);
      }
    }
    return res.json({ user: updated[0] });
  } catch (error) {
    if (!photoSaved) {
      try {
        await removeUploadedImage(uploadedPhoto);
      } catch (cleanupError) {
        console.error('Could not remove uploaded staff profile image after failure:', cleanupError);
      }
    }
    return next(error);
  }
});

module.exports = router;
