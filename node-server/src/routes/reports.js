const express = require('express');
const { getPool } = require('../config/database');
const { authenticate, authorize } = require('../middleware/auth');
const { csvDocument } = require('../services/csv');
const { createTablePdf } = require('../services/pdf');

const router = express.Router();

router.use(authenticate);

router.get('/dashboard', dashboard);
router.get('/dashboard/summary', dashboardSummary);
router.get('/dashboard/charts', dashboardCharts);
router.get('/dashboard/recent', dashboardRecent);

router.get('/', authorize('accountant'), reportsIndex);
router.get('/patients', authorize('accountant'), patientReport);
router.get('/appointments', authorize('accountant'), appointmentReport);
router.get('/doctors', authorize('accountant'), doctorReport);
router.get('/pharmacy', authorize('accountant'), pharmacyReport);
router.get('/billing', authorize('accountant'), billingReport);
router.get('/revenue', authorize('accountant'), revenueReport);
router.get('/export/pdf', authorize('accountant'), exportPdf);
router.get('/export/excel', authorize('accountant'), exportExcel);

async function dashboard(req, res, next) {
  try {
    const role = req.user.role_slug;
    const [stats, charts, recent, alerts] = await Promise.all([
      getDashboardStats(role, req.user.id),
      getDashboardCharts(role),
      getDashboardRecent(role, req.user),
      getDashboardAlerts(role),
    ]);
    return res.json({ pageTitle: 'Dashboard', stats, charts, recent, alerts, role });
  } catch (error) {
    return next(error);
  }
}

async function dashboardSummary(req, res, next) {
  try {
    return res.json({
      pageTitle: 'Dashboard',
      stats: await getDashboardStats(req.user.role_slug, req.user.id),
      role: req.user.role_slug,
    });
  } catch (error) {
    return next(error);
  }
}

async function dashboardCharts(req, res, next) {
  try {
    return res.json({
      pageTitle: 'Dashboard',
      charts: await getDashboardCharts(req.user.role_slug),
      role: req.user.role_slug,
    });
  } catch (error) {
    return next(error);
  }
}

async function dashboardRecent(req, res, next) {
  try {
    return res.json({
      pageTitle: 'Dashboard',
      recent: await getDashboardRecent(req.user.role_slug, req.user),
      alerts: await getDashboardAlerts(req.user.role_slug),
      role: req.user.role_slug,
    });
  } catch (error) {
    return next(error);
  }
}

