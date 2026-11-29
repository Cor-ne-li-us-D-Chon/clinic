import { useEffect, useState } from 'react';
import { apiRequest, ApiError, initializeCsrf, photoUrl } from './api.js';

const sections = ['overview', 'appointments', 'book', 'records', 'notifications', 'profile'];

export default function PatientPortal() {
  const [account, setAccount] = useState(null);
  const [page, setPage] = useState('overview');
  const [authMode, setAuthMode] = useState('login');
  const [form, setForm] = useState({ email: '', password: '', patient_code: '', password_confirmation: '' });
  const [rememberMe, setRememberMe] = useState(false);
  const [authPasswordVisibility, setAuthPasswordVisibility] = useState({ password: false, password_confirmation: false });
  const [data, setData] = useState({});
  const [doctors, setDoctors] = useState([]);
  const [departments, setDepartments] = useState([]);
  const [departmentId, setDepartmentId] = useState('');
  const [doctorsLoading, setDoctorsLoading] = useState(false);
  const [scheduleInfo, setScheduleInfo] = useState(null);
  const [scheduleLoading, setScheduleLoading] = useState(false);
  const [slots, setSlots] = useState([]);
  const [slotsLoading, setSlotsLoading] = useState(false);
  const [booking, setBooking] = useState({ doctor_id: '', appointment_date: '', appointment_time: '', type: 'consultation', reason: '' });
  const [bookingStep, setBookingStep] = useState(1);
  const [profile, setProfile] = useState(null);
  const [selectedRecord, setSelectedRecord] = useState(null);
  const [selectedAppointment, setSelectedAppointment] = useState(null);
  const [cancellingAppointment, setCancellingAppointment] = useState(null);
  const [cancellationReason, setCancellationReason] = useState('');
  const [appointmentStatus, setAppointmentStatus] = useState('');
  const [appointmentPage, setAppointmentPage] = useState(1);
  const [appointmentsLoading, setAppointmentsLoading] = useState(false);
  const [recordPage, setRecordPage] = useState(1);
  const [recordsLoading, setRecordsLoading] = useState(false);
  const [notificationPage, setNotificationPage] = useState(1);
  const [notificationsLoading, setNotificationsLoading] = useState(false);
  const [passwords, setPasswords] = useState({ current_password: '', new_password: '', new_password_confirmation: '' });
  const [message, setMessage] = useState('');
  const [busy, setBusy] = useState(false);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    let active = true;
    async function checkSession() {
      try {
        await initializeCsrf('/portal/csrf');
        const response = await apiRequest('/portal/me');
        if (active) setAccount(response.account);
      } catch (error) {
        if (active && !(error instanceof ApiError && error.status === 401)) setMessage(error.message);
      } finally {
        if (active) setLoading(false);
      }
    }
    checkSession();
    return () => { active = false; };
  }, []);

  useEffect(() => {
    if (!account) return;
    let active = true;
    const request = page === 'overview'
      ? apiRequest('/portal/dashboard').then((response) => ({ dashboard: response }))
      : page === 'appointments'
        ? Promise.resolve({})
        : page === 'records'
          ? Promise.resolve({})
          : page === 'notifications'
              ? Promise.resolve({})
            : page === 'profile'
              ? apiRequest('/portal/profile').then((response) => { setProfile(response.profile); return {}; })
              : Promise.resolve({});
    request.then((result) => { if (active) setData((current) => ({ ...current, ...result })); })
      .catch((error) => { if (active) setMessage(error.message); });
    if (page === 'book') {
      apiRequest('/portal/departments')
        .then((departmentList) => { if (active) setDepartments(departmentList); })
        .catch((error) => { if (active) setMessage(error.message); });
    }
    return () => { active = false; };
  }, [account, page]);

  useEffect(() => {
    if (!account || page !== 'records') return undefined;
    let active = true;
    setRecordsLoading(true);
    const query = new URLSearchParams({ page: String(recordPage), per_page: '10' });
    apiRequest(`/portal/records?${query}`)
      .then((response) => {
        if (active) {
          setData((current) => ({
            ...current,
            records: response.data,
            recordsPagination: response,
          }));
        }
      })
      .catch((error) => { if (active) setMessage(error.message); })
      .finally(() => { if (active) setRecordsLoading(false); });
    return () => { active = false; };
  }, [account, page, recordPage]);

  useEffect(() => {
    if (!account || page !== 'notifications') return undefined;
    let active = true;
    setNotificationsLoading(true);
    const query = new URLSearchParams({ page: String(notificationPage), per_page: '15' });
    apiRequest(`/portal/notifications?${query}`)
      .then(async (response) => {
        if (active) {
          setData((current) => ({
            ...current,
            notifications: response.data,
            notificationsPagination: response,
          }));
        }
        await apiRequest('/portal/notifications/read-all', { method: 'POST', body: {} });
        if (active) {
          setData((current) => ({
            ...current,
            dashboard: current.dashboard
              ? { ...current.dashboard, unread_notifications: 0 }
              : current.dashboard,
          }));
        }
      })
      .catch((error) => { if (active) setMessage(error.message); })
      .finally(() => { if (active) setNotificationsLoading(false); });
    return () => { active = false; };
  }, [account, page, notificationPage]);

  useEffect(() => {
    if (!account || page !== 'appointments') return undefined;
    let active = true;
    setAppointmentsLoading(true);
    const query = new URLSearchParams({ page: String(appointmentPage), per_page: '10' });
    if (appointmentStatus) query.set('status', appointmentStatus);
    apiRequest(`/portal/appointments?${query}`)
      .then((response) => {
        if (active) {
          setData((current) => ({
            ...current,
            appointments: response.data,
            appointmentPagination: response,
          }));
        }
      })
      .catch((error) => { if (active) setMessage(error.message); })
      .finally(() => { if (active) setAppointmentsLoading(false); });
    return () => { active = false; };
  }, [account, page, appointmentPage, appointmentStatus]);

  useEffect(() => {
    if (!account || page !== 'book') return undefined;
    let active = true;
    setDoctors([]);
    setDoctorsLoading(true);
    const query = departmentId ? `?department_id=${encodeURIComponent(departmentId)}` : '';
    apiRequest(`/portal/doctors${query}`)
      .then((doctorList) => { if (active) setDoctors(doctorList); })
      .catch((error) => { if (active) setMessage(error.message); })
      .finally(() => { if (active) setDoctorsLoading(false); });
    return () => { active = false; };
  }, [account, page, departmentId]);

  useEffect(() => {
    if (page === 'book') setBookingStep(booking.doctor_id ? 2 : 1);
  }, [page, booking.doctor_id]);

  useEffect(() => {
    if (!account || page !== 'book' || !booking.doctor_id) {
      setScheduleInfo(null);
      setScheduleLoading(false);
      return undefined;
    }
    let active = true;
    setScheduleInfo(null);
    setScheduleLoading(true);
    const query = new URLSearchParams({ doctor_id: booking.doctor_id });
    apiRequest(`/portal/appointments/schedule-info?${query}`)
      .then((info) => { if (active) setScheduleInfo(info); })
      .catch((error) => { if (active) setMessage(error.message); })
      .finally(() => { if (active) setScheduleLoading(false); });
    return () => { active = false; };
  }, [account, page, booking.doctor_id]);

  useEffect(() => {
    if (!booking.doctor_id || !booking.appointment_date) {
      setSlots([]);
      setSlotsLoading(false);
      return;
    }
    let active = true;
    setSlots([]);
    setSlotsLoading(true);
    const query = new URLSearchParams({ doctor_id: booking.doctor_id, date: booking.appointment_date });
    apiRequest(`/portal/appointments/slots?${query}`)
      .then(({ slots: available }) => { if (active) setSlots(available); })
      .catch((error) => { if (active) setMessage(error.message); })
      .finally(() => { if (active) setSlotsLoading(false); });
    return () => { active = false; };
  }, [booking.doctor_id, booking.appointment_date]);

  async function submitAuth(event) {
    event.preventDefault();
    setBusy(true);
    setMessage('');
    try {
      await initializeCsrf('/portal/csrf');
      if (authMode === 'login') {
        const response = await apiRequest('/portal/login', {
          method: 'POST',
          body: { email: form.email, password: form.password, remember: rememberMe },
        });
        setAccount(response.account);
      } else {
        const response = await apiRequest('/portal/register', { method: 'POST', body: form });
        setMessage(response.message);
        setAuthMode('login');
      }
    } catch (error) {
      setMessage(error.message);
    } finally {
      setBusy(false);
    }
  }

  async function logout() {
    setBusy(true);
    try {
      await apiRequest('/portal/logout', { method: 'POST' });
      setAccount(null);
      setData({});
      setMessage('');
      await initializeCsrf('/portal/csrf');
    } catch (error) {
      setMessage(error.message);
    } finally {
      setBusy(false);
    }
  }

  async function bookAppointment(event) {
    event.preventDefault();
    setBusy(true);
    try {
      await apiRequest('/portal/appointments', { method: 'POST', body: booking });
      setMessage('Appointment request submitted.');
      setBooking({ doctor_id: '', appointment_date: '', appointment_time: '', type: 'consultation', reason: '' });
      setBookingStep(1);
      setSelectedAppointment(null);
      setAppointmentStatus('');
      setAppointmentPage(1);
      setPage('appointments');
    } catch (error) {
      setMessage(error.message);
    } finally {
      setBusy(false);
    }
  }

  function requestCancellation(appointment) {
    setCancellingAppointment(appointment);
    setCancellationReason('');
  }

  async function cancelAppointment() {
    if (!cancellingAppointment) return;
    setBusy(true);
    try {
      await apiRequest(`/portal/appointments/${cancellingAppointment.id}/cancel`, {
        method: 'POST',
        body: { cancellation_reason: cancellationReason },
      });
      const response = await apiRequest('/portal/appointments?page=1&per_page=10');
      setData((current) => ({
        ...current,
        appointments: response.data,
        appointmentPagination: response,
        dashboard: current.dashboard
          ? {
            ...current.dashboard,
            upcoming: current.dashboard.upcoming?.filter((item) => Number(item.id) !== Number(cancellingAppointment.id)),
          }
          : current.dashboard,
      }));
      setSelectedAppointment((current) => Number(current?.appointment?.id) === Number(cancellingAppointment.id)
        ? {
          ...current,
          appointment: {
            ...current.appointment,
            status: 'cancelled',
            cancellation_reason: cancellationReason.trim() || 'Cancelled by patient',
          },
        }
        : current);
      setCancellingAppointment(null);
      setCancellationReason('');
      setAppointmentStatus('');
      setAppointmentPage(1);
      setMessage('Appointment cancelled.');
    } catch (error) {
      setMessage(error.message);
    } finally {
      setBusy(false);
    }
  }

  async function saveProfile(event) {
    event.preventDefault();
    setBusy(true);
    try {
      const response = await apiRequest('/portal/profile', { method: 'PUT', body: profile });
      setProfile(response.profile);
      setAccount(response.profile);
      setMessage('Profile updated.');
    } catch (error) {
      setMessage(error.message);
    } finally {
      setBusy(false);
    }
  }

  async function changePassword(event) {
    event.preventDefault();
    setBusy(true);
    try {
      await apiRequest('/portal/profile/password', { method: 'POST', body: passwords });
      setPasswords({ current_password: '', new_password: '', new_password_confirmation: '' });
      setMessage('Password updated.');
    } catch (error) {
      setMessage(error.message);
    } finally {
      setBusy(false);
    }
  }

  async function uploadPhoto(event) {
    const input = event.currentTarget;
    const file = input.files?.[0];
    input.value = '';
    if (!file) return;

    const formData = new FormData();
    formData.append('avatar', file);
    setBusy(true);
    try {
      const response = await apiRequest('/portal/profile/avatar', { method: 'POST', body: formData });
      setProfile(response.profile);
      setAccount(response.profile);
      setMessage('Profile photo updated.');
    } catch (error) {
      setMessage(error.message);
    } finally {
      setBusy(false);
    }
  }

  async function markNotificationRead(id) {
    try {
      await apiRequest(`/portal/notifications/${id}/read`, { method: 'POST', body: {} });
      setData((current) => ({
        ...current,
        notifications: current.notifications?.map((item) => item.id === id ? { ...item, is_read: 1 } : item),
      }));
    } catch (error) {
      setMessage(error.message);
    }
  }

  async function viewRecord(id) {
    try {
      setSelectedRecord(await apiRequest(`/portal/records/${id}`));
    } catch (error) {
      setMessage(error.message);
    }
  }

  async function viewAppointment(id) {
    try {
      setSelectedAppointment(await apiRequest(`/portal/appointments/${id}`));
    } catch (error) {
      setMessage(error.message);
    }
  }

  function followPortalNotification(link) {
    let destination;
    try {
      destination = new URL(link, window.location.href);
    } catch {
      return false;
    }
    if (destination.origin !== window.location.origin) return false;
    const appointmentId = destination.pathname.match(/^\/portal\/appointments\/(\d+)$/)?.[1];
    const recordId = destination.pathname.match(/^\/portal\/records\/(\d+)$/)?.[1];
    if (destination.pathname === '/portal/appointments/book') {
      setSelectedAppointment(null);
      setPage('book');
    } else if (appointmentId) {
      setPage('appointments');
      viewAppointment(appointmentId);
    } else if (recordId) {
      setPage('records');
      viewRecord(recordId);
    } else if (destination.pathname === '/portal/appointments') {
      setSelectedAppointment(null);
      setPage('appointments');
    } else if (destination.pathname === '/portal/records') {
      setSelectedRecord(null);
      setPage('records');
    } else {
      return false;
    }
    return true;
  }

  if (loading) return <main className="loading-screen">Connecting to the patient portal…</main>;
  if (!account) {
    return (
      <main className="login-page">
        <section className="login-card">
          <div className="brand-mark" aria-hidden="true">+</div>
          <p className="eyebrow">CAREPOINT PATIENT PORTAL</p>
          <h1>{authMode === 'login' ? 'Welcome back' : 'Create your account'}</h1>
          <p className="login-subtitle">{authMode === 'login' ? 'Sign in to view your care and appointments.' : 'Register with the patient ID provided by the clinic.'}</p>
          <form className="form-stack" onSubmit={submitAuth}>
            {authMode === 'register' && <label>Patient ID<input autoComplete="off" required value={form.patient_code} onChange={(event) => setForm({ ...form, patient_code: event.target.value.toUpperCase() })} /></label>}
            <label>Email address<input autoComplete="username" required type="email" value={form.email} onChange={(event) => setForm({ ...form, email: event.target.value })} /></label>
            <label>Password
              <div className="password-field">
                <input autoComplete={authMode === 'login' ? 'current-password' : 'new-password'} required type={authPasswordVisibility.password ? 'text' : 'password'} value={form.password} onChange={(event) => setForm({ ...form, password: event.target.value })} />
                <button aria-label={`${authPasswordVisibility.password ? 'Hide' : 'Show'} password`} className="password-visibility-button" onClick={() => setAuthPasswordVisibility({ ...authPasswordVisibility, password: !authPasswordVisibility.password })} type="button">{authPasswordVisibility.password ? 'Hide' : 'Show'}</button>
              </div>
            </label>
            {authMode === 'register' && <label>Confirm password
              <div className="password-field">
                <input autoComplete="new-password" required type={authPasswordVisibility.password_confirmation ? 'text' : 'password'} value={form.password_confirmation} onChange={(event) => setForm({ ...form, password_confirmation: event.target.value })} />
                <button aria-label={`${authPasswordVisibility.password_confirmation ? 'Hide' : 'Show'} confirm password`} className="password-visibility-button" onClick={() => setAuthPasswordVisibility({ ...authPasswordVisibility, password_confirmation: !authPasswordVisibility.password_confirmation })} type="button">{authPasswordVisibility.password_confirmation ? 'Hide' : 'Show'}</button>
              </div>
            </label>}
            {authMode === 'login' && <label className="remember-me"><input checked={rememberMe} onChange={(event) => setRememberMe(event.target.checked)} type="checkbox" /><span>Keep me signed in for 30 days</span></label>}
            {message && <p className="form-error" role="alert">{message}</p>}
            <button className="primary-button" disabled={busy} type="submit">{busy ? 'Please wait…' : authMode === 'login' ? 'Sign in' : 'Register'}</button>
          </form>
          <p className="login-note"><button className="text-button" type="button" onClick={() => { setAuthMode(authMode === 'login' ? 'register' : 'login'); setMessage(''); }}>{authMode === 'login' ? 'Need a portal account? Register' : 'Already registered? Sign in'}</button></p>
          {authMode === 'login' && <p className="login-note"><a href="/portal/forgot-password">Forgot password?</a></p>}
          <p className="login-note"><a href="/">Clinic staff sign in</a></p>
        </section>
      </main>
    );
  }

  const dashboard = data.dashboard || {};
  const selectedDoctor = doctors.find((doctor) => Number(doctor.id) === Number(booking.doctor_id));
  const vitalSigns = parsePortalVitalSigns(selectedRecord?.record?.vital_signs);
  const minimumBookingDate = dateInputValue(new Date());
  const maxDate = new Date();
  maxDate.setMonth(maxDate.getMonth() + 3);
  const maximumBookingDate = dateInputValue(maxDate);
  const hour = new Date().getHours();
  const greeting = hour < 12 ? 'Good Morning' : hour < 17 ? 'Good Afternoon' : 'Good Evening';
  const firstName = account.name?.trim().split(/\s+/)[0] || 'Patient';
  const today = new Date().toLocaleDateString(undefined, {
    weekday: 'long',
    day: '2-digit',
    month: 'long',
    year: 'numeric',
  });
  return (
    <div className="app-shell portal-shell">
      <aside className="sidebar">
        <div className="sidebar-brand"><div className="brand-mark" aria-hidden="true">+</div><div><strong>Carepoint</strong><span>Patient Portal</span></div></div>
        <p className="nav-caption">MY CARE</p>
        <nav aria-label="Patient portal navigation">
          {sections.map((section) => <button className={`nav-item ${page === section ? 'nav-item--active' : ''}`} key={section} onClick={() => { setPage(section); setMessage(''); }} type="button"><span className="nav-icon" aria-hidden="true">{section[0].toUpperCase()}</span>{section[0].toUpperCase() + section.slice(1)}</button>)}
        </nav>
        <div className="sidebar-footer"><div className="avatar">{photoUrl(account.photo)
          ? <img alt="" src={photoUrl(account.photo)} />
          : account.name?.slice(0, 1).toUpperCase()}</div><div className="user-summary"><strong>{account.name}</strong><span>{account.patient_code}</span></div><button className="icon-button" disabled={busy} onClick={logout} title="Sign out" type="button">↗</button></div>
      </aside>
      <main className="main-content">
        <header className="topbar"><div><span className="topbar-kicker">PATIENT PORTAL</span><strong>Your care, in one place.</strong></div><div className="topbar-user">{account.email}</div></header>
        {message && <div className="notice" role="status">{message}</div>}
        <section className="content-section">
          {page === 'overview'
            ? <div className="portal-dashboard-welcome">
              <div><p className="eyebrow">MY CARE</p><h1>{greeting}, {firstName}! 👋</h1><p>{today} · <strong>{account.patient_code}</strong></p></div>
              <button className="primary-button" onClick={() => setPage('book')} type="button">Book appointment</button>
            </div>
            : <div className="page-heading"><div><p className="eyebrow">MY CARE</p><h1>{sections.find((section) => section === page)?.replace(/^./, (letter) => letter.toUpperCase())}</h1></div></div>}
          {page === 'overview' && <div>
            <div className="stat-grid">
              <div className="stat-card"><span className="stat-label">Upcoming appointments</span><strong>{dashboard.stats?.upcoming_count ?? 0}</strong></div>
              <div className="stat-card"><span className="stat-label">Completed appointments</span><strong>{dashboard.stats?.completed ?? 0}</strong></div>
              <div className="stat-card"><span className="stat-label">Cancelled appointments</span><strong>{dashboard.stats?.cancelled ?? 0}</strong></div>
              <div className="stat-card"><span className="stat-label">Total appointments</span><strong>{dashboard.stats?.total_appointments ?? 0}</strong></div>
              <div className="stat-card"><span className="stat-label">Unread notifications</span><strong>{dashboard.unread_notifications ?? 0}</strong></div>
            </div>
            <div className="portal-dashboard-section-heading">
              <h2>Upcoming appointments</h2>
              <button className="page-button" onClick={() => {
                setSelectedAppointment(null);
                setAppointmentStatus('pending');
                setAppointmentPage(1);
                setPage('appointments');
              }} type="button">View all</button>
            </div>
            <PortalAppointmentList appointments={dashboard.upcoming || []} onCancel={requestCancellation} onView={viewAppointment} onBook={() => setPage('book')} busy={busy} />
            <div className="profile-summary-grid">
              {dashboard.doctors?.length > 0 && <section className="table-card profile-summary-card">
                <h2>My doctors</h2>
                {dashboard.doctors.map((doctor) => <div className="portal-doctor-summary" key={doctor.id}>
                  {photoUrl(doctor.photo) && <img alt="" src={photoUrl(doctor.photo)} />}
                  <div><strong>Dr. {doctor.name}</strong><span>{doctor.specialization || '—'} · {doctor.department_name || '—'}</span></div>
                  <button className="page-button" onClick={() => {
                    setDepartmentId('');
                    setBooking((current) => ({ ...current, doctor_id: String(doctor.id), appointment_date: '', appointment_time: '' }));
                    setPage('book');
                  }} type="button">Book</button>
                </div>)}
              </section>}
              <section className="table-card profile-summary-card">
                <h2>Recent records</h2>
                {dashboard.records?.length
                  ? dashboard.records.map((record) => <button className="portal-record-link" key={record.id} onClick={() => {
                    setPage('records');
                    viewRecord(record.id);
                  }} type="button">
                    <strong>{truncatePortalText(record.diagnosis || record.record_no, 55)}</strong>
                    <span>Dr. {record.doctor_name} · {formatPortalDate(record.visit_date)}</span>
                  </button>)
                  : <p>No records yet.</p>}
              </section>
            </div>
            {dashboard.announcements?.length > 0 && <div className="portal-dashboard-announcements">
              <h2>Clinic announcements</h2>
              {dashboard.announcements.map((item) => <article className={`portal-dashboard-announcement ${portalAnnouncementClass(item.type)}`} key={item.id}>
                <strong>{item.title}</strong><p>{item.body}</p>
              </article>)}
            </div>}
          </div>}
          {page === 'appointments' && (selectedAppointment
            ? <div className="table-card portal-form">
              <div className="form-actions">
                <button className="secondary-button" onClick={() => setSelectedAppointment(null)} type="button">Back to appointments</button>
                <button className="secondary-button" onClick={() => { setSelectedAppointment(null); setPage('book'); }} type="button">Book another</button>
              </div>
              <div className="detail-person">
                {photoUrl(selectedAppointment.appointment?.doctor_photo) && <img alt="" src={photoUrl(selectedAppointment.appointment.doctor_photo)} />}
                <div><h3>Appointment {selectedAppointment.appointment?.reference_no}</h3><p>Dr. {selectedAppointment.appointment?.doctor_name || '—'} · {selectedAppointment.appointment?.specialization || '—'}</p></div>
                <span className={`badge badge--${selectedAppointment.appointment?.status}`}>{selectedAppointment.appointment?.status?.replaceAll('_', ' ')}</span>
              </div>
              {selectedAppointment.appointment?.status === 'approved' && <p className="form-success" role="status">Confirmed. Please arrive 10 minutes early.</p>}
              {selectedAppointment.appointment?.status === 'pending' && <p className="notice-inline">Your appointment is pending approval from the clinic.</p>}
              <section className="detail-section">
                <h3>Appointment details</h3>
                <dl>{[
                  ['Department', selectedAppointment.appointment?.department_name],
                  ['Date', formatPortalDate(selectedAppointment.appointment?.appointment_date)],
                  ['Time', formatPortalTime(selectedAppointment.appointment?.appointment_time)],
                  ['Duration', selectedAppointment.appointment?.duration_minutes ? `${selectedAppointment.appointment.duration_minutes} min` : null],
                  ['Appointment type', formatPortalLabel(selectedAppointment.appointment?.type)],
                  ['Consultation fee', selectedAppointment.appointment?.consultation_fee],
                  ['Reason', selectedAppointment.appointment?.reason],
                  ['Rejection reason', selectedAppointment.appointment?.rejection_reason],
                  ['Cancellation reason', selectedAppointment.appointment?.cancellation_reason],
                ].filter(([, value]) => value).map(([label, value]) => <div key={label}><dt>{label}</dt><dd>{value}</dd></div>)}</dl>
              </section>
              {['pending', 'approved'].includes(selectedAppointment.appointment?.status)
                && <button className="secondary-button" onClick={() => requestCancellation(selectedAppointment.appointment)} type="button">Cancel appointment</button>}
            </div>
            : <>
              <button className="primary-button" onClick={() => setPage('book')} type="button">Book appointment</button>
              <div aria-label="Filter appointments by status" className="portal-appointment-statuses" role="group">
                {['', 'pending', 'approved', 'completed', 'cancelled', 'rejected', 'no_show'].map((status) => (
                  <button aria-pressed={appointmentStatus === status} className={appointmentStatus === status ? 'portal-status-tab portal-status-tab--active' : 'portal-status-tab'} key={status || 'all'} onClick={() => { setAppointmentStatus(status); setAppointmentPage(1); }} type="button">
                    {status ? formatPortalLabel(status) : 'All'}
                  </button>
                ))}
              </div>
              <PortalAppointmentList appointments={data.appointments || []} loading={appointmentsLoading} pagination={data.appointmentPagination} status={appointmentStatus} onPageChange={setAppointmentPage} onCancel={requestCancellation} onView={viewAppointment} onBook={() => setPage('book')} busy={busy} />
            </>)}
          {page === 'book' && <>
            <ol aria-label="Appointment booking steps" className="portal-booking-steps">
              {['Choose Doctor', 'Pick Date & Time', 'Confirm'].map((label, index) => {
                const step = index + 1;
                return <li aria-current={bookingStep === step ? 'step' : undefined} className={bookingStep === step ? 'portal-booking-step portal-booking-step--active' : bookingStep > step ? 'portal-booking-step portal-booking-step--done' : 'portal-booking-step'} key={label}>
                  <span>{bookingStep > step ? '✓' : step}</span>{label}
                </li>;
              })}
            </ol>
            {bookingStep === 1 && <div className="table-card form-stack portal-form portal-booking-panel">
              <h2>Step 1 — Choose a department and doctor</h2>
              <label>Department<select disabled={doctorsLoading} value={departmentId} onChange={(event) => { setDepartmentId(event.target.value); setBooking((current) => ({ ...current, doctor_id: '', appointment_date: '', appointment_time: '' })); setBookingStep(1); setMessage(''); }}><option value="">All departments</option>{departments.map((department) => <option key={department.id} value={department.id}>{department.name} ({department.doctor_count})</option>)}</select></label>
              <label>Doctor<select disabled={doctorsLoading} required value={booking.doctor_id} onChange={(event) => { const doctorId = event.target.value; setBooking((current) => ({ ...current, doctor_id: doctorId, appointment_date: '', appointment_time: '' })); setBookingStep(doctorId ? 2 : 1); }}><option value="">{doctorsLoading ? 'Loading doctors…' : 'Select doctor…'}</option>{doctors.map((doctor) => <option key={doctor.id} value={doctor.id}>{doctor.name} · {doctor.specialization || 'General'}</option>)}</select></label>
              {!doctorsLoading && departmentId && !doctors.length && <p className="empty-state">No active doctors are available in this department.</p>}
              <div className="form-actions"><button className="secondary-button" onClick={() => setPage('appointments')} type="button">Cancel</button></div>
            </div>}
            {bookingStep === 2 && <section className="table-card form-stack portal-form portal-booking-panel">
              <div className="booking-guidance">
                <div className="booking-doctor-summary">
                  {photoUrl(selectedDoctor?.photo) && <img alt="" src={photoUrl(selectedDoctor.photo)} />}
                  <div><strong>Dr. {selectedDoctor?.name || 'Selected doctor'}</strong><span>{selectedDoctor?.specialization || 'General'} · {selectedDoctor?.department_name || 'Clinic'}</span><span>Consultation fee: {selectedDoctor?.consultation_fee || '—'}</span></div>
                  <button className="secondary-button" onClick={() => { setBooking((current) => ({ ...current, doctor_id: '', appointment_date: '', appointment_time: '' })); setBookingStep(1); }} type="button">Change doctor</button>
                </div>
                <h3>Doctor’s weekly schedule</h3>
                {scheduleLoading
                  ? <p>Loading schedule…</p>
                  : scheduleInfo?.schedule?.length
                    ? <div className="booking-schedule-list">{scheduleInfo.schedule.map((item) => <div key={item.day_of_week}><strong>{item.day_name}</strong><span>{item.start_time}–{item.end_time}</span><small>{item.slot_minutes}-minute slots</small></div>)}</div>
                    : <p>No weekly schedule is configured. You can still select a date manually.</p>}
                {scheduleInfo?.availability?.length > 0 && <><h3>Next available dates</h3><div className="booking-date-list">{scheduleInfo.availability.map((item) => <button className="page-button" disabled={item.full || scheduleLoading} key={item.date} onClick={() => setBooking((current) => ({ ...current, appointment_date: item.date, appointment_time: '' }))} type="button">{item.date} · {item.available} slots</button>)}</div></>}
              </div>
              <label>Appointment date<input disabled={!booking.doctor_id} max={maximumBookingDate} min={minimumBookingDate} required type="date" value={booking.appointment_date} onChange={(event) => setBooking((current) => ({ ...current, appointment_date: event.target.value, appointment_time: '' }))} /></label>
              <label>Available time<select disabled={slotsLoading || !booking.appointment_date} required value={booking.appointment_time} onChange={(event) => { const time = event.target.value; setBooking((current) => ({ ...current, appointment_time: time })); if (time) setBookingStep(3); }}><option value="">{slotsLoading ? 'Loading available times…' : booking.appointment_date ? 'Select time…' : 'Choose a date first…'}</option>{slots.filter((slot) => slot.available).map((slot) => <option key={slot.time} value={slot.time}>{slot.label}</option>)}</select></label>
              {booking.appointment_date && !slotsLoading && !slots.some((slot) => slot.available) && <p className="empty-state">No appointment slots are available on this date. Please choose another date.</p>}
              <div className="form-actions"><button className="secondary-button" onClick={() => setBookingStep(1)} type="button">Back to doctor selection</button><button className="secondary-button" onClick={() => setPage('appointments')} type="button">Cancel</button></div>
            </section>}
            {bookingStep === 3 && <form className="table-card form-stack portal-form portal-booking-panel" onSubmit={bookAppointment}>
              <h2>Step 3 — Confirm your booking</h2>
              <section className="booking-guidance">
                <h3>Booking summary</h3>
                <dl className="booking-summary-list">
                  <div><dt>Doctor</dt><dd>Dr. {selectedDoctor?.name || '—'}</dd></div>
                  <div><dt>Department</dt><dd>{selectedDoctor?.department_name || '—'}</dd></div>
                  <div><dt>Date</dt><dd>{formatPortalDate(booking.appointment_date)}</dd></div>
                  <div><dt>Time</dt><dd>{formatPortalTime(booking.appointment_time)}</dd></div>
                </dl>
              </section>
              <label>Appointment type<select value={booking.type} onChange={(event) => setBooking((current) => ({ ...current, type: event.target.value }))}>{['consultation', 'follow_up', 'routine_checkup', 'specialist', 'emergency'].map((type) => <option key={type} value={type}>{formatPortalLabel(type)}</option>)}</select></label>
              <label>Reason for visit <span className="field-optional">(optional)</span><textarea maxLength={5000} placeholder="Briefly describe your symptoms or the reason for your visit…" value={booking.reason} onChange={(event) => setBooking((current) => ({ ...current, reason: event.target.value }))} /></label>
              <div className="form-actions"><button className="primary-button" disabled={busy || doctorsLoading || scheduleLoading || slotsLoading} type="submit">Confirm booking</button><button className="secondary-button" onClick={() => setBookingStep(2)} type="button">Back to date and time</button><button className="secondary-button" onClick={() => setPage('appointments')} type="button">Cancel</button></div>
            </form>}
          </>}
          {page === 'records' && (selectedRecord
            ? <div className="table-card portal-form">
              <div className="form-actions"><button className="secondary-button" onClick={() => setSelectedRecord(null)} type="button">Back to records</button><button className="secondary-button" onClick={() => window.print()} type="button">Print record</button></div>
              <h2>{selectedRecord.record?.record_no} · {formatPortalDate(selectedRecord.record?.visit_date)}</h2>
              <section className="detail-section">
                <h3>Visit information</h3>
                <dl>
                  <div><dt>Doctor</dt><dd>Dr. {selectedRecord.record?.doctor_name || '—'}</dd></div>
                  <div><dt>Specialization</dt><dd>{selectedRecord.record?.specialization || '—'}</dd></div>
                  <div><dt>Department</dt><dd>{selectedRecord.record?.department_name || '—'}</dd></div>
                  {selectedRecord.record?.appointment_reference && <div><dt>Appointment</dt><dd>{selectedRecord.record.appointment_reference}</dd></div>}
                </dl>
              </section>
              <section className="detail-section">
                <h3>Clinical details</h3>
                <dl>{[
                  ['Chief complaint', selectedRecord.record?.chief_complaint],
                  ['Symptoms', selectedRecord.record?.symptoms],
                  ['Diagnosis', selectedRecord.record?.diagnosis],
                  ['Diagnosis code', selectedRecord.record?.diagnosis_code],
                  ['Treatment', selectedRecord.record?.treatment],
                  ['Clinical notes', selectedRecord.record?.clinical_notes],
                  ['Follow-up date', selectedRecord.record?.follow_up_date ? formatPortalDate(selectedRecord.record.follow_up_date) : null],
                  ['Follow-up notes', selectedRecord.record?.follow_up_notes],
                ].filter(([, value]) => value).map(([label, value]) => <div key={label}><dt>{label}</dt><dd>{value}</dd></div>)}</dl>
              </section>
              {Object.keys(vitalSigns).length > 0 && <section className="detail-section"><h3>Vital signs</h3>
                <dl>{Object.entries(vitalSigns).map(([field, value]) => <div key={field}>
                  <dt>{({
                    bp: 'Blood pressure',
                    temp: 'Temperature (°C)',
                    pulse: 'Pulse (bpm)',
                    weight: 'Weight (kg)',
                    height: 'Height (cm)',
                    raw_value: 'Recorded values',
                  })[field] || field.replaceAll('_', ' ')}</dt>
                  <dd>{String(value)}</dd>
                </div>)}</dl>
              </section>}
              {selectedRecord.prescriptions?.length > 0 && <section className="detail-section">
                <h3>Prescriptions</h3>
                <div className="table-scroll"><table><thead><tr><th>Medicine</th><th>Form</th><th>Dosage</th><th>Qty</th><th>Instructions</th></tr></thead><tbody>
                  {selectedRecord.prescriptions.map((item) => <tr key={item.id}>
                    <td>{item.medicine_name}</td>
                    <td>{[item.dosage_form, item.strength].filter(Boolean).join(' ') || '—'}</td>
                    <td>{item.dosage || '—'}</td>
                    <td>{item.quantity}</td>
                    <td>{item.instructions || '—'}</td>
                  </tr>)}
                </tbody></table></div>
              </section>}
            </div>
            : <PortalRecords records={data.records || []} loading={recordsLoading} pagination={data.recordsPagination} onPageChange={setRecordPage} onView={viewRecord} />)}
          {page === 'notifications' && <div className="table-card">
            {data.notifications?.length > 0 && <p className="portal-notification-note">Notifications are marked as read when you open this page.</p>}
            {notificationsLoading
              ? <div className="empty-state">Loading notifications…</div>
              : data.notifications?.length
                ? data.notifications.map((item) => {
                  const visual = portalNotificationVisual(item);
                  const unread = Number(item.is_read) !== 1;
                  return (
                    <article className={`portal-notification ${unread ? 'portal-notification--unread' : ''}`} key={item.id}>
                      <span aria-hidden="true" className="portal-notification-icon" style={{ backgroundColor: `${visual.color}1a`, color: visual.color }}>{visual.icon}</span>
                      <div className="portal-notification-content">
                        {item.title && <strong>{item.title}</strong>}
                        <p>{item.message}</p>
                        <small>{formatPortalTimeAgo(item.created_at)} · {unread ? 'Unread' : 'Read'}{unread && <span aria-label="Unread" className="portal-notification-unread-dot" />}
                        </small>
                        {unread && <button className="page-button" onClick={() => markNotificationRead(item.id)} type="button">Mark read</button>}
                        {item.link && item.link !== '#' && <a className="page-button" href={item.link} onClick={(event) => {
                          if (followPortalNotification(item.link)) event.preventDefault();
                        }}>View</a>}
                      </div>
                    </article>
                  );
                })
                : <div className="empty-state">No notifications to display.</div>}
            {data.notificationsPagination && <div className="table-footer"><span>{data.notificationsPagination.total} notifications · Page {data.notificationsPagination.current_page} of {data.notificationsPagination.last_page}</span><div><button className="page-button" disabled={data.notificationsPagination.current_page <= 1 || notificationsLoading} onClick={() => setNotificationPage(data.notificationsPagination.current_page - 1)} type="button">Previous</button><button className="page-button" disabled={data.notificationsPagination.current_page >= data.notificationsPagination.last_page || notificationsLoading} onClick={() => setNotificationPage(data.notificationsPagination.current_page + 1)} type="button">Next</button></div></div>}
          </div>}
          {page === 'profile' && profile && <>
            <div className="profile-photo-card">
              <div className="profile-photo-image">{photoUrl(profile.photo)
                ? <img alt={`${profile.name} profile`} src={photoUrl(profile.photo)} />
                : profile.name?.slice(0, 1).toUpperCase()}</div>
              <div className="profile-identity-details">
                <h2>{profile.name}</h2>
                <p>{profile.patient_code} · {profile.email}</p>
                <div className="profile-identity-tags">
                  {profile.blood_group && <span>Blood group: {profile.blood_group}</span>}
                  {profile.gender && <span>{profile.gender}</span>}
                  {profile.date_of_birth && <span>Date of birth: {profile.date_of_birth}</span>}
                </div>
              </div>
              <div className="profile-photo-controls"><h2>Profile photo</h2><p>JPG, PNG, GIF, or WebP; maximum 5 MB.</p>
                <label className="secondary-button file-picker-button">Choose photo<input accept="image/jpeg,image/png,image/gif,image/webp" disabled={busy} onChange={uploadPhoto} type="file" /></label>
              </div>
            </div>
            <div className="profile-summary-grid">
              <section className="table-card profile-summary-card">
                <h2>Medical information</h2>
                {profile.allergies || profile.chronic_diseases || profile.insurance_provider
                  ? <dl>
                    {profile.allergies && <><dt>Allergies</dt><dd>{profile.allergies}</dd></>}
                    {profile.chronic_diseases && <><dt>Chronic conditions</dt><dd>{profile.chronic_diseases}</dd></>}
                    {profile.insurance_provider && <><dt>Insurance</dt><dd>{profile.insurance_provider} · {profile.insurance_number || '—'}</dd></>}
                  </dl>
                  : <p>No medical information is on record.</p>}
              </section>
              {profile.emergency_contact_name && <section className="table-card profile-summary-card">
                <h2>Emergency contact</h2>
                <dl>
                  <dt>Name</dt><dd>{profile.emergency_contact_name}</dd>
                  <dt>Phone</dt><dd>{profile.emergency_contact_phone || '—'}</dd>
                  <dt>Relation</dt><dd>{profile.emergency_contact_relation || '—'}</dd>
                </dl>
                <p>To update emergency contact details, please contact clinic reception.</p>
              </section>}
            </div>
            <div className="profile-grid">
              <form className="table-card form-stack" onSubmit={saveProfile}><h2>Personal information</h2>{['phone', 'phone_alt', 'address', 'city', 'province', 'occupation'].map((field) => <label key={field}>{field.replaceAll('_', ' ')}<input required={field === 'phone'} value={profile[field] || ''} onChange={(event) => setProfile({ ...profile, [field]: event.target.value })} /></label>)}<button className="primary-button" disabled={busy} type="submit">Save profile</button></form>
              <form className="table-card form-stack" onSubmit={changePassword}><h2>Change password</h2>{Object.entries({ current_password: 'Current password', new_password: 'New password', new_password_confirmation: 'Confirm new password' }).map(([field, label]) => <label key={field}>{label}<input required type="password" value={passwords[field]} onChange={(event) => setPasswords({ ...passwords, [field]: event.target.value })} /></label>)}<button className="primary-button" disabled={busy} type="submit">Update password</button></form>
            </div>
          </>}
        </section>
        {cancellingAppointment && <div className="modal-backdrop" onMouseDown={(event) => {
          if (event.target === event.currentTarget && !busy) setCancellingAppointment(null);
        }}>
          <section aria-labelledby="cancel-appointment-title" aria-modal="true" className="modal" role="dialog">
            <div className="modal-heading"><div><p className="eyebrow">PATIENT PORTAL</p><h2 id="cancel-appointment-title">Cancel appointment</h2></div><button aria-label="Close" className="icon-button" disabled={busy} onClick={() => setCancellingAppointment(null)} type="button">×</button></div>
            <p>Are you sure you want to cancel <strong>{cancellingAppointment.reference_no}</strong>?</p>
            <label className="form-field">Reason (optional)<textarea maxLength={1000} value={cancellationReason} onChange={(event) => setCancellationReason(event.target.value)} /></label>
            <div className="form-actions"><button className="secondary-button" disabled={busy} onClick={() => setCancellingAppointment(null)} type="button">Keep appointment</button><button className="primary-button" disabled={busy} onClick={cancelAppointment} type="button">{busy ? 'Cancelling…' : 'Yes, cancel'}</button></div>
          </section>
        </div>}
      </main>
    </div>
  );
}

