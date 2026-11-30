const bcrypt = require('bcryptjs');
const express = require('express');
const { getPool } = require('../config/database');
const { authenticate, authorize } = require('../middleware/auth');
const { createImageUpload, removeUploadedImage } = require('../services/uploads');

const router = express.Router();
const adminOnly = [authenticate, authorize('admin')];
const uploadOptionalUserPhoto = createImageUpload('avatars', 2 * 1024 * 1024, 'photo', false);
const userStatuses = ['active', 'inactive'];
const genders = ['male', 'female', 'other'];
const passwordPattern = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).{8,}$/;

router.get('/users/roles', ...adminOnly, async (req, res, next) => {
  try {
    const [roles] = await getPool().execute(
      'SELECT id, name, slug, description FROM roles ORDER BY id',
    );
    return res.json(roles);
  } catch (error) {
    return next(error);
  }
});

router.get('/users', ...adminOnly, async (req, res, next) => {
  const page = parsePage(req.query.page, 1, 1000000);
  const perPage = parsePage(req.query.per_page, 15, 100);
  const search = typeof req.query.search === 'string' ? req.query.search.trim() : '';
  const roleId = req.query.role_id;
  const status = req.query.status;
  if (search.length > 100 || (roleId && !isPositiveInteger(roleId))
      || (status && !userStatuses.includes(status))) {
    return res.status(400).json({ error: 'Invalid user filters' });
  }

  const conditions = ['u.deleted_at IS NULL'];
  const values = [];
  if (search) {
    conditions.push('(u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)');
    const term = `%${search}%`;
    values.push(term, term, term);
  }
  if (roleId) {
    conditions.push('u.role_id = ?');
    values.push(Number(roleId));
  }
  if (status) {
    conditions.push('u.status = ?');
    values.push(status);
  }

  try {
    const pool = getPool();
    const where = conditions.join(' AND ');
    const offset = (page - 1) * perPage;
    const [data] = await pool.execute(
      `SELECT u.id, u.role_id, u.name, u.email, u.phone, u.photo, u.gender, u.status,
              u.last_login_at, u.last_login_ip, u.created_at, u.updated_at,
              r.name AS role_name, r.slug AS role_slug
       FROM users u JOIN roles r ON r.id = u.role_id
       WHERE ${where}
       ORDER BY u.created_at DESC LIMIT ? OFFSET ?`,
      [...values, perPage, offset],
    );
    const [counts] = await pool.execute(
      `SELECT COUNT(*) AS total FROM users u WHERE ${where}`,
      values,
    );
    const total = Number(counts[0].total);
    return res.json({
      data,
      total,
      per_page: perPage,
      current_page: page,
      last_page: Math.max(1, Math.ceil(total / perPage)),
      from: total ? offset + 1 : 0,
      to: Math.min(offset + perPage, total),
    });
  } catch (error) {
    return next(error);
  }
});

router.post('/users', ...adminOnly, uploadOptionalUserPhoto, async (req, res, next) => {
  const inputError = validateUser(req.body, true);
  if (inputError) {
    await cleanupUploadedPhoto(req.uploadedPhoto);
    return res.status(400).json({ error: inputError });
  }

  let photoSaved = false;
  try {
    const pool = getPool();
    const [duplicate] = await pool.execute('SELECT id FROM users WHERE email = ? LIMIT 1', [req.body.email.trim()]);
    if (duplicate[0]) {
      await cleanupUploadedPhoto(req.uploadedPhoto);
      return res.status(409).json({ error: 'Email is already in use' });
    }
    if (!(await roleExists(pool, req.body.role_id))) {
      await cleanupUploadedPhoto(req.uploadedPhoto);
      return res.status(400).json({ error: 'Role does not exist' });
    }

    const password = await bcrypt.hash(req.body.password, 12);
    const userFields = ['role_id', 'name', 'email', 'phone', 'password', 'gender', 'status'];
    const userValues = [
      Number(req.body.role_id),
      req.body.name.trim(),
      req.body.email.trim(),
      req.body.phone.trim(),
      password,
      req.body.gender,
      req.body.status,
    ];
    if (req.uploadedPhoto) {
      userFields.push('photo');
      userValues.push(req.uploadedPhoto);
    }
    const [result] = await pool.execute(
      `INSERT INTO users (${userFields.join(', ')})
       VALUES (${userFields.map(() => '?').join(', ')})`,
      userValues,
    );
    photoSaved = Boolean(req.uploadedPhoto);
    const [rows] = await pool.execute(
      `SELECT u.id, u.role_id, u.name, u.email, u.phone, u.photo, u.gender, u.status,
              u.created_at, r.name AS role_name, r.slug AS role_slug
       FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ?`,
      [result.insertId],
    );
    await writeAudit(req, 'created', 'users', result.insertId, {
      name: req.body.name.trim(),
      email: req.body.email.trim(),
    });
    return res.status(201).json({ user: rows[0] });
  } catch (error) {
    if (!photoSaved) await cleanupUploadedPhoto(req.uploadedPhoto);
    if (error.code === 'ER_DUP_ENTRY') {
      return res.status(409).json({ error: 'Email is already in use' });
    }
    return next(error);
  }
});