async function getDashboardStats(role, userId) {
  const pool = getPool();
  const [s] = await Promise.all([
    scalar(pool, 'SELECT COUNT(*) AS c FROM patients WHERE deleted_at IS NULL AND status = ?', ['active'], 'c'),
  ]);
  const stats = { total_patients: s };
  const [[apptToday], [pending], [completed], [doctors], [newMonth]] = await Promise.all([
    scalarRow(pool, 'SELECT COUNT(*) AS c FROM appointments WHERE DATE(appointment_date) = CURDATE() AND deleted_at IS NULL'),
    scalarRow(pool, "SELECT COUNT(*) AS c FROM appointments WHERE status = 'pending' AND deleted_at IS NULL"),
    scalarRow(pool, "SELECT COUNT(*) AS c FROM appointments WHERE DATE(appointment_date) = CURDATE() AND status = 'completed' AND deleted_at IS NULL"),
    scalarRow(pool, "SELECT COUNT(*) AS c FROM doctors WHERE deleted_at IS NULL AND status = 'active'"),
    scalarRow(pool, 'SELECT COUNT(*) AS c FROM patients WHERE MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE()) AND deleted_at IS NULL'),
  ]);
  stats.today_appointments = Number(apptToday.c);
  stats.pending_appointments = Number(pending.c);
  stats.completed_today = Number(completed.c);
  stats.total_doctors = Number(doctors.c);
  stats.new_patients_month = Number(newMonth.c);

  if (role === 'doctor') {
    const [doctorRows] = await pool.execute(
      'SELECT id FROM doctors WHERE user_id = ? AND deleted_at IS NULL LIMIT 1',
      [userId],
    );
    if (doctorRows[0]) {
      const doctorId = doctorRows[0].id;
      const [[today], [minePending], [minePatients]] = await Promise.all([
        scalarRow(pool, 'SELECT COUNT(*) AS c FROM appointments WHERE doctor_id = ? AND DATE(appointment_date) = CURDATE() AND deleted_at IS NULL', [doctorId]),
        scalarRow(pool, "SELECT COUNT(*) AS c FROM appointments WHERE doctor_id = ? AND status = 'pending' AND deleted_at IS NULL", [doctorId]),
        scalarRow(pool, "SELECT COUNT(DISTINCT patient_id) AS c FROM appointments WHERE doctor_id = ? AND status = 'completed' AND deleted_at IS NULL", [doctorId]),
      ]);
      stats.my_appointments_today = Number(today.c);
      stats.my_pending = Number(minePending.c);
      stats.my_patients = Number(minePatients.c);
    }
  }

  if (['admin', 'accountant'].includes(role)) {
    const [[todayRevenue], [monthRevenue], [outstanding], [invoicesToday]] = await Promise.all([
      scalarRow(pool, 'SELECT COALESCE(SUM(amount_paid), 0) AS s FROM payments WHERE payment_date = CURDATE()'),
      scalarRow(pool, 'SELECT COALESCE(SUM(amount_paid), 0) AS s FROM payments WHERE MONTH(payment_date) = MONTH(CURDATE()) AND YEAR(payment_date) = YEAR(CURDATE())'),
      scalarRow(pool, "SELECT COALESCE(SUM(balance_due), 0) AS s FROM invoices WHERE payment_status IN ('pending', 'partial') AND deleted_at IS NULL"),
      scalarRow(pool, 'SELECT COUNT(*) AS c FROM invoices WHERE DATE(created_at) = CURDATE() AND deleted_at IS NULL'),
    ]);
    stats.revenue_today = Number(todayRevenue.s);
    stats.revenue_month = Number(monthRevenue.s);
    stats.outstanding = Number(outstanding.s);
    stats.invoices_today = Number(invoicesToday.c);
  }

  if (['admin', 'pharmacist'].includes(role)) {
    const [[medicines], [lowStock], [expiring], [outOfStock]] = await Promise.all([
      scalarRow(pool, "SELECT COUNT(*) AS c FROM medicines WHERE deleted_at IS NULL AND status = 'active'"),
      scalarRow(pool, 'SELECT COUNT(*) AS c FROM medicines WHERE quantity_in_stock <= reorder_level AND deleted_at IS NULL'),
      scalarRow(pool, 'SELECT COUNT(*) AS c FROM medicines WHERE expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY) AND deleted_at IS NULL'),
      scalarRow(pool, 'SELECT COUNT(*) AS c FROM medicines WHERE quantity_in_stock = 0 AND deleted_at IS NULL'),
    ]);
    stats.total_medicines = Number(medicines.c);
    stats.low_stock = Number(lowStock.c);
    stats.expiring_soon = Number(expiring.c);
    stats.out_of_stock = Number(outOfStock.c);
  }

  if (role === 'receptionist') {
    const [checked] = await scalarRow(pool, "SELECT COUNT(*) AS c FROM appointments WHERE DATE(appointment_date) = CURDATE() AND status IN ('approved', 'completed') AND deleted_at IS NULL");
    stats.checked_in_today = Number(checked.c);
  }
  return stats;
}