function PortalAppointmentList({ appointments, onCancel, onView, onBook, busy, loading = false, pagination, status, onPageChange }) {
  if (loading) return <div className="table-card empty-state">Loading appointments…</div>;
  if (!appointments.length) return <div className="table-card empty-state portal-appointment-empty">
    <h3>No appointments{status ? ` with status "${formatPortalLabel(status)}"` : ''}</h3>
    <p>Ready to see a doctor? Book your first appointment now.</p>
    <button className="primary-button" onClick={onBook} type="button">Book appointment</button>
  </div>;
  return <div className="table-card">
    <div className="table-scroll"><table><thead><tr><th>Reference</th><th>Doctor</th><th>Date &amp; time</th><th>Type</th><th>Status</th><th>Actions</th></tr></thead><tbody>{appointments.map((item) => <tr key={item.id}>
      <td><code>{item.reference_no}</code></td>
      <td>Dr. {item.doctor_name || '—'}<small className="table-cell-secondary">{item.department_name || item.specialization || ''}</small></td>
      <td>{formatPortalDate(item.appointment_date)}<small className="table-cell-secondary">{formatPortalTime(item.appointment_time)}</small></td>
      <td>{formatPortalLabel(item.type)}</td>
      <td><span className={`badge badge--${item.status === 'no_show' ? 'cancelled' : item.status}`}>{formatPortalLabel(item.status)}</span></td>
      <td><button className="page-button" onClick={() => onView(item.id)} type="button">Details</button>{['pending', 'approved'].includes(item.status) && <button className="page-button" disabled={busy} onClick={() => onCancel(item)} type="button">Cancel</button>}</td>
    </tr>)}</tbody></table></div>
    {pagination && <div className="table-footer"><span>{pagination.total} appointments · Page {pagination.current_page} of {pagination.last_page}</span><div><button className="page-button" disabled={pagination.current_page <= 1} onClick={() => onPageChange(pagination.current_page - 1)} type="button">Previous</button><button className="page-button" disabled={pagination.current_page >= pagination.last_page} onClick={() => onPageChange(pagination.current_page + 1)} type="button">Next</button></div></div>}
  </div>;
}

