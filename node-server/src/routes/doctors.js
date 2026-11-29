const express = require('express');
const { getPool } = require('../config/database');
const { authenticate, authorize } = require('../middleware/auth');
const { createImageUpload, removeUploadedImage } = require('../services/uploads');

const router = express.Router();
const uploadDoctorPhoto = createImageUpload('doctors', 5 * 1024 * 1024, 'photo');
const doctorFields = [
  'user_id', 'department_id', 'name', 'email', 'phone', 'gender', 'date_of_birth',
  'specialization', 'qualification', 'experience_years', 'bio', 'consultation_fee',
  'address', 'status',
];

router.get('/lookup', authenticate, async (req, res, next) => {
  try {
    if (req.user.role_slug === 'doctor') {
      const [ownDoctors] = await getPool().execute(
        `SELECT id, name, specialization, consultation_fee
         FROM doctors
         WHERE user_id = ? AND status = 'active' AND deleted_at IS NULL
         LIMIT 1`,
        [req.user.id],
      );
      return res.json(ownDoctors);
    }

    const [rows] = await getPool().execute(
      `SELECT id, name, specialization, consultation_fee
       FROM doctors
       WHERE status = 'active' AND deleted_at IS NULL
       ORDER BY name
       LIMIT 100`,
    );
    return res.json(rows);
  } catch (error) {
    return next(error);
  }
});

router.use(authenticate, authorize('receptionist'));

router.get('/departments', async (req, res, next) => {
  try {
    const [rows] = await getPool().execute(
      "SELECT id, name, description FROM departments WHERE status = 'active' ORDER BY name",
    );
    return res.json(rows);
  } catch (error) {
    return next(error);
  }
});