async function getDashboardCharts(role) {
  const pool = getPool();
  const charts = {};
  const appointmentLabels = [];
  const appointmentData = [];
  for (let i = 13; i >= 0; i -= 1) {
    const date = addDays(new Date(), -i);
    appointmentLabels.push(formatMonthDay(date));
    const [rows] = await pool.execute(
      'SELECT COUNT(*) AS c FROM appointments WHERE DATE(appointment_date) = ? AND deleted_at IS NULL',
      [formatDate(date)],
    );
    appointmentData.push(Number(rows[0].c));
  }
  charts.appointments = { labels: appointmentLabels, data: appointmentData };

  const statusMap = { pending: 0, approved: 0, completed: 0, cancelled: 0, rejected: 0, no_show: 0 };
  const [statusRows] = await pool.execute(
    'SELECT status, COUNT(*) AS cnt FROM appointments WHERE deleted_at IS NULL GROUP BY status',
  );
  statusRows.forEach((row) => { statusMap[row.status] = Number(row.cnt); });
  charts.appointment_status = statusMap;

  const patientLabels = [];
  const patientData = [];
  for (let i = 5; i >= 0; i -= 1) {
    const date = addMonths(new Date(), -i);
    const month = `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}`;
    patientLabels.push(formatMonthYear(date));
    const [rows] = await pool.execute(
      "SELECT COUNT(*) AS c FROM patients WHERE DATE_FORMAT(created_at, '%Y-%m') = ? AND deleted_at IS NULL",
      [month],
    );
    patientData.push(Number(rows[0].c));
  }
  charts.patients_monthly = { labels: patientLabels, data: patientData };

  if (['admin', 'accountant'].includes(role)) {
    const revenueLabels = [];
    const revenueData = [];
    for (let i = 5; i >= 0; i -= 1) {
      const date = addMonths(new Date(), -i);
      const month = `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}`;
      revenueLabels.push(formatMonthYear(date));
      const [rows] = await pool.execute(
        "SELECT COALESCE(SUM(amount_paid), 0) AS s FROM payments WHERE DATE_FORMAT(payment_date, '%Y-%m') = ?",
        [month],
      );
      revenueData.push(Number(rows[0].s));
    }
    charts.revenue = { labels: revenueLabels, data: revenueData };
  }

  const [departmentRows] = await pool.execute(
    `SELECT d.name, COUNT(a.id) AS cnt
     FROM departments d
     LEFT JOIN appointments a ON a.department_id = d.id AND a.deleted_at IS NULL
     GROUP BY d.id, d.name ORDER BY cnt DESC LIMIT 8`,
  );
  charts.departments = {
    labels: departmentRows.map((row) => row.name),
    data: departmentRows.map((row) => Number(row.cnt)),
  };
  return charts;
}

async function getDashboardRecent(role, user) {
  const pool = getPool();
  const recent = {};
  const doctorId = role === 'doctor' ? await ownDoctorId(pool, user.id) : null;
  let appointmentWhere = 'a.deleted_at IS NULL';
  const appointmentValues = [];
  if (doctorId !== null) {
    appointmentWhere += ' AND a.doctor_id = ?';
    appointmentValues.push(doctorId);
  } else if (role === 'doctor') {
    appointmentWhere = '1 = 0';
  }
  const [appointments] = await pool.execute(
    `SELECT a.*, p.name AS patient_name, d.name AS doctor_name
     FROM appointments a
     LEFT JOIN patients p ON p.id = a.patient_id
     LEFT JOIN doctors d ON d.id = a.doctor_id
     WHERE ${appointmentWhere}
     ORDER BY a.created_at DESC LIMIT 8`,
    appointmentValues,
  );
  recent.appointments = appointments;

  const [patients] = await pool.execute(
    'SELECT * FROM patients WHERE deleted_at IS NULL ORDER BY created_at DESC LIMIT 6',
  );
  recent.patients = patients;

  const [activity] = await pool.execute(
    `SELECT al.*, u.name AS user_name
     FROM activity_logs al LEFT JOIN users u ON u.id = al.user_id
     ORDER BY al.created_at DESC LIMIT 10`,
  );
  recent.activity = activity;

  let upcomingWhere = `a.appointment_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
    AND a.status IN ('pending', 'approved') AND a.deleted_at IS NULL`;
  const upcomingValues = [];
  if (doctorId !== null) {
    upcomingValues.push(doctorId);
  } else if (role === 'doctor') {
    upcomingWhere = '1 = 0';
  }
  const [upcoming] = await pool.execute(
    `SELECT a.*, p.name AS patient_name, d.name AS doctor_name
     FROM appointments a
     LEFT JOIN patients p ON p.id = a.patient_id
     LEFT JOIN doctors d ON d.id = a.doctor_id
     WHERE ${upcomingWhere}${doctorId !== null ? ' AND a.doctor_id = ?' : ''}
     ORDER BY a.appointment_date, a.appointment_time LIMIT 10`,
    upcomingValues,
  );
  recent.upcoming = upcoming;

  if (['admin', 'pharmacist'].includes(role)) {
    const [lowStock] = await pool.execute(
      `SELECT m.*, mc.name AS category_name
       FROM medicines m LEFT JOIN medicine_categories mc ON mc.id = m.category_id
       WHERE m.quantity_in_stock <= m.reorder_level AND m.deleted_at IS NULL
       ORDER BY m.quantity_in_stock ASC LIMIT 8`,
    );
    recent.low_stock = lowStock;
  }
  if (['admin', 'accountant'].includes(role)) {
    const [unpaid] = await pool.execute(
      `SELECT i.*, p.name AS patient_name
       FROM invoices i LEFT JOIN patients p ON p.id = i.patient_id
       WHERE i.payment_status IN ('pending', 'partial') AND i.deleted_at IS NULL
       ORDER BY i.created_at DESC LIMIT 6`,
    );
    recent.unpaid = unpaid;
  }
  return recent;
}