function PortalRecords({ records, onView, loading = false, pagination, onPageChange }) {
  if (loading) return <div className="table-card empty-state">Loading medical records…</div>;
  if (!records.length) return <div className="table-card empty-state portal-record-empty">
    <h3>No medical records yet</h3>
    <p>Your medical records will appear here after your consultations.</p>
  </div>;
  return <div className="table-card">
    <div className="table-scroll"><table><thead><tr><th>Record #</th><th>Doctor</th><th>Visit date</th><th>Diagnosis</th><th>View</th></tr></thead><tbody>{records.map((item) => <tr key={item.id}>
      <td><code>{item.record_no}</code></td>
      <td>Dr. {item.doctor_name || '—'}<small className="table-cell-secondary">{item.specialization || ''}</small></td>
      <td>{formatPortalDate(item.visit_date)}</td>
      <td>{truncatePortalText(item.diagnosis, 60)}</td>
      <td><button className="page-button" onClick={() => onView(item.id)} type="button">Details</button></td>
    </tr>)}</tbody></table></div>
    {pagination && <div className="table-footer"><span>{pagination.total} records · Page {pagination.current_page} of {pagination.last_page}</span><div><button className="page-button" disabled={pagination.current_page <= 1} onClick={() => onPageChange(pagination.current_page - 1)} type="button">Previous</button><button className="page-button" disabled={pagination.current_page >= pagination.last_page} onClick={() => onPageChange(pagination.current_page + 1)} type="button">Next</button></div></div>}
  </div>;
}

