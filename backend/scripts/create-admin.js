require('dotenv').config({ path: require('node:path').resolve(__dirname, '../.env') });

const bcrypt = require('bcryptjs');
const readline = require('node:readline');
const { getPool } = require('../src/config/database');

const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
const passwordPattern = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).{8,}$/;

function validateAdminInput(input) {
  const name = typeof input?.name === 'string' ? input.name.trim() : '';
  const email = typeof input?.email === 'string' ? input.email.trim().toLowerCase() : '';
  const password = typeof input?.password === 'string' ? input.password : '';
  const passwordConfirmation = typeof input?.passwordConfirmation === 'string'
    ? input.passwordConfirmation
    : '';

  if (!name || name.length > 100) {
    throw new Error('Name must be between 1 and 100 characters');
  }
  if (email.length > 150 || !emailPattern.test(email)) {
    throw new Error('Enter a valid email address (maximum 150 characters)');
  }
  if (!passwordPattern.test(password)) {
    throw new Error('Password must be at least 8 characters and include uppercase, lowercase, number, and special character');
  }
  if (password !== passwordConfirmation) {
    throw new Error('Password confirmation does not match');
  }

  return { name, email, password };
}

async function createInitialAdmin(input, pool) {
  const { name, email, password } = validateAdminInput(input);
  const connection = await (pool || getPool()).getConnection();
  let transactionStarted = false;

  try {
    await connection.beginTransaction();
    transactionStarted = true;

    const [roles] = await connection.execute(
      'SELECT id FROM roles WHERE slug = ? LIMIT 1 FOR UPDATE',
      ['admin'],
    );
    if (roles.length === 0) {
      throw new Error('Administrator role is missing; initialize the database with database/clinic_schema.sql');
    }

    const [admins] = await connection.execute(
      'SELECT id FROM users WHERE role_id = ? AND deleted_at IS NULL LIMIT 1 FOR UPDATE',
      [roles[0].id],
    );
    if (admins.length > 0) {
      throw new Error('An administrator already exists; initial setup can only be used once');
    }

    const passwordHash = await bcrypt.hash(password, 12);
    const [result] = await connection.execute(
      `INSERT INTO users (role_id, name, email, password, status, email_verified_at)
       VALUES (?, ?, ?, ?, 'active', NOW())`,
      [roles[0].id, name, email, passwordHash],
    );

    await connection.commit();
    transactionStarted = false;
    return { id: result.insertId, name, email };
  } catch (error) {
    if (transactionStarted) {
      try {
        await connection.rollback();
      } catch (rollbackError) {
        console.error('Failed to roll back administrator setup:', rollbackError.message);
      }
    }
    if (error.code === 'ER_DUP_ENTRY') {
      throw new Error('An account already uses this email address');
    }
    throw error;
  } finally {
    connection.release();
  }
}

function promptLine(question) {
  const terminal = readline.createInterface({ input: process.stdin, output: process.stdout });
  return new Promise((resolve) => {
    terminal.question(question, (answer) => {
      terminal.close();
      resolve(answer);
    });
  });
}

function promptSecret(question) {
  const input = process.stdin;
  if (!input.isTTY || typeof input.setRawMode !== 'function') {
    throw new Error('Run this command in an interactive terminal so the password can be entered without echo');
  }

  return new Promise((resolve, reject) => {
    let value = '';
    const cleanup = () => {
      input.off('data', onData);
      input.setRawMode(false);
      input.pause();
      process.stdout.write('\n');
    };
    const onData = (chunk) => {
      for (const character of chunk.toString()) {
        if (character === '\r' || character === '\n') {
          cleanup();
          resolve(value);
          return;
        }
        if (character === '\u0003') {
          cleanup();
          reject(new Error('Administrator setup cancelled'));
          return;
        }
        if (character === '\u0008' || character === '\u007f') {
          value = value.slice(0, -1);
        } else {
          value += character;
        }
      }
    };

    process.stdout.write(question);
    input.setRawMode(true);
    input.resume();
    input.on('data', onData);
  });
}

async function main() {
  const pool = getPool();
  try {
    const name = await promptLine('Administrator name: ');
    const email = await promptLine('Administrator email: ');
    const password = await promptSecret('Administrator password: ');
    const passwordConfirmation = await promptSecret('Confirm password: ');
    const admin = await createInitialAdmin({ name, email, password, passwordConfirmation }, pool);
    console.log(`Created the initial administrator account for ${admin.email}.`);
  } finally {
    await pool.end();
  }
}

if (require.main === module) {
  main().catch((error) => {
    console.error(error.message);
    process.exitCode = 1;
  });
}

module.exports = { createInitialAdmin, validateAdminInput };
