const express = require('express');
const { getPool } = require('../config/database');
const { authenticate, authorize } = require('../middleware/auth');

const router = express.Router();
const discountTypes = ['fixed', 'percent'];
const itemTypes = ['consultation', 'medicine', 'lab_test', 'procedure', 'other'];
const paymentStatuses = ['pending', 'partial', 'paid', 'waived', 'cancelled'];
const paymentMethods = ['cash', 'card', 'mobile_money', 'bank_transfer', 'insurance', 'waiver'];

router.use(authenticate, authorize('accountant', 'receptionist'));

router.get('/', listInvoices);
router.get('/create', async (req, res, next) => {
  try {
    const pool = getPool();
    const [patients] = await pool.execute(
      "SELECT id, patient_id, name, phone FROM patients WHERE deleted_at IS NULL AND status = 'active' ORDER BY name LIMIT 100",
    );
    const [appointments] = await pool.execute(
      `SELECT a.id, a.reference_no, a.patient_id, p.name AS patient_name
       FROM appointments a
       LEFT JOIN patients p ON p.id = a.patient_id
       WHERE a.deleted_at IS NULL AND a.status IN ('approved', 'completed')
       ORDER BY a.appointment_date DESC LIMIT 100`,
    );
    return res.json({ patients, appointments });
  } catch (error) {
    return next(error);
  }
});

router.post('/totals', calculateTotals);
router.post('/calculate-totals', calculateTotals);
router.post('/store', createInvoice);
router.post('/', createInvoice);

router.get('/:id/receipt', receipt);
router.get('/:id/print', receipt);
router.get('/:id/items', getInvoiceItems);
router.get('/:id/payments', getInvoicePayments);
router.post('/:id/payment', addPayment);
router.post('/:id/payments', addPayment);
router.post('/:id/add-payment', addPayment);
router.delete('/:id', deleteInvoice);
router.get('/:id', getInvoice);

