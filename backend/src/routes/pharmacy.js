const express = require('express');
const { getPool } = require('../config/database');
const { authenticate, authorize } = require('../middleware/auth');

const router = express.Router();

const pharmacyRoles = authorize('admin', 'pharmacist', 'doctor');
const medicineStatuses = ['active', 'inactive', 'discontinued'];
const categoryStatuses = ['active', 'inactive'];
const writableMedicineFields = [
  'category_id', 'name', 'generic_name', 'brand_name', 'dosage_form', 'strength',
  'unit', 'manufacturer', 'description', 'price_per_unit', 'reorder_level',
  'expiry_date', 'batch_number', 'requires_prescription', 'status',
];

router.use(authenticate, pharmacyRoles);

async function inventorySummary(pool) {
  const [[stats]] = await pool.execute(
    `SELECT
       COUNT(*) AS total,
       SUM(quantity_in_stock <= reorder_level) AS low_stock,
       SUM(quantity_in_stock = 0) AS out_of_stock,
       SUM(expiry_date IS NOT NULL AND expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)) AS expiring
     FROM medicines
     WHERE deleted_at IS NULL`,
  );
  const [lowStock] = await pool.execute(
    `SELECT m.*, mc.name AS category_name
     FROM medicines m
     LEFT JOIN medicine_categories mc ON mc.id = m.category_id
     WHERE m.deleted_at IS NULL AND m.quantity_in_stock <= m.reorder_level
     ORDER BY m.quantity_in_stock ASC, m.name ASC`,
  );
  const [expiring] = await pool.execute(
    `SELECT m.*, mc.name AS category_name
     FROM medicines m
     LEFT JOIN medicine_categories mc ON mc.id = m.category_id
     WHERE m.deleted_at IS NULL
       AND m.expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
     ORDER BY m.expiry_date ASC, m.name ASC`,
  );
  return { stats, lowStock, expiring };
}

router.get(['/inventory', '/inventory/list'], async (req, res, next) => {
  try {
    const pool = getPool();
    const summary = await inventorySummary(pool);
    return res.json({
      stats: {
        total: Number(summary.stats.total),
        low_stock: Number(summary.stats.low_stock || 0),
        out_of_stock: Number(summary.stats.out_of_stock || 0),
        expiring: Number(summary.stats.expiring || 0),
      },
      low_stock: summary.lowStock,
      expiring: summary.expiring,
    });
  } catch (error) {
    return next(error);
  }
});

router.get('/', async (req, res, next) => {
  try {
    const pool = getPool();
    const summary = await inventorySummary(pool);
    return res.json({
      stats: {
        total: Number(summary.stats.total),
        low_stock: Number(summary.stats.low_stock || 0),
        out_of_stock: Number(summary.stats.out_of_stock || 0),
        expiring: Number(summary.stats.expiring || 0),
      },
      lowStock: summary.lowStock,
      expiring: summary.expiring,
    });
  } catch (error) {
    return next(error);
  }
});

router.get('/expiry', async (req, res, next) => {
  return getExpiring(req, res, next);
});

router.get('/expiring', async (req, res, next) => {
  return getExpiring(req, res, next);
});

router.get(['/stock', '/stock/low', '/low-stock'], async (req, res, next) => {
  try {
    const [rows] = await getPool().execute(
      `SELECT m.*, mc.name AS category_name
       FROM medicines m
       LEFT JOIN medicine_categories mc ON mc.id = m.category_id
       WHERE m.deleted_at IS NULL AND m.quantity_in_stock <= m.reorder_level
       ORDER BY m.quantity_in_stock ASC, m.name ASC`,
    );
    return res.json(rows);
  } catch (error) {
    return next(error);
  }
});