async function getDashboardAlerts(role) {
  const alerts = [];
  const pool = getPool();
  if (['admin', 'pharmacist'].includes(role)) {
    const [low] = await pool.execute(
      'SELECT COUNT(*) AS c FROM medicines WHERE quantity_in_stock <= reorder_level AND deleted_at IS NULL',
    );
    if (Number(low[0].c) > 0) {
      alerts.push({ type: 'warning', icon: 'exclamation-triangle', message: `${low[0].c} medicine(s) are below reorder level.`, link: 'pharmacy/stock', label: 'View Stock' });
    }
    const [expiring] = await pool.execute(
      'SELECT COUNT(*) AS c FROM medicines WHERE expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY) AND deleted_at IS NULL',
    );
    if (Number(expiring[0].c) > 0) {
      alerts.push({ type: 'danger', icon: 'calendar-x', message: `${expiring[0].c} medicine(s) expire within 30 days.`, link: 'pharmacy/expiry', label: 'View Expiry' });
    }
  }
  if (['admin', 'receptionist'].includes(role)) {
    const [pending] = await pool.execute(
      "SELECT COUNT(*) AS c FROM appointments WHERE status = 'pending' AND deleted_at IS NULL",
    );
    if (Number(pending[0].c) > 0) {
      alerts.push({ type: 'info', icon: 'calendar-check', message: `${pending[0].c} appointment(s) awaiting approval.`, link: 'appointments?status=pending', label: 'Review' });
    }
  }
  if (['admin', 'accountant'].includes(role)) {
    const [outstanding] = await pool.execute(
      "SELECT COALESCE(SUM(balance_due), 0) AS s FROM invoices WHERE payment_status IN ('pending', 'partial') AND deleted_at IS NULL",
    );
    if (Number(outstanding[0].s) > 0) {
      alerts.push({ type: 'secondary', icon: 'cash-coin', message: `${outstanding[0].s} outstanding balance.`, link: 'billing?status=partial', label: 'View' });
    }
  }
  return alerts;
}

async function reportsIndex(req, res) {
  return res.json({
    pageTitle: 'Reports',
    breadcrumb: ['Reports'],
    available: ['patients', 'appointments', 'doctors', 'pharmacy', 'billing', 'revenue'],
  });
}

async function patientReport(req, res, next) {
  try {
    const filters = getDateFilters(req);
    const error = validateDateFilters(filters);
    if (error) return res.status(400).json({ error });
    const pool = getPool();
    const [rows] = await pool.execute(
      `SELECT * FROM patients WHERE deleted_at IS NULL
       AND DATE(created_at) BETWEEN ? AND ? ORDER BY created_at DESC`,
      [filters.date_from, filters.date_to],
    );
    const [byGender] = await pool.execute(
      `SELECT gender, COUNT(*) AS cnt FROM patients WHERE deleted_at IS NULL
       AND DATE(created_at) BETWEEN ? AND ? GROUP BY gender`,
      [filters.date_from, filters.date_to],
    );
    return res.json({ pageTitle: 'Patient Report', data: { rows, total: rows.length, by_gender: byGender }, filters });
  } catch (error) {
    return next(error);
  }
}