async function listInvoices(req, res, next) {
  try {
    const page = Math.max(1, Number.parseInt(req.query.page, 10) || 1);
    const perPage = Math.min(100, Math.max(1, Number.parseInt(req.query.per_page, 10) || 15));
    const conditions = ['i.deleted_at IS NULL'];
    const values = [];

    const search = typeof req.query.search === 'string' ? req.query.search.trim() : '';
    if (search) {
      conditions.push('(p.name LIKE ? OR i.invoice_no LIKE ?)');
      const like = `%${search}%`;
      values.push(like, like);
    }
    if (req.query.status) {
      if (!paymentStatuses.includes(req.query.status)) {
        return res.status(400).json({ error: 'Invalid payment status' });
      }
      conditions.push('i.payment_status = ?');
      values.push(req.query.status);
    }
    if (req.query.date_from) {
      if (!isDate(req.query.date_from)) {
        return res.status(400).json({ error: 'date_from must be a valid YYYY-MM-DD date' });
      }
      conditions.push('DATE(i.created_at) >= ?');
      values.push(req.query.date_from);
    }
    if (req.query.date_to) {
      if (!isDate(req.query.date_to)) {
        return res.status(400).json({ error: 'date_to must be a valid YYYY-MM-DD date' });
      }
      conditions.push('DATE(i.created_at) <= ?');
      values.push(req.query.date_to);
    }
    if (req.query.date_from && req.query.date_to && req.query.date_from > req.query.date_to) {
      return res.status(400).json({ error: 'date_from cannot be after date_to' });
    }

    const where = conditions.join(' AND ');
    const offset = (page - 1) * perPage;
    const pool = getPool();
    const [data] = await pool.execute(
      `SELECT i.*, p.name AS patient_name, p.phone AS patient_phone,
              p.patient_id AS patient_code
       FROM invoices i
       LEFT JOIN patients p ON p.id = i.patient_id
       WHERE ${where}
       ORDER BY i.created_at DESC
       LIMIT ? OFFSET ?`,
      [...values, perPage, offset],
    );
    const [count] = await pool.execute(
      `SELECT COUNT(*) AS total
       FROM invoices i LEFT JOIN patients p ON p.id = i.patient_id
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
      from: total ? offset + 1 : 0,
      to: Math.min(offset + perPage, total),
    });
  } catch (error) {
    return next(error);
  }
}

async function createInvoice(req, res, next) {
  const body = req.body;
  if (!body || typeof body !== 'object' || Array.isArray(body)) {
    return res.status(400).json({ error: 'Request body must be an object' });
  }
  if (!positiveId(body.patient_id)) {
    return res.status(400).json({ error: 'A valid patient is required' });
  }
  if (!Array.isArray(body.items) || body.items.length === 0) {
    return res.status(400).json({ error: 'At least one invoice item is required' });
  }

  const items = [];
  for (const item of body.items) {
    if (!item || typeof item !== 'object' || Array.isArray(item)) {
      return res.status(400).json({ error: 'Each invoice item must be an object' });
    }
    if (typeof item.description !== 'string' || !item.description.trim() || item.description.trim().length > 255) {
      return res.status(400).json({ error: 'Item description is required and must not exceed 255 characters' });
    }
    if (!itemTypes.includes(item.item_type || 'other')) {
      return res.status(400).json({ error: 'Invoice item type is invalid' });
    }
    const quantity = numberValue(item.quantity, 1);
    const unitPrice = numberValue(item.unit_price);
    if (!finiteNonNegative(unitPrice)) {
      return res.status(400).json({ error: 'Item unit price must be a non-negative number' });
    }
    if (!finitePositive(quantity) || quantity > 999999.99) {
      return res.status(400).json({ error: 'Item quantity must be greater than zero' });
    }
    items.push({
      item_type: item.item_type || 'other',
      description: item.description.trim(),
      quantity: roundMoney(quantity),
      unit_price: roundMoney(unitPrice),
    });
  }

  const discountType = body.discount_type ? body.discount_type : null;
  if (discountType !== null && !discountTypes.includes(discountType)) {
    return res.status(400).json({ error: 'discount_type must be fixed or percent' });
  }
  const discountValue = numberValue(body.discount_value, 0);
  const taxRate = numberValue(body.tax_rate, 0);
  if (!finiteNonNegative(discountValue) || (discountType === 'percent' && discountValue > 100)) {
    return res.status(400).json({ error: 'Discount value is invalid' });
  }
  if (!finiteNonNegative(taxRate) || taxRate > 100) {
    return res.status(400).json({ error: 'Tax rate must be between 0 and 100' });
  }
  if (body.due_date != null && body.due_date !== '' && !isDate(body.due_date)) {
    return res.status(400).json({ error: 'due_date must be a valid YYYY-MM-DD date' });
  }
  if (body.appointment_id != null && body.appointment_id !== '' && !positiveId(body.appointment_id)) {
    return res.status(400).json({ error: 'appointment_id is invalid' });
  }

  const subtotalCents = items.reduce(
    (sum, item) => sum + Math.round(item.quantity * 100) * Math.round(item.unit_price * 100),
    0,
  );
  const subtotal = subtotalCents / 10000;
  const totals = calculateInvoiceTotals(subtotal, discountType, discountValue, taxRate);
  if (discountType === 'fixed' && totals.discount_amount > subtotal) {
    return res.status(400).json({ error: 'Fixed discount cannot exceed the subtotal' });
  }
  if (totals.total_amount < 0) {
    return res.status(400).json({ error: 'Calculated invoice total cannot be negative' });
  }

  let connection;
  try {
    connection = await getPool().getConnection();
    await connection.beginTransaction();
    const [patients] = await connection.execute(
      'SELECT id FROM patients WHERE id = ? AND deleted_at IS NULL LIMIT 1 FOR UPDATE',
      [Number(body.patient_id)],
    );
    if (!patients[0]) {
      await connection.rollback();
      return res.status(404).json({ error: 'Patient not found' });
    }
    if (body.appointment_id != null && body.appointment_id !== '') {
      const [appointments] = await connection.execute(
        'SELECT id, patient_id FROM appointments WHERE id = ? AND deleted_at IS NULL LIMIT 1 FOR UPDATE',
        [Number(body.appointment_id)],
      );
      if (!appointments[0]) {
        await connection.rollback();
        return res.status(404).json({ error: 'Appointment not found' });
      }
      if (Number(appointments[0].patient_id) !== Number(body.patient_id)) {
        await connection.rollback();
        return res.status(400).json({ error: 'Appointment does not belong to the selected patient' });
      }
    }

    const invoiceNo = await nextInvoiceNumber(connection);
    const [result] = await connection.execute(
      `INSERT INTO invoices
        (invoice_no, patient_id, appointment_id, subtotal, discount_type, discount_value,
         discount_amount, tax_rate, tax_amount, total_amount, amount_paid, balance_due,
         payment_status, due_date, notes, created_by)
       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?, 'pending', ?, ?, ?)`,
      [
        invoiceNo,
        Number(body.patient_id),
        body.appointment_id ? Number(body.appointment_id) : null,
        totals.subtotal,
        discountType,
        roundMoney(discountValue),
        totals.discount_amount,
        roundMoney(taxRate),
        totals.tax_amount,
        totals.total_amount,
        totals.total_amount,
        body.due_date || null,
        typeof body.notes === 'string' ? body.notes : null,
        req.user.id,
      ],
    );
    for (const item of items) {
      await connection.execute(
        `INSERT INTO invoice_items
          (invoice_id, item_type, description, quantity, unit_price, total_price)
         VALUES (?, ?, ?, ?, ?, ?)`,
        [
          result.insertId,
          item.item_type,
          item.description,
          item.quantity,
          item.unit_price,
          roundMoney(item.quantity * item.unit_price),
        ],
      );
    }
    await connection.commit();
    const invoice = await findInvoice(result.insertId);
    return res.status(201).json({ invoice, items: await getItems(result.insertId) });
  } catch (error) {
    if (connection) {
      await rollbackWithoutMasking(connection);
    }
    return next(error);
  } finally {
    if (connection) {
      connection.release();
    }
  }
}

async function getInvoice(req, res, next) {
  try {
    if (!positiveId(req.params.id)) {
      return res.status(400).json({ error: 'Invoice id is invalid' });
    }
    const invoice = await findInvoice(req.params.id);
    if (!invoice) {
      return res.status(404).json({ error: 'Invoice not found' });
    }
    const [items, payments] = await Promise.all([
      getItems(req.params.id),
      getPayments(req.params.id),
    ]);
    return res.json({ invoice, items, payments });
  } catch (error) {
    return next(error);
  }
}

async function getInvoiceItems(req, res, next) {
  try {
    if (!positiveId(req.params.id)) {
      return res.status(400).json({ error: 'Invoice id is invalid' });
    }
    if (!(await invoiceExists(req.params.id))) {
      return res.status(404).json({ error: 'Invoice not found' });
    }
    return res.json({ items: await getItems(req.params.id) });
  } catch (error) {
    return next(error);
  }
}

async function getInvoicePayments(req, res, next) {
  try {
    if (!positiveId(req.params.id)) {
      return res.status(400).json({ error: 'Invoice id is invalid' });
    }
    if (!(await invoiceExists(req.params.id))) {
      return res.status(404).json({ error: 'Invoice not found' });
    }
    return res.json({ payments: await getPayments(req.params.id) });
  } catch (error) {
    return next(error);
  }
}

async function addPayment(req, res, next) {
  const amount = numberValue(req.body && req.body.amount_paid);
  if (!finitePositive(amount)) {
    return res.status(400).json({ error: 'Payment amount must be greater than zero' });
  }
  const paymentMethod = req.body.payment_method || 'cash';
  if (!paymentMethods.includes(paymentMethod)) {
    return res.status(400).json({ error: 'Payment method is invalid' });
  }
  if (req.body.transaction_ref != null
      && (typeof req.body.transaction_ref !== 'string' || req.body.transaction_ref.length > 100)) {
    return res.status(400).json({ error: 'Transaction reference must not exceed 100 characters' });
  }
  if (req.body.notes != null && typeof req.body.notes !== 'string') {
    return res.status(400).json({ error: 'Payment notes must be a string' });
  }
  if (req.body.payment_date != null && !isDate(req.body.payment_date)) {
    return res.status(400).json({ error: 'payment_date must be a valid YYYY-MM-DD date' });
  }
  if (!positiveId(req.params.id)) {
    return res.status(400).json({ error: 'Invoice id is invalid' });
  }

  let connection;
  try {
    connection = await getPool().getConnection();
    await connection.beginTransaction();
    const [rows] = await connection.execute(
      'SELECT * FROM invoices WHERE id = ? AND deleted_at IS NULL LIMIT 1 FOR UPDATE',
      [Number(req.params.id)],
    );
    const invoice = rows[0];
    if (!invoice) {
      await connection.rollback();
      return res.status(404).json({ error: 'Invoice not found' });
    }
    if (invoice.payment_status === 'paid') {
      await connection.rollback();
      return res.status(409).json({ error: 'Invoice is already paid' });
    }

    const paymentAmount = roundMoney(amount);
    const totalAmount = roundMoney(Number(invoice.total_amount));
    const paidAmount = roundMoney(Number(invoice.amount_paid));
    const balanceDue = roundMoney(Math.max(0, totalAmount - paidAmount));
    if (paymentAmount > balanceDue) {
      await connection.rollback();
      return res.status(400).json({
        error: `Payment amount cannot exceed the balance due (${balanceDue.toFixed(2)})`,
      });
    }

    const paymentNo = await nextPaymentNumber(connection);
    await connection.execute(
      `INSERT INTO payments
        (payment_no, invoice_id, patient_id, amount_paid, payment_method,
         transaction_ref, payment_date, notes, received_by)
       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)`,
      [
        paymentNo,
        invoice.id,
        invoice.patient_id,
        paymentAmount,
        paymentMethod,
        typeof req.body.transaction_ref === 'string' ? req.body.transaction_ref : null,
        req.body.payment_date || todayDate(),
        typeof req.body.notes === 'string' ? req.body.notes : null,
        req.user.id,
      ],
    );
    const newPaid = roundMoney(paidAmount + paymentAmount);
    const newBalance = roundMoney(Math.max(0, totalAmount - newPaid));
    const status = newBalance === 0 ? 'paid' : (newPaid > 0 ? 'partial' : 'pending');
    await connection.execute(
      `UPDATE invoices
       SET amount_paid = ?, balance_due = ?, payment_status = ?, updated_at = NOW()
       WHERE id = ?`,
      [newPaid, newBalance, status, invoice.id],
    );
    await connection.commit();
    return res.status(201).json({
      payment: { payment_no: paymentNo, amount_paid: newPaid, payment_method: paymentMethod },
      invoice: await findInvoice(invoice.id),
    });
  } catch (error) {
    if (connection) {
      await rollbackWithoutMasking(connection);
    }
    return next(error);
  } finally {
    if (connection) {
      connection.release();
    }
  }
}

async function receipt(req, res, next) {
  try {
    if (!positiveId(req.params.id)) {
      return res.status(400).json({ error: 'Invoice id is invalid' });
    }
    const invoice = await findInvoice(req.params.id);
    if (!invoice) {
      return res.status(404).json({ error: 'Invoice not found' });
    }
    const [items, payments] = await Promise.all([
      getItems(req.params.id),
      getPayments(req.params.id),
    ]);
    const [settingRows] = await getPool().execute(
      "SELECT `key`, `value` FROM settings WHERE `group` = 'general'",
    );
    const clinicSettings = {};
    for (const row of settingRows) {
      clinicSettings[row.key] = row.value;
    }
    return res.json({ invoice, items, payments, clinicSettings });
  } catch (error) {
    return next(error);
  }
}

async function deleteInvoice(req, res, next) {
  if (!positiveId(req.params.id)) {
    return res.status(400).json({ error: 'Invoice id is invalid' });
  }
  let connection;
  try {
    connection = await getPool().getConnection();
    await connection.beginTransaction();
    const [rows] = await connection.execute(
      'SELECT id, payment_status FROM invoices WHERE id = ? AND deleted_at IS NULL LIMIT 1 FOR UPDATE',
      [Number(req.params.id)],
    );
    const invoice = rows[0];
    if (!invoice) {
      await connection.rollback();
      return res.status(404).json({ error: 'Invoice not found' });
    }
    if (invoice.payment_status === 'paid') {
      await connection.rollback();
      return res.status(409).json({ error: 'Cannot delete a paid invoice' });
    }
    await connection.execute(
      'UPDATE invoices SET deleted_at = NOW(), updated_at = NOW() WHERE id = ?',
      [invoice.id],
    );
    await connection.commit();
    return res.status(204).end();
  } catch (error) {
    if (connection) {
      await rollbackWithoutMasking(connection);
    }
    return next(error);
  } finally {
    if (connection) {
      connection.release();
    }
  }
}

async function calculateTotals(req, res) {
  const subtotal = numberValue(req.body && req.body.subtotal);
  const discountType = req.body && req.body.discount_type ? req.body.discount_type : null;
  const discountValue = numberValue(req.body && req.body.discount_value, 0);
  const taxRate = numberValue(req.body && req.body.tax_rate, 0);
  if (!finiteNonNegative(subtotal)) {
    return res.status(400).json({ error: 'Subtotal must be a non-negative number' });
  }
  if (discountType !== null && !discountTypes.includes(discountType)) {
    return res.status(400).json({ error: 'discount_type must be fixed or percent' });
  }
  if (!finiteNonNegative(discountValue) || (discountType === 'percent' && discountValue > 100)) {
    return res.status(400).json({ error: 'Discount value is invalid' });
  }
  if (!finiteNonNegative(taxRate) || taxRate > 100) {
    return res.status(400).json({ error: 'Tax rate must be between 0 and 100' });
  }
  const totals = calculateInvoiceTotals(roundMoney(subtotal), discountType, discountValue, taxRate);
  if (discountType === 'fixed' && totals.discount_amount > totals.subtotal) {
    return res.status(400).json({ error: 'Fixed discount cannot exceed the subtotal' });
  }
  return res.json(totals);
}

async function findInvoice(id) {
  const [rows] = await getPool().execute(
    `SELECT i.*, p.name AS patient_name, p.phone AS patient_phone,
            p.patient_id AS patient_code, p.address AS patient_address
     FROM invoices i
     LEFT JOIN patients p ON p.id = i.patient_id
     WHERE i.id = ? AND i.deleted_at IS NULL LIMIT 1`,
    [Number(id)],
  );
  return rows[0] || null;
}

async function invoiceExists(id) {
  const [rows] = await getPool().execute(
    'SELECT id FROM invoices WHERE id = ? AND deleted_at IS NULL LIMIT 1',
    [Number(id)],
  );
  return Boolean(rows[0]);
}

async function getItems(invoiceId) {
  const [rows] = await getPool().execute(
    'SELECT * FROM invoice_items WHERE invoice_id = ? ORDER BY id',
    [Number(invoiceId)],
  );
  return rows;
}

async function getPayments(invoiceId) {
  const [rows] = await getPool().execute(
    `SELECT pay.*, u.name AS received_by_name
     FROM payments pay
     LEFT JOIN users u ON u.id = pay.received_by
     WHERE pay.invoice_id = ?
     ORDER BY pay.created_at DESC`,
    [Number(invoiceId)],
  );
  return rows;
}

async function nextInvoiceNumber(connection) {
  const date = new Intl.DateTimeFormat('sv-SE', { timeZone: 'Africa/Kigali' })
    .format(new Date())
    .replace(/-/g, '');
  const prefix = `INV-${date}-`;
  const [rows] = await connection.execute(
    'SELECT invoice_no FROM invoices WHERE invoice_no LIKE ? ORDER BY id DESC LIMIT 1',
    [`${prefix}%`],
  );
  const sequence = rows[0] ? Number.parseInt(rows[0].invoice_no.slice(-4), 10) + 1 : 1;
  if (sequence > 9999) {
    throw new Error('Daily invoice sequence has been exhausted');
  }
  return `${prefix}${String(sequence).padStart(4, '0')}`;
}

async function nextPaymentNumber(connection) {
  const date = new Intl.DateTimeFormat('sv-SE', { timeZone: 'Africa/Kigali' })
    .format(new Date())
    .replace(/-/g, '');
  const prefix = `PAY-${date}-`;
  const [rows] = await connection.execute(
    'SELECT payment_no FROM payments WHERE payment_no LIKE ? ORDER BY id DESC LIMIT 1',
    [`${prefix}%`],
  );
  const sequence = rows[0] ? Number.parseInt(rows[0].payment_no.slice(-4), 10) + 1 : 1;
  if (sequence > 9999) {
    throw new Error('Daily payment sequence has been exhausted');
  }
  return `${prefix}${String(sequence).padStart(4, '0')}`;
}

async function rollbackWithoutMasking(connection) {
  try {
    await connection.rollback();
  } catch (rollbackError) {
    console.error('Failed to roll back billing transaction:', rollbackError);
  }
}

function calculateInvoiceTotals(subtotal, discountType, discountValue, taxRate) {
  const subtotalAmount = roundMoney(subtotal);
  const discountAmount = discountType === 'percent'
    ? roundMoney(subtotalAmount * discountValue / 100)
    : (discountType === 'fixed' ? roundMoney(discountValue) : 0);
  const afterDiscount = roundMoney(subtotalAmount - discountAmount);
  const taxAmount = roundMoney(afterDiscount * taxRate / 100);
  const totalAmount = roundMoney(afterDiscount + taxAmount);
  return {
    subtotal: subtotalAmount,
    discount_amount: discountAmount,
    tax_amount: taxAmount,
    total_amount: totalAmount,
  };
}

function numberValue(value, fallback = 0) {
  if (value == null || value === '') {
    return fallback;
  }
  return typeof value === 'number' || typeof value === 'string' ? Number(value) : NaN;
}

function finiteNonNegative(value) {
  return Number.isFinite(value) && value >= 0;
}

function finitePositive(value) {
  return Number.isFinite(value) && value > 0;
}

function positiveId(value) {
  return Number.isInteger(Number(value)) && Number(value) > 0;
}

function roundMoney(value) {
  return Math.round((value + Number.EPSILON) * 100) / 100;
}

function isDate(value) {
  if (typeof value !== 'string' || !/^\d{4}-\d{2}-\d{2}$/.test(value)) {
    return false;
  }
  const date = new Date(`${value}T00:00:00Z`);
  return !Number.isNaN(date.getTime()) && date.toISOString().slice(0, 10) === value;
}

function todayDate() {
  return new Intl.DateTimeFormat('sv-SE', { timeZone: 'Africa/Kigali' }).format(new Date());
}

module.exports = router;