router.get('/movements', async (req, res, next) => {
  try {
    const limit = Math.min(100, Math.max(1, Number.parseInt(req.query.limit, 10) || 50));
    const values = [limit];
    let filter = '';
    if (typeof req.query.type === 'string' && req.query.type) {
      const types = ['in', 'out', 'adjustment', 'expired', 'returned'];
      if (!types.includes(req.query.type)) {
        return res.status(400).json({ error: 'Movement type is invalid' });
      }
      filter = ' AND im.type = ?';
      values.unshift(req.query.type);
    }
    const [rows] = await getPool().execute(
      `SELECT im.*, m.name AS medicine_name, m.medicine_code,
              u.name AS performed_by_name
       FROM inventory_movements im
       LEFT JOIN medicines m ON m.id = im.medicine_id
       LEFT JOIN users u ON u.id = im.performed_by
       WHERE 1=1${filter}
       ORDER BY im.created_at DESC, im.id DESC
       LIMIT ?`,
      values,
    );
    return res.json(rows);
  } catch (error) {
    return next(error);
  }
});

router.get('/categories', async (req, res, next) => {
  try {
    const conditions = [];
    const values = [];
    if (req.query.status) {
      if (!categoryStatuses.includes(req.query.status)) {
        return res.status(400).json({ error: 'Category status must be active or inactive' });
      }
      conditions.push('status = ?');
      values.push(req.query.status);
    }
    const where = conditions.length ? `WHERE ${conditions.join(' AND ')}` : '';
    const [rows] = await getPool().execute(
      `SELECT * FROM medicine_categories ${where} ORDER BY name ASC`,
      values,
    );
    return res.json(rows);
  } catch (error) {
    return next(error);
  }
});

router.get('/categories/:id', async (req, res, next) => {
  try {
    const [rows] = await getPool().execute(
      'SELECT * FROM medicine_categories WHERE id = ?',
      [req.params.id],
    );
    if (!rows[0]) return res.status(404).json({ error: 'Category not found' });
    return res.json({ category: rows[0] });
  } catch (error) {
    return next(error);
  }
});

router.post('/categories', async (req, res, next) => {
  const error = validateCategory(req.body, true);
  if (error) return res.status(400).json({ error });
  try {
    const [result] = await getPool().execute(
      'INSERT INTO medicine_categories (name, description, status) VALUES (?, ?, ?)',
      [req.body.name.trim(), req.body.description?.trim() || null, req.body.status || 'active'],
    );
    const [rows] = await getPool().execute(
      'SELECT * FROM medicine_categories WHERE id = ?',
      [result.insertId],
    );
    return res.status(201).json({ category: rows[0] });
  } catch (error) {
    if (error.code === 'ER_DUP_ENTRY') {
      return res.status(409).json({ error: 'A category with this name already exists' });
    }
    return next(error);
  }
});

router.put('/categories/:id', async (req, res, next) => {
  return updateCategory(req, res, next);
});

router.patch('/categories/:id', async (req, res, next) => {
  return updateCategory(req, res, next);
});

router.delete('/categories/:id', async (req, res, next) => {
  try {
    const [result] = await getPool().execute(
      'DELETE FROM medicine_categories WHERE id = ?',
      [req.params.id],
    );
    if (result.affectedRows === 0) {
      return res.status(404).json({ error: 'Category not found' });
    }
    return res.status(204).end();
  } catch (error) {
    return next(error);
  }
});