router.put('/users/:id', ...adminOnly, uploadOptionalUserPhoto, async (req, res, next) => {
  if (!isPositiveInteger(req.params.id)) {
    await cleanupUploadedPhoto(req.uploadedPhoto);
    return res.status(400).json({ error: 'User ID must be a positive integer' });
  }
  const inputError = validateUser(req.body, false);
  if (inputError) {
    await cleanupUploadedPhoto(req.uploadedPhoto);
    return res.status(400).json({ error: inputError });
  }

  let photoSaved = false;
  let previousPhoto = null;
  try {
    const pool = getPool();
    const [existingRows] = await pool.execute(
      `SELECT id, name, email, photo FROM users WHERE id = ? AND deleted_at IS NULL LIMIT 1`,
      [req.params.id],
    );
    const existing = existingRows[0];
    if (!existing) {
      await cleanupUploadedPhoto(req.uploadedPhoto);
      return res.status(404).json({ error: 'User not found' });
    }
    previousPhoto = existing.photo;
    const [duplicate] = await pool.execute(
      'SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1',
      [req.body.email.trim(), req.params.id],
    );
    if (duplicate[0]) {
      await cleanupUploadedPhoto(req.uploadedPhoto);
      return res.status(409).json({ error: 'Email is already in use' });
    }
    if (!(await roleExists(pool, req.body.role_id))) {
      await cleanupUploadedPhoto(req.uploadedPhoto);
      return res.status(400).json({ error: 'Role does not exist' });
    }

    const fields = [
      Number(req.body.role_id),
      req.body.name.trim(),
      req.body.email.trim(),
      req.body.phone.trim(),
      req.body.gender,
      req.body.status,
    ];
    let updateSql = 'UPDATE users SET role_id = ?, name = ?, email = ?, phone = ?, gender = ?, status = ?';
    if (req.body.new_password) {
      updateSql += ', password = ?';
      fields.push(await bcrypt.hash(req.body.new_password, 12));
    }
    if (req.uploadedPhoto) {
      updateSql += ', photo = ?';
      fields.push(req.uploadedPhoto);
    }
    updateSql += ' WHERE id = ? AND deleted_at IS NULL';
    fields.push(req.params.id);
    await pool.execute(updateSql, fields);
    photoSaved = Boolean(req.uploadedPhoto);

    const [rows] = await pool.execute(
      `SELECT u.id, u.role_id, u.name, u.email, u.phone, u.photo, u.gender, u.status,
              u.created_at, u.updated_at, r.name AS role_name, r.slug AS role_slug
       FROM users u JOIN roles r ON r.id = u.role_id
       WHERE u.id = ? AND u.deleted_at IS NULL`,
      [req.params.id],
    );
    if (req.uploadedPhoto && previousPhoto) {
      await cleanupPreviousPhoto(previousPhoto);
    }
    await writeAudit(req, 'updated', 'users', req.params.id, {
      old: { name: existing.name, email: existing.email },
      new: { name: req.body.name.trim(), email: req.body.email.trim() },
    });
    return res.json({ user: rows[0] });
  } catch (error) {
    if (!photoSaved) await cleanupUploadedPhoto(req.uploadedPhoto);
    if (error.code === 'ER_DUP_ENTRY') {
      return res.status(409).json({ error: 'Email is already in use' });
    }
    return next(error);
  }
});

