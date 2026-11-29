const express = require('express');
const { getPool } = require('../config/database');
const { authenticate, authorize } = require('../middleware/auth');

const router = express.Router();
const fields = [
  'visit_date', 'chief_complaint', 'symptoms', 'diagnosis', 'diagnosis_code',
  'treatment', 'clinical_notes', 'vital_signs', 'follow_up_date',
  'follow_up_notes', 'is_confidential',
];

router.use(authenticate, authorize('doctor', 'receptionist'));

router.get('/patient/:patientId', async (req, res, next) => {
  try {
    const doctorId = await ownDoctorId(req.user);
    const values = [req.params.patientId];
    let doctorFilter = '';
    if (doctorId !== null) {
      doctorFilter = ' AND mr.doctor_id = ?';
      values.push(doctorId);
    } else if (req.user.role_slug === 'doctor') {
      return res.json([]);
    }

    const [rows] = await getPool().execute(
      `SELECT mr.*, d.name AS doctor_name
       FROM medical_records mr
       LEFT JOIN doctors d ON d.id = mr.doctor_id
       WHERE mr.patient_id = ? AND mr.deleted_at IS NULL${doctorFilter}
       ORDER BY mr.visit_date DESC`,
      values,
    );
    return res.json(rows);
  } catch (error) {
    return next(error);
  }
});

router.get('/', async (req, res, next) => {
  try {
    const page = Math.max(1, Number.parseInt(req.query.page, 10) || 1);
    const perPage = Math.min(100, Math.max(1, Number.parseInt(req.query.per_page, 10) || 15));
    const filters = ['mr.deleted_at IS NULL'];
    const values = [];
    const search = typeof req.query.search === 'string' ? req.query.search.trim() : '';
    if (search) {
      filters.push('(p.name LIKE ? OR mr.record_no LIKE ? OR mr.diagnosis LIKE ?)');
      const like = `%${search}%`;
      values.push(like, like, like);
    }

    if (req.user.role_slug === 'doctor') {
      const doctorId = await ownDoctorId(req.user);
      if (doctorId === null) {
        return res.json({ data: [], total: 0, current_page: page, per_page: perPage, last_page: 1 });
      }
      filters.push('mr.doctor_id = ?');
      values.push(doctorId);
    } else if (req.query.doctor_id) {
      filters.push('mr.doctor_id = ?');
      values.push(req.query.doctor_id);
    }

    const where = filters.join(' AND ');
    const offset = (page - 1) * perPage;
    const pool = getPool();
    const [data] = await pool.execute(
      `SELECT mr.*, p.name AS patient_name, p.patient_id AS patient_code,
              d.name AS doctor_name
       FROM medical_records mr
       LEFT JOIN patients p ON p.id = mr.patient_id
       LEFT JOIN doctors d ON d.id = mr.doctor_id
       WHERE ${where}
       ORDER BY mr.visit_date DESC LIMIT ? OFFSET ?`,
      [...values, perPage, offset],
    );
    const [count] = await pool.execute(
      `SELECT COUNT(*) AS total
       FROM medical_records mr LEFT JOIN patients p ON p.id = mr.patient_id
       WHERE ${where}`,
      values,
    );
    const total = Number(count[0].total);
    return res.json({
      data,
      total,
      current_page: page,
      per_page: perPage,
      last_page: Math.max(1, Math.ceil(total / perPage)),
    });
  } catch (error) {
    return next(error);
  }
});

router.get('/:id', async (req, res, next) => {
  try {
    const record = await findRecord(req.params.id);
    if (!record) {
      return res.status(404).json({ error: 'Medical record not found' });
    }
    if (!(await canAccessRecord(req.user, record))) {
      return res.status(403).json({ error: 'You do not have permission to access this record' });
    }
    const [prescriptions] = await getPool().execute(
      `SELECT pr.*, GROUP_CONCAT(m.name SEPARATOR ', ') AS medicines
       FROM prescriptions pr
       LEFT JOIN prescription_items pi ON pi.prescription_id = pr.id
       LEFT JOIN medicines m ON m.id = pi.medicine_id
       WHERE pr.record_id = ?
       GROUP BY pr.id`,
      [record.id],
    );
    return res.json({ record, prescriptions });
  } catch (error) {
    return next(error);
  }
});

router.post('/', async (req, res, next) => {
  const validationError = validateRecord(req.body, true);
  if (validationError) {
    return res.status(400).json({ error: validationError });
  }

  try {
    const doctorId = await recordDoctorId(req.user, req.body.doctor_id);
    if (doctorId === null) {
      return res.status(403).json({ error: 'No doctor account is linked to this user' });
    }
    const pool = getPool();
    const recordNo = await nextRecordNumber(pool);
    const values = {
      record_no: recordNo,
      patient_id: req.body.patient_id,
      doctor_id: doctorId,
      appointment_id: req.body.appointment_id || null,
      visit_date: req.body.visit_date,
      chief_complaint: req.body.chief_complaint || null,
      symptoms: req.body.symptoms || null,
      diagnosis: req.body.diagnosis.trim(),
      diagnosis_code: req.body.diagnosis_code || null,
      treatment: req.body.treatment || null,
      clinical_notes: req.body.clinical_notes || null,
      vital_signs: validVitals(req.body.vital_signs) ? JSON.stringify(req.body.vital_signs) : null,
      follow_up_date: req.body.follow_up_date || null,
      follow_up_notes: req.body.follow_up_notes || null,
      is_confidential: isTruthy(req.body.is_confidential) ? 1 : 0,
      created_by: req.user.id,
    };
    const columns = Object.keys(values);
    const [result] = await pool.execute(
      `INSERT INTO medical_records (${columns.join(', ')}) VALUES (${columns.map(() => '?').join(', ')})`,
      Object.values(values),
    );
    return res.status(201).json({ record: await findRecord(result.insertId) });
  } catch (error) {
    return next(error);
  }
});

