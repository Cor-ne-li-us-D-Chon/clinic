const mysql = require('mysql2/promise');

let pool;

function getPool() {
  if (!pool) {
    const requiredVariables = ['DB_HOST', 'DB_DATABASE', 'DB_USERNAME'];
    const missingVariables = requiredVariables.filter((name) => !process.env[name]);

    if (missingVariables.length > 0) {
      throw new Error(`Missing database configuration: ${missingVariables.join(', ')}`);
    }

    pool = mysql.createPool({
      host: process.env.DB_HOST,
      port: Number(process.env.DB_PORT || 3306),
      database: process.env.DB_DATABASE,
      user: process.env.DB_USERNAME,
      password: process.env.DB_PASSWORD || '',
      charset: 'utf8mb4',
      waitForConnections: true,
      connectionLimit: Number(process.env.DB_CONNECTION_LIMIT || 10),
      queueLimit: 0,
      ssl: process.env.DB_SSL === 'true'
        ? { rejectUnauthorized: process.env.DB_SSL_REJECT_UNAUTHORIZED !== 'false' }
        : undefined,
    });
  }

  return pool;
}

module.exports = { getPool };