router.get('/available-users', authorize('admin'), async (req, res, next) => {
  const rawDoctorId = req.query.doctor_id;
  const doctorId = rawDoctorId === undefined ? null : Number(rawDoctorId);
  if (rawDoctorId !== undefined
      && (!/^[1-9]\d*$/.test(String(rawDoctorId)) || !Number.isSafeInteger(doctorId))) {
    return res.status(400).json({ error: 'Invalid doctor ID' });
  }

  try {
    const [rows] = await getPool().execute(
      `SELECT u.id, u.name, u.email, u.status
       FROM users u
       JOIN roles r ON r.id = u.role_id
       WHERE r.slug = 'doctor' AND u.deleted_at IS NULL
         AND (u.status = 'active' OR EXISTS (
           SELECT 1 FROM doctors current_doctor
           WHERE current_doctor.user_id = u.id AND current_doctor.id = ?
             AND current_doctor.deleted_at IS NULL
         ))
         AND NOT EXISTS (
           SELECT 1 FROM doctors linked_doctor
           WHERE linked_doctor.user_id = u.id AND linked_doctor.deleted_at IS NULL
             AND (? IS NULL OR linked_doctor.id <> ?)
         )
       ORDER BY u.name`,
      [doctorId, doctorId, doctorId],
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
    const filters = [];
    const values = [];
    const search = typeof req.query.search === 'string' ? req.query.search.trim() : '';

    if (search) {
      filters.push('(d.name LIKE ? OR d.email LIKE ? OR d.doctor_id LIKE ? OR d.specialization LIKE ?)');
      const like = `%${search}%`;
      values.push(like, like, like, like);
    }
    if (req.query.department_id) {
      filters.push('d.department_id = ?');
      values.push(req.query.department_id);
    }
    if (req.query.status) {
      filters.push('d.status = ?');
      values.push(req.query.status);
    }
    const where = `d.deleted_at IS NULL${filters.length ? ` AND ${filters.join(' AND ')}` : ''}`;
    const offset = (page - 1) * perPage;
    const pool = getPool();
    const [data] = await pool.execute(
      `SELECT d.*, dep.name AS department_name
       FROM doctors d LEFT JOIN departments dep ON dep.id = d.department_id
       WHERE ${where} ORDER BY d.created_at DESC LIMIT ? OFFSET ?`,
      [...values, perPage, offset],
    );
    const [count] = await pool.execute(
      `SELECT COUNT(*) AS total FROM doctors d WHERE ${where}`,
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

router.get('/:id/slots', async (req, res, next) => {
  try {
    const date = req.query.date;
    if (!isDate(date)) {
      return res.status(400).json({ error: 'A valid date in YYYY-MM-DD format is required' });
    }

    const dayOfWeek = new Date(`${date}T00:00:00Z`).getUTCDay();
    const pool = getPool();
    const [schedules] = await pool.execute(
      `SELECT start_time, end_time, slot_minutes
       FROM doctor_schedules
       WHERE doctor_id = ? AND day_of_week = ? AND is_available = 1`,
      [req.params.id, dayOfWeek],
    );
    if (!schedules[0]) {
      return res.json([]);
    }

    const [bookedRows] = await pool.execute(
      `SELECT TIME_FORMAT(appointment_time, '%H:%i:%s') AS appointment_time
       FROM appointments
       WHERE doctor_id = ? AND appointment_date = ?
         AND status NOT IN ('cancelled', 'rejected') AND deleted_at IS NULL`,
      [req.params.id, date],
    );
    const booked = new Set(bookedRows.map((row) => row.appointment_time));
    const schedule = schedules[0];
    const start = toMinutes(schedule.start_time);
    const end = toMinutes(schedule.end_time);
    const step = Math.max(1, Number(schedule.slot_minutes));
    const slots = [];

    for (let minute = start; minute < end; minute += step) {
      const hour = Math.floor(minute / 60);
      const minutePart = minute % 60;
      const value = `${String(hour).padStart(2, '0')}:${String(minutePart).padStart(2, '0')}:00`;
      const suffix = hour < 12 ? 'AM' : 'PM';
      const displayHour = hour % 12 || 12;
      slots.push({
        time: value,
        label: `${displayHour}:${String(minutePart).padStart(2, '0')} ${suffix}`,
        available: !booked.has(value),
      });
    }
    return res.json(slots);
  } catch (error) {
    return next(error);
  }
});

router.get('/:id/schedule', async (req, res, next) => {
  try {
    const [rows] = await getPool().execute(
      'SELECT * FROM doctor_schedules WHERE doctor_id = ? ORDER BY day_of_week',
      [req.params.id],
    );
    return res.json(rows);
  } catch (error) {
    return next(error);
  }
});

router.put('/:id/schedule', authorize('receptionist'), async (req, res, next) => {
  const schedules = req.body.schedules;
  if (!Array.isArray(schedules)
      || new Set(schedules.map((schedule) => Number(schedule?.day_of_week))).size !== schedules.length
      || schedules.some((schedule) => !isValidSchedule(schedule))) {
    return res.status(400).json({ error: 'Schedules must contain valid weekdays and time ranges' });
  }

  let connection;
  try {
    connection = await getPool().getConnection();
    await connection.beginTransaction();
    const [doctors] = await connection.execute(
      'SELECT id FROM doctors WHERE id = ? AND deleted_at IS NULL FOR UPDATE',
      [req.params.id],
    );
    if (!doctors[0]) {
      await connection.rollback();
      return res.status(404).json({ error: 'Doctor not found' });
    }

    await connection.execute('DELETE FROM doctor_schedules WHERE doctor_id = ?', [req.params.id]);
    for (const schedule of schedules) {
      if (!isAvailable(schedule.is_available)) {
        continue;
      }
      await connection.execute(
        `INSERT INTO doctor_schedules
          (doctor_id, day_of_week, start_time, end_time, slot_minutes, max_patients, is_available)
         VALUES (?, ?, ?, ?, ?, ?, 1)`,
        [
          req.params.id,
          schedule.day_of_week,
          schedule.start_time,
          schedule.end_time,
          schedule.slot_minutes ?? 30,
          schedule.max_patients ?? 10,
        ],
      );
    }
    await connection.commit();
    return res.json({ schedules });
  } catch (error) {
    if (connection) {
      try {
        await connection.rollback();
      } catch (rollbackError) {
        console.error('Failed to roll back doctor schedule update:', rollbackError);
      }
    }
    return next(error);
  } finally {
    if (connection) {
      connection.release();
    }
  }
});

router.get('/:id', async (req, res, next) => {
  try {
    const pool = getPool();
    const [rows] = await pool.execute(
      `SELECT d.*, dep.name AS department_name
       FROM doctors d LEFT JOIN departments dep ON dep.id = d.department_id
       WHERE d.id = ? AND d.deleted_at IS NULL LIMIT 1`,
      [req.params.id],
    );
    if (!rows[0]) {
      return res.status(404).json({ error: 'Doctor not found' });
    }
    const [schedule] = await pool.execute(
      'SELECT * FROM doctor_schedules WHERE doctor_id = ? ORDER BY day_of_week',
      [req.params.id],
    );
    const [counts] = await pool.execute(
      'SELECT COUNT(*) AS total FROM appointments WHERE doctor_id = ? AND deleted_at IS NULL',
      [req.params.id],
    );
    return res.json({ doctor: rows[0], schedule, appointmentCount: Number(counts[0].total) });
  } catch (error) {
    return next(error);
  }
});

router.post('/', uploadDoctorPhoto, async (req, res, next) => saveDoctor(req, res, next, false));
router.put('/:id', uploadDoctorPhoto, async (req, res, next) => saveDoctor(req, res, next, true));

async function saveDoctor(req, res, next, update) {
  if (!validDoctor(req.body)) {
    await cleanupUploadedPhoto(req.uploadedPhoto);
    return res.status(400).json({
      error: 'Name, specialization, valid gender, fee, and doctor status are required',
    });
  }

  let photoSaved = false;
  let previousPhoto = null;
  let existingDoctor = null;
  try {
    const pool = getPool();
    if (update) {
      const [existingRows] = await pool.execute(
        'SELECT id, photo, user_id FROM doctors WHERE id = ? AND deleted_at IS NULL LIMIT 1',
        [req.params.id],
      );
      if (!existingRows[0]) {
        await cleanupUploadedPhoto(req.uploadedPhoto);
        return res.status(404).json({ error: 'Doctor not found' });
      }
      existingDoctor = existingRows[0];
      previousPhoto = existingDoctor.photo;
    }

    const fields = Object.fromEntries(doctorFields.map((field) => [
      field,
      typeof req.body[field] === 'string' && req.body[field].trim() === ''
        ? null
        : (req.body[field] ?? null),
    ]));
    const userIdProvided = Object.prototype.hasOwnProperty.call(req.body || {}, 'user_id');
    if (req.user.role_slug !== 'admin') {
      const requestedUserId = fields.user_id === null ? null : Number(fields.user_id);
      const existingUserId = existingDoctor?.user_id === null || existingDoctor?.user_id === undefined
        ? null
        : Number(existingDoctor.user_id);
      if ((!update && requestedUserId !== null)
          || (update && userIdProvided && requestedUserId !== existingUserId)) {
        await cleanupUploadedPhoto(req.uploadedPhoto);
        return res.status(403).json({ error: 'Only administrators can link doctor login accounts' });
      }
      fields.user_id = update ? existingDoctor.user_id : null;
    }
    const keepsExistingUser = update
      && fields.user_id !== null
      && Number(fields.user_id) === Number(existingDoctor.user_id);
    if (fields.user_id !== null && !keepsExistingUser) {
      const currentDoctorId = update ? Number(req.params.id) : null;
      const [users] = await pool.execute(
        `SELECT u.id FROM users u
         JOIN roles r ON r.id = u.role_id
         WHERE u.id = ? AND u.status = 'active' AND u.deleted_at IS NULL
           AND r.slug = 'doctor'
           AND NOT EXISTS (
             SELECT 1 FROM doctors linked_doctor
             WHERE linked_doctor.user_id = u.id AND linked_doctor.deleted_at IS NULL
               AND (? IS NULL OR linked_doctor.id <> ?)
           )
         LIMIT 1`,
        [Number(fields.user_id), currentDoctorId, currentDoctorId],
      );
      if (users.length === 0) {
        await cleanupUploadedPhoto(req.uploadedPhoto);
        return res.status(400).json({
          error: 'Select an active doctor account that is not linked to another doctor',
        });
      }
    }
    fields.experience_years = Number(fields.experience_years || 0);
    fields.consultation_fee = Number(fields.consultation_fee);
    if (req.uploadedPhoto) fields.photo = req.uploadedPhoto;
    if (update) {
      const fieldsToUpdate = req.uploadedPhoto ? [...doctorFields, 'photo'] : doctorFields;
      const assignments = fieldsToUpdate.map((field) => `${field} = ?`).join(', ');
      await pool.execute(
        `UPDATE doctors SET ${assignments} WHERE id = ?`,
        [...fieldsToUpdate.map((field) => fields[field]), req.params.id],
      );
      photoSaved = Boolean(req.uploadedPhoto);
      const [rows] = await pool.execute(
        'SELECT * FROM doctors WHERE id = ? AND deleted_at IS NULL',
        [req.params.id],
      );
      if (req.uploadedPhoto && previousPhoto) {
        await cleanupPreviousPhoto(previousPhoto);
      }
      return res.json({ doctor: rows[0] });
    }

    const [lastDoctors] = await pool.execute(
      "SELECT doctor_id FROM doctors WHERE doctor_id REGEXP '^DOC-[0-9]+$' ORDER BY id DESC LIMIT 1",
    );
    fields.doctor_id = `DOC-${String(lastDoctors[0] ? Number(lastDoctors[0].doctor_id.slice(4)) + 1 : 1).padStart(3, '0')}`;
    const columns = [...doctorFields, ...(req.uploadedPhoto ? ['photo'] : []), 'doctor_id'];
    const placeholders = columns.map(() => '?').join(', ');
    const [result] = await pool.execute(
      `INSERT INTO doctors (${columns.join(', ')}) VALUES (${placeholders})`,
      columns.map((field) => fields[field]),
    );
    photoSaved = Boolean(req.uploadedPhoto);
    const [rows] = await pool.execute('SELECT * FROM doctors WHERE id = ?', [result.insertId]);
    return res.status(201).json({ doctor: rows[0] });
  } catch (error) {
    if (!photoSaved) await cleanupUploadedPhoto(req.uploadedPhoto);
    return next(error);
  }
}

async function cleanupUploadedPhoto(photo) {
  if (!photo) return;
  try {
    await removeUploadedImage(photo);
  } catch (cleanupError) {
    console.error('Could not remove uploaded doctor image:', cleanupError);
  }
}

async function cleanupPreviousPhoto(photo) {
  try {
    await removeUploadedImage(photo);
  } catch (cleanupError) {
    console.error('Could not remove previous doctor image:', cleanupError);
  }
}

router.delete('/:id', async (req, res, next) => {
  try {
    const [result] = await getPool().execute(
      'UPDATE doctors SET deleted_at = NOW() WHERE id = ? AND deleted_at IS NULL',
      [req.params.id],
    );
    if (result.affectedRows === 0) {
      return res.status(404).json({ error: 'Doctor not found' });
    }
    return res.status(204).end();
  } catch (error) {
    return next(error);
  }
});

function validDoctor(body) {
  const departmentIdValid = body && (body.department_id === null || body.department_id === undefined
    || (Number.isInteger(Number(body.department_id)) && Number(body.department_id) > 0));
  const userIdValid = body && (body.user_id === null || body.user_id === undefined
    || (Number.isInteger(Number(body.user_id)) && Number(body.user_id) > 0));
  return body
    && typeof body.name === 'string'
    && body.name.trim().length >= 2
    && body.name.trim().length <= 100
    && ['male', 'female', 'other'].includes(body.gender)
    && typeof body.specialization === 'string'
    && body.specialization.trim().length >= 2
    && body.specialization.trim().length <= 150
    && Number.isFinite(Number(body.consultation_fee))
    && Number(body.consultation_fee) >= 0
    && Number(body.consultation_fee) <= 99999999.99
    && (body.experience_years === undefined
      || (Number.isInteger(Number(body.experience_years))
        && Number(body.experience_years) >= 0
        && Number(body.experience_years) <= 255))
    && (body.email === undefined || body.email === null || body.email === ''
      || (typeof body.email === 'string' && body.email.length <= 150
        && /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(body.email)))
    && (body.phone === undefined || body.phone === null || body.phone === ''
      || (typeof body.phone === 'string' && body.phone.length <= 20))
    && departmentIdValid
    && userIdValid
    && ['active', 'inactive', 'on_leave'].includes(body.status);
}

function isValidSchedule(schedule) {
  const slotMinutes = Number(schedule?.slot_minutes ?? 30);
  const maxPatients = Number(schedule?.max_patients ?? 10);
  return schedule
    && Number.isInteger(Number(schedule.day_of_week))
    && Number(schedule.day_of_week) >= 0
    && Number(schedule.day_of_week) <= 6
    && Number.isInteger(slotMinutes)
    && slotMinutes > 0
    && slotMinutes <= 240
    && Number.isInteger(maxPatients)
    && maxPatients > 0
    && maxPatients <= 255
    && (!isAvailable(schedule.is_available)
      || (isTime(schedule.start_time) && isTime(schedule.end_time)
        && toMinutes(schedule.start_time) < toMinutes(schedule.end_time)));
}

function isAvailable(value) {
  return value !== false && value !== 0 && value !== '0';
}

function isTime(value) {
  return typeof value === 'string' && /^([01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/.test(value);
}

function isDate(value) {
  return typeof value === 'string'
    && /^\d{4}-\d{2}-\d{2}$/.test(value)
    && !Number.isNaN(Date.parse(`${value}T00:00:00Z`))
    && new Date(`${value}T00:00:00Z`).toISOString().slice(0, 10) === value;
}

function toMinutes(value) {
  const [hours, minutes] = String(value).split(':').map(Number);
  return hours * 60 + minutes;
}

module.exports = router;
