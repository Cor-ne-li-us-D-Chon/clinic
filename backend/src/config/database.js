const { Pool } = require('pg');

let pool;
let adapter;

function normalizeSql(sql) {
  let normalized = String(sql).replace(/`([^`]+)`/g, '"$1"');
  normalized = normalized.replace(/\bDATE_FORMAT\s*\(([^,]+),\s*'%Y-%m-%d'\)/gi, "TO_CHAR($1::timestamp, 'YYYY-MM-DD')");
  normalized = normalized.replace(/\bDATE_FORMAT\s*\(([^,]+),\s*'%Y-%m'\)/gi, "TO_CHAR($1::timestamp, 'YYYY-MM')");
  normalized = normalized.replace(/\bTIME_FORMAT\s*\(([^,]+),\s*'%H:%i:%s'\)/gi, "TO_CHAR($1, 'HH24:MI:SS')");
  normalized = normalized.replace(/\bDATEDIFF\s*\(([^,]+),\s*([^)]+)\)/gi, '($1::date - $2::date)');
  normalized = normalized.replace(/\bMONTH\s*\(([^)]+)\)/gi, 'EXTRACT(MONTH FROM $1)');
  normalized = normalized.replace(/\bYEAR\s*\(([^)]+)\)/gi, 'EXTRACT(YEAR FROM $1)');
  normalized = normalized.replace(/\bIF\s*\(([^,]+),([^,]+),([^,)]+)\)/gi,
    (_, condition, yes, no) => `(CASE WHEN ${condition.trim()} THEN ${yes.trim()} ELSE ${no.trim()} END)`);
  normalized = normalized.replace(/\b(is_published|is_available|is_paid|reminder_sent|is_confidential|requires_prescription|is_read)\s*=\s*1\b/gi, '$1 = TRUE');
  normalized = normalized.replace(/\b(is_published|is_available|is_paid|reminder_sent|is_confidential|requires_prescription|is_read)\s*=\s*0\b/gi, '$1 = FALSE');
  normalized = normalized.replace(/\bNOW\(\)/gi, 'CURRENT_TIMESTAMP');
  normalized = normalized.replace(/\bCURDATE\(\)/gi, 'CURRENT_DATE');
  normalized = normalized.replace(/\bCURTIME\(\)/gi, 'CURRENT_TIME');
  normalized = normalized.replace(/\bIFNULL\s*\(/gi, 'COALESCE(');
  normalized = normalized.replace(/\bDATE_ADD\(([^,]+),\s*INTERVAL\s+(\d+)\s+(DAY|HOUR|MINUTE)\)/gi,
    (_, expression, amount, unit) => `(${expression.trim()} + INTERVAL '${amount} ${unit.toLowerCase()}')`);
  normalized = normalized.replace(/\bDATE_SUB\(([^,]+),\s*INTERVAL\s+(\d+)\s+(DAY|HOUR|MINUTE)\)/gi,
    (_, expression, amount, unit) => `(${expression.trim()} - INTERVAL '${amount} ${unit.toLowerCase()}')`);
  let placeholder = 0;
  normalized = normalized.replace(/\?/g, () => `$${++placeholder}`);
  return normalized;
}

function mutationResult(result) {
  return {
    affectedRows: result.rowCount,
    insertId: result.rows[0]?.id ? Number(result.rows[0].id) : 0,
  };
}

async function execute(client, sql, params = []) {
  let normalized = normalizeSql(sql);
  if (/^\s*INSERT\s+INTO\b/i.test(normalized) && !/\bRETURNING\b/i.test(normalized) && /;\s*$/.test(normalized)) {
    normalized = normalized.replace(/;\s*$/, ' RETURNING id;');
  } else if (/^\s*INSERT\s+INTO\b/i.test(normalized) && !/\bRETURNING\b/i.test(normalized)) {
    normalized = `${normalized} RETURNING id`;
  }
  const result = await client.query(normalized, params);
  if (/^\s*(SELECT|WITH|SHOW|DESCRIBE|PRAGMA)\b/i.test(normalized)) {
    return [result.rows, result.fields || []];
  }
  return [mutationResult(result), result.fields || []];
}

function createClient(client) {
  return {
    query: (sql, params) => client.query(normalizeSql(sql), params),
    execute: (sql, params) => execute(client, sql, params),
    beginTransaction: () => client.query('BEGIN'),
    commit: () => client.query('COMMIT'),
    rollback: () => client.query('ROLLBACK'),
    release: () => client.release(),
  };
}

function getPool() {
  if (!pool) {
    const connectionString = process.env.DATABASE_URL;
    if (!connectionString) {
      throw new Error('DATABASE_URL must be configured for PostgreSQL');
    }
    pool = new Pool({
      connectionString,
      ssl: process.env.DB_SSL === 'true'
        ? { rejectUnauthorized: process.env.DB_SSL_REJECT_UNAUTHORIZED !== 'false' }
        : undefined,
      max: Number(process.env.DB_CONNECTION_LIMIT || 10),
    });
    adapter = {
      query: (sql, params) => pool.query(normalizeSql(sql), params),
      execute: (sql, params) => execute(pool, sql, params),
      getConnection: async () => {
        const client = await pool.connect();
        return createClient(client);
      },
    };
  }
  return adapter;
}

module.exports = { getPool, normalizeSql };