router.put('/:id', async (req, res, next) => {
  const validationError = validateRecord(req.body, false);
  if (validationError) {
    return res.status(400).json({ error: validationError });
  }
  try {
    const record = await findRecord(req.params.id);
    if (!record) {
      return res.status(404).json({ error: 'Medical record not found' });
    }
    if (!(await canAccessRecord(req.user, record))) {
      return res.status(403).json({ error: 'You do not have permission to update this record' });
    }

    const values = Object.fromEntries(fields.map((field) => [
      field,
      field === 'vital_signs'
        ? (validVitals(req.body.vital_signs) ? JSON.stringify(req.body.vital_signs) : null)
        : (field === 'is_confidential' ? (isTruthy(req.body[field]) ? 1 : 0) : (req.body[field] || null)),
    ]));
    if (typeof req.body.diagnosis !== 'string' || req.body.diagnosis.trim().length < 3) {
      return res.status(400).json({ error: 'Diagnosis must be at least 3 characters' });
    }
    values.diagnosis = req.body.diagnosis.trim();
    const assignments = Object.keys(values).map((field) => `${field} = ?`).join(', ');
    await getPool().execute(
      `UPDATE medical_records SET ${assignments} WHERE id = ? AND deleted_at IS NULL`,
      [...Object.values(values), req.params.id],
    );
    return res.json({ record: await findRecord(req.params.id) });
  } catch (error) {
    return next(error);
  }
});

async function findRecord(id) {
  const [rows] = await getPool().execute(
    `SELECT mr.*, p.name AS patient_name, p.patient_id AS patient_code,
            p.date_of_birth AS patient_dob, p.gender AS patient_gender,
            p.blood_group, p.allergies, d.name AS doctor_name, d.specialization
     FROM medical_records mr
     LEFT JOIN patients p ON p.id = mr.patient_id
     LEFT JOIN doctors d ON d.id = mr.doctor_id
     WHERE mr.id = ? AND mr.deleted_at IS NULL LIMIT 1`,
    [id],
  );
  return rows[0] || null;
}

async function ownDoctorId(user) {
  if (user.role_slug !== 'doctor') {
    return null;
  }
  const [rows] = await getPool().execute(
    'SELECT id FROM doctors WHERE user_id = ? AND deleted_at IS NULL LIMIT 1',
    [user.id],
  );
  return rows[0] ? rows[0].id : null;
}

async function recordDoctorId(user, requestedDoctorId) {
  if (user.role_slug !== 'doctor') {
    return requestedDoctorId;
  }
  const doctorId = await ownDoctorId(user);
  return doctorId !== null && Number(doctorId) === Number(requestedDoctorId) ? doctorId : null;
}

async function canAccessRecord(user, record) {
  if (user.role_slug !== 'doctor') {
    return true;
  }
  const doctorId = await ownDoctorId(user);
  return doctorId !== null && Number(doctorId) === Number(record.doctor_id);
}

async function nextRecordNumber(pool) {
  const date = new Intl.DateTimeFormat('sv-SE', { timeZone: 'Africa/Kigali' })
    .format(new Date())
    .replace(/-/g, '');
  const prefix = `REC-${date}-`;
  const [rows] = await pool.execute(
    'SELECT record_no FROM medical_records WHERE record_no LIKE ? ORDER BY id DESC LIMIT 1',
    [`${prefix}%`],
  );
  const sequence = rows[0] ? Number.parseInt(rows[0].record_no.slice(-4), 10) + 1 : 1;
  if (sequence > 9999) {
    throw new Error('Daily medical record sequence has been exhausted');
  }
  return `${prefix}${String(sequence).padStart(4, '0')}`;
}

function validateRecord(body, creating) {
  if (!body || typeof body !== 'object' || Array.isArray(body)) {
    return 'Request body must be an object';
  }
  if (creating) {
    if (!Number.isInteger(Number(body.patient_id)) || Number(body.patient_id) < 1) {
      return 'A valid patient is required';
    }
    if (!Number.isInteger(Number(body.doctor_id)) || Number(body.doctor_id) < 1) {
      return 'A valid doctor is required';
    }
  }
  if (!isDate(body.visit_date)) {
    return 'A valid visit date is required';
  }
  if (typeof body.diagnosis !== 'string' || body.diagnosis.trim().length < 3) {
    return 'Diagnosis must be at least 3 characters';
  }
  if (body.follow_up_date && !isDate(body.follow_up_date)) {
    return 'Follow-up date must be a valid YYYY-MM-DD date';
  }
  if (body.vital_signs !== undefined && body.vital_signs !== null && !validVitals(body.vital_signs)) {
    return 'Vital signs must be an object';
  }
  return null;
}

function validVitals(value) {
  return value && typeof value === 'object' && !Array.isArray(value);
}

function isTruthy(value) {
  return value === true || value === 1 || value === '1';
}

function isDate(value) {
  return typeof value === 'string'
    && /^\d{4}-\d{2}-\d{2}$/.test(value)
    && !Number.isNaN(Date.parse(`${value}T00:00:00Z`))
    && new Date(`${value}T00:00:00Z`).toISOString().slice(0, 10) === value;
}

module.exports = router;
