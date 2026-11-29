const express = require('express');
const { getPool } = require('../config/database');
const { authenticate, authorize } = require('../middleware/auth');

const router = express.Router();
const appointmentTypes = ['consultation', 'follow_up', 'emergency', 'routine_checkup', 'specialist'];

router.use(authenticate);

router.get('/queue', async (req, res, next) => {
  try {
    const doctorId = await ownDoctorId(req.user);
    if (req.user.role_slug === 'doctor' && doctorId === null) {
      return res.json([]);
    }
    const doctorFilter = doctorId === null ? '' : ' AND a.doctor_id = ?';
    const values = doctorId === null ? [] : [doctorId];
    const [rows] = await getPool().execute(
      `SELECT a.*, p.name AS patient_name, p.phone AS patient_phone,
              d.name AS doctor_name, dep.name AS department_name
       FROM appointments a
       LEFT JOIN patients p ON p.id = a.patient_id
       LEFT JOIN doctors d ON d.id = a.doctor_id
       LEFT JOIN departments dep ON dep.id = a.department_id
       WHERE a.appointment_date = CURDATE()
         AND a.status IN ('approved', 'pending') AND a.deleted_at IS NULL${doctorFilter}
       ORDER BY a.appointment_time`,
      values,
    );
    return res.json(rows);
  } catch (error) {
    return next(error);
  }
});

router.get('/calendar', async (req, res, next) => {
  try {
    const { start, end } = req.query;
    if (!isDate(start) || !isDate(end) || start > end) {
      return res.status(400).json({ error: 'Valid start and end dates are required' });
    }

    const doctorId = await ownDoctorId(req.user);
    if (req.user.role_slug === 'doctor' && doctorId === null) {
      return res.json([]);
    }
    const conditions = ['a.appointment_date BETWEEN ? AND ?', 'a.deleted_at IS NULL'];
    const values = [start, end];
    if (doctorId !== null) {
      conditions.push('a.doctor_id = ?');
      values.push(doctorId);
    }
    const [rows] = await getPool().execute(
      `SELECT a.id, a.reference_no, a.appointment_date, a.appointment_time,
              a.status, a.type, p.name AS patient_name, d.name AS doctor_name
       FROM appointments a
       LEFT JOIN patients p ON p.id = a.patient_id
       LEFT JOIN doctors d ON d.id = a.doctor_id
       WHERE ${conditions.join(' AND ')}
       ORDER BY a.appointment_date, a.appointment_time`,
      values,
    );
    return res.json(rows);
  } catch (error) {
    return next(error);
  }
});

router.get('/slots', async (req, res, next) => {
  const { doctor_id: doctorId, date } = req.query;
  if (!doctorId || !isDate(date)) {
    return res.status(400).json({ error: 'Doctor and valid date are required' });
  }
  try {
    const dayOfWeek = new Date(`${date}T00:00:00Z`).getUTCDay();
    const pool = getPool();
    const [schedules] = await pool.execute(
      `SELECT start_time, end_time, slot_minutes
       FROM doctor_schedules
       WHERE doctor_id = ? AND day_of_week = ? AND is_available = 1`,
      [doctorId, dayOfWeek],
    );
    if (!schedules[0]) {
      return res.json([]);
    }
    const [bookedRows] = await pool.execute(
      `SELECT TIME_FORMAT(appointment_time, '%H:%i:%s') AS appointment_time
       FROM appointments
       WHERE doctor_id = ? AND appointment_date = ?
         AND status NOT IN ('cancelled', 'rejected') AND deleted_at IS NULL`,
      [doctorId, date],
    );
    const booked = new Set(bookedRows.map((row) => row.appointment_time));
    const slots = [];
    for (let minute = toMinutes(schedules[0].start_time);
      minute < toMinutes(schedules[0].end_time);
      minute += Math.max(1, Number(schedules[0].slot_minutes))) {
      const hour = Math.floor(minute / 60);
      const part = minute % 60;
      const time = `${String(hour).padStart(2, '0')}:${String(part).padStart(2, '0')}:00`;
      slots.push({
        time,
        label: `${hour % 12 || 12}:${String(part).padStart(2, '0')} ${hour < 12 ? 'AM' : 'PM'}`,
        available: !booked.has(time),
      });
    }
    return res.json(slots);
  } catch (error) {
    return next(error);
  }
});

