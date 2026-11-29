const express = require('express');
const { getPool } = require('../config/database');
const { authenticate, authorize } = require('../middleware/auth');
const { csvDocument } = require('../services/csv');
const { createTablePdf } = require('../services/pdf');
const { createImageUpload, removeUploadedImage } = require('../services/uploads');

const router = express.Router();
const patientRoles = authorize('receptionist', 'doctor');
const uploadPatientPhoto = createImageUpload('patients', 5 * 1024 * 1024, 'photo');
const writableFields = [
  'name', 'email', 'phone', 'phone_alt', 'gender', 'date_of_birth', 'blood_group',
  'address', 'city', 'province', 'nationality', 'national_id', 'marital_status',
  'occupation', 'allergies', 'chronic_diseases', 'emergency_contact_name',
  'emergency_contact_phone', 'emergency_contact_relation', 'insurance_provider',
  'insurance_number', 'notes', 'status',
];

router.get('/lookup', authenticate, async (req, res, next) => {
  try {
    const [rows] = await getPool().execute(
      `SELECT id, patient_id, name, phone
       FROM patients
       WHERE deleted_at IS NULL AND status = 'active'
       ORDER BY name
       LIMIT 100`,
    );
    return res.json(rows);
  } catch (error) {
    return next(error);
  }
});

router.use(authenticate, patientRoles);

router.get('/search', async (req, res, next) => {
  try {
    const term = typeof req.query.q === 'string' ? req.query.q.trim() : '';
    if (!term) {
      return res.json([]);
    }

    const searchTerm = `%${term}%`;
    const [rows] = await getPool().execute(
      `SELECT id, patient_id, name, phone, gender, date_of_birth, blood_group
       FROM patients
       WHERE deleted_at IS NULL AND status = 'active'
         AND (name LIKE ? OR phone LIKE ? OR patient_id LIKE ?)
       ORDER BY name
       LIMIT 10`,
      [searchTerm, searchTerm, searchTerm],
    );
    return res.json(rows);
  } catch (error) {
    return next(error);
  }
});

router.get('/export/excel', async (req, res, next) => {
  try {
    const conditions = ['deleted_at IS NULL'];
    const values = [];
    const search = typeof req.query.search === 'string' ? req.query.search.trim() : '';
    if (search) {
      conditions.push('(name LIKE ? OR phone LIKE ? OR email LIKE ? OR patient_id LIKE ?)');
      const like = `%${search}%`;
      values.push(like, like, like, like);
    }
    for (const field of ['gender', 'status', 'blood_group']) {
      if (typeof req.query[field] === 'string' && req.query[field]) {
        conditions.push(`${field} = ?`);
        values.push(req.query[field]);
      }
    }

    const [rows] = await getPool().execute(
      `SELECT id, patient_id, name, phone, gender, date_of_birth,
              blood_group, city, status, created_at
       FROM patients WHERE ${conditions.join(' AND ')}
       ORDER BY created_at DESC LIMIT 10000`,
      values,
    );
    const csv = csvDocument(
      ['ID', 'Patient ID', 'Name', 'Phone', 'Gender', 'DOB', 'Blood Group', 'City', 'Status', 'Registered'],
      rows.map((patient) => [
        patient.id, patient.patient_id, patient.name, patient.phone, patient.gender,
        patient.date_of_birth, patient.blood_group, patient.city, patient.status, patient.created_at,
      ]),
    );
    const date = new Date().toISOString().slice(0, 10).replace(/-/g, '');
    res.setHeader('Content-Type', 'text/csv; charset=utf-8');
    res.setHeader('Content-Disposition', `attachment; filename="patients_${date}.csv"`);
    return res.send(csv);
  } catch (error) {
    return next(error);
  }
});

router.get('/export/pdf', async (req, res, next) => {
  try {
    const conditions = ['deleted_at IS NULL'];
    const values = [];
    const search = typeof req.query.search === 'string' ? req.query.search.trim() : '';
    if (search) {
      conditions.push('(name LIKE ? OR phone LIKE ? OR email LIKE ? OR patient_id LIKE ?)');
      const like = `%${search}%`;
      values.push(like, like, like, like);
    }
    for (const field of ['gender', 'status', 'blood_group']) {
      if (typeof req.query[field] === 'string' && req.query[field]) {
        conditions.push(`${field} = ?`);
        values.push(req.query[field]);
      }
    }

    const [rows] = await getPool().execute(
      `SELECT patient_id, name, phone, gender, date_of_birth,
              blood_group, city, status, created_at
       FROM patients WHERE ${conditions.join(' AND ')}
       ORDER BY created_at DESC LIMIT 1000`,
      values,
    );
    const columns = [
      ['patient_id', 'Patient ID'], ['name', 'Name'], ['phone', 'Phone'],
      ['gender', 'Gender'], ['date_of_birth', 'Date of birth'], ['blood_group', 'Blood group'],
      ['city', 'City'], ['status', 'Status'], ['created_at', 'Registered'],
    ].map(([key, label]) => ({ key, label }));
    const pdf = createTablePdf({
      title: 'Patient List',
      subtitle: `Generated ${new Date().toISOString().slice(0, 10)} · ${rows.length} patient(s)`,
      columns,
      rows,
    });
    const date = new Date().toISOString().slice(0, 10).replace(/-/g, '');
    res.setHeader('Content-Type', 'application/pdf');
    res.setHeader('Content-Disposition', `attachment; filename="patients_${date}.pdf"`);
    pdf.pipe(res);
    pdf.end();
    return undefined;
  } catch (error) {
    return next(error);
  }
});

