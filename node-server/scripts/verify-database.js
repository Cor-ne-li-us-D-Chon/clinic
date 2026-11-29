const path = require('node:path');
require('dotenv').config({ path: path.resolve(__dirname, '../.env') });
require('dotenv').config({ path: path.resolve(__dirname, '../../.env') });

const { getPool } = require('../src/config/database');

async function verifyDatabase() {
  const pool = getPool();
  const tables = [
    'roles',
    'users',
    'departments',
    'patients',
    'doctors',
    'appointments',
    'medical_records',
    'patient_accounts',
    'patient_notifications',
    'portal_announcements',
  ];

  const report = {};
  for (const table of tables) {
    try {
      const [rows] = await pool.query(`SELECT COUNT(*) AS count FROM \`${table}\``);
      report[table] = Number(rows[0].count);
    } catch (error) {
      report[table] = { error: error.code || error.message };
    }
  }

  console.log(JSON.stringify(report, null, 2));
  await pool.end();
  if (Object.values(report).some((value) => typeof value === 'object')) {
    process.exitCode = 1;
  }
}

verifyDatabase().catch((error) => {
  console.error(error.message);
  process.exitCode = 1;
});