async function appointmentReport(req, res, next) {
  try {
    const filters = getDateFilters(req);
    const error = validateDateFilters(filters);
    if (error) return res.status(400).json({ error });
    const pool = getPool();
    const [rows] = await pool.execute(
      `SELECT a.*, p.name AS patient_name, d.name AS doctor_name
       FROM appointments a
       LEFT JOIN patients p ON p.id = a.patient_id
       LEFT JOIN doctors d ON d.id = a.doctor_id
       WHERE a.deleted_at IS NULL AND a.appointment_date BETWEEN ? AND ?
       ORDER BY a.appointment_date DESC`,
      [filters.date_from, filters.date_to],
    );
    const [byStatus] = await pool.execute(
      `SELECT status, COUNT(*) AS cnt FROM appointments
       WHERE deleted_at IS NULL AND appointment_date BETWEEN ? AND ? GROUP BY status`,
      [filters.date_from, filters.date_to],
    );
    return res.json({ pageTitle: 'Appointment Report', data: { rows, total: rows.length, by_status: byStatus }, filters });
  } catch (error) {
    return next(error);
  }
}

async function doctorReport(req, res, next) {
  try {
    const rows = await doctorData();
    return res.json({ pageTitle: 'Doctor Report', data: rows });
  } catch (error) {
    return next(error);
  }
}

async function pharmacyReport(req, res, next) {
  try {
    const medicines = await pharmacyData();
    return res.json({ pageTitle: 'Pharmacy Report', data: { medicines } });
  } catch (error) {
    return next(error);
  }
}

async function billingReport(req, res, next) {
  try {
    const filters = getDateFilters(req);
    const error = validateDateFilters(filters);
    if (error) return res.status(400).json({ error });
    const pool = getPool();
    const [rows] = await pool.execute(
      `SELECT i.*, p.name AS patient_name
       FROM invoices i LEFT JOIN patients p ON p.id = i.patient_id
       WHERE i.deleted_at IS NULL AND DATE(i.created_at) BETWEEN ? AND ?
       ORDER BY i.created_at DESC`,
      [filters.date_from, filters.date_to],
    );
    const [totals] = await pool.execute(
      `SELECT COALESCE(SUM(total_amount), 0) AS total,
              COALESCE(SUM(amount_paid), 0) AS paid,
              COALESCE(SUM(balance_due), 0) AS balance
       FROM invoices WHERE deleted_at IS NULL AND DATE(created_at) BETWEEN ? AND ?`,
      [filters.date_from, filters.date_to],
    );
    return res.json({ pageTitle: 'Billing Report', data: { rows, total: rows.length, totals: totals[0] }, filters });
  } catch (error) {
    return next(error);
  }
}

async function revenueReport(req, res, next) {
  try {
    const filters = getDateFilters(req);
    const error = validateDateFilters(filters);
    if (error) return res.status(400).json({ error });
    const pool = getPool();
    const [daily] = await pool.execute(
      `SELECT DATE(payment_date) AS date, SUM(amount_paid) AS revenue, COUNT(*) AS transactions
       FROM payments WHERE payment_date BETWEEN ? AND ?
       GROUP BY DATE(payment_date) ORDER BY date`,
      [filters.date_from, filters.date_to],
    );
    const [byMethod] = await pool.execute(
      `SELECT payment_method, SUM(amount_paid) AS total, COUNT(*) AS cnt
       FROM payments WHERE payment_date BETWEEN ? AND ?
       GROUP BY payment_method ORDER BY total DESC`,
      [filters.date_from, filters.date_to],
    );
    const [totalRows] = await pool.execute(
      'SELECT COALESCE(SUM(amount_paid), 0) AS t FROM payments WHERE payment_date BETWEEN ? AND ?',
      [filters.date_from, filters.date_to],
    );
    return res.json({
      pageTitle: 'Revenue Report',
      data: { daily, by_method: byMethod, total: Number(totalRows[0].t) },
      filters,
    });
  } catch (error) {
    return next(error);
  }
}