router.get('/', async (req, res, next) => {
  try {
    const page = Math.max(1, Number.parseInt(req.query.page, 10) || 1);
    const perPage = Math.min(100, Math.max(1, Number.parseInt(req.query.per_page, 10) || 15));
    const filters = ['a.deleted_at IS NULL'];
    const values = [];
    for (const field of ['status', 'doctor_id', 'type']) {
      if (req.query[field]) {
        filters.push(`a.${field} = ?`);
        values.push(req.query[field]);
      }
    }
    if (req.query.date_from) {
      filters.push('a.appointment_date >= ?');
      values.push(req.query.date_from);
    }
    if (req.query.date_to) {
      filters.push('a.appointment_date <= ?');
      values.push(req.query.date_to);
    }
    const search = typeof req.query.search === 'string' ? req.query.search.trim() : '';
    if (search) {
      filters.push('(p.name LIKE ? OR a.reference_no LIKE ? OR d.name LIKE ?)');
      const like = `%${search}%`;
      values.push(like, like, like);
    }

    const doctorId = await ownDoctorId(req.user);
    if (doctorId !== null) {
      filters.push('a.doctor_id = ?');
      values.push(doctorId);
    } else if (req.user.role_slug === 'doctor') {
      return res.json({ data: [], total: 0, per_page: perPage, current_page: page, last_page: 1 });
    }

    const where = filters.join(' AND ');
    const offset = (page - 1) * perPage;
    const pool = getPool();
    const [data] = await pool.execute(
      `SELECT a.*, p.name AS patient_name, p.phone AS patient_phone,
              p.patient_id AS patient_code, d.name AS doctor_name,
              dep.name AS department_name
       FROM appointments a
       LEFT JOIN patients p ON p.id = a.patient_id
       LEFT JOIN doctors d ON d.id = a.doctor_id
       LEFT JOIN departments dep ON dep.id = a.department_id
       WHERE ${where}
       ORDER BY a.appointment_date DESC, a.appointment_time DESC
       LIMIT ? OFFSET ?`,
      [...values, perPage, offset],
    );
    const [count] = await pool.execute(
      `SELECT COUNT(*) AS total
       FROM appointments a
       LEFT JOIN patients p ON p.id = a.patient_id
       LEFT JOIN doctors d ON d.id = a.doctor_id
       WHERE ${where}`,
      values,
    );
    const total = Number(count[0].total);
    return res.json({
      data,
      total,
      per_page: perPage,
      current_page: page,
      last_page: Math.max(1, Math.ceil(total / perPage)),
    });
  } catch (error) {
    return next(error);
  }
});

router.get('/:id', async (req, res, next) => {
  try {
    const appointment = await findAppointment(req.params.id);
    if (!appointment) {
      return res.status(404).json({ error: 'Appointment not found' });
    }
    if (!(await canAccessAppointment(req.user, appointment))) {
      return res.status(403).json({ error: 'You do not have permission to access this appointment' });
    }
    return res.json({ appointment });
  } catch (error) {
    return next(error);
  }
});

router.post('/', async (req, res, next) => {
  const validationError = validateAppointment(req.body);
  if (validationError) {
    return res.status(400).json({ error: validationError });
  }

  let connection;
  try {
    connection = await getPool().getConnection();
    await connection.beginTransaction();
    const [doctors] = await connection.execute(
      'SELECT id, department_id FROM doctors WHERE id = ? AND status = ? AND deleted_at IS NULL FOR UPDATE',
      [req.body.doctor_id, 'active'],
    );
    if (!doctors[0]) {
      await connection.rollback();
      return res.status(400).json({ error: 'Selected doctor is unavailable' });
    }
    if (await hasConflict(connection, req.body.doctor_id, req.body.appointment_date, req.body.appointment_time)) {
      await connection.rollback();
      return res.status(409).json({ error: 'This time slot is already booked for the selected doctor' });
    }
    const reference = await nextReference(connection);
    const [result] = await connection.execute(
      `INSERT INTO appointments
        (reference_no, patient_id, doctor_id, department_id, appointment_date,
         appointment_time, duration_minutes, type, reason, notes, booked_by, status)
       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')`,
      [
        reference,
        req.body.patient_id,
        req.body.doctor_id,
        req.body.department_id || doctors[0].department_id || null,
        req.body.appointment_date,
        req.body.appointment_time,
        Number(req.body.duration_minutes || 30),
        req.body.type,
        req.body.reason || null,
        req.body.notes || null,
        req.user.id,
      ],
    );
    await connection.commit();
    const appointment = await findAppointment(result.insertId);
    return res.status(201).json({ appointment });
  } catch (error) {
    if (connection) {
      try {
        await connection.rollback();
      } catch (rollbackError) {
        console.error('Failed to roll back appointment transaction:', rollbackError);
      }
    }
    return next(error);
  } finally {
    if (connection) {
      connection.release();
    }
  }
});

