const nodemailer = require('nodemailer');

function isMailConfigured() {
  const port = Number(process.env.SMTP_PORT || 587);
  const hasCredentials = Boolean(process.env.SMTP_USER) && Boolean(process.env.SMTP_PASSWORD);
  const hasPartialCredentials = Boolean(process.env.SMTP_USER) !== Boolean(process.env.SMTP_PASSWORD);
  return Boolean(process.env.SMTP_HOST && process.env.MAIL_FROM)
    && Number.isInteger(port)
    && port > 0
    && !hasPartialCredentials
    && (!hasCredentials || Boolean(process.env.SMTP_USER && process.env.SMTP_PASSWORD));
}

function isPasswordResetConfigured() {
  if (!isMailConfigured() || !process.env.FRONTEND_URL) return false;
  try {
    return ['http:', 'https:'].includes(new URL(process.env.FRONTEND_URL).protocol);
  } catch {
    return false;
  }
}

function createResetUrl(path, token) {
  const origin = new URL(process.env.FRONTEND_URL);
  if (!['http:', 'https:'].includes(origin.protocol)) {
    throw new Error('FRONTEND_URL must use HTTP or HTTPS');
  }
  origin.pathname = path;
  origin.search = new URLSearchParams({ token }).toString();
  return origin.toString();
}

async function sendPasswordResetEmail({ to, name, resetUrl }) {
  if (!isMailConfigured()) {
    const error = new Error('SMTP password-reset email is not configured');
    error.code = 'MAIL_NOT_CONFIGURED';
    throw error;
  }

  const port = Number(process.env.SMTP_PORT || 587);
  const secure = process.env.SMTP_SECURE === 'true' || port === 465;
  const auth = process.env.SMTP_USER
    ? { user: process.env.SMTP_USER, pass: process.env.SMTP_PASSWORD }
    : undefined;
  const transport = nodemailer.createTransport({
    host: process.env.SMTP_HOST,
    port,
    secure,
    auth,
  });
  const safeName = escapeHtml(name || 'there');

  await transport.sendMail({
    from: process.env.MAIL_FROM,
    to,
    subject: 'Reset your clinic account password',
    text: `Hello ${name || 'there'},\n\nUse this link within one hour to reset your password:\n${resetUrl}\n\nIf you did not request a reset, ignore this email.`,
    html: `<p>Hello ${safeName},</p><p>Use this link within one hour to reset your password:</p><p><a href="${escapeHtml(resetUrl)}">Reset password</a></p><p>If you did not request a reset, ignore this email.</p>`,
  });
}

function escapeHtml(value) {
  return String(value).replace(/[&<>"']/g, (character) => ({
    '&': '&amp;',
    '<': '&lt;',
    '>': '&gt;',
    '"': '&quot;',
    "'": '&#39;',
  }[character]));
}

module.exports = {
  createResetUrl,
  isMailConfigured,
  isPasswordResetConfigured,
  sendPasswordResetEmail,
};