async function exportPdf(req, res, next) {
  return exportReport(req, res, next, 'pdf');
}

async function exportExcel(req, res, next) {
  return exportReport(req, res, next, 'excel');
}

async function exportReport(req, res, next, format) {
  const type = typeof req.query.type === 'string' ? req.query.type : 'patients';
  if (!['patients', 'appointments', 'doctors', 'pharmacy', 'billing', 'revenue'].includes(type)) {
    return res.status(400).json({ error: 'Unsupported report type' });
  }
  try {
    const filters = getDateFilters(req);
    const error = validateDateFilters(filters);
    if (error) return res.status(400).json({ error });
    let data;
    if (type === 'appointments') data = await appointmentData(filters);
    else if (type === 'doctors') data = { rows: await doctorData() };
    else if (type === 'pharmacy') data = { medicines: await pharmacyData() };
    else if (type === 'billing') data = await billingData(filters);
    else if (type === 'revenue') data = await revenueData(filters);
    else data = await patientData(filters);
    if (format === 'excel') return sendCsv(res, type, data);
    const reportTitle = `${type[0].toUpperCase()}${type.slice(1)} Report`;
    const summary = [];
    if (typeof data.total === 'number') summary.push(`Total: ${data.total}`);
    if (data.totals) {
      summary.push(`Billed: ${data.totals.total}`, `Paid: ${data.totals.paid}`, `Balance: ${data.totals.balance}`);
    }
    if (type === 'revenue') summary.push(`Revenue: ${data.total}`);
    if (data.by_gender?.length) {
      summary.push(`By gender: ${data.by_gender.map((row) => `${row.gender} ${row.cnt}`).join(', ')}`);
    }
    if (data.by_status?.length) {
      summary.push(`By status: ${data.by_status.map((row) => `${row.status} ${row.cnt}`).join(', ')}`);
    }
    if (data.by_method?.length) {
      summary.push(`By method: ${data.by_method.map((row) => `${row.payment_method} ${row.total}`).join(', ')}`);
    }
    const pdf = createTablePdf({
      title: reportTitle,
      subtitle: `Period: ${filters.date_from} to ${filters.date_to}`,
      summary,
      columns: reportColumns(type),
      rows: reportRows(type, data),
    });
    const date = new Date().toISOString().slice(0, 10).replace(/-/g, '');
    res.setHeader('Content-Type', 'application/pdf');
    res.setHeader('Content-Disposition', `attachment; filename="${type}_report_${date}.pdf"`);
    pdf.pipe(res);
    pdf.end();
    return undefined;
  } catch (error) {
    return next(error);
  }
}

function reportColumns(type) {
  return {
    patients: [
      ['patient_id', 'Patient ID'], ['name', 'Name'], ['phone', 'Phone'],
      ['gender', 'Gender'], ['date_of_birth', 'Date of birth'], ['status', 'Status'],
      ['created_at', 'Registered'],
    ],
    appointments: [
      ['reference_no', 'Reference'], ['patient_name', 'Patient'], ['doctor_name', 'Doctor'],
      ['appointment_date', 'Date'], ['type', 'Type'], ['status', 'Status'],
    ],
    doctors: [
      ['doctor_id', 'Doctor ID'], ['name', 'Name'], ['specialization', 'Specialization'],
      ['department_name', 'Department'], ['total_appointments', 'Appointments'], ['completed', 'Completed'],
      ['status', 'Status'],
    ],
    pharmacy: [
      ['medicine_code', 'Medicine code'], ['name', 'Medicine'], ['category_name', 'Category'],
      ['quantity_in_stock', 'In stock'], ['price_per_unit', 'Price per unit'],
      ['expiry_date', 'Expiry date'], ['total_dispensed', 'Total dispensed'],
      ['strength', 'Strength'], ['status', 'Status'],
    ],
    billing: [
      ['invoice_no', 'Invoice'], ['patient_name', 'Patient'], ['total_amount', 'Total'],
      ['amount_paid', 'Paid'], ['balance_due', 'Balance'], ['payment_status', 'Status'],
      ['created_at', 'Date'],
    ],
    revenue: [
      ['date', 'Date'], ['revenue', 'Revenue'], ['transactions', 'Transactions'],
    ],
  }[type].map(([key, label]) => ({ key, label }));
}