router.put('/:id', async (req, res, next) => {
  const validationError = validateAppointment(req.body);
  if (validationError) {
    return res.status(400).json({ error: validationError });
  }

  let connection;
  try {
    connection = await getPool().getConnection();
    await connection.beginTransaction();
    const [currentRows] = await connection.execute(
      'SELECT * FROM appointments WHERE id = ? AND deleted_at IS NULL FOR UPDATE',
      [req.params.id],
    );
    const current = currentRows[0];
    if (!current) {
      await connection.rollback();
      return res.status(404).json({ error: 'Appointment not found' });
    }
    if (!(await canAccessAppointment(req.user, current))) {
      await connection.rollback();
      return res.status(403).json({ error: 'You do not have permission to update this appointment' });
    }
    await connection.execute('SELECT id FROM doctors WHERE id = ? FOR UPDATE', [req.body.doctor_id]);
    if (await hasConflict(
      connection,
      req.body.doctor_id,
      req.body.appointment_date,
      req.body.appointment_time,
      req.params.id,
    )) {
      await connection.rollback();
      return res.status(409).json({ error: 'This time slot is already booked' });
    }
    await connection.execute(
      `UPDATE appointments
       SET patient_id = ?, doctor_id = ?, department_id = ?, appointment_date = ?,
           appointment_time = ?, duration_minutes = ?, type = ?, reason = ?, notes = ?
       WHERE id = ?`,
      [
        req.body.patient_id,
        req.body.doctor_id,
        req.body.department_id || null,
        req.body.appointment_date,
        req.body.appointment_time,
        Number(req.body.duration_minutes || 30),
        req.body.type,
        req.body.reason || null,
        req.body.notes || null,
        req.params.id,
      ],
    );
    await connection.commit();
    return res.json({ appointment: await findAppointment(req.params.id) });
  } catch (error) {
    if (connection) {
      try {
        await connection.rollback();
      } catch (rollbackError) {
        console.error('Failed to roll back appointment update:', rollbackError);
      }
    }
    return next(error);
  } finally {
    if (connection) {
      connection.release();
    }
  }
});

router.post('/:id/:action(approve|reject|cancel|complete)', async (req, res, next) => {
  try {
    const appointment = await findAppointment(req.params.id);
    if (!appointment) {
      return res.status(404).json({ error: 'Appointment not found' });
    }
    if (!(await canAccessAppointment(req.user, appointment))) {
      return res.status(403).json({ error: 'You do not have permission to change this appointment' });
    }

    const transitions = {
      approve: { from: ['pending'], to: 'approved', sql: 'approved_by = ?, approved_at = NOW()', values: [req.user.id] },
      reject: { from: ['pending'], to: 'rejected', sql: 'rejection_reason = ?', values: [req.body.reason || null] },
      cancel: { from: ['pending', 'approved'], to: 'cancelled', sql: 'cancellation_reason = ?', values: [req.body.reason || null] },
      complete: { from: ['approved'], to: 'completed', sql: 'completed_at = NOW()', values: [] },
    };
    const transition = transitions[req.params.action];
    if (!transition.from.includes(appointment.status)) {
      return res.status(409).json({ error: `Cannot ${req.params.action} an appointment with status ${appointment.status}` });
    }

    const [result] = await getPool().execute(
      `UPDATE appointments SET status = ?, ${transition.sql}, updated_at = NOW()
       WHERE id = ? AND deleted_at IS NULL AND status IN (${transition.from.map(() => '?').join(', ')})`,
      [transition.to, ...transition.values, req.params.id, ...transition.from],
    );
    if (result.affectedRows !== 1) {
      return res.status(409).json({ error: `Cannot ${req.params.action} this appointment in its current state` });
    }
    return res.json({ appointment: await findAppointment(req.params.id) });
  } catch (error) {
    return next(error);
  }
});

