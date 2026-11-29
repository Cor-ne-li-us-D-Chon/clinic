import React from 'react';
import { createRoot } from 'react-dom/client';
import App from './App.jsx';
import PatientPortal from './PatientPortal.jsx';
import PasswordRecovery from './PasswordRecovery.jsx';
import './styles.css';

const pathname = window.location.pathname;
const isPortalPath = pathname.startsWith('/portal');
const isRecoveryPath = pathname === '/forgot-password'
  || pathname === '/reset-password'
  || pathname === '/portal/forgot-password'
  || pathname === '/portal/reset-password';

createRoot(document.getElementById('root')).render(
  <React.StrictMode>
    {isRecoveryPath
      ? <PasswordRecovery portal={isPortalPath} />
      : isPortalPath ? <PatientPortal /> : <App />}
  </React.StrictMode>,
);