router.delete('/users/:id', ...adminOnly, async (req, res, next) => {
  if (!isPositiveInteger(req.params.id)) {
    return res.status(400).json({ error: 'User ID must be a positive integer' });
  }
  if (Number(req.params.id) === Number(req.user.id)) {
    return res.status(422).json({ error: 'You cannot delete your own account' });
  }
  try {
    const pool = getPool();
    const [rows] = await pool.execute(
      'SELECT id, name, email FROM users WHERE id = ? AND deleted_at IS NULL LIMIT 1',
      [req.params.id],
    );
    if (!rows[0]) {
      return res.status(404).json({ error: 'User not found' });
    }
    await pool.execute(
      'UPDATE users SET deleted_at = NOW() WHERE id = ? AND deleted_at IS NULL',
      [req.params.id],
    );
    await writeAudit(req, 'deleted', 'users', req.params.id, {
      name: rows[0].name,
      email: rows[0].email,
    });
    return res.status(204).end();
  } catch (error) {
    return next(error);
  }
});

router.post('/users/:id/toggle', ...adminOnly, async (req, res, next) => {
  if (!isPositiveInteger(req.params.id)) {
    return res.status(400).json({ error: 'User ID must be a positive integer' });
  }
  if (Number(req.params.id) === Number(req.user.id)) {
    return res.status(422).json({ error: 'You cannot deactivate your own account' });
  }
  try {
    const pool = getPool();
    const [rows] = await pool.execute(
      'SELECT status FROM users WHERE id = ? AND deleted_at IS NULL LIMIT 1',
      [req.params.id],
    );
    if (!rows[0]) {
      return res.status(404).json({ error: 'User not found' });
    }
    const newStatus = rows[0].status === 'active' ? 'inactive' : 'active';
    await pool.execute(
      'UPDATE users SET status = ? WHERE id = ? AND deleted_at IS NULL',
      [newStatus, req.params.id],
    );
    await writeAudit(req, 'toggled', 'users', req.params.id, { new_status: newStatus });
    return res.json({ success: true, status: newStatus });
  } catch (error) {
    return next(error);
  }
});

router.get('/settings', ...adminOnly, async (req, res, next) => {
  try {
    const [rows] = await getPool().execute(
      'SELECT * FROM settings ORDER BY `group`, id',
    );
    const settings = {};
    for (const row of rows) {
      if (!settings[row.group]) {
        settings[row.group] = {};
      }
      settings[row.group][row.key] = row;
    }
    return res.json({ settings });
  } catch (error) {
    return next(error);
  }
});

router.put('/settings', ...adminOnly, async (req, res, next) => {
  const settings = req.body && req.body.settings;
  if (!settings || typeof settings !== 'object' || Array.isArray(settings)) {
    return res.status(400).json({ error: 'Settings must be an object of key-value pairs' });
  }
  const entries = Object.entries(settings);
  if (entries.length > 200 || entries.some(([key, value]) => !key.trim()
      || key.length > 100
      || (value !== null && !['string', 'number', 'boolean'].includes(typeof value)))) {
    return res.status(400).json({ error: 'Settings contain invalid keys or values' });
  }

  try {
    const pool = getPool();
    const keys = entries.map(([key]) => key);
    if (keys.length) {
      const placeholders = keys.map(() => '?').join(', ');
      const [knownRows] = await pool.execute(
        `SELECT \`key\` FROM settings WHERE \`key\` IN (${placeholders})`,
        keys,
      );
      const knownKeys = new Set(knownRows.map((row) => row.key));
      const unknownKeys = keys.filter((key) => !knownKeys.has(key));
      if (unknownKeys.length) {
        return res.status(400).json({ error: 'One or more settings keys are unknown', keys: unknownKeys });
      }
    }
    for (const [key, value] of entries) {
      await pool.execute(
        'UPDATE settings SET value = ?, updated_by = ? WHERE `key` = ?',
        [value === null ? '' : String(value).trim(), req.user.id, key],
      );
    }
    await writeAudit(req, 'updated', 'settings', null, { keys });
    return res.json({ success: true });
  } catch (error) {
    return next(error);
  }
});

