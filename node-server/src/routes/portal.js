const bcrypt = require('bcryptjs');
const crypto = require('node:crypto');
const express = require('express');
const jwt = require('jsonwebtoken');
const { rateLimit } = require('express-rate-limit');
const { getPool } = require('../config/database');
const { authenticate, authorize, getJwtSecret } = require('../middleware/auth');
const { issueCsrfToken, verifyCsrfToken } = require('../middleware/csrf');
const {
  clearRememberCookie,
  createRememberToken,
  hashRememberToken,
  rememberCookieName,
  rememberCookieOptions,
  verifyRememberToken,
} = require('../services/portalRemember');
const {
  createResetUrl,
  isPasswordResetConfigured,
  sendPasswordResetEmail,
} = require('../services/mailer');
const { createImageUpload, removeUploadedImage } = require('../services/uploads');

const router = express.Router();
const portalCookieName = 'patient_portal_token';
const portalIssuer = 'clinic-patient-portal';
const portalAudience = 'patient-accounts';
const uploadPatientAvatar = createImageUpload('patients', 5 * 1024 * 1024);
const appointmentTypes = ['consultation', 'follow_up', 'emergency', 'routine_checkup', 'specialist'];
const accountStatuses = ['pending', 'active', 'suspended'];
const loginLimiter = rateLimit({
  windowMs: 15 * 60 * 1000,
  limit: 10,
  standardHeaders: 'draft-7',
  legacyHeaders: false,
  message: { error: 'Too many login attempts. Please try again later.' },
});
const registrationLimiter = rateLimit({
  windowMs: 60 * 60 * 1000,
  limit: 5,
  standardHeaders: 'draft-7',
  legacyHeaders: false,
  message: { error: 'Too many registration attempts. Please try again later.' },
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

router.use(verifyCsrfToken);

router.post('/register', registrationLimiter, register);
router.post('/login', loginLimiter, login);
router.post('/forgot-password', resetLimiter, forgotPortalPassword);
router.post('/reset-password', resetLimiter, resetPortalPassword);
router.post('/logout', logout);

router.get('/me', authenticatePortal, (req, res) => {
  res.json({ account: publicAccount(req.portalAccount) });
});
router.get('/profile', authenticatePortal, (req, res) => {
  res.json({ profile: publicAccount(req.portalAccount) });
});
router.put('/profile', authenticatePortal, updateProfile);
router.post('/profile/avatar', authenticatePortal, uploadPatientAvatar, updatePortalAvatar);
router.post('/profile/password', authenticatePortal, changePassword);

router.get('/dashboard', authenticatePortal, dashboard);
router.get('/departments', authenticatePortal, listDepartments);
router.get('/doctors', authenticatePortal, listDoctors);
router.get('/appointments/schedule-info', authenticatePortal, scheduleInfo);
router.get('/appointments/slots', authenticatePortal, listSlots);
router.get('/appointments', authenticatePortal, listAppointments);
router.post('/appointments', authenticatePortal, bookAppointment);
router.get('/appointments/:id', authenticatePortal, showAppointment);
router.post('/appointments/:id/cancel', authenticatePortal, cancelAppointment);

router.get('/records', authenticatePortal, listMedicalRecords);
router.get('/records/:id', authenticatePortal, showMedicalRecord);
router.get('/notifications', authenticatePortal, listNotifications);
router.post('/notifications/read-all', authenticatePortal, markAllNotificationsRead);
router.post('/notifications/:id/read', authenticatePortal, markNotificationRead);

router.get('/admin/announcements', authenticate, authorize('admin'), listAnnouncements);
router.post('/admin/announcements', authenticate, authorize('admin'), createAnnouncement);
router.delete('/admin/announcements/:id', authenticate, authorize('admin'), deleteAnnouncement);

router.use('/admin/accounts', authenticate, authorize('admin'));
router.get('/admin/accounts', listPortalAccounts);
router.get('/admin/accounts/:id', showPortalAccount);
router.delete('/admin/accounts/:id', deletePortalAccount);
router.post('/admin/accounts/:id/approve', (req, res, next) => transitionPortalAccount(req, res, next, 'approve'));
router.post('/admin/accounts/:id/suspend', (req, res, next) => transitionPortalAccount(req, res, next, 'suspend'));
router.post('/admin/accounts/:id/activate', (req, res, next) => transitionPortalAccount(req, res, next, 'activate'));

async function register(req, res, next) {
  const patientCode = typeof req.body.patient_code === 'string' ? req.body.patient_code.trim().toUpperCase() : '';
  const email = typeof req.body.email === 'string' ? req.body.email.trim().toLowerCase() : '';
  const password = typeof req.body.password === 'string' ? req.body.password : '';

  if (!patientCode || patientCode.length > 20 || !isEmail(email)
      || !hasStrongPassword(password) || Buffer.byteLength(password, 'utf8') > 72
      || password !== req.body.password_confirmation) {
    return res.status(400).json({
      error: 'A valid patient ID and email are required. Passwords must be at least 8 characters and contain uppercase, lowercase, a number, and a special character.',
    });
  }

  let connection;
  try {
    const passwordHash = await bcrypt.hash(password, 12);
    connection = await getPool().getConnection();
    await connection.beginTransaction();

    const [patients] = await connection.execute(
      `SELECT id, name FROM patients
       WHERE patient_id = ? AND status = 'active' AND deleted_at IS NULL
       LIMIT 1 FOR UPDATE`,
      [patientCode],
    );
    if (!patients[0]) {
      await connection.rollback();
      return res.status(404).json({ error: 'Active patient record not found. Check your patient ID or contact the clinic.' });
    }

    const [existing] = await connection.execute(
      'SELECT id FROM patient_accounts WHERE patient_id = ? OR email = ? LIMIT 1',
      [patients[0].id, email],
    );
    if (existing[0]) {
      await connection.rollback();
      return res.status(409).json({ error: 'A portal account already exists for this patient or email address.' });
    }

    const [result] = await connection.execute(
      `INSERT INTO patient_accounts (patient_id, email, password, status, created_at, updated_at)
       VALUES (?, ?, ?, 'pending', NOW(), NOW())`,
      [patients[0].id, email, passwordHash],
    );

    const [admins] = await connection.execute(
      `SELECT u.id FROM users u
       JOIN roles r ON r.id = u.role_id
       WHERE r.slug = 'admin' AND u.status = 'active' AND u.deleted_at IS NULL`,
    );
    for (const admin of admins) {
      await connection.execute(
        `INSERT INTO notifications (user_id, type, title, message, icon, link, created_at)
         VALUES (?, 'portal_registration', ?, ?, 'person-plus', ?, NOW())`,
        [
          admin.id,
          'New Portal Registration',
          `${patients[0].name} has requested a patient portal account.`,
          '/admin/portal-accounts',
        ],
      );
    }
    await connection.commit();
    return res.status(201).json({
      message: 'Account created. It is pending administrator approval.',
      account: { id: result.insertId, email, status: 'pending' },
    });
  } catch (error) {
    if (connection) await rollbackQuietly(connection);
    if (error.code === 'ER_DUP_ENTRY') {
      return res.status(409).json({ error: 'A portal account already exists for this patient or email address.' });
    }
    return next(error);
  } finally {
    if (connection) connection.release();
  }
}

async function login(req, res, next) {
  const email = typeof req.body.email === 'string' ? req.body.email.trim().toLowerCase() : '';
  const password = typeof req.body.password === 'string' ? req.body.password : '';
  if (req.body.remember !== undefined && typeof req.body.remember !== 'boolean') {
    return res.status(400).json({ error: 'Remember me must be a boolean value' });
  }
  const remember = req.body.remember === true;
  if (!isEmail(email) || !password) {
    return res.status(400).json({ error: 'A valid email and password are required' });
  }

  let connection;
  try {
    connection = await getPool().getConnection();
    await connection.beginTransaction();
    const [rows] = await connection.execute(
      `SELECT pa.id, pa.patient_id, pa.email, pa.password, pa.status,
              pa.status AS account_status,
              pa.login_attempts, pa.locked_until,
              IF(pa.locked_until > NOW(), 1, 0) AS is_locked,
              p.name, p.phone, p.photo,
              p.gender, p.date_of_birth, p.blood_group, p.patient_id AS patient_code,
              p.address, p.city, p.province, p.nationality, p.allergies,
              p.chronic_diseases, p.emergency_contact_name, p.emergency_contact_phone,
              p.emergency_contact_relation, p.insurance_provider, p.insurance_number,
              p.status AS patient_status, p.deleted_at AS patient_deleted_at
       FROM patient_accounts pa
       JOIN patients p ON p.id = pa.patient_id
       WHERE pa.email = ?
       LIMIT 1 FOR UPDATE`,
      [email],
    );
    const account = rows[0];
    if (!account) {
      await connection.rollback();
      return res.status(401).json({ error: 'Invalid email or password' });
    }
    if (Number(account.is_locked)) {
      await connection.rollback();
      return res.status(423).json({ error: 'Too many failed attempts. Account is temporarily locked; try again in 15 minutes.' });
    }
    if (account.status === 'pending') {
      await connection.rollback();
      return res.status(403).json({ error: 'Your portal account is awaiting administrator approval' });
    }
    if (account.status === 'suspended' || account.status !== 'active'
        || account.patient_status !== 'active' || account.patient_deleted_at) {
      await connection.rollback();
      return res.status(403).json({ error: 'Portal account is unavailable. Contact the clinic.' });
    }

    if (!(await bcrypt.compare(password, account.password))) {
      await connection.execute(
        `UPDATE patient_accounts
         SET locked_until = IF(login_attempts >= 4, DATE_ADD(NOW(), INTERVAL 15 MINUTE), locked_until),
             login_attempts = LEAST(login_attempts + 1, 255), updated_at = NOW()
         WHERE id = ?`,
        [account.id],
      );
      await connection.commit();
      return res.status(401).json({ error: 'Invalid email or password' });
    }

    const rememberToken = remember
      ? createRememberToken(account.id, getJwtSecret(), portalIssuer, portalAudience)
      : null;
    await connection.execute(
      `UPDATE patient_accounts
       SET last_login_at = NOW(), last_login_ip = ?, login_attempts = 0,
           locked_until = NULL, updated_at = NOW()
       WHERE id = ?`,
      [req.ip, account.id],
    );
    if (rememberToken) {
      await connection.execute(
        'UPDATE patient_accounts SET remember_token = ?, updated_at = NOW() WHERE id = ?',
        [hashRememberToken(rememberToken), account.id],
      );
    }
    await connection.commit();

    const token = createPortalSessionToken(account.id);
    res.cookie(portalCookieName, token, portalCookieOptions());
    if (rememberToken) {
      res.cookie(rememberCookieName, rememberToken, rememberCookieOptions());
    }
    return res.json({
      account: publicAccount(account),
      csrfToken: req.cookies && req.cookies.clinic_csrf,
    });
  } catch (error) {
    if (connection) await rollbackQuietly(connection);
    return next(error);
  } finally {
    if (connection) connection.release();
  }
}

async function forgotPortalPassword(req, res, next) {
  const email = typeof req.body?.email === 'string' ? req.body.email.trim().toLowerCase() : '';
  if (!isEmail(email)) return res.status(400).json({ error: 'A valid email address is required' });
  if (!isPasswordResetConfigured()) {
    return res.status(503).json({ error: 'Password reset email is not configured' });
  }

  try {
    const [rows] = await getPool().execute(
      `SELECT pa.id, pa.email, p.name
       FROM patient_accounts pa
       JOIN patients p ON p.id = pa.patient_id
       WHERE pa.email = ? AND pa.status = 'active'
         AND p.status = 'active' AND p.deleted_at IS NULL
       LIMIT 1`,
      [email],
    );
    if (!rows[0]) {
      return res.status(202).json({ message: 'If an active account matches that email, reset instructions will be sent.' });
    }

    const token = crypto.randomBytes(32).toString('hex');
    const tokenHash = crypto.createHash('sha256').update(token).digest('hex');
    await getPool().execute(
      `UPDATE patient_accounts
       SET reset_token = ?, reset_token_expires_at = DATE_ADD(NOW(), INTERVAL 1 HOUR)
       WHERE id = ?`,
      [tokenHash, rows[0].id],
    );
    try {
      await sendPasswordResetEmail({
        to: rows[0].email,
        name: rows[0].name,
        resetUrl: createResetUrl('/portal/reset-password', token),
      });
    } catch (mailError) {
      await clearPortalResetToken(rows[0].id, tokenHash, mailError);
      console.error('Patient portal password-reset email delivery failed:', mailError);
      return res.status(503).json({ error: 'Password reset email could not be sent. Please try again later.' });
    }
    return res.status(202).json({ message: 'If an active account matches that email, reset instructions will be sent.' });
  } catch (error) {
    return next(error);
  }
}

async function resetPortalPassword(req, res, next) {
  const token = typeof req.body?.token === 'string' ? req.body.token : '';
  const password = typeof req.body?.password === 'string' ? req.body.password : '';
  const confirmation = typeof req.body?.password_confirmation === 'string' ? req.body.password_confirmation : '';
  if (!/^[a-f0-9]{64}$/.test(token) || !hasStrongPassword(password)
      || Buffer.byteLength(password, 'utf8') > 72 || password !== confirmation) {
    return res.status(400).json({ error: 'A valid reset token and matching strong password are required' });
  }
  try {
    const tokenHash = crypto.createHash('sha256').update(token).digest('hex');
    const passwordHash = await bcrypt.hash(password, 12);
    const [result] = await getPool().execute(
      `UPDATE patient_accounts
       SET password = ?, remember_token = NULL, reset_token = NULL, reset_token_expires_at = NULL, updated_at = NOW()
       WHERE reset_token = ? AND reset_token_expires_at > NOW() AND status = 'active'`,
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

async function clearPortalResetToken(accountId, tokenHash, mailError) {
  try {
    await getPool().execute(
      `UPDATE patient_accounts SET reset_token = NULL, reset_token_expires_at = NULL
       WHERE id = ? AND reset_token = ?`,
      [accountId, tokenHash],
    );
  } catch (cleanupError) {
    console.error('Could not clear undelivered patient portal reset token:', cleanupError, mailError);
  }
}

async function authenticatePortal(req, res, next) {
  const token = req.cookies && req.cookies[portalCookieName];
  let claims = null;
  try {
    if (token) {
      claims = jwt.verify(token, getJwtSecret(), { issuer: portalIssuer, audience: portalAudience });
    }
  } catch (error) {
    if (error.name !== 'JsonWebTokenError' && error.name !== 'TokenExpiredError' && error.name !== 'NotBeforeError') {
      return next(error);
    }
    clearPortalCookie(res);
  }

  try {
    if (claims && claims.typ === 'patient_portal' && /^\d+$/.test(String(claims.sub))) {
      const [rows] = await getPool().execute(
        `SELECT pa.id, pa.patient_id, pa.email, pa.status AS account_status,
                p.name, p.phone, p.photo, p.gender, p.date_of_birth, p.blood_group,
                p.patient_id AS patient_code, p.address, p.city, p.province, p.nationality,
                p.allergies, p.chronic_diseases, p.emergency_contact_name,
                p.emergency_contact_phone, p.emergency_contact_relation,
                p.insurance_provider, p.insurance_number
         FROM patient_accounts pa
         JOIN patients p ON p.id = pa.patient_id
         WHERE pa.id = ? AND pa.status = 'active'
           AND p.status = 'active' AND p.deleted_at IS NULL
         LIMIT 1`,
        [claims.sub],
      );
      if (rows[0]) {
        req.portalAccount = rows[0];
        return next();
      }

      await getPool().execute(
        'UPDATE patient_accounts SET remember_token = NULL WHERE id = ?',
        [claims.sub],
      );
      clearPortalCookie(res);
      clearRememberCookie(res);
      return res.status(401).json({ error: 'Patient portal account is unavailable' });
    }

    if (claims) clearPortalCookie(res);
    const rememberToken = req.cookies && req.cookies[rememberCookieName];
    if (!rememberToken) {
      return res.status(401).json({ error: 'Patient portal authentication required' });
    }

    let rememberClaims;
    try {
      rememberClaims = verifyRememberToken(rememberToken, getJwtSecret(), portalIssuer, portalAudience);
      if (rememberClaims.typ !== 'patient_portal_remember'
          || !/^\d+$/.test(String(rememberClaims.sub))) {
        clearRememberCookie(res);
        return res.status(401).json({ error: 'Patient portal authentication required' });
      }
    } catch (error) {
      if (error.name !== 'JsonWebTokenError' && error.name !== 'TokenExpiredError' && error.name !== 'NotBeforeError') {
        return next(error);
      }
      if (!/^[a-f0-9]{64}$/.test(rememberToken)) {
        clearRememberCookie(res);
        return res.status(401).json({ error: 'Patient portal authentication required' });
      }
    }

    const [rows] = await getPool().execute(
      `SELECT pa.id, pa.patient_id, pa.email, pa.status AS account_status,
              p.name, p.phone, p.photo, p.gender, p.date_of_birth, p.blood_group,
              p.patient_id AS patient_code, p.address, p.city, p.province, p.nationality,
              p.allergies, p.chronic_diseases, p.emergency_contact_name,
              p.emergency_contact_phone, p.emergency_contact_relation,
              p.insurance_provider, p.insurance_number
       FROM patient_accounts pa
       JOIN patients p ON p.id = pa.patient_id
       WHERE pa.remember_token IN (?, ?) AND pa.status = 'active'
         AND p.status = 'active' AND p.deleted_at IS NULL
       LIMIT 1`,
      [hashRememberToken(rememberToken), rememberToken],
    );
    if (!rows[0] || (rememberClaims && rememberClaims.sub !== String(rows[0].id))) {
      await getPool().execute(
        'UPDATE patient_accounts SET remember_token = NULL WHERE remember_token IN (?, ?)',
        [hashRememberToken(rememberToken), rememberToken],
      );
      clearPortalCookie(res);
      clearRememberCookie(res);
      return res.status(401).json({ error: 'Patient portal authentication required' });
    }

    await getPool().execute(
      'UPDATE patient_accounts SET last_login_at = NOW(), last_login_ip = ?, updated_at = NOW() WHERE id = ?',
      [req.ip, rows[0].id],
    );
    res.cookie(portalCookieName, createPortalSessionToken(rows[0].id), portalCookieOptions());
    req.portalAccount = rows[0];
    return next();
  } catch (error) {
    return next(error);
  }
}

async function logout(req, res, next) {
  try {
    const token = req.cookies && req.cookies[portalCookieName];
    const rememberToken = req.cookies && req.cookies[rememberCookieName];
    let accountId = null;

    if (token) {
      try {
        const claims = jwt.verify(token, getJwtSecret(), { issuer: portalIssuer, audience: portalAudience });
        if (claims.typ === 'patient_portal' && /^\d+$/.test(String(claims.sub))) {
          accountId = claims.sub;
        }
      } catch (error) {
        if (error.name !== 'JsonWebTokenError' && error.name !== 'TokenExpiredError' && error.name !== 'NotBeforeError') {
          throw error;
        }
      }
    }

    if (accountId && rememberToken) {
      await getPool().execute(
        'UPDATE patient_accounts SET remember_token = NULL WHERE id = ? OR remember_token IN (?, ?)',
        [accountId, hashRememberToken(rememberToken), rememberToken],
      );
    } else if (accountId) {
      await getPool().execute('UPDATE patient_accounts SET remember_token = NULL WHERE id = ?', [accountId]);
    } else if (rememberToken) {
      await getPool().execute(
        'UPDATE patient_accounts SET remember_token = NULL WHERE remember_token IN (?, ?)',
        [hashRememberToken(rememberToken), rememberToken],
      );
    }

    clearPortalCookie(res);
    clearRememberCookie(res);
    return res.status(204).end();
  } catch (error) {
    clearPortalCookie(res);
    clearRememberCookie(res);
    return next(error);
  }
}

async function updateProfile(req, res, next) {
  const account = req.portalAccount;
  const fields = {
    phone: req.body.phone,
    phone_alt: req.body.phone_alt || null,
    address: req.body.address || null,
    city: req.body.city || null,
    province: req.body.province || null,
    occupation: req.body.occupation || null,
  };
  if (typeof fields.phone !== 'string' || fields.phone.trim().length < 3 || fields.phone.length > 20) {
    return res.status(400).json({ error: 'A valid phone number is required' });
  }
  for (const key of ['phone_alt', 'city', 'province', 'occupation']) {
    if (fields[key] !== null && (typeof fields[key] !== 'string' || fields[key].length > 100)) {
      return res.status(400).json({ error: `Invalid ${key} value` });
    }
  }
  if (fields.address !== null && (typeof fields.address !== 'string' || fields.address.length > 5000)) {
    return res.status(400).json({ error: 'Invalid address value' });
  }
  try {
    const [result] = await getPool().execute(
      `UPDATE patients SET phone = ?, phone_alt = ?, address = ?,
       city = ?, province = ?, occupation = ?, updated_at = NOW()
       WHERE id = ? AND status = 'active' AND deleted_at IS NULL`,
      [
        fields.phone.trim(),
        fields.phone_alt,
        fields.address,
        fields.city,
        fields.province,
        fields.occupation,
        account.patient_id,
      ],
    );
    if (!result.affectedRows) {
      return res.status(409).json({ error: 'Patient record is unavailable' });
    }
    const [rows] = await getPool().execute(
      `SELECT pa.id, pa.patient_id, pa.email, pa.status AS account_status,
              p.name, p.phone, p.photo, p.gender, p.date_of_birth, p.blood_group,
              p.patient_id AS patient_code, p.address, p.city, p.province, p.nationality,
              p.allergies, p.chronic_diseases, p.emergency_contact_name,
              p.emergency_contact_phone, p.emergency_contact_relation,
              p.insurance_provider, p.insurance_number
       FROM patient_accounts pa JOIN patients p ON p.id = pa.patient_id
       WHERE pa.id = ? AND pa.status = 'active' AND p.status = 'active'
         AND p.deleted_at IS NULL LIMIT 1`,
      [account.id],
    );
    return res.json({ profile: publicAccount(rows[0]) });
  } catch (error) {
    return next(error);
  }
}

async function updatePortalAvatar(req, res, next) {
  const uploadedPhoto = req.uploadedPhoto;
  let photoSaved = false;
  try {
    const [result] = await getPool().execute(
      `UPDATE patients SET photo = ?, updated_at = NOW()
       WHERE id = ? AND status = 'active' AND deleted_at IS NULL`,
      [uploadedPhoto, req.portalAccount.patient_id],
    );
    if (!result.affectedRows) {
      await removeUploadedImage(uploadedPhoto);
      return res.status(409).json({ error: 'Patient record is unavailable' });
    }
    photoSaved = true;

    const [rows] = await getPool().execute(
      `SELECT pa.id, pa.patient_id, pa.email, pa.status AS account_status,
              p.name, p.phone, p.photo, p.gender, p.date_of_birth, p.blood_group,
              p.patient_id AS patient_code, p.address, p.city, p.province, p.nationality,
              p.allergies, p.chronic_diseases, p.emergency_contact_name,
              p.emergency_contact_phone, p.emergency_contact_relation,
              p.insurance_provider, p.insurance_number
       FROM patient_accounts pa JOIN patients p ON p.id = pa.patient_id
       WHERE pa.id = ? AND pa.status = 'active' AND p.status = 'active'
         AND p.deleted_at IS NULL LIMIT 1`,
      [req.portalAccount.id],
    );
    if (!rows[0]) {
      return res.status(409).json({ error: 'Patient portal account is unavailable' });
    }
    if (req.portalAccount.photo && req.portalAccount.photo !== uploadedPhoto) {
      try {
        await removeUploadedImage(req.portalAccount.photo);
      } catch (cleanupError) {
        console.error('Could not remove previous patient profile image:', cleanupError);
      }
    }
    return res.json({ profile: publicAccount(rows[0]) });
  } catch (error) {
    if (!photoSaved) {
      try {
        await removeUploadedImage(uploadedPhoto);
      } catch (cleanupError) {
        console.error('Could not remove uploaded patient profile image after failure:', cleanupError);
      }
    }
    return next(error);
  }
}

async function changePassword(req, res, next) {
  const currentPassword = typeof req.body.current_password === 'string' ? req.body.current_password : '';
  const newPassword = typeof req.body.new_password === 'string' ? req.body.new_password : '';
  if (!currentPassword || !hasStrongPassword(newPassword) || Buffer.byteLength(newPassword, 'utf8') > 72
      || newPassword !== req.body.new_password_confirmation) {
    return res.status(400).json({ error: 'Current password is required. New password must be strong, at least 8 characters, and at most 72 UTF-8 bytes.' });
  }
  let connection;
  try {
    connection = await getPool().getConnection();
    await connection.beginTransaction();
    const [rows] = await connection.execute(
      `SELECT password FROM patient_accounts
       WHERE id = ? AND status = 'active' FOR UPDATE`,
      [req.portalAccount.id],
    );
    if (!rows[0] || !(await bcrypt.compare(currentPassword, rows[0].password))) {
      await connection.rollback();
      return res.status(401).json({ error: 'Current password is incorrect' });
    }
    const passwordHash = await bcrypt.hash(newPassword, 12);
    await connection.execute(
      `UPDATE patient_accounts
       SET password = ?, remember_token = NULL, reset_token = NULL, reset_token_expires_at = NULL, updated_at = NOW()
       WHERE id = ?`,
      [passwordHash, req.portalAccount.id],
    );
    await connection.commit();
    return res.json({ message: 'Password changed successfully' });
  } catch (error) {
    if (connection) await rollbackQuietly(connection);
    return next(error);
  } finally {
    if (connection) connection.release();
  }
}

async function dashboard(req, res, next) {
  const { patient_id: patientId, id: accountId } = req.portalAccount;
  try {
    const pool = getPool();
    const [upcoming] = await pool.execute(
      `SELECT a.id, a.reference_no, a.appointment_date, a.appointment_time, a.status,
              a.type, d.name AS doctor_name, d.photo AS doctor_photo,
              d.specialization, dep.name AS department_name
       FROM appointments a JOIN doctors d ON d.id = a.doctor_id
       LEFT JOIN departments dep ON dep.id = a.department_id
       WHERE a.patient_id = ? AND a.status IN ('pending','approved')
         AND a.appointment_date >= CURDATE() AND a.deleted_at IS NULL
       ORDER BY a.appointment_date, a.appointment_time LIMIT 5`,
      [patientId],
    );
    const [recent] = await pool.execute(
      `SELECT a.id, a.reference_no, a.appointment_date, a.appointment_time, a.status,
              a.type, d.name AS doctor_name, dep.name AS department_name
       FROM appointments a JOIN doctors d ON d.id = a.doctor_id
       LEFT JOIN departments dep ON dep.id = a.department_id
       WHERE a.patient_id = ? AND a.status IN ('completed','cancelled','rejected','no_show')
         AND a.deleted_at IS NULL
       ORDER BY a.appointment_date DESC LIMIT 5`,
      [patientId],
    );
    const [statsRows] = await pool.execute(
      `SELECT COUNT(*) AS total_appointments,
              COALESCE(SUM(status = 'completed'), 0) AS completed,
              COALESCE(SUM(status IN ('pending','approved') AND appointment_date >= CURDATE()), 0) AS upcoming_count,
              COALESCE(SUM(status = 'cancelled'), 0) AS cancelled
       FROM appointments WHERE patient_id = ? AND deleted_at IS NULL`,
      [patientId],
    );
    const [records] = await pool.execute(
      `SELECT mr.id, mr.record_no, mr.visit_date, mr.diagnosis,
              d.name AS doctor_name, dep.name AS department_name
       FROM medical_records mr JOIN doctors d ON d.id = mr.doctor_id
       LEFT JOIN departments dep ON dep.id = d.department_id
       WHERE mr.patient_id = ? AND mr.deleted_at IS NULL AND mr.is_confidential = 0
       ORDER BY mr.visit_date DESC LIMIT 3`,
      [patientId],
    );
    const [doctors] = await pool.execute(
      `SELECT d.id, d.name, d.photo, d.specialization, d.consultation_fee,
              dep.name AS department_name
       FROM (
         SELECT doctor_id, MAX(appointment_date) AS last_appointment
         FROM appointments
         WHERE patient_id = ? AND deleted_at IS NULL
         GROUP BY doctor_id
       ) assigned
       JOIN doctors d ON d.id = assigned.doctor_id
       LEFT JOIN departments dep ON dep.id = d.department_id
       ORDER BY assigned.last_appointment DESC LIMIT 3`,
      [patientId],
    );
    const [notifications] = await pool.execute(
      'SELECT COUNT(*) AS unread_count FROM patient_notifications WHERE account_id = ? AND is_read = 0',
      [accountId],
    );
    const [announcements] = await pool.execute(
      `SELECT id, title, body, type, published_at, expires_at
       FROM portal_announcements
       WHERE is_published = 1 AND (expires_at IS NULL OR expires_at > NOW())
       ORDER BY created_at DESC LIMIT 3`,
    );
    return res.json({
      upcoming,
      recent,
      stats: statsRows[0],
      records,
      doctors,
      unread_notifications: Number(notifications[0].unread_count),
      announcements,
    });
  } catch (error) {
    return next(error);
  }
}

async function listDepartments(req, res, next) {
  try {
    const [rows] = await getPool().execute(
      `SELECT dep.id, dep.name, dep.description, COUNT(d.id) AS doctor_count
       FROM departments dep
       LEFT JOIN doctors d ON d.department_id = dep.id AND d.status = 'active' AND d.deleted_at IS NULL
       WHERE dep.status = 'active' AND dep.deleted_at IS NULL
       GROUP BY dep.id ORDER BY dep.name`,
    );
    return res.json(rows);
  } catch (error) {
    return next(error);
  }
}

async function listDoctors(req, res, next) {
  const departmentId = req.query.department_id;
  if (departmentId !== undefined && !isPositiveInteger(departmentId)) {
    return res.status(400).json({ error: 'Invalid department ID' });
  }
  try {
    const conditions = ["d.status = 'active'", 'd.deleted_at IS NULL'];
    const values = [];
    if (departmentId !== undefined) {
      conditions.push('d.department_id = ?');
      values.push(Number(departmentId));
    }
    const [rows] = await getPool().execute(
      `SELECT d.id, d.name, d.photo, d.specialization, d.consultation_fee,
              d.experience_years, d.bio, d.department_id, dep.name AS department_name
       FROM doctors d LEFT JOIN departments dep ON dep.id = d.department_id
       WHERE ${conditions.join(' AND ')} ORDER BY d.name`,
      values,
    );
    return res.json(rows);
  } catch (error) {
    return next(error);
  }
}

async function scheduleInfo(req, res, next) {
  const doctorId = req.query.doctor_id;
  if (!isPositiveInteger(doctorId)) {
    return res.status(400).json({ error: 'A valid doctor ID is required' });
  }
  try {
    const pool = getPool();
    const [schedules] = await pool.execute(
      `SELECT day_of_week, start_time, end_time, slot_minutes, max_patients
       FROM doctor_schedules
       WHERE doctor_id = ? AND is_available = 1
       ORDER BY day_of_week`,
      [Number(doctorId)],
    );
    if (schedules.length === 0) {
      return res.json({ schedule: [], working_days: [], availability: [] });
    }

    const [clockRows] = await pool.execute(
      `SELECT DATE_FORMAT(CURDATE(), '%Y-%m-%d') AS today`,
    );
    const [bookingRows] = await pool.execute(
      `SELECT DATE_FORMAT(appointment_date, '%Y-%m-%d') AS booking_date,
              COUNT(*) AS booked
       FROM appointments
       WHERE doctor_id = ? AND appointment_date >= CURDATE()
         AND appointment_date < DATE_ADD(CURDATE(), INTERVAL 90 DAY)
         AND status NOT IN ('cancelled', 'rejected') AND deleted_at IS NULL
       GROUP BY appointment_date`,
      [Number(doctorId)],
    );

    const days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
    const scheduleByDay = new Map(schedules.map((schedule) => [Number(schedule.day_of_week), schedule]));
    const schedule = schedules.map((item) => {
      const start = toMinutes(item.start_time);
      const slotMinutes = Math.max(1, Number(item.slot_minutes));
      return {
        day_of_week: Number(item.day_of_week),
        day_name: days[Number(item.day_of_week)],
        start_time: formatAppointmentTime(item.start_time),
        end_time: formatAppointmentTime(item.end_time),
        slot_minutes: slotMinutes,
        total_slots: Math.floor((toMinutes(item.end_time) - start) / slotMinutes),
        max_patients: Number(item.max_patients),
      };
    });
    const workingDays = schedules.map((item) => Number(item.day_of_week));
    const bookingsByDate = new Map(bookingRows.map((row) => [row.booking_date, Number(row.booked)]));
    const startDate = new Date(`${clockRows[0].today}T00:00:00Z`);
    const availability = [];

    for (let offset = 0; offset < 90 && availability.length < 30; offset += 1) {
      const date = new Date(startDate);
      date.setUTCDate(date.getUTCDate() + offset);
      const dayOfWeek = date.getUTCDay();
      const daySchedule = scheduleByDay.get(dayOfWeek);
      if (!daySchedule) continue;

      const dateKey = date.toISOString().slice(0, 10);
      const total = Math.floor(
        (toMinutes(daySchedule.end_time) - toMinutes(daySchedule.start_time))
          / Math.max(1, Number(daySchedule.slot_minutes)),
      );
      const available = Math.max(0, total - (bookingsByDate.get(dateKey) || 0));
      availability.push({ date: dateKey, available, total, full: available === 0 });
    }

    return res.json({ schedule, working_days: workingDays, availability });
  } catch (error) {
    return next(error);
  }
}

async function listSlots(req, res, next) {
  const doctorId = req.query.doctor_id;
  const date = req.query.date;
  if (!isPositiveInteger(doctorId) || !isDate(date)) {
    return res.status(400).json({ error: 'A valid doctor ID and date are required' });
  }
  try {
    const pool = getPool();
    const [clockRows] = await pool.execute(
      `SELECT DATE_FORMAT(CURDATE(), '%Y-%m-%d') AS today,
              TIME_FORMAT(CURTIME(), '%H:%i:%s') AS current_time`,
    );
    if (date < clockRows[0].today) {
      return res.status(400).json({ error: 'Cannot book past dates' });
    }
    const dayOfWeek = new Date(`${date}T00:00:00Z`).getUTCDay();
    const [schedules] = await pool.execute(
      `SELECT ds.start_time, ds.end_time, ds.slot_minutes
       FROM doctor_schedules ds JOIN doctors d ON d.id = ds.doctor_id
       WHERE ds.doctor_id = ? AND ds.day_of_week = ? AND ds.is_available = 1
         AND d.status = 'active' AND d.deleted_at IS NULL`,
      [Number(doctorId), dayOfWeek],
    );
    if (!schedules[0]) return res.json({ slots: [] });

    const schedule = schedules[0];
    const slotMinutes = Math.max(1, Number(schedule.slot_minutes));
    const start = toMinutes(schedule.start_time);
    const end = toMinutes(schedule.end_time);
    const [bookedRows] = await pool.execute(
      `SELECT TIME_FORMAT(appointment_time, '%H:%i:%s') AS appointment_time
       FROM appointments WHERE doctor_id = ? AND appointment_date = ?
         AND status NOT IN ('cancelled','rejected') AND deleted_at IS NULL`,
      [Number(doctorId), date],
    );
    const booked = new Set(bookedRows.map((row) => row.appointment_time));
    const currentTime = date === clockRows[0].today ? clockRows[0].current_time : null;
    const currentMinutes = currentTime ? toMinutes(currentTime) : -1;
    const slots = [];
    for (let minute = start; minute + slotMinutes <= end; minute += slotMinutes) {
      const time = `${String(Math.floor(minute / 60)).padStart(2, '0')}:${String(minute % 60).padStart(2, '0')}:00`;
      const hour = Math.floor(minute / 60);
      const available = !booked.has(time) && (date !== clockRows[0].today || minute > currentMinutes);
      slots.push({
        time,
        label: `${hour % 12 || 12}:${String(minute % 60).padStart(2, '0')} ${hour < 12 ? 'AM' : 'PM'}`,
        available,
      });
    }
    return res.json({ slots });
  } catch (error) {
    return next(error);
  }
}

async function listAppointments(req, res, next) {
  const page = parsePage(req.query.page, 1);
  const perPage = parsePage(req.query.per_page, 10, 100);
  const status = typeof req.query.status === 'string' ? req.query.status : '';
  if (status && !['pending', 'approved', 'rejected', 'cancelled', 'completed', 'no_show'].includes(status)) {
    return res.status(400).json({ error: 'Invalid appointment status filter' });
  }
  const conditions = ['a.patient_id = ?', 'a.deleted_at IS NULL'];
  const values = [req.portalAccount.patient_id];
  if (status) {
    conditions.push('a.status = ?');
    values.push(status);
  }
  const where = conditions.join(' AND ');
  const offset = (page - 1) * perPage;
  try {
    const pool = getPool();
    const [rows] = await pool.execute(
      `SELECT a.*, d.name AS doctor_name, d.photo AS doctor_photo,
              d.specialization, dep.name AS department_name
       FROM appointments a LEFT JOIN doctors d ON d.id = a.doctor_id
       LEFT JOIN departments dep ON dep.id = a.department_id
       WHERE ${where} ORDER BY a.appointment_date DESC, a.appointment_time DESC
       LIMIT ? OFFSET ?`,
      [...values, perPage, offset],
    );
    const [counts] = await pool.execute(
      `SELECT COUNT(*) AS total FROM appointments a WHERE ${where}`,
      values,
    );
    return res.json(paginated(rows, Number(counts[0].total), page, perPage));
  } catch (error) {
    return next(error);
  }
}

async function bookAppointment(req, res, next) {
  const { doctor_id: doctorId, appointment_date: date, appointment_time: time, type, reason } = req.body;
  if (!isPositiveInteger(doctorId) || !isDate(date) || !isTime(time)
      || !appointmentTypes.includes(type) || (reason != null && (typeof reason !== 'string' || reason.length > 5000))) {
    return res.status(400).json({ error: 'A valid doctor, appointment date/time, appointment type, and optional reason are required' });
  }
  const normalizedTime = normalizeTime(time);
  if (!normalizedTime) {
    return res.status(400).json({ error: 'Appointment time must be on a whole minute' });
  }

  let connection;
  try {
    connection = await getPool().getConnection();
    await connection.beginTransaction();
    const [patients] = await connection.execute(
      `SELECT id FROM patients WHERE id = ? AND status = 'active' AND deleted_at IS NULL FOR UPDATE`,
      [req.portalAccount.patient_id],
    );
    if (!patients[0]) {
      await connection.rollback();
      return res.status(403).json({ error: 'Patient record is unavailable' });
    }

    const [dateRows] = await connection.execute(
      `SELECT ? >= CURDATE() AS valid_date,
              (? > CURDATE() OR (? = CURDATE() AND ? > CURTIME())) AS future_slot`,
      [date, date, date, normalizedTime],
    );
    if (!Number(dateRows[0].valid_date)) {
      await connection.rollback();
      return res.status(400).json({ error: 'Appointment date must be today or a future date' });
    }
    if (!Number(dateRows[0].future_slot)) {
      await connection.rollback();
      return res.status(400).json({ error: 'Appointment time must be in the future' });
    }
    const dayOfWeek = new Date(`${date}T00:00:00Z`).getUTCDay();
    const [doctors] = await connection.execute(
      `SELECT id, department_id FROM doctors
       WHERE id = ? AND status = 'active' AND deleted_at IS NULL FOR UPDATE`,
      [Number(doctorId)],
    );
    if (!doctors[0]) {
      await connection.rollback();
      return res.status(400).json({ error: 'Selected doctor is unavailable' });
    }
    const [schedules] = await connection.execute(
      `SELECT start_time, end_time, slot_minutes FROM doctor_schedules
       WHERE doctor_id = ? AND day_of_week = ? AND is_available = 1 FOR UPDATE`,
      [Number(doctorId), dayOfWeek],
    );
    const schedule = schedules[0];
    const requestedMinute = toMinutes(normalizedTime);
    if (!schedule) {
      await connection.rollback();
      return res.status(409).json({ error: 'Doctor is not available on the selected date' });
    }
    const startMinute = toMinutes(schedule.start_time);
    const endMinute = toMinutes(schedule.end_time);
    const slotMinutes = Math.max(1, Number(schedule.slot_minutes));
    if (requestedMinute < startMinute || requestedMinute + slotMinutes > endMinute
        || (requestedMinute - startMinute) % slotMinutes !== 0) {
      await connection.rollback();
      return res.status(400).json({ error: 'Selected time is not an available appointment slot' });
    }

    const [doctorClashes] = await connection.execute(
      `SELECT id FROM appointments
       WHERE doctor_id = ? AND appointment_date = ? AND appointment_time = ?
         AND status NOT IN ('cancelled','rejected') AND deleted_at IS NULL
       LIMIT 1 FOR UPDATE`,
      [Number(doctorId), date, normalizedTime],
    );
    if (doctorClashes[0]) {
      await connection.rollback();
      return res.status(409).json({ error: 'This time slot is already booked' });
    }
    const [patientClashes] = await connection.execute(
      `SELECT id FROM appointments
       WHERE patient_id = ? AND appointment_date = ? AND appointment_time = ?
         AND status NOT IN ('cancelled','rejected') AND deleted_at IS NULL
       LIMIT 1 FOR UPDATE`,
      [req.portalAccount.patient_id, date, normalizedTime],
    );
    if (patientClashes[0]) {
      await connection.rollback();
      return res.status(409).json({ error: 'You already have an appointment at that date and time' });
    }

    const reference = makeAppointmentReference(date);
    const [result] = await connection.execute(
      `INSERT INTO appointments
       (reference_no, patient_id, doctor_id, department_id, appointment_date,
        appointment_time, duration_minutes, type, reason, notes, booked_by, status)
       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NULL, NULL, 'pending')`,
      [
        reference,
        req.portalAccount.patient_id,
        Number(doctorId),
        doctors[0].department_id || null,
        date,
        normalizedTime,
        slotMinutes,
        type,
        reason ? reason.trim() : null,
      ],
    );
    await connection.execute(
      `INSERT INTO patient_notifications
       (account_id, type, title, message, icon, link, created_at)
       VALUES (?, 'appointment_booked', 'Appointment Booked', ?, 'calendar-check', ?, NOW())`,
      [
        req.portalAccount.id,
        `Your appointment (${reference}) has been submitted and is pending approval.`,
        `/portal/appointments/${result.insertId}`,
      ],
    );
    await connection.commit();

    const [rows] = await getPool().execute(
      `SELECT a.*, d.name AS doctor_name, d.specialization,
              dep.name AS department_name
       FROM appointments a LEFT JOIN doctors d ON d.id = a.doctor_id
       LEFT JOIN departments dep ON dep.id = a.department_id
       WHERE a.id = ? AND a.patient_id = ? AND a.deleted_at IS NULL LIMIT 1`,
      [result.insertId, req.portalAccount.patient_id],
    );
    return res.status(201).json({ appointment: rows[0] });
  } catch (error) {
    if (connection) await rollbackQuietly(connection);
    if (error.code === 'ER_DUP_ENTRY') {
      return res.status(409).json({ error: 'Appointment reference conflict. Please retry booking.' });
    }
    return next(error);
  } finally {
    if (connection) connection.release();
  }
}

async function showAppointment(req, res, next) {
  if (!isPositiveInteger(req.params.id)) return res.status(404).json({ error: 'Appointment not found' });
  try {
    const [rows] = await getPool().execute(
      `SELECT a.*, d.name AS doctor_name, d.photo AS doctor_photo,
              d.specialization, d.consultation_fee, dep.name AS department_name
       FROM appointments a LEFT JOIN doctors d ON d.id = a.doctor_id
       LEFT JOIN departments dep ON dep.id = a.department_id
       WHERE a.id = ? AND a.patient_id = ? AND a.deleted_at IS NULL LIMIT 1`,
      [Number(req.params.id), req.portalAccount.patient_id],
    );
    if (!rows[0]) return res.status(404).json({ error: 'Appointment not found' });
    return res.json({ appointment: rows[0] });
  } catch (error) {
    return next(error);
  }
}

async function cancelAppointment(req, res, next) {
  const appointmentId = req.params.id;
  if (!isPositiveInteger(appointmentId)) return res.status(404).json({ error: 'Appointment not found' });
  const reason = typeof req.body.cancellation_reason === 'string'
    ? req.body.cancellation_reason.trim()
    : 'Cancelled by patient';
  if (reason.length > 1000) return res.status(400).json({ error: 'Cancellation reason is too long' });
  let connection;
  try {
    connection = await getPool().getConnection();
    await connection.beginTransaction();
    const [rows] = await connection.execute(
      `SELECT id, reference_no, status FROM appointments
       WHERE id = ? AND patient_id = ? AND deleted_at IS NULL FOR UPDATE`,
      [Number(appointmentId), req.portalAccount.patient_id],
    );
    const appointment = rows[0];
    if (!appointment) {
      await connection.rollback();
      return res.status(404).json({ error: 'Appointment not found' });
    }
    if (!['pending', 'approved'].includes(appointment.status)) {
      await connection.rollback();
      return res.status(409).json({ error: 'Only pending or approved appointments can be cancelled' });
    }
    const [result] = await connection.execute(
      `UPDATE appointments SET status = 'cancelled', cancellation_reason = ?, updated_at = NOW()
       WHERE id = ? AND patient_id = ? AND status IN ('pending','approved') AND deleted_at IS NULL`,
      [reason || 'Cancelled by patient', Number(appointmentId), req.portalAccount.patient_id],
    );
    if (!result.affectedRows) {
      await connection.rollback();
      return res.status(409).json({ error: 'Appointment can no longer be cancelled' });
    }
    await connection.execute(
      `INSERT INTO patient_notifications
       (account_id, type, title, message, icon, link, created_at)
       VALUES (?, 'appointment_cancelled', 'Appointment Cancelled', ?, 'x-circle', ?, NOW())`,
      [
        req.portalAccount.id,
        `Your appointment ${appointment.reference_no} has been cancelled.`,
        `/portal/appointments/${appointmentId}`,
      ],
    );
    await connection.commit();
    return res.json({ message: 'Appointment cancelled' });
  } catch (error) {
    if (connection) await rollbackQuietly(connection);
    return next(error);
  } finally {
    if (connection) connection.release();
  }
}

async function listMedicalRecords(req, res, next) {
  const page = parsePage(req.query.page, 1);
  const perPage = parsePage(req.query.per_page, 10, 100);
  const patientId = req.portalAccount.patient_id;
  const offset = (page - 1) * perPage;
  try {
    const pool = getPool();
    const [rows] = await pool.execute(
      `SELECT mr.id, mr.record_no, mr.patient_id, mr.doctor_id, mr.appointment_id,
              mr.visit_date, mr.chief_complaint, mr.symptoms, mr.diagnosis,
              mr.diagnosis_code, mr.treatment, mr.clinical_notes, mr.vital_signs,
              mr.follow_up_date, mr.follow_up_notes, mr.created_at,
              d.name AS doctor_name, d.specialization, dep.name AS department_name
       FROM medical_records mr JOIN doctors d ON d.id = mr.doctor_id
       LEFT JOIN departments dep ON dep.id = d.department_id
       WHERE mr.patient_id = ? AND mr.deleted_at IS NULL AND mr.is_confidential = 0
       ORDER BY mr.visit_date DESC LIMIT ? OFFSET ?`,
      [patientId, perPage, offset],
    );
    const [counts] = await pool.execute(
      `SELECT COUNT(*) AS total FROM medical_records
       WHERE patient_id = ? AND deleted_at IS NULL AND is_confidential = 0`,
      [patientId],
    );
    return res.json(paginated(rows, Number(counts[0].total), page, perPage));
  } catch (error) {
    return next(error);
  }
}

async function showMedicalRecord(req, res, next) {
  if (!isPositiveInteger(req.params.id)) return res.status(404).json({ error: 'Medical record not found' });
  try {
    const pool = getPool();
    const [rows] = await pool.execute(
      `SELECT mr.*, d.name AS doctor_name, d.specialization,
              dep.name AS department_name, a.reference_no AS appointment_reference
       FROM medical_records mr JOIN doctors d ON d.id = mr.doctor_id
       LEFT JOIN departments dep ON dep.id = d.department_id
       LEFT JOIN appointments a ON a.id = mr.appointment_id AND a.patient_id = mr.patient_id
       WHERE mr.id = ? AND mr.patient_id = ?
         AND mr.deleted_at IS NULL AND mr.is_confidential = 0 LIMIT 1`,
      [Number(req.params.id), req.portalAccount.patient_id],
    );
    if (!rows[0]) return res.status(404).json({ error: 'Medical record not found' });
    const [prescriptions] = await pool.execute(
      `SELECT pr.id, pr.prescription_no, pr.prescribed_date, pr.notes, pr.status,
              pi.dosage, pi.frequency, pi.duration_days, pi.quantity, pi.instructions,
              m.name AS medicine_name, m.dosage_form, m.strength
       FROM prescriptions pr
       JOIN prescription_items pi ON pi.prescription_id = pr.id
       JOIN medicines m ON m.id = pi.medicine_id
       WHERE pr.record_id = ? AND pr.patient_id = ?
       ORDER BY pr.prescribed_date DESC`,
      [rows[0].id, req.portalAccount.patient_id],
    );
    return res.json({ record: rows[0], prescriptions });
  } catch (error) {
    return next(error);
  }
}

async function listNotifications(req, res, next) {
  const page = parsePage(req.query.page, 1);
  const perPage = parsePage(req.query.per_page, 15, 100);
  const accountId = req.portalAccount.id;
  const offset = (page - 1) * perPage;
  try {
    const pool = getPool();
    const [rows] = await pool.execute(
      `SELECT id, type, title, message, icon, link, is_read, read_at, created_at
       FROM patient_notifications WHERE account_id = ?
       ORDER BY created_at DESC LIMIT ? OFFSET ?`,
      [accountId, perPage, offset],
    );
    const [counts] = await pool.execute(
      `SELECT COUNT(*) AS total,
              COALESCE(SUM(is_read = 0), 0) AS unread_count
       FROM patient_notifications WHERE account_id = ?`,
      [accountId],
    );
    return res.json({
      ...paginated(rows, Number(counts[0].total), page, perPage),
      unread_count: Number(counts[0].unread_count),
    });
  } catch (error) {
    return next(error);
  }
}

async function markNotificationRead(req, res, next) {
  if (!isPositiveInteger(req.params.id)) return res.status(404).json({ error: 'Notification not found' });
  try {
    const [result] = await getPool().execute(
      `UPDATE patient_notifications SET is_read = 1, read_at = NOW()
       WHERE id = ? AND account_id = ? AND is_read = 0`,
      [Number(req.params.id), req.portalAccount.id],
    );
    if (!result.affectedRows) {
      const [rows] = await getPool().execute(
        'SELECT id FROM patient_notifications WHERE id = ? AND account_id = ? LIMIT 1',
        [Number(req.params.id), req.portalAccount.id],
      );
      if (!rows[0]) return res.status(404).json({ error: 'Notification not found' });
    }
    return res.json({ message: 'Notification marked as read' });
  } catch (error) {
    return next(error);
  }
}

async function markAllNotificationsRead(req, res, next) {
  try {
    await getPool().execute(
      `UPDATE patient_notifications SET is_read = 1, read_at = NOW()
       WHERE account_id = ? AND is_read = 0`,
      [req.portalAccount.id],
    );
    return res.json({ message: 'Notifications marked as read' });
  } catch (error) {
    return next(error);
  }
}

async function listPortalAccounts(req, res, next) {
  const page = parsePage(req.query.page, 1);
  const perPage = parsePage(req.query.per_page, 15, 100);
  const status = typeof req.query.status === 'string' ? req.query.status : '';
  const search = typeof req.query.search === 'string' ? req.query.search.trim() : '';
  if (status && !accountStatuses.includes(status)) {
    return res.status(400).json({ error: 'Invalid account status filter' });
  }
  const conditions = ['1 = 1'];
  const values = [];
  if (status) {
    conditions.push('pa.status = ?');
    values.push(status);
  }
  if (search) {
    conditions.push('(p.name LIKE ? OR pa.email LIKE ? OR p.phone LIKE ? OR p.patient_id LIKE ?)');
    const like = `%${search}%`;
    values.push(like, like, like, like);
  }
  const where = conditions.join(' AND ');
  const offset = (page - 1) * perPage;
  try {
    const pool = getPool();
    const [rows] = await pool.execute(
      `SELECT pa.id, pa.patient_id, pa.email, pa.status, pa.email_verified_at,
              pa.approved_by, pa.approved_at, pa.last_login_at, pa.created_at,
              p.name AS patient_name, p.phone, p.gender, p.photo,
              p.patient_id AS patient_code, p.date_of_birth, u.name AS approved_by_name
       FROM patient_accounts pa JOIN patients p ON p.id = pa.patient_id
       LEFT JOIN users u ON u.id = pa.approved_by
       WHERE ${where} ORDER BY pa.created_at DESC LIMIT ? OFFSET ?`,
      [...values, perPage, offset],
    );
    const [counts] = await pool.execute(
      `SELECT COUNT(*) AS total,
              (SELECT COUNT(*) FROM patient_accounts WHERE status = 'pending') AS pending_count
       FROM patient_accounts pa JOIN patients p ON p.id = pa.patient_id
       WHERE ${where}`,
      values,
    );
    return res.json({
      ...paginated(rows, Number(counts[0].total), page, perPage),
      pending_count: Number(counts[0].pending_count),
    });
  } catch (error) {
    return next(error);
  }
}

async function showPortalAccount(req, res, next) {
  if (!isPositiveInteger(req.params.id)) return res.status(404).json({ error: 'Portal account not found' });
  try {
    const [rows] = await getPool().execute(
      `SELECT pa.id, pa.patient_id, pa.email, pa.status, pa.email_verified_at,
              pa.approved_by, pa.approved_at, pa.last_login_at, pa.last_login_ip,
              pa.login_attempts, pa.locked_until, pa.created_at, pa.updated_at,
              p.name, p.phone, p.gender, p.photo, p.patient_id AS patient_code,
              p.date_of_birth, p.blood_group, u.name AS approved_by_name
       FROM patient_accounts pa JOIN patients p ON p.id = pa.patient_id
       LEFT JOIN users u ON u.id = pa.approved_by
       WHERE pa.id = ? LIMIT 1`,
      [Number(req.params.id)],
    );
    if (!rows[0]) return res.status(404).json({ error: 'Portal account not found' });
    const [appointments] = await getPool().execute(
      `SELECT a.id, a.reference_no, a.appointment_date, a.appointment_time, a.type, a.status,
              d.name AS doctor_name, dep.name AS department_name
       FROM appointments a JOIN doctors d ON d.id = a.doctor_id
       LEFT JOIN departments dep ON dep.id = a.department_id
       WHERE a.patient_id = ? AND a.deleted_at IS NULL
       ORDER BY a.appointment_date DESC LIMIT 10`,
      [rows[0].patient_id],
    );
    const [notifications] = await getPool().execute(
      `SELECT id, type, title, message, is_read, created_at
       FROM patient_notifications WHERE account_id = ?
       ORDER BY created_at DESC LIMIT 10`,
      [rows[0].id],
    );
    return res.json({ account: rows[0], appointments, notifications });
  } catch (error) {
    return next(error);
  }
}

async function deletePortalAccount(req, res, next) {
  if (!isPositiveInteger(req.params.id)) {
    return res.status(404).json({ error: 'Portal account not found' });
  }
  try {
    const [result] = await getPool().execute(
      'DELETE FROM patient_accounts WHERE id = ?',
      [Number(req.params.id)],
    );
    if (result.affectedRows === 0) {
      return res.status(404).json({ error: 'Portal account not found' });
    }
    return res.status(204).end();
  } catch (error) {
    return next(error);
  }
}

async function transitionPortalAccount(req, res, next, action) {
  if (!isPositiveInteger(req.params.id)) return res.status(404).json({ error: 'Portal account not found' });
  const accountId = Number(req.params.id);
  const adminId = req.user.id;
  const transitions = {
    approve: {
      status: 'active',
      type: 'account_approved',
      title: 'Portal Account Approved',
      message: 'Your patient portal account has been approved. You can now sign in.',
      icon: 'check-circle',
      setApproval: true,
    },
    suspend: {
      status: 'suspended',
      type: 'account_suspended',
      title: 'Portal Account Suspended',
      message: 'Your patient portal account has been suspended. Please contact the clinic.',
      icon: 'slash-circle',
    },
    activate: {
      status: 'active',
      type: 'account_activated',
      title: 'Portal Account Reactivated',
      message: 'Your patient portal account has been reactivated. You can sign in again.',
      icon: 'check-circle',
    },
  };
  const transition = transitions[action];
  let connection;
  try {
    connection = await getPool().getConnection();
    await connection.beginTransaction();
    const [rows] = await connection.execute(
      'SELECT id, status FROM patient_accounts WHERE id = ? FOR UPDATE',
      [accountId],
    );
    if (!rows[0]) {
      await connection.rollback();
      return res.status(404).json({ error: 'Portal account not found' });
    }
    if (action === 'approve' && rows[0].status !== 'pending') {
      await connection.rollback();
      return res.status(409).json({ error: 'Only pending portal accounts can be approved' });
    }
    if (action === 'suspend' && rows[0].status !== 'active') {
      await connection.rollback();
      return res.status(409).json({ error: 'Only active portal accounts can be suspended' });
    }
    if (action === 'activate' && rows[0].status !== 'suspended') {
      await connection.rollback();
      return res.status(409).json({ error: 'Only suspended portal accounts can be activated' });
    }
    const approvalSql = transition.setApproval ? ', approved_by = ?, approved_at = NOW()' : '';
    const values = transition.setApproval ? [transition.status, adminId, accountId] : [transition.status, accountId];
    await connection.execute(
      `UPDATE patient_accounts
       SET status = ?${approvalSql},
           login_attempts = 0, locked_until = NULL, updated_at = NOW()
       WHERE id = ?`,
      values,
    );
    await connection.execute(
      `INSERT INTO patient_notifications
       (account_id, type, title, message, icon, link, created_at)
       VALUES (?, ?, ?, ?, ?, ?, NOW())`,
      [accountId, transition.type, transition.title, transition.message, transition.icon, '/portal/login'],
    );
    await connection.commit();
    const resultLabel = { approve: 'approved', suspend: 'suspended', activate: 'activated' }[action];
    return res.json({ message: `Portal account ${resultLabel}`, status: transition.status });
  } catch (error) {
    if (connection) await rollbackQuietly(connection);
    return next(error);
  } finally {
    if (connection) connection.release();
  }
}

async function listAnnouncements(req, res, next) {
  try {
    const [rows] = await getPool().execute(
      `SELECT pa.*, u.name AS created_by_name
       FROM portal_announcements pa
       LEFT JOIN users u ON u.id = pa.created_by
       ORDER BY pa.created_at DESC`,
    );
    return res.json(rows);
  } catch (error) {
    return next(error);
  }
}

async function createAnnouncement(req, res, next) {
  const {
    title,
    body,
    type = 'info',
    expires_at: expiresAt = null,
    is_published: publishedValue = true,
  } = req.body || {};
  const isPublished = publishedValue === true || publishedValue === 1 || publishedValue === '1';
  if (typeof title !== 'string' || title.trim().length < 2 || title.trim().length > 200
      || typeof body !== 'string' || !body.trim() || body.length > 10000
      || !['info', 'warning', 'success', 'danger'].includes(type)
      || ![true, false, 1, 0, '1', '0'].includes(publishedValue)
      || (expiresAt !== null && expiresAt !== '' && !isDate(expiresAt) && !isDateTimeLocal(expiresAt))) {
    return res.status(400).json({ error: 'A title, body, valid announcement type, and optional expiry date are required' });
  }
  const normalizedExpiry = isDateTimeLocal(expiresAt)
    ? `${expiresAt.replace('T', ' ')}:00`
    : expiresAt || null;
  try {
    const [result] = await getPool().execute(
      `INSERT INTO portal_announcements
       (title, body, type, is_published, published_at, expires_at, created_by)
       VALUES (?, ?, ?, ?, IF(? = 1, NOW(), NULL), ?, ?)`,
      [title.trim(), body.trim(), type, isPublished ? 1 : 0, isPublished ? 1 : 0, normalizedExpiry, req.user.id],
    );
    const [rows] = await getPool().execute(
      'SELECT * FROM portal_announcements WHERE id = ?',
      [result.insertId],
    );
    return res.status(201).json({ announcement: rows[0] });
  } catch (error) {
    return next(error);
  }
}

async function deleteAnnouncement(req, res, next) {
  if (!isPositiveInteger(req.params.id)) {
    return res.status(400).json({ error: 'Announcement ID must be a positive integer' });
  }
  try {
    const [result] = await getPool().execute(
      'DELETE FROM portal_announcements WHERE id = ?',
      [Number(req.params.id)],
    );
    if (!result.affectedRows) return res.status(404).json({ error: 'Announcement not found' });
    return res.status(204).end();
  } catch (error) {
    return next(error);
  }
}

function publicAccount(account) {
  const {
    id, patient_id: patientRecordId, email, account_status: status,
    name, phone, photo, gender, date_of_birth: dateOfBirth, blood_group: bloodGroup,
    patient_code: patientCode, address, city, province, nationality,
    allergies, chronic_diseases: chronicDiseases,
    emergency_contact_name: emergencyContactName,
    emergency_contact_phone: emergencyContactPhone,
    emergency_contact_relation: emergencyContactRelation,
    insurance_provider: insuranceProvider, insurance_number: insuranceNumber,
  } = account;
  return {
    id,
    patient_record_id: patientRecordId,
    email,
    status,
    name,
    phone,
    photo,
    gender,
    date_of_birth: dateOfBirth,
    blood_group: bloodGroup,
    patient_code: patientCode,
    address,
    city,
    province,
    nationality,
    allergies,
    chronic_diseases: chronicDiseases,
    emergency_contact_name: emergencyContactName,
    emergency_contact_phone: emergencyContactPhone,
    emergency_contact_relation: emergencyContactRelation,
    insurance_provider: insuranceProvider,
    insurance_number: insuranceNumber,
  };
}

function createPortalSessionToken(accountId) {
  return jwt.sign(
    { sub: String(accountId), typ: 'patient_portal' },
    getJwtSecret(),
    { expiresIn: '12h', issuer: portalIssuer, audience: portalAudience },
  );
}

function portalCookieOptions() {
  const production = process.env.NODE_ENV === 'production';
  return {
    httpOnly: true,
    secure: production,
    sameSite: production ? 'none' : 'lax',
    path: '/',
    maxAge: 12 * 60 * 60 * 1000,
  };
}

function clearPortalCookie(res) {
  const { maxAge, ...options } = portalCookieOptions();
  res.clearCookie(portalCookieName, options);
}

function hasStrongPassword(password) {
  return typeof password === 'string'
    && password.length >= 8
    && /[a-z]/.test(password)
    && /[A-Z]/.test(password)
    && /\d/.test(password)
    && /[^A-Za-z0-9]/.test(password);
}

function isEmail(value) {
  return typeof value === 'string'
    && value.length <= 150
    && /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value);
}

function isPositiveInteger(value) {
  return (typeof value === 'number' || typeof value === 'string')
    && /^\d+$/.test(String(value))
    && Number(value) > 0
    && Number.isSafeInteger(Number(value));
}

function isDate(value) {
  if (typeof value !== 'string' || !/^\d{4}-\d{2}-\d{2}$/.test(value)) return false;
  const date = new Date(`${value}T00:00:00Z`);
  return !Number.isNaN(date.getTime()) && date.toISOString().slice(0, 10) === value;
}

function isDateTimeLocal(value) {
  return typeof value === 'string'
    && /^\d{4}-\d{2}-\d{2}T(?:[01]\d|2[0-3]):[0-5]\d$/.test(value)
    && isDate(value.slice(0, 10));
}

function isTime(value) {
  return typeof value === 'string' && /^([01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/.test(value);
}

function normalizeTime(value) {
  const parts = value.split(':').map(Number);
  if (parts[2] && parts[2] !== 0) return null;
  return `${String(parts[0]).padStart(2, '0')}:${String(parts[1]).padStart(2, '0')}:00`;
}

function toMinutes(value) {
  const [hours, minutes] = String(value).split(':').map(Number);
  return hours * 60 + minutes;
}

function formatAppointmentTime(value) {
  const minutes = toMinutes(value);
  const hour = Math.floor(minutes / 60);
  return `${hour % 12 || 12}:${String(minutes % 60).padStart(2, '0')} ${hour < 12 ? 'AM' : 'PM'}`;
}

function parsePage(value, fallback, maximum = 1000000) {
  const parsed = Number.parseInt(value, 10);
  return Number.isInteger(parsed) ? Math.min(maximum, Math.max(1, parsed)) : fallback;
}

function paginated(data, total, currentPage, perPage) {
  const offset = (currentPage - 1) * perPage;
  return {
    data,
    total,
    per_page: perPage,
    current_page: currentPage,
    last_page: Math.max(1, Math.ceil(total / perPage)),
    from: total > 0 ? offset + 1 : 0,
    to: Math.min(offset + perPage, total),
  };
}

function makeAppointmentReference(date) {
  return `APT-${date.replace(/-/g, '')}-${crypto.randomBytes(4).toString('hex').toUpperCase()}`;
}

async function rollbackQuietly(connection) {
  try {
    await connection.rollback();
  } catch (rollbackError) {
    console.error('Failed to roll back patient portal transaction:', rollbackError);
  }
}

module.exports = router;