router.get('/medicines', async (req, res, next) => {
  try {
    const page = Math.max(1, Number.parseInt(req.query.page, 10) || 1);
    const perPage = Math.min(100, Math.max(1, Number.parseInt(req.query.per_page, 10) || 15));
    const conditions = ['m.deleted_at IS NULL'];
    const values = [];
    const search = typeof req.query.search === 'string' ? req.query.search.trim() : '';
    if (search) {
      conditions.push('(m.name LIKE ? OR m.generic_name LIKE ? OR m.medicine_code LIKE ?)');
      values.push(`%${search}%`, `%${search}%`, `%${search}%`);
    }
    if (req.query.category_id) {
      if (!isPositiveInt(req.query.category_id)) {
        return res.status(400).json({ error: 'Category id must be a positive integer' });
      }
      conditions.push('m.category_id = ?');
      values.push(Number(req.query.category_id));
    }
    if (req.query.status) {
      if (!medicineStatuses.includes(req.query.status)) {
        return res.status(400).json({ error: 'Medicine status is invalid' });
      }
      conditions.push('m.status = ?');
      values.push(req.query.status);
    }
    if (req.query.low_stock === '1' || req.query.low_stock === 'true') {
      conditions.push('m.quantity_in_stock <= m.reorder_level');
    }

    const where = conditions.join(' AND ');
    const offset = (page - 1) * perPage;
    const pool = getPool();
    const [data] = await pool.execute(
      `SELECT m.*, mc.name AS category_name
       FROM medicines m
       LEFT JOIN medicine_categories mc ON mc.id = m.category_id
       WHERE ${where}
       ORDER BY m.name ASC
       LIMIT ? OFFSET ?`,
      [...values, perPage, offset],
    );
    const [countRows] = await pool.execute(
      `SELECT COUNT(*) AS total
       FROM medicines m
       WHERE ${where}`,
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

router.post('/medicines', async (req, res, next) => {
  const validationError = validateMedicine(req.body, true);
  if (validationError) return res.status(400).json({ error: validationError });

  let connection;
  try {
    connection = await getPool().getConnection();
    await connection.beginTransaction();
    if (req.body.category_id != null
        && !(await categoryExists(connection, req.body.category_id))) {
      await rollbackQuietly(connection);
      return res.status(400).json({ error: 'Selected category does not exist' });
    }
    const code = await nextMedicineCode(connection);
    const initialStock = isNonNegativeInt(req.body.quantity_in_stock)
      ? Number(req.body.quantity_in_stock)
      : 0;
    const fields = medicineFields(req.body);
    const [result] = await insertFields(connection, 'medicines', {
      category_id: fields.category_id ?? null,
      medicine_code: code,
      name: fields.name,
      generic_name: fields.generic_name ?? null,
      brand_name: fields.brand_name ?? null,
      dosage_form: fields.dosage_form ?? null,
      strength: fields.strength ?? null,
      unit: fields.unit ?? 'unit',
      manufacturer: fields.manufacturer ?? null,
      description: fields.description ?? null,
      price_per_unit: fields.price_per_unit,
      quantity_in_stock: initialStock,
      reorder_level: fields.reorder_level,
      expiry_date: fields.expiry_date ?? null,
      batch_number: fields.batch_number ?? null,
      requires_prescription: fields.requires_prescription ?? 0,
      status: fields.status,
    });
    if (initialStock > 0) {
      await connection.execute(
        `INSERT INTO inventory_movements
           (medicine_id, type, quantity, balance_after, reference, reason, performed_by)
         VALUES (?, 'in', ?, ?, 'Initial stock', 'Initial stock', ?)`,
        [result.insertId, initialStock, initialStock, req.user.id],
      );
    }
    await connection.commit();
    return res.status(201).json({ medicine: await findMedicine(result.insertId) });
  } catch (error) {
    await rollbackQuietly(connection);
    if (error.code === 'ER_DUP_ENTRY') {
      return res.status(409).json({ error: 'A medicine with this code already exists' });
    }
    return next(error);
  } finally {
    if (connection) connection.release();
  }
});

router.get('/medicines/:id', async (req, res, next) => {
  try {
    const medicine = await findMedicine(req.params.id);
    if (!medicine) return res.status(404).json({ error: 'Medicine not found' });
    const [movements] = await getPool().execute(
      `SELECT im.*, u.name AS performed_by_name
       FROM inventory_movements im
       LEFT JOIN users u ON u.id = im.performed_by
       WHERE im.medicine_id = ?
       ORDER BY im.created_at DESC, im.id DESC
       LIMIT 50`,
      [req.params.id],
    );
    return res.json({ medicine, movements });
  } catch (error) {
    return next(error);
  }
});

router.put('/medicines/:id', async (req, res, next) => {
  return updateMedicine(req, res, next);
});

router.patch('/medicines/:id', async (req, res, next) => {
  return updateMedicine(req, res, next);
});

router.delete('/medicines/:id', async (req, res, next) => {
  try {
    const [result] = await getPool().execute(
      'UPDATE medicines SET deleted_at = NOW() WHERE id = ? AND deleted_at IS NULL',
      [req.params.id],
    );
    if (result.affectedRows === 0) {
      return res.status(404).json({ error: 'Medicine not found' });
    }
    return res.status(204).end();
  } catch (error) {
    return next(error);
  }
});

router.post('/medicines/:id/adjust', async (req, res, next) => {
  return adjustMedicineStock(req, res, next);
});

router.post('/medicines/:id/stock', async (req, res, next) => {
  return adjustMedicineStock(req, res, next);
});

router.post('/stock/adjust', async (req, res, next) => {
  const medicineId = req.body?.medicine_id;
  if (medicineId == null) {
    return res.status(400).json({ error: 'Medicine id is required' });
  }
  req.params.id = medicineId;
  return adjustMedicineStock(req, res, next);
});

router.get('/medicines/:id/movements', async (req, res, next) => {
  try {
    const limit = Math.min(100, Math.max(1, Number.parseInt(req.query.limit, 10) || 50));
    const [rows] = await getPool().execute(
      `SELECT im.*, u.name AS performed_by_name
       FROM inventory_movements im
       LEFT JOIN users u ON u.id = im.performed_by
       WHERE im.medicine_id = ?
       ORDER BY im.created_at DESC, im.id DESC
       LIMIT ?`,
      [req.params.id, limit],
    );
    return res.json(rows);
  } catch (error) {
    return next(error);
  }
});

router.get('/medicines/:id/movement-history', async (req, res, next) => {
  req.url = `/medicines/${req.params.id}/movements`;
  // Express dispatch to this route is avoided by retaining the existing response handler logic.
  try {
    const limit = Math.min(100, Math.max(1, Number.parseInt(req.query.limit, 10) || 50));
    const [rows] = await getPool().execute(
      `SELECT im.*, u.name AS performed_by_name
       FROM inventory_movements im
       LEFT JOIN users u ON u.id = im.performed_by
       WHERE im.medicine_id = ?
       ORDER BY im.created_at DESC, im.id DESC
       LIMIT ?`,
      [req.params.id, limit],
    );
    return res.json(rows);
  } catch (error) {
    return next(error);
  }
});

router.get('/dispense/medicines', async (req, res, next) => {
  try {
    const [rows] = await getPool().execute(
      `SELECT id, name, generic_name, strength, unit, quantity_in_stock, price_per_unit
       FROM medicines
       WHERE status = 'active' AND quantity_in_stock > 0 AND deleted_at IS NULL
       ORDER BY name`,
    );
    return res.json(rows);
  } catch (error) {
    return next(error);
  }
});

router.post('/dispense', async (req, res, next) => {
  const body = req.body;
  if (!body || !isPositiveInt(body.patient_id)) {
    return res.status(400).json({ error: 'A valid patient id is required' });
  }
  if (!Array.isArray(body.items) || body.items.length === 0) {
    return res.status(400).json({ error: 'At least one medicine is required' });
  }

  let connection;
  try {
    connection = await getPool().getConnection();
    await connection.beginTransaction();
    const [patients] = await connection.execute(
      'SELECT id FROM patients WHERE id = ? AND deleted_at IS NULL LIMIT 1',
      [body.patient_id],
    );
    if (!patients[0]) {
      await rollbackQuietly(connection);
      return res.status(404).json({ error: 'Patient not found' });
    }

    const combined = new Map();
    for (const item of body.items) {
      if (!item || !isPositiveInt(item.medicine_id)
          || !isPositiveInt(item.quantity)) {
        await rollbackQuietly(connection);
        return res.status(400).json({ error: 'Each item requires a valid medicine id and positive quantity' });
      }
      const id = Number(item.medicine_id);
      combined.set(id, (combined.get(id) || 0) + Number(item.quantity));
    }

    const reference = await nextDispenseReference(connection);
    const dispensed = [];
    for (const [medicineId, quantity] of combined.entries()) {
      const [rows] = await connection.execute(
        `SELECT id, name, quantity_in_stock
         FROM medicines
         WHERE id = ? AND deleted_at IS NULL
         FOR UPDATE`,
        [medicineId],
      );
      const medicine = rows[0];
      if (!medicine) {
        await rollbackQuietly(connection);
        return res.status(404).json({ error: 'Medicine not found' });
      }
      if (medicine.quantity_in_stock < quantity) {
        await rollbackQuietly(connection);
        return res.status(409).json({
          error: `Insufficient stock for ${medicine.name}`,
          medicine_id: medicineId,
          available: medicine.quantity_in_stock,
          requested: quantity,
        });
      }
      const balance = medicine.quantity_in_stock - quantity;
      await connection.execute(
        'UPDATE medicines SET quantity_in_stock = ?, updated_at = NOW() WHERE id = ?',
        [balance, medicineId],
      );
      await connection.execute(
        `INSERT INTO inventory_movements
           (medicine_id, type, quantity, balance_after, reference, reason, performed_by)
         VALUES (?, 'out', ?, ?, ?, ?, ?)`,
        [medicineId, -quantity, balance, reference,
          typeof body.notes === 'string' && body.notes.trim() ? body.notes.trim() : 'Medicine dispensed',
          req.user.id],
      );
      dispensed.push({ medicine_id: medicineId, quantity, balance_after: balance });
    }
    await connection.commit();
    return res.status(201).json({
      reference,
      patient_id: Number(body.patient_id),
      dispensed,
    });
  } catch (error) {
    await rollbackQuietly(connection);
    return next(error);
  } finally {
    if (connection) connection.release();
  }
});

async function updateMedicine(req, res, next) {
  const validationError = validateMedicine(req.body, false);
  if (validationError) return res.status(400).json({ error: validationError });

  let connection;
  try {
    connection = await getPool().getConnection();
    await connection.beginTransaction();
    const [existing] = await connection.execute(
      'SELECT id FROM medicines WHERE id = ? AND deleted_at IS NULL FOR UPDATE',
      [req.params.id],
    );
    if (!existing[0]) {
      await rollbackQuietly(connection);
      return res.status(404).json({ error: 'Medicine not found' });
    }
    if (req.body.category_id != null
        && !(await categoryExists(connection, req.body.category_id))) {
      await rollbackQuietly(connection);
      return res.status(400).json({ error: 'Selected category does not exist' });
    }
    const fields = medicineFields(req.body);
    const updates = [];
    const values = [];
    for (const field of writableMedicineFields) {
      if (Object.prototype.hasOwnProperty.call(req.body, field)) {
        updates.push(`${field} = ?`);
        values.push(fields[field]);
      }
    }
    if (updates.length) {
      values.push(req.params.id);
      await connection.execute(
        `UPDATE medicines SET ${updates.join(', ')}, updated_at = NOW() WHERE id = ?`,
        values,
      );
    }
    await connection.commit();
    return res.json({ medicine: await findMedicine(req.params.id) });
  } catch (error) {
    await rollbackQuietly(connection);
    return next(error);
  } finally {
    if (connection) connection.release();
  }
}

async function adjustMedicineStock(req, res, next) {
  if (!isPositiveInt(req.params.id)) {
    return res.status(400).json({ error: 'A valid medicine id is required' });
  }
  if (!req.body || typeof req.body !== 'object') {
    return res.status(400).json({ error: 'Request body must be an object' });
  }

  const rawType = req.body.type || req.body.adj_type || 'in';
  const allowedTypes = ['in', 'out', 'adjustment', 'expired', 'returned'];
  if (!allowedTypes.includes(rawType)) {
    return res.status(400).json({ error: 'Stock adjustment type is invalid' });
  }
  if (req.body.new_quantity != null && !isNonNegativeInt(req.body.new_quantity)) {
    return res.status(400).json({ error: 'New quantity must be a non-negative integer' });
  }
  if (req.body.delta != null && !Number.isInteger(Number(req.body.delta))) {
    return res.status(400).json({ error: 'Delta must be an integer' });
  }
  if (req.body.quantity != null && !Number.isInteger(Number(req.body.quantity))) {
    return res.status(400).json({ error: 'Quantity must be an integer' });
  }

  let connection;
  try {
    connection = await getPool().getConnection();
    await connection.beginTransaction();
    const [rows] = await connection.execute(
      'SELECT id, quantity_in_stock FROM medicines WHERE id = ? AND deleted_at IS NULL FOR UPDATE',
      [req.params.id],
    );
    const medicine = rows[0];
    if (!medicine) {
      await rollbackQuietly(connection);
      return res.status(404).json({ error: 'Medicine not found' });
    }

    let delta;
    let movementType = rawType;
    if (req.body.new_quantity != null) {
      delta = Number(req.body.new_quantity) - medicine.quantity_in_stock;
      movementType = 'adjustment';
    } else if (req.body.delta != null) {
      delta = Number(req.body.delta);
      movementType = rawType === 'adjustment' ? 'adjustment' : rawType;
    } else {
      const quantity = Number(req.body.quantity || req.body.adj_quantity);
      if (!Number.isInteger(quantity) || (quantity === 0 && rawType !== 'adjustment')) {
        await rollbackQuietly(connection);
        return res.status(400).json({ error: 'A positive adjustment quantity is required' });
      }
      if (rawType === 'out' || rawType === 'expired') delta = -Math.abs(quantity);
      else if (rawType === 'adjustment') delta = quantity;
      else delta = Math.abs(quantity);
    }

    const newQuantity = medicine.quantity_in_stock + delta;
    if (newQuantity < 0) {
      await rollbackQuietly(connection);
      return res.status(409).json({ error: 'Stock adjustment would result in negative stock' });
    }
    const movementQuantity = delta;
    const reason = typeof req.body.reason === 'string' && req.body.reason.trim()
      ? req.body.reason.trim()
      : 'Manual stock adjustment';
    const reference = typeof req.body.reference === 'string' && req.body.reference.trim()
      ? req.body.reference.trim()
      : null;

    await connection.execute(
      'UPDATE medicines SET quantity_in_stock = ?, updated_at = NOW() WHERE id = ?',
      [newQuantity, req.params.id],
    );
    await connection.execute(
      `INSERT INTO inventory_movements
         (medicine_id, type, quantity, balance_after, reference, reason, performed_by)
       VALUES (?, ?, ?, ?, ?, ?, ?)`,
      [req.params.id, movementType, movementQuantity, newQuantity, reference, reason, req.user.id],
    );
    await connection.commit();
    const updated = await findMedicine(req.params.id);
    return res.json({ medicine: updated });
  } catch (error) {
    await rollbackQuietly(connection);
    return next(error);
  } finally {
    if (connection) connection.release();
  }
}

async function updateCategory(req, res, next) {
  const validationError = validateCategory(req.body, false);
  if (validationError) return res.status(400).json({ error: validationError });
  try {
    const [existing] = await getPool().execute(
      'SELECT id FROM medicine_categories WHERE id = ?',
      [req.params.id],
    );
    if (!existing[0]) return res.status(404).json({ error: 'Category not found' });

    const fields = [];
    const values = [];
    if (Object.prototype.hasOwnProperty.call(req.body, 'name')) {
      fields.push('name = ?');
      values.push(req.body.name.trim());
    }
    if (Object.prototype.hasOwnProperty.call(req.body, 'description')) {
      fields.push('description = ?');
      values.push(req.body.description?.trim() || null);
    }
    if (Object.prototype.hasOwnProperty.call(req.body, 'status')) {
      fields.push('status = ?');
      values.push(req.body.status);
    }
    if (fields.length) {
      values.push(req.params.id);
      await getPool().execute(
        `UPDATE medicine_categories SET ${fields.join(', ')}, updated_at = NOW() WHERE id = ?`,
        values,
      );
    }
    const [rows] = await getPool().execute(
      'SELECT * FROM medicine_categories WHERE id = ?',
      [req.params.id],
    );
    return res.json({ category: rows[0] });
  } catch (error) {
    if (error.code === 'ER_DUP_ENTRY') {
      return res.status(409).json({ error: 'A category with this name already exists' });
    }
    return next(error);
  }
}

async function getExpiring(req, res, next) {
  try {
    const days = req.query.days == null ? 30 : Number(req.query.days);
    if (!Number.isInteger(days) || days < 0 || days > 3650) {
      return res.status(400).json({ error: 'Days must be an integer between 0 and 3650' });
    }
    const [rows] = await getPool().execute(
      `SELECT m.*, mc.name AS category_name,
              DATEDIFF(m.expiry_date, CURDATE()) AS days_left
       FROM medicines m
       LEFT JOIN medicine_categories mc ON mc.id = m.category_id
       WHERE m.deleted_at IS NULL
         AND m.expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL ? DAY)
       ORDER BY m.expiry_date ASC, m.name ASC`,
      [days],
    );
    return res.json(rows);
  } catch (error) {
    return next(error);
  }
}

async function findMedicine(id) {
  const [rows] = await getPool().execute(
    `SELECT m.*, mc.name AS category_name
     FROM medicines m
     LEFT JOIN medicine_categories mc ON mc.id = m.category_id
     WHERE m.id = ? AND m.deleted_at IS NULL
     LIMIT 1`,
    [id],
  );
  return rows[0] || null;
}

async function categoryExists(connection, id) {
  if (!isPositiveInt(id)) return false;
  const [rows] = await connection.execute(
    'SELECT id FROM medicine_categories WHERE id = ?',
    [Number(id)],
  );
  return Boolean(rows[0]);
}

async function rollbackQuietly(connection) {
  if (!connection) return;
  try {
    await connection.rollback();
  } catch (rollbackError) {
    console.error('Pharmacy transaction rollback failed:', rollbackError);
  }
}

async function nextMedicineCode(connection) {
  const [rows] = await connection.execute(
    'SELECT medicine_code FROM medicines ORDER BY id DESC LIMIT 1',
  );
  let sequence = 1;
  if (rows[0]) {
    const match = String(rows[0].medicine_code).match(/(\d+)$/);
    if (match) sequence = Number(match[1]) + 1;
  }
  return `MED-${String(sequence).padStart(3, '0')}`;
}

async function nextDispenseReference(connection) {
  const date = new Intl.DateTimeFormat('sv-SE', { timeZone: 'UTC' })
    .format(new Date())
    .replace(/-/g, '');
  const prefix = `DISP-${date}-`;
  const [rows] = await connection.execute(
    'SELECT reference FROM inventory_movements WHERE reference LIKE ? ORDER BY id DESC LIMIT 1',
    [`${prefix}%`],
  );
  let sequence = 1;
  if (rows[0]) {
    const parsed = Number.parseInt(String(rows[0].reference).slice(-4), 10);
    if (Number.isInteger(parsed)) sequence = parsed + 1;
  }
  if (sequence > 9999) throw new Error('Daily dispense reference sequence has been exhausted');
  return `${prefix}${String(sequence).padStart(4, '0')}`;
}

function validateMedicine(body, required) {
  if (!body || typeof body !== 'object' || Array.isArray(body)) {
    return 'Request body must be an object';
  }
  if (required) {
    if (typeof body.name !== 'string' || body.name.trim().length < 2 || body.name.trim().length > 150) {
      return 'Name must be between 2 and 150 characters';
    }
    if (!isMoney(body.price_per_unit)) return 'Price per unit must be a valid non-negative amount';
    if (!isNonNegativeInt(body.reorder_level)) return 'Reorder level must be a non-negative integer';
    if (!medicineStatuses.includes(body.status)) return 'Medicine status is invalid';
  } else {
    if (Object.prototype.hasOwnProperty.call(body, 'name')
        && (typeof body.name !== 'string' || body.name.trim().length < 2 || body.name.trim().length > 150)) {
      return 'Name must be between 2 and 150 characters';
    }
    if (Object.prototype.hasOwnProperty.call(body, 'price_per_unit') && !isMoney(body.price_per_unit)) {
      return 'Price per unit must be a valid non-negative amount';
    }
    if (Object.prototype.hasOwnProperty.call(body, 'reorder_level') && !isNonNegativeInt(body.reorder_level)) {
      return 'Reorder level must be a non-negative integer';
    }
    if (Object.prototype.hasOwnProperty.call(body, 'status') && !medicineStatuses.includes(body.status)) {
      return 'Medicine status is invalid';
    }
  }
  if (body.category_id != null && !isPositiveInt(body.category_id)) {
    return 'Category id must be a positive integer';
  }
  if (body.expiry_date != null && body.expiry_date !== '' && !isDate(body.expiry_date)) {
    return 'Expiry date must be a valid YYYY-MM-DD date';
  }
  if (body.requires_prescription != null
      && ![true, false, 0, 1, '0', '1'].includes(body.requires_prescription)) {
    return 'requires_prescription must be 0 or 1';
  }
  if (body.quantity_in_stock != null && !isNonNegativeInt(body.quantity_in_stock)) {
    return 'Quantity in stock must be a non-negative integer';
  }
  return null;
}

function validateCategory(body, required) {
  if (!body || typeof body !== 'object' || Array.isArray(body)) {
    return 'Request body must be an object';
  }
  if (required
      && (typeof body.name !== 'string' || body.name.trim().length < 2 || body.name.trim().length > 100)) {
    return 'Category name must be between 2 and 100 characters';
  }
  if (Object.prototype.hasOwnProperty.call(body, 'name')
      && (typeof body.name !== 'string' || body.name.trim().length < 2 || body.name.trim().length > 100)) {
    return 'Category name must be between 2 and 100 characters';
  }
  if (Object.prototype.hasOwnProperty.call(body, 'status') && !categoryStatuses.includes(body.status)) {
    return 'Category status must be active or inactive';
  }
  return null;
}

function medicineFields(body) {
  const data = {};
  for (const field of writableMedicineFields) {
    if (Object.prototype.hasOwnProperty.call(body, field)) {
      if (field === 'category_id') {
        data[field] = body[field] == null || body[field] === '' ? null : Number(body[field]);
      } else if (field === 'expiry_date') {
        data[field] = body[field] == null || body[field] === '' ? null : body[field];
      } else if (field === 'requires_prescription') {
        data[field] = body[field] === true || body[field] === 1 || body[field] === '1' ? 1 : 0;
      } else if (field === 'price_per_unit') {
        data[field] = Number(body[field]).toFixed(2);
      } else if (field === 'reorder_level') {
        data[field] = Number(body[field]);
      } else {
        data[field] = body[field] == null || body[field] === '' ? null : body[field];
      }
    } else if (field === 'unit') {
      data[field] = 'tablet';
    } else if (field === 'requires_prescription') {
      data[field] = 1;
    } else if (field === 'status') {
      data[field] = 'active';
    } else if (field === 'reorder_level') {
      data[field] = 10;
    } else if (field === 'price_per_unit') {
      data[field] = '0.00';
    } else {
      data[field] = null;
    }
  }
  data.name = typeof body.name === 'string' ? body.name.trim() : body.name;
  return data;
}

async function insertFields(connection, table, fields) {
  const columns = Object.keys(fields);
  const placeholders = columns.map(() => '?').join(', ');
  return connection.execute(
    `INSERT INTO ${table} (${columns.join(', ')}) VALUES (${placeholders})`,
    Object.values(fields),
  );
}

function isPositiveInt(value) {
  return Number.isInteger(Number(value)) && Number(value) > 0;
}

function isNonNegativeInt(value) {
  return Number.isInteger(Number(value)) && Number(value) >= 0;
}

function isMoney(value) {
  if (value == null || value === '') return false;
  const number = Number(value);
  return Number.isFinite(number) && number >= 0 && number <= 99999999.99;
}

function isDate(value) {
  if (typeof value !== 'string' || !/^\d{4}-\d{2}-\d{2}$/.test(value)) return false;
  const date = new Date(`${value}T00:00:00Z`);
  return !Number.isNaN(date.getTime()) && date.toISOString().slice(0, 10) === value;
}

module.exports = router;
