const express = require('express');
const { getPool } = require('../config/database');

const router = express.Router();

router.get('/', (req, res) => {
  res.json({ status: 'ok', service: 'clinic-system-api' });
});

router.get('/db', async (req, res, next) => {
  try {
    await getPool().query('SELECT 1');
    res.json({ status: 'ok', database: 'reachable' });
  } catch (error) {
    next(error);
  }
});

module.exports = router;