function parsePortalVitalSigns(value) {
  if (value && typeof value === 'object' && !Array.isArray(value)) return value;
  if (typeof value !== 'string' || !value.trim()) return {};
  try {
    const parsed = JSON.parse(value);
    return parsed && typeof parsed === 'object' && !Array.isArray(parsed)
      ? parsed
      : { raw_value: value };
  } catch {
    return { raw_value: value };
  }
}

function formatPortalDate(value) {
  const dateValue = String(value || '').slice(0, 10);
  if (!dateValue) return '—';
  const date = new Date(`${dateValue}T00:00:00`);
  return Number.isNaN(date.getTime()) ? dateValue : date.toLocaleDateString();
}

function formatPortalTime(value) {
  const timeValue = String(value || '').slice(0, 8);
  if (!timeValue) return '—';
  const date = new Date(`1970-01-01T${timeValue}`);
  return Number.isNaN(date.getTime())
    ? timeValue
    : date.toLocaleTimeString(undefined, { hour: 'numeric', minute: '2-digit' });
}

function formatPortalLabel(value) {
  return String(value || '').replaceAll('_', ' ').replace(/\b\w/g, (letter) => letter.toUpperCase()) || '—';
}

function truncatePortalText(value, length) {
  const text = String(value || '');
  const characters = Array.from(text);
  return characters.length > length ? `${characters.slice(0, length).join('')}...` : text || '—';
}