router.delete('/:id', authorize('receptionist'), async (req, res, next) => {
  try {
    const [result] = await getPool().execute(
      'UPDATE appointments SET deleted_at = NOW() WHERE id = ? AND deleted_at IS NULL',
      [req.params.id],
    );
    if (result.affectedRows === 0) {
      return res.status(404).json({ error: 'Appointment not found' });
    }
    return res.status(204).end();
  } catch (error) {
    return next(error);
  }
});

async function findAppointment(id) {
  const [rows] = await getPool().execute(
    `SELECT a.*, p.name AS patient_name, p.phone AS patient_phone,
            p.patient_id AS patient_code, p.date_of_birth AS patient_dob,
            p.gender AS patient_gender, d.name AS doctor_name,
            d.specialization, d.consultation_fee, dep.name AS department_name,
            u.name AS booked_by_name
     FROM appointments a
     LEFT JOIN patients p ON p.id = a.patient_id
     LEFT JOIN doctors d ON d.id = a.doctor_id
     LEFT JOIN departments dep ON dep.id = a.department_id
     LEFT JOIN users u ON u.id = a.booked_by
     WHERE a.id = ? AND a.deleted_at IS NULL LIMIT 1`,
    [id],
  );
  return rows[0] || null;
}

async function ownDoctorId(user) {
  if (user.role_slug !== 'doctor') {
    return null;
  }
  const [rows] = await getPool().execute('SELECT id FROM doctors WHERE user_id = ? AND deleted_at IS NULL LIMIT 1', [user.id]);
  return rows[0] ? rows[0].id : null;
}

async function canAccessAppointment(user, appointment) {
  const doctorId = await ownDoctorId(user);
  return doctorId === null ? user.role_slug !== 'doctor' : Number(doctorId) === Number(appointment.doctor_id);
}

async function hasConflict(connection, doctorId, date, time, ignoreId = null) {
  const normalized = `${time.slice(0, 5)}:00`;
  const values = [doctorId, date, normalized];
  let ignore = '';
  if (ignoreId !== null) {
    ignore = ' AND id != ?';
    values.push(ignoreId);
  }
  const [rows] = await connection.execute(
    `SELECT COUNT(*) AS total FROM appointments
     WHERE doctor_id = ? AND appointment_date = ? AND appointment_time = ?
       AND status NOT IN ('cancelled', 'rejected') AND deleted_at IS NULL${ignore}`,
    values,
  );
  return Number(rows[0].total) > 0;
}

async function nextReference(connection) {
  const date = new Intl.DateTimeFormat('sv-SE', { timeZone: 'Africa/Kigali' }).format(new Date()).replace(/-/g, '');
  const prefix = `APT-${date}-`;
  const [rows] = await connection.execute(
    'SELECT reference_no FROM appointments WHERE reference_no LIKE ? ORDER BY id DESC LIMIT 1',
    [`${prefix}%`],
  );
  const sequence = rows[0] ? Number.parseInt(rows[0].reference_no.slice(-4), 10) + 1 : 1;
  if (sequence > 9999) {
    throw new Error('Daily appointment reference sequence has been exhausted');
  }
  return `${prefix}${String(sequence).padStart(4, '0')}`;
}

function validateAppointment(body) {
  if (!body || !Number.isInteger(Number(body.patient_id)) || Number(body.patient_id) < 1
      || !Number.isInteger(Number(body.doctor_id)) || Number(body.doctor_id) < 1) {
    return 'A valid patient and doctor are required';
  }
  if (!isDate(body.appointment_date)) {
    return 'A valid appointment date is required';
  }
  if (!isTime(body.appointment_time)) {
    return 'A valid appointment time is required';
  }
  if (!appointmentTypes.includes(body.type)) {
    return 'Appointment type is invalid';
  }
  const duration = Number(body.duration_minutes || 30);
  if (!Number.isInteger(duration) || duration < 1 || duration > 240) {
    return 'Duration must be between 1 and 240 minutes';
  }
  return null;
}

function isDate(value) {
  return typeof value === 'string'
    && /^\d{4}-\d{2}-\d{2}$/.test(value)
    && !Number.isNaN(Date.parse(`${value}T00:00:00Z`))
    && new Date(`${value}T00:00:00Z`).toISOString().slice(0, 10) === value;
}

function isTime(value) {
  return typeof value === 'string' && /^([01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/.test(value);
}

function toMinutes(value) {
  const [hours, minutes] = String(value).split(':').map(Number);
  return hours * 60 + minutes;
}

module.exports = router;
