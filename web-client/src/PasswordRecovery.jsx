import { useState } from 'react';
import { apiRequest, initializeCsrf } from './api.js';

export default function PasswordRecovery({ portal = false }) {
  const isReset = window.location.pathname.endsWith('/reset-password');
  const token = new URLSearchParams(window.location.search).get('token') || '';
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [confirmation, setConfirmation] = useState('');
  const [message, setMessage] = useState('');
  const [error, setError] = useState('');
  const [busy, setBusy] = useState(false);

  async function submit(event) {
    event.preventDefault();
    setBusy(true);
    setError('');
    setMessage('');
    try {
      await initializeCsrf(portal ? '/portal/csrf' : '/auth/csrf');
      const path = portal ? '/portal' : '/auth';
      const body = isReset
        ? { token, password, password_confirmation: confirmation }
        : { email };
      const response = await apiRequest(`${path}/${isReset ? 'reset-password' : 'forgot-password'}`, {
        method: 'POST',
        body,
      });
      setMessage(response.message);
    } catch (requestError) {
      setError(requestError.message);
    } finally {
      setBusy(false);
    }
  }

  const signInUrl = portal ? '/portal' : '/';
  return (
    <main className="login-page">
      <section className="login-card">
        <div className="brand-mark" aria-hidden="true">+</div>
        <p className="eyebrow">{portal ? 'CAREPOINT PATIENT PORTAL' : 'CLINIC MANAGEMENT SYSTEM'}</p>
        <h1>{isReset ? 'Choose a new password' : 'Reset your password'}</h1>
        <p className="login-subtitle">{isReset ? 'Use a strong password you have not used before.' : 'Enter the email address linked to your account.'}</p>
        <form className="form-stack" onSubmit={submit}>
          {!isReset && <label>Email address<input autoComplete="email" required type="email" value={email} onChange={(event) => setEmail(event.target.value)} /></label>}
          {isReset && <>
            <label>New password<input autoComplete="new-password" minLength="8" required type="password" value={password} onChange={(event) => setPassword(event.target.value)} /></label>
            <label>Confirm new password<input autoComplete="new-password" minLength="8" required type="password" value={confirmation} onChange={(event) => setConfirmation(event.target.value)} /></label>
          </>}
          {error && <p className="form-error" role="alert">{error}</p>}
          {message && <p className="form-success" role="status">{message}</p>}
          <button className="primary-button" disabled={busy || (isReset && !token)} type="submit">{busy ? 'Please wait…' : isReset ? 'Update password' : 'Send reset link'}</button>
          {isReset && !token && <p className="form-error" role="alert">This reset link is incomplete. Request a new one.</p>}
        </form>
        <p className="login-note"><a href={signInUrl}>Back to sign in</a></p>
      </section>
    </main>
  );
}