function reportRows(type, data) {
  if (type === 'revenue') return data.daily;
  if (type === 'pharmacy') return data.medicines;
  if (type === 'doctors') return data.rows;
  return data.rows;
}

function sendCsv(res, type, data) {
  const columns = reportColumns(type);
  const rows = reportRows(type, data);
  const csv = csvDocument(
    columns.map((column) => column.label),
    rows.map((row) => columns.map(({ key }) => row[key])),
  );
  const date = new Date().toISOString().slice(0, 10).replace(/-/g, '');
  res.setHeader('Content-Type', 'text/csv; charset=utf-8');
  res.setHeader('Content-Disposition', `attachment; filename="${type}_report_${date}.csv"`);
  return res.send(csv);
}

async function doctorData() {
  const [rows] = await getPool().execute(
    `SELECT d.id, d.doctor_id, d.name, d.specialization, d.status, dep.name AS department_name,
            COUNT(a.id) AS total_appointments,
            SUM(CASE WHEN a.status = 'completed' THEN 1 ELSE 0 END) AS completed
     FROM doctors d
     LEFT JOIN departments dep ON dep.id = d.department_id
     LEFT JOIN appointments a ON a.doctor_id = d.id AND a.deleted_at IS NULL
     WHERE d.deleted_at IS NULL
     GROUP BY d.id, d.doctor_id, d.name, d.specialization, d.status, dep.name
     ORDER BY total_appointments DESC`,
  );
  return rows;
}

async function pharmacyData() {
  const [rows] = await getPool().execute(
    `SELECT m.medicine_code, m.name, m.strength, m.status, mc.name AS category_name,
            m.quantity_in_stock, m.price_per_unit, m.expiry_date,
            COALESCE(SUM(CASE WHEN im.type = 'out' THEN ABS(im.quantity) ELSE 0 END), 0) AS total_dispensed
     FROM medicines m
     LEFT JOIN medicine_categories mc ON mc.id = m.category_id
     LEFT JOIN inventory_movements im ON im.medicine_id = m.id
     WHERE m.deleted_at IS NULL
     GROUP BY m.id, m.medicine_code, m.name, m.strength, m.status, mc.name,
              m.quantity_in_stock, m.price_per_unit, m.expiry_date
     ORDER BY total_dispensed DESC`,
  );
  return rows;
}

async function patientData(filters) {
  const pool = getPool();
  const [rows] = await pool.execute(
    `SELECT * FROM patients WHERE deleted_at IS NULL
     AND DATE(created_at) BETWEEN ? AND ? ORDER BY created_at DESC`,
    [filters.date_from, filters.date_to],
  );
  const [byGender] = await pool.execute(
    `SELECT gender, COUNT(*) AS cnt FROM patients WHERE deleted_at IS NULL
     AND DATE(created_at) BETWEEN ? AND ? GROUP BY gender`,
    [filters.date_from, filters.date_to],
  );
  return { rows, total: rows.length, by_gender: byGender };
}

async function appointmentData(filters) {
  const pool = getPool();
  const [rows] = await pool.execute(
    `SELECT a.*, p.name AS patient_name, d.name AS doctor_name
     FROM appointments a LEFT JOIN patients p ON p.id = a.patient_id
     LEFT JOIN doctors d ON d.id = a.doctor_id
     WHERE a.deleted_at IS NULL AND a.appointment_date BETWEEN ? AND ?
     ORDER BY a.appointment_date DESC`,
    [filters.date_from, filters.date_to],
  );
  const [byStatus] = await pool.execute(
    `SELECT status, COUNT(*) AS cnt FROM appointments
     WHERE deleted_at IS NULL AND appointment_date BETWEEN ? AND ? GROUP BY status`,
    [filters.date_from, filters.date_to],
  );
  return { rows, total: rows.length, by_status: byStatus };
}

