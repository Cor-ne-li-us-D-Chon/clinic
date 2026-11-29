const cors = require('cors');
const cookieParser = require('cookie-parser');
const express = require('express');
const helmet = require('helmet');
const authRoutes = require('./routes/auth');
const appointmentRoutes = require('./routes/appointments');
const billingRoutes = require('./routes/billing');
const doctorRoutes = require('./routes/doctors');
const healthRoutes = require('./routes/health');
const medicalRecordRoutes = require('./routes/medicalRecords');
const patientRoutes = require('./routes/patients');
const pharmacyRoutes = require('./routes/pharmacy');
const profileRoutes = require('./routes/profile');
const portalRoutes = require('./routes/portal');
const reportsRoutes = require('./routes/reports');
const { verifyCsrfToken } = require('./middleware/csrf');
const adminRoutes = require('./routes/admin');
const { uploadRoot } = require('./services/uploads');

function createApp() {
  const app = express();
  const allowedOrigins = (process.env.CORS_ORIGINS || process.env.FRONTEND_URL || 'http://localhost:5173')
    .split(',')
    .map((origin) => origin.trim())
    .map((origin) => origin.replace(/\/+$/, ''))
    .filter(Boolean);

  app.disable('x-powered-by');
  app.set('trust proxy', 1);
  app.use(helmet());
  app.use(cors({
    origin(origin, callback) {
      callback(null, !origin || allowedOrigins.includes(origin));
    },
    credentials: true,
  }));
  app.use(cookieParser());
  app.use(express.json({ limit: '1mb' }));
  app.use('/uploads', express.static(uploadRoot, { dotfiles: 'deny', index: false }));

  app.use('/api/health', healthRoutes);
  app.use('/api', verifyCsrfToken);
  app.use('/api/auth', authRoutes);
  app.use('/api', adminRoutes);
  app.use('/api/appointments', appointmentRoutes);
  app.use('/api/billing', billingRoutes);
  app.use('/api/medical-records', medicalRecordRoutes);
  app.use('/api/patients', patientRoutes);
  app.use('/api/doctors', doctorRoutes);
  app.use('/api/pharmacy', pharmacyRoutes);
  app.use('/api/profile', profileRoutes);
  app.use('/api/portal', portalRoutes);
  app.use('/api/reports', reportsRoutes);

  app.use((req, res) => {
    res.status(404).json({ error: 'Route not found' });
  });

  app.use((error, req, res, next) => {
    console.error('Unhandled API error:', error);
    if (res.headersSent) {
      return next(error);
    }

    if (error.type === 'entity.parse.failed') {
      return res.status(400).json({ error: 'Request body contains invalid JSON' });
    }

    res.status(500).json({ error: 'Internal server error' });
  });

  return app;
}

module.exports = { createApp };