router.get(['/audit-logs', '/activity-logs'], ...adminOnly, async (req, res, next) => {
  const page = parsePage(req.query.page, 1, 1000000);
  const perPage = 25;
  const filters = {
    user_id: req.query.user_id || '',
    module: req.query.module || '',
    action: req.query.action || '',
    date_from: req.query.date_from || '',
    date_to: req.query.date_to || new Date().toISOString().slice(0, 10),
  };
  if ((filters.user_id && !isPositiveInteger(filters.user_id))
      || !isOptionalDate(filters.date_from)
      || !isOptionalDate(filters.date_to)
      || filters.date_from && filters.date_to && filters.date_from > filters.date_to
      || !isShortString(filters.module, 50)
      || !isShortString(filters.action, 50)) {
    return res.status(400).json({ error: 'Invalid audit log filters' });
  }

  try {
    const conditions = ['1 = 1'];
    const values = [];
    if (filters.user_id) {
      conditions.push('al.user_id = ?');
      values.push(Number(filters.user_id));
    }
    if (filters.module) {
      conditions.push('al.module = ?');
      values.push(filters.module);
    }
    if (filters.action) {
      conditions.push('al.action = ?');
      values.push(filters.action);
    }
    if (filters.date_from) {
      conditions.push('DATE(al.created_at) >= ?');
      values.push(filters.date_from);
    }
    if (filters.date_to) {
      conditions.push('DATE(al.created_at) <= ?');
      values.push(filters.date_to);
    }
    const where = conditions.join(' AND ');
    const pool = getPool();
    const [data] = await pool.execute(
      `SELECT al.*, u.name AS user_name, u.email AS user_email
       FROM activity_logs al LEFT JOIN users u ON u.id = al.user_id
       WHERE ${where} ORDER BY al.created_at DESC LIMIT ? OFFSET ?`,
      [...values, perPage, (page - 1) * perPage],
    );
    const [counts] = await pool.execute(
      `SELECT COUNT(*) AS total FROM activity_logs al WHERE ${where}`,
      values,
    );
    const total = Number(counts[0].total);
    const [users] = await pool.execute(
      'SELECT id, name FROM users WHERE deleted_at IS NULL ORDER BY name',
    );
    const [modules] = await pool.execute('SELECT DISTINCT module FROM activity_logs ORDER BY module');
    const [actions] = await pool.execute('SELECT DISTINCT action FROM activity_logs ORDER BY action');
    return res.json({
      data,
      total,
      per_page: perPage,
      current_page: page,
      last_page: Math.max(1, Math.ceil(total / perPage)),
      users,
      modules: modules.map((row) => row.module),
      actions: actions.map((row) => row.action),
      filters,
    });
  } catch (error) {
    return next(error);
  }
});

router.get('/notifications', authenticate, async (req, res, next) => {
  const page = parsePage(req.query.page, 1, 1000000);
  const perPage = 20;
  try {
    const pool = getPool();
    const [data] = await pool.execute(
      `SELECT * FROM notifications WHERE user_id = ?
       ORDER BY created_at DESC LIMIT ? OFFSET ?`,
      [req.user.id, perPage, (page - 1) * perPage],
    );
    const [counts] = await pool.execute(
      `SELECT COUNT(*) AS total,
              SUM(CASE WHEN is_read = 0 THEN 1 ELSE 0 END) AS unread_total
       FROM notifications WHERE user_id = ?`,
      [req.user.id],
    );
    const total = Number(counts[0].total);
    return res.json({
      data,
      total,
      unread_total: Number(counts[0].unread_total || 0),
      per_page: perPage,
      current_page: page,
      last_page: Math.max(1, Math.ceil(total / perPage)),
      from: total ? (page - 1) * perPage + 1 : 0,
      to: Math.min(page * perPage, total),
    });
  } catch (error) {
    return next(error);
  }
});

router.post('/notifications/:id/read', authenticate, async (req, res, next) => {
  if (!isPositiveInteger(req.params.id)) {
    return res.status(400).json({ error: 'Notification ID must be a positive integer' });
  }
  try {
    await getPool().execute(
      `UPDATE notifications SET is_read = 1, read_at = NOW()
       WHERE id = ? AND user_id = ?`,
      [req.params.id, req.user.id],
    );
    return res.json({ success: true });
  } catch (error) {
    return next(error);
  }
});