async function billingData(filters) {
  const pool = getPool();
  const [rows] = await pool.execute(
    `SELECT i.*, p.name AS patient_name
     FROM invoices i LEFT JOIN patients p ON p.id = i.patient_id
     WHERE i.deleted_at IS NULL AND DATE(i.created_at) BETWEEN ? AND ?
     ORDER BY i.created_at DESC`,
    [filters.date_from, filters.date_to],
  );
  const [totals] = await pool.execute(
    `SELECT COALESCE(SUM(total_amount), 0) AS total,
            COALESCE(SUM(amount_paid), 0) AS paid,
            COALESCE(SUM(balance_due), 0) AS balance
     FROM invoices WHERE deleted_at IS NULL AND DATE(created_at) BETWEEN ? AND ?`,
    [filters.date_from, filters.date_to],
  );
  return { rows, total: rows.length, totals: totals[0] };
}

async function revenueData(filters) {
  const pool = getPool();
  const [daily] = await pool.execute(
    `SELECT DATE(payment_date) AS date, SUM(amount_paid) AS revenue, COUNT(*) AS transactions
     FROM payments WHERE payment_date BETWEEN ? AND ?
     GROUP BY DATE(payment_date) ORDER BY date`,
    [filters.date_from, filters.date_to],
  );
  const [byMethod] = await pool.execute(
    `SELECT payment_method, SUM(amount_paid) AS total, COUNT(*) AS cnt
     FROM payments WHERE payment_date BETWEEN ? AND ?
     GROUP BY payment_method ORDER BY total DESC`,
    [filters.date_from, filters.date_to],
  );
  const [totalRows] = await pool.execute(
    'SELECT COALESCE(SUM(amount_paid), 0) AS t FROM payments WHERE payment_date BETWEEN ? AND ?',
    [filters.date_from, filters.date_to],
  );
  return { daily, by_method: byMethod, total: Number(totalRows[0].t) };
}

async function ownDoctorId(pool, userId) {
  const [rows] = await pool.execute(
    'SELECT id FROM doctors WHERE user_id = ? AND deleted_at IS NULL LIMIT 1',
    [userId],
  );
  return rows[0] ? rows[0].id : null;
}

async function scalar(pool, sql, values, column) {
  const [rows] = await pool.execute(sql, values);
  return Number(rows[0][column]);
}

async function scalarRow(pool, sql, values = []) {
  const [rows] = await pool.execute(sql, values);
  return [rows[0]];
}

function getDateFilters(req) {
  const now = new Date();
  const dateFrom = typeof req.query.date_from === 'string'
    ? req.query.date_from
    : `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-01`;
  const dateTo = typeof req.query.date_to === 'string'
    ? req.query.date_to
    : formatDate(now);
  return { date_from: dateFrom, date_to: dateTo };
}

function validateDateFilters(filters) {
  if (!isDate(filters.date_from) || !isDate(filters.date_to)) {
    return 'date_from and date_to must be valid YYYY-MM-DD dates';
  }
  if (filters.date_from > filters.date_to) {
    return 'date_from cannot be after date_to';
  }
  return null;
}

function isDate(value) {
  if (typeof value !== 'string' || !/^\d{4}-\d{2}-\d{2}$/.test(value)) return false;
  const date = new Date(`${value}T00:00:00Z`);
  return !Number.isNaN(date.getTime()) && date.toISOString().slice(0, 10) === value;
}

function formatDate(date) {
  return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
}

function addDays(date, days) {
  const copy = new Date(date);
  copy.setDate(copy.getDate() + days);
  return copy;
}

function addMonths(date, months) {
  const copy = new Date(date);
  copy.setDate(1);
  copy.setMonth(copy.getMonth() + months);
  return copy;
}

function formatMonthDay(date) {
  return date.toLocaleDateString('en-US', { month: 'short', day: '2-digit', timeZone: 'UTC' });
}

function formatMonthYear(date) {
  return date.toLocaleDateString('en-US', { month: 'short', year: 'numeric', timeZone: 'UTC' });
}

module.exports = router;