router.get('/', async (req, res, next) => {
  try {
    const page = Math.max(1, Number.parseInt(req.query.page, 10) || 1);
    const perPage = Math.min(100, Math.max(1, Number.parseInt(req.query.per_page, 10) || 15));
    const conditions = ['deleted_at IS NULL'];
    const values = [];
    const search = typeof req.query.search === 'string' ? req.query.search.trim() : '';

    if (search) {
      conditions.push('(name LIKE ? OR phone LIKE ? OR email LIKE ? OR patient_id LIKE ?)');
      const like = `%${search}%`;
      values.push(like, like, like, like);
    }
    for (const field of ['gender', 'status', 'blood_group']) {
      if (typeof req.query[field] === 'string' && req.query[field]) {
        conditions.push(`${field} = ?`);
        values.push(req.query[field]);
      }
    }

    const where = conditions.join(' AND ');
    const offset = (page - 1) * perPage;
    const pool = getPool();
    const [data] = await pool.execute(
      `SELECT * FROM patients WHERE ${where} ORDER BY created_at DESC LIMIT ? OFFSET ?`,
      [...values, perPage, offset],
    );
    const [countRows] = await pool.execute(
      `SELECT COUNT(*) AS total FROM patients WHERE ${where}`,
      values,
    );
    const total = Number(countRows[0].total);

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

router.get('/:id', async (req, res, next) => {
  try {
    const pool = getPool();
    const [patients] = await pool.execute(
      'SELECT * FROM patients WHERE id = ? AND deleted_at IS NULL LIMIT 1',
      [req.params.id],
    );
    if (!patients[0]) {
      return res.status(404).json({ error: 'Patient not found' });
    }

    const [appointments] = await pool.execute(
      `SELECT a.*, d.name AS doctor_name, dep.name AS department_name
       FROM appointments a
       LEFT JOIN doctors d ON a.doctor_id = d.id
       LEFT JOIN departments dep ON a.department_id = dep.id
       WHERE a.patient_id = ? AND a.deleted_at IS NULL
       ORDER BY a.appointment_date DESC, a.appointment_time DESC`,
      [req.params.id],
    );
    const [medicalRecords] = await pool.execute(
      `SELECT mr.*, d.name AS doctor_name
       FROM medical_records mr
       LEFT JOIN doctors d ON mr.doctor_id = d.id
       WHERE mr.patient_id = ? AND mr.deleted_at IS NULL
       ORDER BY mr.visit_date DESC`,
      [req.params.id],
    );
    const [invoices] = await pool.execute(
      'SELECT * FROM invoices WHERE patient_id = ? AND deleted_at IS NULL ORDER BY created_at DESC',
      [req.params.id],
    );

    return res.json({ patient: patients[0], appointments, medicalRecords, invoices });
  } catch (error) {
    return next(error);
  }
});

router.post('/', uploadPatientPhoto, async (req, res, next) => {
  let photoSaved = false;
  try {
    const validationError = validatePatient(req.body, true);
    if (validationError) {
      await cleanupUploadedPhoto(req.uploadedPhoto);
      return res.status(400).json({ error: validationError });
    }

    const pool = getPool();
    const patientId = await nextPatientId(pool);
    const fields = Object.fromEntries(writableFields.map((field) => [
      field,
      normalizeValue(req.body[field]),
    ]));
    fields.patient_id = patientId;
    fields.registered_by = req.user.id;
    fields.photo = req.uploadedPhoto || null;

    const [result] = await insertFields(pool, 'patients', fields);
    photoSaved = Boolean(req.uploadedPhoto);
    const [rows] = await pool.execute('SELECT * FROM patients WHERE id = ?', [result.insertId]);
    return res.status(201).json({ patient: rows[0] });
  } catch (error) {
    if (!photoSaved) await cleanupUploadedPhoto(req.uploadedPhoto);
    return next(error);
  }
});

router.put('/:id', uploadPatientPhoto, async (req, res, next) => {
  let photoSaved = false;
  try {
    const validationError = validatePatient(req.body, true);
    if (validationError) {
      await cleanupUploadedPhoto(req.uploadedPhoto);
      return res.status(400).json({ error: validationError });
    }

    const pool = getPool();
    const [existing] = await pool.execute(
      'SELECT id, photo FROM patients WHERE id = ? AND deleted_at IS NULL LIMIT 1',
      [req.params.id],
    );
    if (!existing[0]) {
      await cleanupUploadedPhoto(req.uploadedPhoto);
      return res.status(404).json({ error: 'Patient not found' });
    }

    const fields = Object.fromEntries(writableFields.map((field) => [
      field,
      normalizeValue(req.body[field]),
    ]));
    if (req.uploadedPhoto) fields.photo = req.uploadedPhoto;
    await updateFields(pool, 'patients', fields, req.params.id);
    photoSaved = Boolean(req.uploadedPhoto);
    const [rows] = await pool.execute('SELECT * FROM patients WHERE id = ?', [req.params.id]);
    if (req.uploadedPhoto && existing[0].photo) {
      await cleanupPreviousPhoto(existing[0].photo);
    }
    return res.json({ patient: rows[0] });
  } catch (error) {
    if (!photoSaved) await cleanupUploadedPhoto(req.uploadedPhoto);
    return next(error);
  }
});

router.delete('/:id', async (req, res, next) => {
  try {
    const [result] = await getPool().execute(
      'UPDATE patients SET deleted_at = NOW() WHERE id = ? AND deleted_at IS NULL',
      [req.params.id],
    );
    if (result.affectedRows === 0) {
      return res.status(404).json({ error: 'Patient not found' });
    }
    return res.status(204).end();
  } catch (error) {
    return next(error);
  }
});

function validatePatient(body, required) {
  if (!body || typeof body !== 'object' || Array.isArray(body)) {
    return 'Request body must be an object';
  }
  if (required) {
    if (typeof body.name !== 'string' || body.name.trim().length < 2 || body.name.trim().length > 100) {
      return 'Name must be between 2 and 100 characters';
    }
    if (typeof body.phone !== 'string' || !body.phone.trim() || body.phone.trim().length > 20) {
      return 'Phone is required and must be at most 20 characters';
    }
    if (body.email && (typeof body.email !== 'string'
        || body.email.length > 150
        || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(body.email))) {
      return 'Email address is invalid';
    }
    if (!['male', 'female', 'other'].includes(body.gender)) {
      return 'Gender must be male, female, or other';
    }
    if (!isDate(body.date_of_birth)) {
      return 'Date of birth must be a valid YYYY-MM-DD date';
    }
    if (!['active', 'inactive', 'deceased'].includes(body.status)) {
      return 'Status must be active, inactive, or deceased';
    }
  }
  return null;
}

function isDate(value) {
  if (typeof value !== 'string' || !/^\d{4}-\d{2}-\d{2}$/.test(value)) {
    return false;
  }
  const date = new Date(`${value}T00:00:00Z`);
  return !Number.isNaN(date.getTime()) && date.toISOString().slice(0, 10) === value;
}

function normalizeValue(value) {
  if (typeof value === 'string') {
    const trimmed = value.trim();
    return trimmed === '' ? null : trimmed;
  }
  return value ?? null;
}

async function nextPatientId(pool) {
  const date = new Intl.DateTimeFormat('sv-SE', { timeZone: 'Africa/Kigali' })
    .format(new Date())
    .replace(/-/g, '');
  const prefix = `PAT-${date}-`;
  const [rows] = await pool.execute(
    'SELECT patient_id FROM patients WHERE patient_id LIKE ? ORDER BY id DESC LIMIT 1',
    [`${prefix}%`],
  );
  const sequence = rows[0] ? Number.parseInt(rows[0].patient_id.slice(-4), 10) + 1 : 1;
  if (sequence > 9999) {
    throw new Error('Daily patient ID sequence has been exhausted');
  }
  return `${prefix}${String(sequence).padStart(4, '0')}`;
}

function insertFields(pool, table, fields) {
  const columns = Object.keys(fields);
  const placeholders = columns.map(() => '?').join(', ');
  const sql = `INSERT INTO ${table} (${columns.join(', ')}) VALUES (${placeholders})`;
  return pool.execute(sql, Object.values(fields));
}

function updateFields(pool, table, fields, id) {
  const assignments = Object.keys(fields).map((field) => `${field} = ?`).join(', ');
  return pool.execute(`UPDATE ${table} SET ${assignments} WHERE id = ?`, [...Object.values(fields), id]);
}

async function cleanupUploadedPhoto(photo) {
  if (!photo) return;
  try {
    await removeUploadedImage(photo);
  } catch (cleanupError) {
    console.error('Could not remove uploaded patient image:', cleanupError);
  }
}

async function cleanupPreviousPhoto(photo) {
  try {
    await removeUploadedImage(photo);
  } catch (cleanupError) {
    console.error('Could not remove previous patient image:', cleanupError);
  }
}

module.exports = router;