router.post('/notifications/read-all', authenticate, async (req, res, next) => {
  try {
    await getPool().execute(
      'UPDATE notifications SET is_read = 1, read_at = NOW() WHERE user_id = ?',
      [req.user.id],
    );
    return res.json({ success: true });
  } catch (error) {
    return next(error);
  }
});

function validateUser(body, creating) {
  if (!body || typeof body !== 'object' || Array.isArray(body)) {
    return 'Request body must be an object';
  }
  if (typeof body.name !== 'string' || body.name.trim().length < 2 || body.name.trim().length > 100) {
    return 'Name must be between 2 and 100 characters';
  }
  if (typeof body.email !== 'string' || body.email.trim().length > 150
      || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(body.email.trim())) {
    return 'A valid email address is required';
  }
  if (typeof body.phone !== 'string' || !/^\+?[\d\s\-()]{7,20}$/.test(body.phone.trim())) {
    return 'A valid phone number is required';
  }
  if (!isPositiveInteger(body.role_id)) {
    return 'A valid role ID is required';
  }
  if (!genders.includes(body.gender)) {
    return 'Gender must be male, female, or other';
  }
  if (!userStatuses.includes(body.status)) {
    return 'Status must be active or inactive';
  }
  if (creating) {
    if (typeof body.password !== 'string' || !passwordPattern.test(body.password)) {
      return 'Password must be at least 8 characters and include uppercase, lowercase, number, and special character';
    }
    if (body.password_confirmation !== body.password) {
      return 'Password confirmation does not match';
    }
  } else if (body.new_password !== undefined && body.new_password !== '') {
    if (typeof body.new_password !== 'string' || !passwordPattern.test(body.new_password)) {
      return 'New password must be at least 8 characters and include uppercase, lowercase, number, and special character';
    }
    if (body.new_password_confirmation !== body.new_password) {
      return 'New password confirmation does not match';
    }
  }
  return null;
}

async function roleExists(pool, roleId) {
  const [rows] = await pool.execute('SELECT id FROM roles WHERE id = ? LIMIT 1', [Number(roleId)]);
  return rows.length > 0;
}

async function cleanupUploadedPhoto(photo) {
  if (!photo) return;
  try {
    await removeUploadedImage(photo);
  } catch (error) {
    console.error('Could not remove uploaded user image:', error);
  }
}

async function cleanupPreviousPhoto(photo) {
  try {
    await removeUploadedImage(photo);
  } catch (error) {
    console.error('Could not remove previous user image:', error);
  }
}

async function writeAudit(req, action, module, recordId, details) {
  try {
    await getPool().execute(
      `INSERT INTO activity_logs
        (user_id, action, module, record_id, details, ip_address, user_agent, created_at)
       VALUES (?, ?, ?, ?, ?, ?, ?, NOW())`,
      [
        req.user.id,
        action,
        module,
        recordId,
        JSON.stringify(details),
        req.ip || null,
        typeof req.get('user-agent') === 'string' ? req.get('user-agent').slice(0, 255) : '',
      ],
    );
  } catch (error) {
    console.error('Audit log failed:', error.message);
  }
}

function parsePage(value, fallback, maximum) {
  const parsed = Number.parseInt(value, 10);
  return Number.isInteger(parsed) && parsed > 0 ? Math.min(parsed, maximum) : fallback;
}

function isPositiveInteger(value) {
  return (typeof value === 'number' || typeof value === 'string')
    && /^\d+$/.test(String(value))
    && Number.isSafeInteger(Number(value))
    && Number(value) > 0;
}

function isOptionalDate(value) {
  return value === '' || (typeof value === 'string'
    && /^\d{4}-\d{2}-\d{2}$/.test(value)
    && !Number.isNaN(Date.parse(`${value}T00:00:00Z`))
    && new Date(`${value}T00:00:00Z`).toISOString().slice(0, 10) === value);
}

function isShortString(value, maximum) {
  return value === '' || (typeof value === 'string' && value.length <= maximum);
}

module.exports = router;