function formatPortalTimeAgo(value) {
  const timestamp = new Date(value).getTime();
  if (!Number.isFinite(timestamp)) return '—';
  const seconds = Math.max(0, Math.floor((Date.now() - timestamp) / 1000));
  if (seconds < 60) return 'just now';
  if (seconds < 3600) return `${Math.floor(seconds / 60)} minutes ago`;
  if (seconds < 86400) return `${Math.floor(seconds / 3600)} hours ago`;
  if (seconds < 604800) return `${Math.floor(seconds / 86400)} days ago`;
  if (seconds < 2592000) return `${Math.floor(seconds / 604800)} weeks ago`;
  if (seconds < 31536000) return `${Math.floor(seconds / 2592000)} months ago`;
  return `${Math.floor(seconds / 31536000)} years ago`;
}

function portalNotificationVisual(notification) {
  const byType = {
    appointment_booked: { icon: '◷', color: '#0ea5e9' },
    appointment_cancelled: { icon: '×', color: '#ef4444' },
    appointment_reminder: { icon: '◴', color: '#f59e0b' },
    portal_registration: { icon: '♙', color: '#10b981' },
    announcement: { icon: '▤', color: '#6366f1' },
  };
  const icons = {
    'calendar-check': '◷',
    'x-circle': '×',
    alarm: '◴',
    'person-plus': '♙',
    megaphone: '▤',
    bell: '♢',
  };
  const visual = byType[notification.type] || { icon: '♢', color: '#0ea5e9' };
  return { color: visual.color, icon: icons[notification.icon] || visual.icon };
}

function portalAnnouncementClass(type) {
  return {
    info: 'portal-dashboard-announcement--info',
    warning: 'portal-dashboard-announcement--warning',
    success: 'portal-dashboard-announcement--success',
    danger: 'portal-dashboard-announcement--danger',
  }[type] || 'portal-dashboard-announcement--info';
}

function dateInputValue(date) {
  return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
}
