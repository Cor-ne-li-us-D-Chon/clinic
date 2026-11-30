import { Fragment, useEffect, useState } from 'react';
import { apiRequest, ApiError, initializeCsrf, photoUrl } from './api.js';
import { getDashboardNavigationTarget } from './dashboard-navigation.js';
import { parseVitalSignsInput } from './form-values.js';

const navigation = [
  { id: 'dashboard', label: 'Overview', roles: [] },
  { id: 'patients', label: 'Patients', roles: ['admin', 'receptionist', 'doctor'] },
  { id: 'doctors', label: 'Doctors', roles: ['admin', 'receptionist'] },
  { id: 'appointments', label: 'Appointments', roles: ['admin', 'receptionist', 'doctor'] },
  { id: 'appointmentCalendar', label: 'Appointment calendar', roles: ['admin', 'receptionist', 'doctor'] },
  { id: 'appointmentQueue', label: "Today's queue", roles: ['admin', 'receptionist', 'doctor'] },
  { id: 'records', label: 'Medical records', roles: ['admin', 'receptionist', 'doctor'] },
  { id: 'pharmacyOverview', label: 'Pharmacy overview', roles: ['admin', 'pharmacist', 'doctor'] },
  { id: 'pharmacy', label: 'Medicines', roles: ['admin', 'pharmacist', 'doctor'] },
  { id: 'pharmacyCategories', label: 'Medicine categories', roles: ['admin', 'pharmacist', 'doctor'] },
  { id: 'stock', label: 'Low stock', roles: ['admin', 'pharmacist', 'doctor'] },
  { id: 'expiry', label: 'Expiry tracking', roles: ['admin', 'pharmacist', 'doctor'] },
  { id: 'movements', label: 'Stock movements', roles: ['admin', 'pharmacist', 'doctor'] },
  { id: 'dispense', label: 'Dispense medicine', roles: ['admin', 'pharmacist', 'doctor'] },
  { id: 'billing', label: 'Billing', roles: ['admin', 'accountant', 'receptionist'] },
  { id: 'reports', label: 'Reports', roles: ['admin', 'accountant'] },
  { id: 'users', label: 'Users', roles: ['admin'] },
  { id: 'portalAccounts', label: 'Patient portal accounts', roles: ['admin'] },
  { id: 'portalAnnouncements', label: 'Portal announcements', roles: ['admin'] },
  { id: 'settings', label: 'Settings', roles: ['admin'] },
  { id: 'audit', label: 'Audit logs', roles: ['admin'] },
  { id: 'notifications', label: 'Notifications', roles: [] },
  { id: 'profile', label: 'My profile', roles: [] },
];

const resources = {
  patients: {
    title: 'Patients',
    endpoint: '/patients',
    columns: [
      ['patient_id', 'Patient ID'],
      ['name', 'Name'],
      ['phone', 'Phone'],
      ['gender', 'Gender'],
      ['status', 'Status'],
    ],
    fields: [
      { name: 'name', label: 'Full name', required: true },
      { name: 'phone', label: 'Phone', required: true },
      { name: 'email', label: 'Email', type: 'email' },
      { name: 'gender', label: 'Gender', type: 'select', required: true, options: ['male', 'female', 'other'] },
      { name: 'date_of_birth', label: 'Date of birth', type: 'date', required: true },
      { name: 'blood_group', label: 'Blood group' },
      { name: 'address', label: 'Address', type: 'textarea' },
      { name: 'city', label: 'City' },
      { name: 'province', label: 'Province' },
      { name: 'nationality', label: 'Nationality' },
      { name: 'national_id', label: 'National ID' },
      { name: 'marital_status', label: 'Marital status', type: 'select', options: ['single', 'married', 'divorced', 'widowed', 'other'] },
      { name: 'occupation', label: 'Occupation' },
      { name: 'allergies', label: 'Allergies', type: 'textarea' },
      { name: 'chronic_diseases', label: 'Chronic diseases', type: 'textarea' },
      { name: 'emergency_contact_name', label: 'Emergency contact name' },
      { name: 'emergency_contact_phone', label: 'Emergency contact phone' },
      { name: 'emergency_contact_relation', label: 'Emergency contact relation' },
      { name: 'insurance_provider', label: 'Insurance provider' },
      { name: 'insurance_number', label: 'Insurance number' },
      { name: 'notes', label: 'Notes', type: 'textarea' },
      { name: 'status', label: 'Status', type: 'select', required: true, options: ['active', 'inactive', 'deceased'], initial: 'active' },
    ],
    editable: true,
    canCreate: true,
    canDelete: true,
  },
  doctors: {
    title: 'Doctors',
    endpoint: '/doctors',
    columns: [
      ['doctor_id', 'Doctor ID'],
      ['name', 'Name'],
      ['specialization', 'Specialization'],
      ['department_name', 'Department'],
      ['status', 'Status'],
    ],
    actions: true,
    fields: [
      { name: 'user_id', label: 'Linked doctor account', type: 'doctorUsers' },
      { name: 'department_id', label: 'Department', type: 'departments' },
      { name: 'name', label: 'Full name', required: true },
      { name: 'gender', label: 'Gender', type: 'select', required: true, options: ['male', 'female', 'other'] },
      { name: 'email', label: 'Email', type: 'email' },
      { name: 'phone', label: 'Phone' },
      { name: 'date_of_birth', label: 'Date of birth', type: 'date' },
      { name: 'specialization', label: 'Specialization', required: true },
      { name: 'qualification', label: 'Qualification' },
      { name: 'experience_years', label: 'Experience (years)', type: 'number', initial: '0' },
      { name: 'bio', label: 'Biography', type: 'textarea' },
      { name: 'consultation_fee', label: 'Consultation fee', type: 'number', required: true, initial: '0' },
      { name: 'address', label: 'Address', type: 'textarea' },
      { name: 'status', label: 'Status', type: 'select', required: true, options: ['active', 'inactive', 'on_leave'], initial: 'active' },
    ],
    editable: true,
    canCreate: true,
    canDelete: true,
  },
  appointments: {
    title: 'Appointments',
    endpoint: '/appointments',
    columns: [
      ['reference_no', 'Reference'],
      ['appointment_date', 'Date'],
      ['appointment_time', 'Time'],
      ['patient_name', 'Patient'],
      ['doctor_name', 'Doctor'],
      ['status', 'Status'],
    ],
    actions: true,
    editable: true,
    fields: [
      { name: 'patient_id', label: 'Patient', type: 'patients', required: true },
      { name: 'doctor_id', label: 'Doctor', type: 'doctors', required: true },
      { name: 'appointment_date', label: 'Date', type: 'date', required: true },
      { name: 'appointment_time', label: 'Time', type: 'time', required: true },
      { name: 'duration_minutes', label: 'Duration (minutes)', type: 'number', initial: '30' },
      { name: 'type', label: 'Type', type: 'select', required: true, options: ['consultation', 'follow_up', 'emergency', 'routine_checkup', 'specialist'], initial: 'consultation' },
      { name: 'reason', label: 'Reason', type: 'textarea' },
      { name: 'notes', label: 'Notes', type: 'textarea' },
    ],
    canCreate: true,
    canDelete: true,
  },
  records: {
    title: 'Medical records',
    endpoint: '/medical-records',
    columns: [
      ['record_no', 'Record'],
      ['visit_date', 'Visit date'],
      ['patient_name', 'Patient'],
      ['doctor_name', 'Doctor'],
      ['diagnosis', 'Diagnosis'],
    ],
    actions: true,
    fields: [
      { name: 'patient_id', label: 'Patient', type: 'patients', required: true },
      { name: 'doctor_id', label: 'Doctor', type: 'doctors', required: true },
      { name: 'visit_date', label: 'Visit date', type: 'date', required: true },
      { name: 'diagnosis', label: 'Diagnosis', type: 'textarea', required: true },
      { name: 'chief_complaint', label: 'Chief complaint', type: 'textarea' },
      { name: 'symptoms', label: 'Symptoms', type: 'textarea' },
      { name: 'diagnosis_code', label: 'Diagnosis code' },
      { name: 'treatment', label: 'Treatment', type: 'textarea' },
      { name: 'clinical_notes', label: 'Clinical notes', type: 'textarea' },
      { name: 'vital_signs', label: 'Vital signs (JSON)', type: 'textarea' },
      { name: 'follow_up_date', label: 'Follow-up date', type: 'date' },
      { name: 'follow_up_notes', label: 'Follow-up notes', type: 'textarea' },
      { name: 'is_confidential', label: 'Confidential', type: 'select', options: ['0', '1'], initial: '0' },
    ],
    editable: true,
    canCreate: true,
  },
  pharmacy: {
    title: 'Medicines',
    endpoint: '/pharmacy/medicines',
    columns: [
      ['medicine_code', 'Code'],
      ['name', 'Medicine'],
      ['category_name', 'Category'],
      ['quantity_in_stock', 'In stock'],
      ['price_per_unit', 'Price'],
      ['status', 'Status'],
    ],
    actions: true,
    fields: [
      { name: 'category_id', label: 'Category', type: 'categories' },
      { name: 'name', label: 'Medicine name', required: true },
      { name: 'generic_name', label: 'Generic name' },
      { name: 'brand_name', label: 'Brand name' },
      { name: 'dosage_form', label: 'Dosage form', type: 'select', options: ['tablet', 'capsule', 'syrup', 'injection', 'cream', 'inhaler', 'drops', 'sachet', 'suppository', 'patch', 'other'] },
      { name: 'strength', label: 'Strength' },
      { name: 'unit', label: 'Unit', initial: 'tablet' },
      { name: 'manufacturer', label: 'Manufacturer' },
      { name: 'price_per_unit', label: 'Price per unit', type: 'number', required: true, initial: '0' },
      { name: 'quantity_in_stock', label: 'Initial stock', type: 'number', initial: '0' },
      { name: 'reorder_level', label: 'Reorder level', type: 'number', initial: '10' },
      { name: 'expiry_date', label: 'Expiry date', type: 'date' },
      { name: 'batch_number', label: 'Batch number' },
      { name: 'requires_prescription', label: 'Requires prescription', type: 'select', options: ['1', '0'], initial: '1' },
      { name: 'description', label: 'Description', type: 'textarea' },
      { name: 'status', label: 'Status', type: 'select', required: true, options: ['active', 'inactive', 'discontinued'], initial: 'active' },
    ],
    canCreate: true,
    editable: true,
    canDelete: true,
  },
  pharmacyCategories: {
    title: 'Medicine categories',
    endpoint: '/pharmacy/categories',
    columns: [
      ['name', 'Category'],
      ['description', 'Description'],
      ['status', 'Status'],
    ],
    fields: [
      { name: 'name', label: 'Category name', required: true },
      { name: 'description', label: 'Description', type: 'textarea' },
      { name: 'status', label: 'Status', type: 'select', required: true, options: ['active', 'inactive'], initial: 'active' },
    ],
    actions: true,
    canCreate: true,
    editable: true,
    canDelete: true,
  },
  stock: {
    title: 'Low stock medicines',
    endpoint: '/pharmacy/stock/low',
    columns: [
      ['medicine_code', 'Code'],
      ['name', 'Medicine'],
      ['generic_name', 'Generic name'],
      ['strength', 'Strength'],
      ['category_name', 'Category'],
      ['quantity_in_stock', 'In stock'],
      ['reorder_level', 'Reorder at'],
      ['expiry_date', 'Expiry'],
    ],
    actions: true,
  },
  expiry: {
    title: 'Expiry tracking',
    endpoint: '/pharmacy/expiring',
    columns: [
      ['medicine_code', 'Code'],
      ['name', 'Medicine'],
      ['strength', 'Strength'],
      ['batch_number', 'Batch'],
      ['quantity_in_stock', 'In stock'],
      ['expiry_date', 'Expiry date'],
      ['days_left', 'Days left'],
    ],
    actions: true,
  },
  movements: {
    title: 'Stock movements',
    endpoint: '/pharmacy/movements',
    columns: [
      ['created_at', 'Date'],
      ['medicine_name', 'Medicine'],
      ['type', 'Movement'],
      ['quantity', 'Quantity'],
      ['balance_after', 'Balance'],
      ['performed_by_name', 'Recorded by'],
    ],
  },
  billing: {
    title: 'Invoices',
    endpoint: '/billing',
    columns: [
      ['invoice_no', 'Invoice'],
      ['patient_name', 'Patient'],
      ['total_amount', 'Total'],
      ['amount_paid', 'Paid'],
      ['balance_due', 'Balance'],
      ['payment_status', 'Status'],
      ['created_at', 'Created'],
    ],
    fields: [
      { name: 'patient_id', label: 'Patient', type: 'patients', required: true },
      { name: 'discount_type', label: 'Discount', type: 'select', options: ['fixed', 'percent'] },
      { name: 'discount_value', label: 'Discount amount', type: 'number', initial: '0' },
      { name: 'tax_rate', label: 'Tax rate (%)', type: 'number', initial: '0' },
      { name: 'due_date', label: 'Due date', type: 'date' },
      { name: 'notes', label: 'Notes', type: 'textarea' },
    ],
    actions: true,
    canCreate: true,
    canDelete: true,
  },
  users: {
    title: 'User accounts',
    endpoint: '/users',
    columns: [
      ['name', 'Name'],
      ['email', 'Email'],
      ['role_name', 'Role'],
      ['phone', 'Phone'],
      ['status', 'Status'],
    ],
    fields: [
      { name: 'name', label: 'Full name', required: true },
      { name: 'email', label: 'Email', type: 'email', required: true },
      { name: 'phone', label: 'Phone', required: true },
      { name: 'role_id', label: 'Role', type: 'roles', required: true },
      { name: 'gender', label: 'Gender', type: 'select', required: true, options: ['male', 'female', 'other'] },
      { name: 'password', label: 'Temporary password', type: 'password', required: true },
      { name: 'password_confirmation', label: 'Confirm password', type: 'password', required: true },
      { name: 'status', label: 'Status', type: 'select', required: true, options: ['active', 'inactive'], initial: 'active' },
    ],
    editable: true,
    canCreate: true,
    canDelete: true,
  },
  portalAccounts: {
    title: 'Patient portal accounts',
    endpoint: '/portal/admin/accounts',
    columns: [
      ['patient_name', 'Patient'],
      ['patient_code', 'Patient ID'],
      ['email', 'Email'],
      ['status', 'Status'],
      ['created_at', 'Registered'],
      ['last_login_at', 'Last login'],
    ],
    actions: true,
    canDelete: true,
  },
  portalAnnouncements: {
    title: 'Patient portal announcements',
    endpoint: '/portal/admin/announcements',
    columns: [
      ['title', 'Title'],
      ['body', 'Message'],
      ['type', 'Type'],
      ['is_published', 'Visibility'],
      ['expires_at', 'Expires'],
      ['created_by_name', 'Created by'],
      ['created_at', 'Created'],
    ],
    fields: [
      { name: 'title', label: 'Title', required: true },
      { name: 'body', label: 'Announcement', type: 'textarea', required: true },
      { name: 'type', label: 'Type', type: 'select', required: true, options: ['info', 'warning', 'success', 'danger'], initial: 'info' },
      { name: 'expires_at', label: 'Expires at', type: 'datetime-local' },
      { name: 'is_published', label: 'Publish immediately', type: 'checkbox', initial: true },
    ],
    actions: true,
    canCreate: true,
  },
  audit: {
    title: 'Audit logs',
    endpoint: '/audit-logs',
    columns: [
      ['created_at', 'Date'],
      ['user_name', 'User'],
      ['action', 'Action'],
      ['module', 'Module'],
      ['record_id', 'Record'],
    ],
  },
  notifications: {
    title: 'Notifications',
    endpoint: '/notifications',
    columns: [
      ['created_at', 'Date'],
      ['title', 'Notification'],
      ['message', 'Message'],
      ['type', 'Type'],
      ['is_read', 'Read'],
    ],
    actions: true,
  },
};

function getNotificationDestination(link) {
  if (typeof link !== 'string' || !link.trim()) return null;
  try {
    const url = new URL(link, window.location.origin);
    if (url.origin !== window.location.origin) return null;
    const segments = url.pathname.split('/').filter(Boolean);
    const routes = {
      appointments: { page: 'appointments', kind: 'appointments' },
      patients: { page: 'patients', kind: 'patients' },
      doctors: { page: 'doctors', kind: 'doctors' },
      records: { page: 'records', kind: 'records' },
      'medical-records': { page: 'records', kind: 'records' },
      billing: { page: 'billing', invoice: true },
      invoices: { page: 'billing', invoice: true },
      pharmacy: { page: 'pharmacy' },
      users: { page: 'users' },
    };
    const routeIndex = segments.findIndex((segment) => routes[segment]);
    if (routeIndex < 0) return null;
    const route = routes[segments[routeIndex]];
    const candidate = segments[routeIndex + 1] === 'show' || segments[routeIndex + 1] === 'invoice'
      ? segments[routeIndex + 2]
      : segments[routeIndex + 1];
    const id = /^\d+$/.test(candidate || '') ? candidate : null;
    const detail = id && route.kind
      ? { kind: route.kind, id }
      : id && route.invoice
        ? { type: 'invoice', id }
        : null;
    return { page: route.page, detail };
  } catch {
    return null;
  }
}

export default function App() {
  const [user, setUser] = useState(null);
  const [checkingSession, setCheckingSession] = useState(true);
  const [connectionError, setConnectionError] = useState('');
  const [activePage, setActivePage] = useState('dashboard');
  const [formLaunch, setFormLaunch] = useState(null);
  const [message, setMessage] = useState('');
  const [busy, setBusy] = useState(false);

  useEffect(() => {
    let active = true;
    async function checkSession() {
      try {
        await initializeCsrf();
        const data = await apiRequest('/auth/me');
        if (active) {
          setUser(data.user);
        }
      } catch (error) {
        if (active && error instanceof ApiError && error.status === 401) {
          setUser(null);
        } else if (active) {
          setConnectionError(error.message);
        }
      } finally {
        if (active) {
          setCheckingSession(false);
        }
      }
    }
    checkSession();
    return () => { active = false; };
  }, []);

  async function login(credentials) {
    setBusy(true);
    setMessage('');
    try {
      await initializeCsrf();
      const data = await apiRequest('/auth/login', { method: 'POST', body: credentials });
      setUser(data.user);
      setActivePage('dashboard');
      setFormLaunch(null);
    } catch (error) {
      setMessage(error.message);
    } finally {
      setBusy(false);
    }
  }

  async function logout() {
    setBusy(true);
    try {
      await apiRequest('/auth/logout', { method: 'POST' });
      setUser(null);
      setMessage('');
    } catch (error) {
      setMessage(error.message);
    } finally {
      await initializeCsrf().catch(() => {});
      setBusy(false);
    }
  }

  function navigateToPage(page, initialFormValues = null, initialDetail = null, initialFilters = null) {
    setActivePage(page);
    setFormLaunch(initialFormValues || initialDetail || initialFilters
      ? { page, values: initialFormValues, detail: initialDetail, filters: initialFilters }
      : null);
    setMessage('');
  }

  if (checkingSession) {
    return <main className="loading-screen">Connecting to the clinic API…</main>;
  }
  if (connectionError) {
    return (
      <main className="loading-screen connection-error">
        <p role="alert">{connectionError}</p>
        <button className="primary-button" onClick={() => window.location.reload()} type="button">Retry connection</button>
      </main>
    );
  }
  if (!user) {
    return <Login onLogin={login} busy={busy} message={message} />;
  }

  const allowedNavigation = navigation.filter((item) => !item.roles.length || item.roles.includes(user.role));
  return (
    <div className="app-shell">
      <aside className="sidebar">
        <div className="sidebar-brand">
          <div className="brand-mark" aria-hidden="true">+</div>
          <div><strong>Carepoint</strong><span>Clinic Management</span></div>
        </div>
        <p className="nav-caption">WORKSPACE</p>
        <nav aria-label="Main navigation">
          {allowedNavigation.map((item) => (
            <button
              className={`nav-item ${activePage === item.id ? 'nav-item--active' : ''}`}
              key={item.id}
              onClick={() => navigateToPage(item.id)}
              type="button"
            >
              <span className="nav-icon" aria-hidden="true">{navIcon(item.id)}</span>
              {item.label}
            </button>
          ))}
        </nav>
        <div className="sidebar-footer">
          <div className="avatar">{photoUrl(user.photo)
            ? <img alt="" src={photoUrl(user.photo)} />
            : user.name?.slice(0, 1).toUpperCase()}</div>
          <div className="user-summary"><strong>{user.name}</strong><span>{user.roleName || user.role}</span></div>
          <button className="icon-button" onClick={logout} disabled={busy} title="Sign out" type="button">↗</button>
        </div>
      </aside>

      <main className="main-content">
        <header className="topbar">
          <div><span className="topbar-kicker">CLINIC WORKSPACE</span><strong>Good care, well managed.</strong></div>
          <div className="topbar-actions">
            <GlobalPatientSearch onMessage={setMessage} onNavigate={navigateToPage} />
            <NotificationBell onMessage={setMessage} onNavigate={navigateToPage} />
            <div className="topbar-user">{user.roleName || user.role}</div>
          </div>
        </header>
        {message && <div className="notice" role="alert">{message}</div>}
        {activePage === 'dashboard'
          ? <Dashboard user={user} onNavigate={navigateToPage} />
          : activePage === 'dispense'
            ? <DispensePage
              initialValues={formLaunch?.page === 'dispense' ? formLaunch.values : null}
              onMessage={setMessage}
            />
          : activePage === 'appointmentCalendar'
            ? <AppointmentCalendar onMessage={setMessage} />
          : activePage === 'appointmentQueue'
            ? <AppointmentQueue onMessage={setMessage} onNavigate={navigateToPage} />
          : activePage === 'pharmacyOverview'
            ? <PharmacyOverview onNavigate={navigateToPage} />
          : activePage === 'reports'
            ? <ReportsPage onMessage={setMessage} />
            : activePage === 'audit'
              ? <AuditLogsPage onMessage={setMessage} />
            : activePage === 'settings'
              ? <SettingsPage onMessage={setMessage} />
              : activePage === 'profile'
                ? <ProfilePage onMessage={setMessage} onUserUpdate={setUser} />
                : <ResourcePage
                  key={activePage}
                  kind={activePage}
                  user={user}
                  initialFormValues={formLaunch?.page === activePage ? formLaunch.values : null}
                  initialDetail={formLaunch?.page === activePage ? formLaunch.detail : null}
                  initialFilters={formLaunch?.page === activePage ? formLaunch.filters : null}
                  onClearFormLaunch={() => setFormLaunch(null)}
                  onNavigate={navigateToPage}
                  onMessage={setMessage}
                />}
      </main>
    </div>
  );
}

function Login({ onLogin, busy, message }) {
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [rememberMe, setRememberMe] = useState(false);
  const [passwordVisible, setPasswordVisible] = useState(false);

  function submit(event) {
    event.preventDefault();
    onLogin({ email, password, remember: rememberMe });
  }

  return (
    <main className="login-page">
      <section className="login-card">
        <div className="brand-mark" aria-hidden="true">+</div>
        <p className="eyebrow">CLINIC MANAGEMENT SYSTEM</p>
        <h1>Welcome back</h1>
        <p className="login-subtitle">Sign in to continue to your clinic workspace.</p>
        <form className="form-stack" onSubmit={submit}>
          <label>Email address<input autoComplete="username" onChange={(event) => setEmail(event.target.value)} required type="email" value={email} /></label>
          <label>Password
            <div className="password-field">
              <input autoComplete="current-password" onChange={(event) => setPassword(event.target.value)} required type={passwordVisible ? 'text' : 'password'} value={password} />
              <button aria-label={`${passwordVisible ? 'Hide' : 'Show'} password`} className="password-visibility-button" onClick={() => setPasswordVisible(!passwordVisible)} type="button">{passwordVisible ? 'Hide' : 'Show'}</button>
            </div>
          </label>
          <label className="remember-me"><input checked={rememberMe} onChange={(event) => setRememberMe(event.target.checked)} type="checkbox" /><span>Keep me signed in</span></label>
          {message && <p className="form-error" role="alert">{message}</p>}
          <button className="primary-button" disabled={busy} type="submit">{busy ? 'Signing in…' : 'Sign in'}</button>
        </form>
        <p className="login-note">Use your clinic account credentials.</p>
        <p className="login-note"><a href="/forgot-password">Forgot password?</a></p>
        <p className="login-note"><a href="/portal">Patient portal sign in</a></p>
      </section>
    </main>
  );
}

function Dashboard({ user, onNavigate }) {
  const [dashboard, setDashboard] = useState(null);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    let active = true;
    apiRequest('/reports/dashboard')
      .then((result) => { if (active) setDashboard(result); })
      .catch((error) => { if (active) setDashboard({ error: error.message }); })
      .finally(() => { if (active) setLoading(false); });
    return () => { active = false; };
  }, []);

  const stats = dashboard?.stats || {};
  const firstName = user.name.trim().split(/\s+/)[0];
  const greeting = new Date().getHours() < 12 ? 'Good morning' : new Date().getHours() < 17 ? 'Good afternoon' : 'Good evening';
  const cards = {
    admin: [
      ['patients', 'Total patients', stats.total_patients, '♧'],
      ['appointments', "Today's appointments", stats.today_appointments, '◷'],
      ['appointments', 'Pending appointments', stats.pending_appointments, '⌛', false, true],
      ['doctors', 'Active doctors', stats.total_doctors, '✚'],
    ],
    receptionist: [
      ['patients', 'Total patients', stats.total_patients, '♧'],
      ['appointments', "Today's appointments", stats.today_appointments, '◷'],
      ['appointments', 'Pending appointments', stats.pending_appointments, '⌛', false, true],
      ['doctors', 'Active doctors', stats.total_doctors, '✚'],
    ],
    doctor: [
      ['appointments', 'My appointments today', stats.my_appointments_today, '◷'],
      ['appointments', 'Pending approval', stats.my_pending, '⌛', false, true],
      ['patients', 'My patients', stats.my_patients, '♧'],
      ['patients', 'Total patients', stats.total_patients, '✚'],
    ],
    pharmacist: [
      ['pharmacy', 'Total medicines', stats.total_medicines, '▤'],
      ['stock', 'Low stock', stats.low_stock, '⌁'],
      ['expiry', 'Expiring soon', stats.expiring_soon, '◷'],
      ['stock', 'Out of stock', stats.out_of_stock, '×'],
    ],
    accountant: [
      ['billing', 'Revenue today', stats.revenue_today, '$', true],
      ['reports', 'Monthly revenue', stats.revenue_month, '$', true],
      ['billing', 'Outstanding balance', stats.outstanding, '$', true],
      ['billing', 'Invoices today', stats.invoices_today, '▤'],
    ],
  }[user.role] || [];
  const recent = dashboard?.recent || {};
  const charts = dashboard?.charts || {};
  const appointmentRows = ['admin', 'receptionist'].includes(user.role)
    ? recent.upcoming || []
    : recent.appointments || [];
  return (
    <section className="content-section">
      <div className="page-heading">
        <div><p className="eyebrow">OVERVIEW</p><h1>{greeting}, {firstName}!</h1><p>{new Date().toLocaleDateString(undefined, { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' })} · {user.roleName || user.role}</p></div>
        <div className="page-heading-actions">
          {['admin', 'receptionist'].includes(user.role) && <>
            <button className="primary-button" onClick={() => onNavigate('patients', {})} type="button">New patient</button>
            <button className="secondary-button" onClick={() => onNavigate('appointments', {})} type="button">Book appointment</button>
          </>}
          {user.role === 'doctor' && <button className="primary-button" onClick={() => onNavigate('appointments')} type="button">My schedule</button>}
          {user.role === 'pharmacist' && <button className="primary-button" onClick={() => onNavigate('dispense')} type="button">Dispense medicine</button>}
          {user.role === 'accountant' && <button className="primary-button" onClick={() => onNavigate('billing', {})} type="button">New invoice</button>}
        </div>
      </div>
      {dashboard?.error && <p className="form-error" role="alert">{dashboard.error}</p>}
      <div className="stat-grid">
        {cards.map(([key, label, value, icon, isMoney, pendingFilter]) => (
          <button className="stat-card" key={label} onClick={() => {
            const target = pendingFilter ? getDashboardNavigationTarget('appointments?status=pending') : { page: key };
            onNavigate(target.page, null, null, target.filters);
          }} type="button">
            <span className="stat-icon">{icon}</span><span className="stat-label">{label}</span>
            <strong>{loading ? '…' : value == null ? '—' : isMoney ? formatCurrency(value) : value}</strong>
            <span className="stat-link">View {key} <span aria-hidden="true">→</span></span>
          </button>
        ))}
      </div>
      {dashboard?.alerts?.length > 0 && <div className="dashboard-alerts">
        {dashboard.alerts.map((alert) => <div className={`dashboard-alert dashboard-alert--${alert.type}`} key={`${alert.type}-${alert.message}`}>
          <span>{alert.message}</span>
          <button className="page-button" onClick={() => {
            const target = getDashboardNavigationTarget(alert.link);
            onNavigate(target.page, null, null, target.filters);
          }} type="button">{alert.label}</button>
        </div>)}
      </div>}
      <div className="dashboard-chart-grid">
        <DashboardBarChart title="Appointments — last 14 days" chart={charts.appointments} />
        <DashboardStatusChart chart={charts.appointment_status} />
        <DashboardBarChart title="New patients — last 6 months" chart={charts.patients_monthly} />
        {charts.revenue
          ? <DashboardBarChart title="Revenue — last 6 months" chart={charts.revenue} money />
          : <DashboardBarChart title="Appointments by department" chart={charts.departments} />}
      </div>
      <div className="dashboard-content-grid">
        <section className="table-card">
          <div className="dashboard-panel-heading"><h2>{['admin', 'receptionist'].includes(user.role) ? 'Upcoming appointments' : 'Recent appointments'}</h2><button className="page-button" onClick={() => onNavigate('appointments')} type="button">View all</button></div>
          <DashboardTable
            columns={['Patient', 'Doctor', 'Date & time', 'Type', 'Status']}
            rows={appointmentRows.map((item) => [
              item.patient_name || '—', item.doctor_name || '—',
              `${item.appointment_date} ${item.appointment_time?.slice(0, 5) || ''}`,
              String(item.type || '—').replaceAll('_', ' '), item.status,
            ])}
            loading={loading}
          />
        </section>
        <section className="table-card">
          <div className="dashboard-panel-heading">
            <h2>{['admin', 'pharmacist'].includes(user.role) ? 'Low stock alerts' : user.role === 'accountant' ? 'Outstanding invoices' : 'Recently registered patients'}</h2>
            <button className="page-button" onClick={() => onNavigate(user.role === 'accountant' ? 'billing' : user.role === 'pharmacist' || user.role === 'admin' ? 'stock' : 'patients')} type="button">View all</button>
          </div>
          {['admin', 'pharmacist'].includes(user.role)
            ? <DashboardList items={recent.low_stock} empty="All stock levels are OK." render={(item) => <><span><strong>{item.name}</strong><small>{item.category_name || ''}</small></span><span className="dashboard-list-value">{item.quantity_in_stock} left <small>Min: {item.reorder_level}</small></span></>} />
            : user.role === 'accountant'
              ? <DashboardList items={recent.unpaid} empty="No outstanding invoices." render={(item) => <><span><strong>{item.patient_name || '—'}</strong><small>{item.invoice_no}</small></span><span className="dashboard-list-value">{formatCurrency(item.balance_due)}</span></>} />
              : <DashboardList items={recent.patients} empty="No patients yet." render={(item) => <><span className="dashboard-patient"><span className="avatar">{photoUrl(item.photo) ? <img alt="" src={photoUrl(item.photo)} /> : item.name?.slice(0, 1)}</span><span><strong>{item.name}</strong><small>{item.phone || '—'} · {calculateAge(item.date_of_birth) ?? '—'}y</small></span></span><span className="dashboard-list-value">{item.created_at?.slice(0, 10)}</span></>} />}
        </section>
      </div>
      {user.role === 'admin' && <section className="table-card dashboard-activity">
        <div className="dashboard-panel-heading"><h2>Recent activity</h2><button className="page-button" onClick={() => onNavigate('audit')} type="button">Full log</button></div>
        <DashboardTable columns={['Time', 'User', 'Action', 'Module']} rows={(recent.activity || []).map((item) => [
          item.created_at, item.user_name || 'System', item.action, item.module,
        ])} loading={loading} />
      </section>}
      <div className="welcome-panel">
        <div><p className="eyebrow">YOUR WORKSPACE</p><h2>Everything in one place.</h2><p>Manage patient records and appointments with your team.</p></div>
        <div className="panel-actions">
          {['admin', 'receptionist', 'doctor'].includes(user.role) && <button className="primary-button" onClick={() => onNavigate('patients')} type="button">Browse patients</button>}
          {navigation.some((item) => item.id === 'appointments' && item.roles.includes(user.role)) && <button className="secondary-button" onClick={() => onNavigate('appointments')} type="button">Appointments</button>}
        </div>
      </div>
    </section>
  );
}

function DashboardBarChart({ title, chart, money = false }) {
  const values = chart?.data || [];
  const maximum = Math.max(...values.map(Number), 1);
  return (
    <section className="dashboard-chart table-card">
      <h2>{title}</h2>
      {chart?.labels?.length
        ? <div className="dashboard-bars">{chart.labels.map((label, index) => {
          const value = Number(values[index] || 0);
          return <div className="dashboard-bar-column" key={`${label}-${index}`} title={`${label}: ${money ? formatCurrency(value) : value}`}>
            <strong>{money ? formatCompactCurrency(value) : value}</strong>
            <span className="dashboard-bar-track"><span style={{ height: `${Math.max(value ? 5 : 0, (value / maximum) * 100)}%` }} /></span>
            <small>{label}</small>
          </div>;
        })}</div>
        : <p className="empty-state">No chart data available.</p>}
    </section>
  );
}

function DashboardStatusChart({ chart = {} }) {
  const entries = Object.entries(chart);
  const maximum = Math.max(...entries.map(([, value]) => Number(value)), 1);
  return <section className="dashboard-chart table-card">
    <h2>Appointment status</h2>
    {entries.length
      ? <div className="dashboard-status-list">{entries.map(([status, value]) => <div className="dashboard-status-row" key={status}>
        <span>{status.replaceAll('_', ' ')}</span><span className="dashboard-status-track"><span style={{ width: `${(Number(value) / maximum) * 100}%` }} /></span><strong>{value}</strong>
      </div>)}</div>
      : <p className="empty-state">No status data available.</p>}
  </section>;
}

function DashboardTable({ columns, rows, loading }) {
  return <div className="table-scroll"><table>
    <thead><tr>{columns.map((column) => <th key={column}>{column}</th>)}</tr></thead>
    <tbody>{loading
      ? <tr><td className="empty-state" colSpan={columns.length}>Loading…</td></tr>
      : rows.length
        ? rows.map((row, index) => <tr key={`${row[0]}-${index}`}>{row.map((value, cell) => <td key={cell}>{value == null || value === '' ? '—' : String(value)}</td>)}</tr>)
        : <tr><td className="empty-state" colSpan={columns.length}>No records found.</td></tr>}
    </tbody>
  </table></div>;
}

function DashboardList({ items = [], empty, render }) {
  return items.length
    ? <ul className="dashboard-list">{items.map((item) => <li key={item.id}>{render(item)}</li>)}</ul>
    : <p className="dashboard-empty">{empty}</p>;
}

function PharmacyOverview({ onNavigate }) {
  const [inventory, setInventory] = useState(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');

  useEffect(() => {
    let active = true;
    apiRequest('/pharmacy/inventory')
      .then((result) => { if (active) setInventory(result); })
      .catch((requestError) => { if (active) setError(requestError.message); })
      .finally(() => { if (active) setLoading(false); });
    return () => { active = false; };
  }, []);

  const stats = inventory?.stats || {};
  const cards = [
    ['Medicines', stats.total, 'pharmacy'],
    ['Low stock', stats.low_stock, 'stock'],
    ['Out of stock', stats.out_of_stock, 'stock'],
    ['Expiring within 30 days', stats.expiring, 'expiry'],
  ];

  return (
    <section className="content-section">
      <div className="page-heading">
        <div><p className="eyebrow">PHARMACY</p><h1>Overview</h1><p>Monitor medicine inventory and take action on stock alerts.</p></div>
        <div className="page-heading-actions">
          <button className="primary-button" onClick={() => onNavigate('pharmacy', {})} type="button">Add medicine</button>
          <button className="secondary-button" onClick={() => onNavigate('dispense')} type="button">Dispense medicine</button>
        </div>
      </div>
      {error && <p className="form-error" role="alert">{error}</p>}
      <div className="stat-grid pharmacy-stat-grid">
        {cards.map(([label, value, page]) => <button className="stat-card" key={label} onClick={() => onNavigate(page)} type="button">
          <span className="stat-label">{label}</span>
          <strong>{loading ? '…' : value == null ? '—' : value}</strong>
          <span className="stat-link">View {label.toLowerCase()} <span aria-hidden="true">→</span></span>
        </button>)}
      </div>
      <div className="dashboard-content-grid">
        <section className="table-card">
          <div className="dashboard-panel-heading"><h2>Low stock</h2><button className="page-button" onClick={() => onNavigate('stock')} type="button">View all</button></div>
          {loading
            ? <p className="dashboard-empty">Loading low-stock medicines…</p>
            : error
              ? <p className="dashboard-empty">Inventory data is unavailable.</p>
              : <DashboardList items={(inventory?.low_stock || []).slice(0, 8)} empty="All stock levels are OK." render={(item) => <>
                <span><strong>{item.name}</strong><small>{item.category_name || ''}</small></span>
                <span className="dashboard-list-value">{item.quantity_in_stock} left<small>Min: {item.reorder_level}</small></span>
              </>} />}
        </section>
        <section className="table-card">
          <div className="dashboard-panel-heading"><h2>Expiring soon (30 days)</h2><button className="page-button" onClick={() => onNavigate('expiry')} type="button">View all</button></div>
          {loading
            ? <p className="dashboard-empty">Loading expiring medicines…</p>
            : error
              ? <p className="dashboard-empty">Inventory data is unavailable.</p>
              : <DashboardList items={(inventory?.expiring || []).slice(0, 8)} empty="No medicines expiring soon." render={(item) => <>
                <span><strong>{item.name}</strong><small>{item.batch_number || ''}</small></span>
                <span className="dashboard-list-value">{String(item.expiry_date).slice(0, 10)}<small>{item.quantity_in_stock} units</small></span>
              </>} />}
        </section>
      </div>
    </section>
  );
}

function formatCurrency(value) {
  return new Intl.NumberFormat(undefined, { style: 'currency', currency: 'RWF', maximumFractionDigits: 0 }).format(Number(value) || 0);
}

function formatTimeAgo(value) {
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

function isAnnouncementExpired(record) {
  const expiry = record.expires_at ? new Date(record.expires_at).getTime() : NaN;
  return Number.isFinite(expiry) && expiry < Date.now();
}

function announcementTypeClass(type) {
  return {
    info: 'badge--announcement-info',
    warning: 'badge--announcement-warning',
    success: 'badge--announcement-success',
    danger: 'badge--announcement-danger',
  }[type] || '';
}

function truncateText(value, length) {
  const text = String(value || '');
  const characters = Array.from(text);
  return characters.length > length ? `${characters.slice(0, length).join('')}...` : text || '—';
}

function formatCompactCurrency(value) {
  return new Intl.NumberFormat(undefined, { notation: 'compact', maximumFractionDigits: 1 }).format(Number(value) || 0);
}

function AppointmentCalendar({ onMessage }) {
  const [month, setMonth] = useState(() => new Date(new Date().getFullYear(), new Date().getMonth(), 1));
  const [appointments, setAppointments] = useState([]);
  const [loading, setLoading] = useState(true);
  const [selected, setSelected] = useState(null);
  const year = month.getFullYear();
  const monthIndex = month.getMonth();
  const monthLabel = month.toLocaleDateString(undefined, { month: 'long', year: 'numeric' });
  const cells = Array.from({ length: 42 }, (_, index) => new Date(year, monthIndex, 1 - new Date(year, monthIndex, 1).getDay() + index));

  useEffect(() => {
    let active = true;
    const start = localDateKey(new Date(year, monthIndex, 1));
    const end = localDateKey(new Date(year, monthIndex + 1, 0));
    setLoading(true);
    apiRequest(`/appointments/calendar?start=${start}&end=${end}`)
      .then((rows) => { if (active) setAppointments(rows); })
      .catch((error) => { if (active) onMessage(error.message); })
      .finally(() => { if (active) setLoading(false); });
    return () => { active = false; };
  }, [year, monthIndex, onMessage]);

  const appointmentsByDate = new Map();
  for (const appointment of appointments) {
    const key = String(appointment.appointment_date).slice(0, 10);
    appointmentsByDate.set(key, [...(appointmentsByDate.get(key) || []), appointment]);
  }

  return (
    <section className="content-section">
      <div className="page-heading">
        <div><p className="eyebrow">APPOINTMENTS</p><h1>Calendar</h1><p>Appointments scheduled for {monthLabel}.</p></div>
        <div className="calendar-controls">
          <button className="secondary-button" onClick={() => setMonth(new Date(year, monthIndex - 1, 1))} type="button">Previous</button>
          <strong>{monthLabel}</strong>
          <button className="secondary-button" onClick={() => setMonth(new Date(year, monthIndex + 1, 1))} type="button">Next</button>
        </div>
      </div>
      <div className="calendar-card">
        <div className="calendar-grid calendar-weekdays">{['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'].map((day) => <strong key={day}>{day}</strong>)}</div>
        <div aria-busy={loading} className="calendar-grid">
          {cells.map((date) => {
            const key = localDateKey(date);
            const dayAppointments = appointmentsByDate.get(key) || [];
            return (
              <div className={`calendar-day ${date.getMonth() === monthIndex ? '' : 'calendar-day--outside'}`} key={key}>
                <span>{date.getDate()}</span>
                <div className="calendar-events">
                  {dayAppointments.slice(0, 3).map((appointment) => (
                    <button className={`calendar-event calendar-event--${appointment.status}`} key={appointment.id} onClick={() => setSelected(appointment)} type="button">
                      {appointment.appointment_time?.slice(0, 5) || '—'} · {appointment.patient_name || appointment.reference_no}
                    </button>
                  ))}
                  {dayAppointments.length > 3 && <small>+{dayAppointments.length - 3} more</small>}
                </div>
              </div>
            );
          })}
        </div>
        {loading && <p className="calendar-loading">Loading appointments…</p>}
      </div>
      {selected && <AppointmentSummary appointment={selected} onClose={() => setSelected(null)} />}
    </section>
  );
}

function AppointmentQueue({ onMessage, onNavigate }) {
  const [appointments, setAppointments] = useState([]);
  const [loading, setLoading] = useState(true);

  async function load() {
    setLoading(true);
    try {
      setAppointments(await apiRequest('/appointments/queue'));
    } catch (error) {
      onMessage(error.message);
    } finally {
      setLoading(false);
    }
  }

  useEffect(() => { load(); }, []);

  async function runAction(appointment, action) {
    try {
      await apiRequest(`/appointments/${appointment.id}/${action}`, { method: 'POST', body: {} });
      await load();
    } catch (error) {
      onMessage(error.message);
    }
  }

  return (
    <section className="content-section">
      <div className="page-heading">
        <div><p className="eyebrow">APPOINTMENTS</p><h1>Today's queue</h1><p>{new Date().toLocaleDateString(undefined, { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' })}</p></div>
        <button className="primary-button" onClick={() => onNavigate('appointments', {})} type="button">Book appointment</button>
      </div>
      <div className="table-card">
        <div className="table-scroll">
          <table>
            <thead><tr><th>#</th><th>Patient</th><th>Doctor</th><th>Time</th><th>Type</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
              {loading
                ? <tr><td className="empty-state" colSpan="7">Loading today's queue…</td></tr>
                : appointments.length
                  ? appointments.map((appointment, index) => (
                    <tr key={appointment.id}>
                      <td>{index + 1}</td>
                      <td>{appointment.patient_name || '—'}<small className="table-subtext">{appointment.patient_phone || ''}</small></td>
                      <td>{appointment.doctor_name || '—'}<small className="table-subtext">{appointment.department_name || ''}</small></td>
                      <td>{appointment.appointment_time?.slice(0, 5) || '—'}</td>
                      <td>{String(appointment.type || '—').replaceAll('_', ' ')}</td>
                      <td><span className={`badge badge--${appointment.status}`}>{appointment.status}</span></td>
                      <td className="queue-actions">
                        <button className="page-button" onClick={() => onNavigate('appointments', null, { kind: 'appointments', id: appointment.id })} type="button">Details</button>
                        {appointment.status === 'pending' && <button className="page-button" onClick={() => runAction(appointment, 'approve')} type="button">Approve</button>}
                      </td>
                    </tr>
                  ))
                  : <tr><td className="empty-state" colSpan="7">No appointments in today's queue.</td></tr>}
            </tbody>
          </table>
        </div>
      </div>
    </section>
  );
}

function AppointmentSummary({ appointment, onClose }) {
  return (
    <div className="patient-card-overlay">
      <section aria-labelledby="appointment-summary-title" aria-modal="true" className="appointment-summary-dialog" role="dialog">
        <div className="modal-heading"><div><p className="eyebrow">{appointment.reference_no}</p><h2 id="appointment-summary-title">Appointment details</h2></div><button className="icon-button" onClick={onClose} type="button" aria-label="Close">×</button></div>
        <dl className="appointment-summary-list">
          <dt>Patient</dt><dd>{appointment.patient_name || '—'}</dd>
          <dt>Doctor</dt><dd>{appointment.doctor_name || '—'}</dd>
          <dt>Date and time</dt><dd>{String(appointment.appointment_date).slice(0, 10)} {appointment.appointment_time?.slice(0, 5) || ''}</dd>
          <dt>Type</dt><dd>{String(appointment.type || '—').replaceAll('_', ' ')}</dd>
          <dt>Status</dt><dd>{appointment.status || '—'}</dd>
        </dl>
      </section>
    </div>
  );
}

function localDateKey(date) {
  return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
}

function ResourcePage({ kind, user, initialFormValues, initialDetail, initialFilters, onClearFormLaunch, onNavigate, onMessage }) {
  const resource = resources[kind];
  const [data, setData] = useState({ data: [], total: 0, current_page: 1, last_page: 1 });
  const [search, setSearch] = useState('');
  const [query, setQuery] = useState('');
  const [page, setPage] = useState(1);
  const [appointmentFilters, setAppointmentFilters] = useState(() => ({
    status: '',
    doctor_id: '',
    date_from: '',
    date_to: '',
    ...initialFilters,
  }));
  const [appliedAppointmentFilters, setAppliedAppointmentFilters] = useState(appointmentFilters);
  const [appointmentDoctors, setAppointmentDoctors] = useState([]);
  const [patientFilters, setPatientFilters] = useState({ gender: '', blood_group: '', status: '' });
  const [appliedPatientFilters, setAppliedPatientFilters] = useState(patientFilters);
  const [doctorFilters, setDoctorFilters] = useState({ department_id: '', status: '' });
  const [appliedDoctorFilters, setAppliedDoctorFilters] = useState(doctorFilters);
  const [billingFilters, setBillingFilters] = useState(() => ({
    status: '',
    date_from: '',
    date_to: '',
    ...initialFilters,
  }));
  const [appliedBillingFilters, setAppliedBillingFilters] = useState(billingFilters);
  const [medicineFilters, setMedicineFilters] = useState({ category_id: '', status: '' });
  const [appliedMedicineFilters, setAppliedMedicineFilters] = useState(medicineFilters);
  const [userFilters, setUserFilters] = useState({ role_id: '', status: '' });
  const [appliedUserFilters, setAppliedUserFilters] = useState(userFilters);
  const [portalAccountStatus, setPortalAccountStatus] = useState('');
  const [appliedPortalAccountStatus, setAppliedPortalAccountStatus] = useState('');
  const [expiryDays, setExpiryDays] = useState('30');
  const [appliedExpiryDays, setAppliedExpiryDays] = useState('30');
  const [loading, setLoading] = useState(true);
  const [formOpen, setFormOpen] = useState(Boolean(initialFormValues));
  const [editingRecord, setEditingRecord] = useState(null);
  const [paymentInvoice, setPaymentInvoice] = useState(null);
  const [scheduleDoctor, setScheduleDoctor] = useState(null);
  const [stockMedicine, setStockMedicine] = useState(null);
  const [invoiceId, setInvoiceId] = useState(initialDetail?.type === 'invoice' ? initialDetail.id : null);
  const [invoiceDetailsVersion, setInvoiceDetailsVersion] = useState(0);
  const [patientCard, setPatientCard] = useState(null);
  const [detailResource, setDetailResource] = useState(initialDetail?.kind ? initialDetail : null);
  const [doctorDepartments, setDoctorDepartments] = useState([]);
  const [medicineCategories, setMedicineCategories] = useState([]);
  const [userRoles, setUserRoles] = useState([]);

  async function load() {
    setLoading(true);
    try {
      const params = new URLSearchParams({ page: String(page), search: query });
      if (kind === 'appointments') {
        Object.entries(appliedAppointmentFilters).forEach(([field, value]) => {
          if (value) params.set(field, value);
        });
      } else if (kind === 'patients') {
        Object.entries(appliedPatientFilters).forEach(([field, value]) => {
          if (value) params.set(field, value);
        });
      } else if (kind === 'doctors') {
        Object.entries(appliedDoctorFilters).forEach(([field, value]) => {
          if (value) params.set(field, value);
        });
      } else if (kind === 'billing') {
        Object.entries(appliedBillingFilters).forEach(([field, value]) => {
          if (value) params.set(field, value);
        });
      } else if (kind === 'pharmacy') {
        Object.entries(appliedMedicineFilters).forEach(([field, value]) => {
          if (value) params.set(field, value);
        });
      } else if (kind === 'users') {
        Object.entries(appliedUserFilters).forEach(([field, value]) => {
          if (value) params.set(field, value);
        });
      } else if (kind === 'portalAccounts' && appliedPortalAccountStatus) {
        params.set('status', appliedPortalAccountStatus);
      } else if (kind === 'expiry') {
        params.set('days', appliedExpiryDays);
      }
      const result = await apiRequest(`${resource.endpoint}?${params}`);
      setData(Array.isArray(result)
        ? { data: result, total: result.length, current_page: 1, last_page: 1 }
        : result);
    } catch (error) {
      onMessage(error.message);
    } finally {
      setLoading(false);
    }
  }

  useEffect(() => { load(); }, [kind, page, query, appliedAppointmentFilters, appliedPatientFilters, appliedDoctorFilters, appliedBillingFilters, appliedMedicineFilters, appliedUserFilters, appliedPortalAccountStatus, appliedExpiryDays]);

  useEffect(() => {
    if (kind !== 'appointments' || user.role === 'doctor') return undefined;
    let active = true;
    apiRequest('/doctors?per_page=100')
      .then((response) => { if (active) setAppointmentDoctors(response.data || []); })
      .catch((error) => { if (active) onMessage(error.message); });
    return () => { active = false; };
  }, [kind, user.role, onMessage]);

  useEffect(() => {
    if (kind !== 'doctors') return undefined;
    let active = true;
    apiRequest('/doctors/departments')
      .then((departments) => { if (active) setDoctorDepartments(departments); })
      .catch((error) => { if (active) onMessage(error.message); });
    return () => { active = false; };
  }, [kind, onMessage]);

  useEffect(() => {
    if (kind !== 'pharmacy') return undefined;
    let active = true;
    apiRequest('/pharmacy/categories')
      .then((categories) => { if (active) setMedicineCategories(categories); })
      .catch((error) => { if (active) onMessage(error.message); });
    return () => { active = false; };
  }, [kind, onMessage]);

  useEffect(() => {
    if (kind !== 'users') return undefined;
    let active = true;
    apiRequest('/users/roles')
      .then((roles) => { if (active) setUserRoles(roles); })
      .catch((error) => { if (active) onMessage(error.message); });
    return () => { active = false; };
  }, [kind, onMessage]);

  async function submitForm(values, photoFile) {
    try {
      const body = kind === 'billing'
        ? {
          patient_id: values.patient_id,
          appointment_id: values.appointment_id || null,
          items: values.items,
          discount_type: values.discount_type || null,
          discount_value: values.discount_value || 0,
          tax_rate: values.tax_rate || 0,
          due_date: values.due_date || null,
          notes: values.notes || null,
        }
        : kind === 'doctors'
          ? {
            ...values,
            user_id: values.user_id || null,
            department_id: values.department_id || null,
            experience_years: values.experience_years || 0,
          }
          : kind === 'records'
            ? { ...values, vital_signs: parseVitalSignsInput(values.vital_signs) }
          : kind === 'pharmacy'
            ? { ...values, category_id: values.category_id || null }
            : values;
      let requestBody = editingRecord && kind === 'users'
        ? {
          ...body,
          new_password: body.password || '',
          new_password_confirmation: body.password_confirmation || '',
        }
        : body;
      if (editingRecord && kind === 'users') {
        delete requestBody.password;
        delete requestBody.password_confirmation;
      }
      if (photoFile && ['patients', 'doctors', 'users'].includes(kind)) {
        const formData = new FormData();
        Object.entries(requestBody).forEach(([field, value]) => {
          if (value !== null && value !== undefined) {
            formData.append(field, typeof value === 'object' ? JSON.stringify(value) : String(value));
          }
        });
        formData.append('photo', photoFile);
        requestBody = formData;
      }
      await apiRequest(
        editingRecord ? `${resource.endpoint}/${editingRecord.id}` : resource.endpoint,
        { method: editingRecord ? 'PUT' : 'POST', body: requestBody },
      );
      setFormOpen(false);
      setEditingRecord(null);
      onClearFormLaunch();
      onMessage('');
      await load();
    } catch (error) {
      onMessage(error.message);
    }
  }

  async function runAction(record, action) {
    try {
      if (action === 'delete') {
        const endpoint = kind === 'pharmacy'
          ? `/pharmacy/medicines/${record.id}`
          : `${resource.endpoint}/${record.id}`;
        await apiRequest(endpoint, { method: 'DELETE' });
        onMessage(`${resource.title} record deleted.`);
      } else if (kind === 'appointments') {
        await apiRequest(`${resource.endpoint}/${record.id}/${action}`, { method: 'POST', body: {} });
      } else if (kind === 'notifications') {
        await apiRequest(`/notifications/${record.id}/read`, { method: 'POST', body: {} });
      } else if (kind === 'portalAccounts') {
        await apiRequest(`${resource.endpoint}/${record.id}/${action}`, { method: 'POST', body: {} });
      } else if (kind === 'users' && action === 'toggle') {
        await apiRequest(`/users/${record.id}/toggle`, { method: 'POST', body: {} });
        onMessage(`User status changed to ${record.status === 'active' ? 'inactive' : 'active'}.`);
      }
      await load();
    } catch (error) {
      onMessage(error.message);
    }
  }

  async function markAllNotificationsRead() {
    try {
      await apiRequest('/notifications/read-all', { method: 'POST', body: {} });
      await load();
      onMessage('All notifications marked as read.');
    } catch (error) {
      onMessage(error.message);
    }
  }

  const canCreate = resource.canCreate
    && (kind !== 'doctors' || user.role === 'admin')
    && (kind !== 'patients' || ['admin', 'receptionist'].includes(user.role));
  const canDelete = resource.canDelete && (
    kind === 'appointments'
      ? ['admin', 'receptionist'].includes(user.role)
      : ['patients', 'pharmacy'].includes(kind)
        ? user.role === 'admin'
        : kind !== 'billing'
  );
  const hasActions = resource.actions || resource.editable || canDelete;
  const heading = resource.title;

  return (
    <section className="content-section">
      <div className="page-heading">
        <div><p className="eyebrow">CLINIC WORKSPACE</p><h1>{heading}</h1><p>{data.total} records{kind === 'portalAccounts' && data.pending_count > 0 ? ` · ${data.pending_count} pending` : ''}</p></div>
        <div className="page-heading-actions">
          {kind === 'notifications' && data.total > 0 && <button className="secondary-button" onClick={markAllNotificationsRead} type="button">Mark all read</button>}
          {kind === 'portalAccounts' && <button className="secondary-button" onClick={() => onNavigate('portalAnnouncements')} type="button">Announcements</button>}
          {kind === 'portalAnnouncements' && <button className="secondary-button" onClick={() => onNavigate('portalAccounts')} type="button">Back to accounts</button>}
          {kind === 'stock' && ['admin', 'pharmacist'].includes(user.role) && <button className="primary-button" onClick={() => onNavigate('pharmacy', {})} type="button">Add medicine</button>}
          {canCreate && <button className="primary-button" onClick={() => setFormOpen(true)} type="button"><span aria-hidden="true">+</span> Add {kind === 'appointments' ? 'appointment' : kind === 'portalAnnouncements' ? 'announcement' : kind.slice(0, -1)}</button>}
        </div>
      </div>

      <div className="table-card">
        <form className="table-toolbar" onSubmit={(event) => {
          event.preventDefault();
          setPage(1);
          setQuery(search.trim());
          if (kind === 'appointments') setAppliedAppointmentFilters({ ...appointmentFilters });
          if (kind === 'patients') setAppliedPatientFilters({ ...patientFilters });
          if (kind === 'doctors') setAppliedDoctorFilters({ ...doctorFilters });
          if (kind === 'billing') setAppliedBillingFilters({ ...billingFilters });
          if (kind === 'pharmacy') setAppliedMedicineFilters({ ...medicineFilters });
          if (kind === 'users') setAppliedUserFilters({ ...userFilters });
          if (kind === 'portalAccounts') setAppliedPortalAccountStatus(portalAccountStatus);
          if (kind === 'expiry') setAppliedExpiryDays(expiryDays);
        }}>
          <label className="search-field"><span aria-hidden="true">⌕</span><input aria-label={`Search ${heading.toLowerCase()}`} onChange={(event) => setSearch(event.target.value)} placeholder={`Search ${heading.toLowerCase()}…`} value={search} /></label>
          {kind === 'appointments' && <>
            <label>Status<select name="status" onChange={(event) => setAppointmentFilters((current) => ({ ...current, status: event.target.value }))} value={appointmentFilters.status}>
              <option value="">All statuses</option>
              {['pending', 'approved', 'completed', 'cancelled', 'rejected', 'no_show'].map((status) => <option key={status} value={status}>{status.replaceAll('_', ' ')}</option>)}
            </select></label>
            {user.role !== 'doctor' && <label>Doctor<select name="doctor_id" onChange={(event) => setAppointmentFilters((current) => ({ ...current, doctor_id: event.target.value }))} value={appointmentFilters.doctor_id}>
              <option value="">All doctors</option>
              {appointmentDoctors.map((doctor) => <option key={doctor.id} value={doctor.id}>{doctor.name}</option>)}
            </select></label>}
            <label>From<input name="date_from" onChange={(event) => setAppointmentFilters((current) => ({ ...current, date_from: event.target.value }))} type="date" value={appointmentFilters.date_from} /></label>
            <label>To<input name="date_to" onChange={(event) => setAppointmentFilters((current) => ({ ...current, date_to: event.target.value }))} type="date" value={appointmentFilters.date_to} /></label>
          </>}
          {kind === 'patients' && <>
            <label>Gender<select name="gender" onChange={(event) => setPatientFilters((current) => ({ ...current, gender: event.target.value }))} value={patientFilters.gender}>
              <option value="">All genders</option>
              {['male', 'female', 'other'].map((gender) => <option key={gender} value={gender}>{gender}</option>)}
            </select></label>
            <label>Blood group<select name="blood_group" onChange={(event) => setPatientFilters((current) => ({ ...current, blood_group: event.target.value }))} value={patientFilters.blood_group}>
              <option value="">All blood groups</option>
              {['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-', 'Unknown'].map((group) => <option key={group} value={group}>{group}</option>)}
            </select></label>
            <label>Status<select name="status" onChange={(event) => setPatientFilters((current) => ({ ...current, status: event.target.value }))} value={patientFilters.status}>
              <option value="">All statuses</option>
              {['active', 'inactive', 'deceased'].map((status) => <option key={status} value={status}>{status}</option>)}
            </select></label>
          </>}
          {kind === 'doctors' && <>
            <label>Department<select name="department_id" onChange={(event) => setDoctorFilters((current) => ({ ...current, department_id: event.target.value }))} value={doctorFilters.department_id}>
              <option value="">All departments</option>
              {doctorDepartments.map((department) => <option key={department.id} value={department.id}>{department.name}</option>)}
            </select></label>
            <label>Status<select name="status" onChange={(event) => setDoctorFilters((current) => ({ ...current, status: event.target.value }))} value={doctorFilters.status}>
              <option value="">All statuses</option>
              {['active', 'inactive', 'on_leave'].map((status) => <option key={status} value={status}>{status.replace('_', ' ')}</option>)}
            </select></label>
          </>}
          {kind === 'billing' && <>
            <label>Status<select name="status" onChange={(event) => setBillingFilters((current) => ({ ...current, status: event.target.value }))} value={billingFilters.status}>
              <option value="">All statuses</option>
              {['pending', 'partial', 'paid', 'waived', 'cancelled'].map((status) => <option key={status} value={status}>{status}</option>)}
            </select></label>
            <label>From<input name="date_from" onChange={(event) => setBillingFilters((current) => ({ ...current, date_from: event.target.value }))} type="date" value={billingFilters.date_from} /></label>
            <label>To<input name="date_to" onChange={(event) => setBillingFilters((current) => ({ ...current, date_to: event.target.value }))} type="date" value={billingFilters.date_to} /></label>
          </>}
          {kind === 'pharmacy' && <>
            <label>Category<select name="category_id" onChange={(event) => setMedicineFilters((current) => ({ ...current, category_id: event.target.value }))} value={medicineFilters.category_id}>
              <option value="">All categories</option>
              {medicineCategories.map((category) => <option key={category.id} value={category.id}>{category.name}</option>)}
            </select></label>
            <label>Status<select name="status" onChange={(event) => setMedicineFilters((current) => ({ ...current, status: event.target.value }))} value={medicineFilters.status}>
              <option value="">All statuses</option>
              {['active', 'inactive', 'discontinued'].map((status) => <option key={status} value={status}>{status}</option>)}
            </select></label>
          </>}
          {kind === 'users' && <>
            <label>Role<select name="role_id" onChange={(event) => setUserFilters((current) => ({ ...current, role_id: event.target.value }))} value={userFilters.role_id}>
              <option value="">All roles</option>
              {userRoles.map((role) => <option key={role.id} value={role.id}>{role.name}</option>)}
            </select></label>
            <label>Status<select name="status" onChange={(event) => setUserFilters((current) => ({ ...current, status: event.target.value }))} value={userFilters.status}>
              <option value="">All statuses</option>
              {['active', 'inactive'].map((status) => <option key={status} value={status}>{status}</option>)}
            </select></label>
          </>}
          {kind === 'portalAccounts' && <label>Status<select name="status" onChange={(event) => setPortalAccountStatus(event.target.value)} value={portalAccountStatus}>
            <option value="">All statuses</option>
            {['pending', 'active', 'suspended'].map((status) => <option key={status} value={status}>{status}</option>)}
          </select></label>}
          {kind === 'expiry' && <label>Show expiring within<select name="days" onChange={(event) => setExpiryDays(event.target.value)} value={expiryDays}>
            {[7, 14, 30, 60, 90].map((days) => <option key={days} value={days}>{days} days</option>)}
          </select></label>}
          <button className="secondary-button" type="submit">{['appointments', 'patients', 'doctors', 'billing', 'pharmacy', 'users', 'portalAccounts', 'expiry'].includes(kind) ? 'Filter' : 'Search'}</button>
          {kind === 'appointments' && <button className="page-button" onClick={() => {
            setSearch('');
            setQuery('');
            setAppointmentFilters({ status: '', doctor_id: '', date_from: '', date_to: '' });
            setAppliedAppointmentFilters({ status: '', doctor_id: '', date_from: '', date_to: '' });
            setPage(1);
          }} type="button">Clear</button>}
          {kind === 'portalAccounts' && <button className="page-button" onClick={() => {
            setSearch('');
            setQuery('');
            setPortalAccountStatus('');
            setAppliedPortalAccountStatus('');
            setPage(1);
          }} type="button">Clear</button>}
          {kind === 'expiry' && <button className="page-button" onClick={() => {
            setSearch('');
            setQuery('');
            setExpiryDays('30');
            setAppliedExpiryDays('30');
            setPage(1);
          }} type="button">Clear</button>}
          {kind === 'users' && <button className="page-button" onClick={() => {
            setSearch('');
            setQuery('');
            setUserFilters({ role_id: '', status: '' });
            setAppliedUserFilters({ role_id: '', status: '' });
            setPage(1);
          }} type="button">Clear</button>}
          {kind === 'pharmacy' && <button className="page-button" onClick={() => {
            setSearch('');
            setQuery('');
            setMedicineFilters({ category_id: '', status: '' });
            setAppliedMedicineFilters({ category_id: '', status: '' });
            setPage(1);
          }} type="button">Clear</button>}
          {kind === 'billing' && <button className="page-button" onClick={() => {
            setSearch('');
            setQuery('');
            setBillingFilters({ status: '', date_from: '', date_to: '' });
            setAppliedBillingFilters({ status: '', date_from: '', date_to: '' });
            setPage(1);
          }} type="button">Clear</button>}
          {kind === 'doctors' && <button className="page-button" onClick={() => {
            setSearch('');
            setQuery('');
            setDoctorFilters({ department_id: '', status: '' });
            setAppliedDoctorFilters({ department_id: '', status: '' });
            setPage(1);
          }} type="button">Clear</button>}
          {kind === 'patients' && <button className="page-button" onClick={() => {
            setSearch('');
            setQuery('');
            setPatientFilters({ gender: '', blood_group: '', status: '' });
            setAppliedPatientFilters({ gender: '', blood_group: '', status: '' });
            setPage(1);
          }} type="button">Clear</button>}
          {kind === 'patients' && <>
            <a className="secondary-button" href={`/api/patients/export/excel?${new URLSearchParams({ search: query, ...appliedPatientFilters })}`}>Download CSV</a>
            <a className="secondary-button" href={`/api/patients/export/pdf?${new URLSearchParams({ search: query, ...appliedPatientFilters })}`}>Download PDF</a>
          </>}
        </form>
        <div className="table-scroll">
          <table>
            <thead><tr>{resource.columns.map(([, label]) => <th key={label}>{label}</th>)}{hasActions && <th>Actions</th>}</tr></thead>
            <tbody>
              {loading
                ? <tr><td className="empty-state" colSpan={resource.columns.length + Number(Boolean(hasActions))}>Loading records…</td></tr>
                : data.data.length
                  ? data.data.map((record) => (
                    <tr className={kind === 'notifications' && Number(record.is_read) !== 1
                      ? 'notification-row--unread'
                      : kind === 'portalAnnouncements' && (Number(record.is_published) !== 1 || isAnnouncementExpired(record))
                        ? 'announcement-row--inactive'
                        : ''} key={record.id}>
                      {resource.columns.map(([field]) => (
                        <td className={kind === 'notifications' && field === 'message' ? 'notification-message' : undefined} key={field}>{field === 'status' || field === 'payment_status'
                          ? <span className={`badge badge--${record[field]}`}>{String(record[field] || '—').replace('_', ' ')}
                          </span>
                          : kind === 'billing' && field === 'patient_name' ? <>{record[field] || '—'}<small className="table-subtext">{record.patient_phone || ''}</small></>
                            : kind === 'portalAccounts' && field === 'patient_name' ? <span className="portal-account-patient">
                              <span className="portal-account-avatar">{photoUrl(record.photo)
                                ? <img alt="" src={photoUrl(record.photo)} />
                                : record.patient_name?.slice(0, 1).toUpperCase()}</span>
                              <span><strong>{record[field] || '—'}</strong><small>{record.phone || ''}</small></span>
                            </span>
                            : kind === 'portalAnnouncements' && field === 'body' ? truncateText(record[field], 80)
                              : kind === 'portalAnnouncements' && field === 'type' ? <span className={`badge ${announcementTypeClass(record[field])}`}>{record[field] || '—'}</span>
                                : kind === 'portalAnnouncements' && field === 'expires_at' ? (record[field] ? new Date(record[field]).toLocaleDateString() : '—')
                                  : kind === 'portalAnnouncements' && field === 'created_at' ? formatTimeAgo(record[field])
                            : kind === 'billing' && ['total_amount', 'amount_paid', 'balance_due'].includes(field) ? formatCurrency(record[field])
                              : kind === 'billing' && field === 'created_at' ? String(record[field] || '').slice(0, 10) || '—'
                              : kind === 'portalAccounts' && field === 'created_at' ? (record[field] ? new Date(record[field]).toLocaleDateString() : '—')
                                : field === 'days_left' ? <span className={`badge badge--${Number(record[field]) <= 7 ? 'cancelled' : Number(record[field]) <= 30 ? 'pending' : 'active'}`}>{record[field]} days</span>
                            : field === 'is_published' ? <span className={`badge badge--${kind === 'portalAnnouncements' && isAnnouncementExpired(record) ? 'cancelled' : Number(record[field]) === 1 ? 'active' : 'inactive'}`}>{kind === 'portalAnnouncements' && isAnnouncementExpired(record) ? 'Expired' : Number(record[field]) === 1 ? 'Published' : 'Draft'}</span>
                            : kind === 'notifications' && field === 'title' ? <><span aria-hidden="true" className="notification-title-icon">{navIcon('notifications')}</span> {record[field] || 'Notification'} {Number(record.is_read) !== 1 && <span className="badge badge--pending">New</span>}</>
                              : kind === 'notifications' && field === 'is_read' ? <span className={`badge badge--${Number(record[field]) === 1 ? 'active' : 'pending'}`}>{Number(record[field]) === 1 ? 'Read' : 'Unread'}</span>
                                : kind === 'notifications' && field === 'created_at' ? (record[field] ? new Date(record[field]).toLocaleString() : '—')
                                  : field === 'is_read' ? (record[field] ? 'Yes' : 'No')
                              : field === 'last_login_at' ? (record[field] ? new Date(record[field]).toLocaleString() : 'Never')
                                : record[field] || '—'}</td>
                      ))}
                      {hasActions && <td>
                        {resource.editable
                          && (kind !== 'patients' || ['admin', 'receptionist'].includes(user.role))
                          && (kind !== 'appointments' || ['pending', 'approved'].includes(record.status))
                          && <button className="page-button" onClick={() => { setEditingRecord(record); setFormOpen(true); }} type="button">Edit</button>}
                        {['patients', 'doctors', 'records', 'appointments', 'portalAccounts'].includes(kind)
                          && <button className="page-button" onClick={() => setDetailResource({ kind, id: record.id })} type="button">Details</button>}
                        {kind === 'patients' && ['admin', 'receptionist'].includes(user.role) && <button className="page-button" onClick={() => setPatientCard(record)} type="button">Print card</button>}
                        {kind === 'notifications' && (() => {
                          const destination = getNotificationDestination(record.link);
                          const target = destination && navigation.find((item) => item.id === destination.page);
                          const canOpenTarget = target && (!target.roles.length || target.roles.includes(user.role));
                          return canOpenTarget
                            ? <button className="page-button" onClick={() => onNavigate(destination.page, null, destination.detail)} type="button">View</button>
                            : null;
                        })()}
                        {kind === 'notifications' && <button className="page-button" disabled={Number(record.is_read) === 1} onClick={() => runAction(record, 'read')} type="button">{Number(record.is_read) === 1 ? 'Read' : 'Mark read'}</button>}
                        {kind === 'users' && <button className="page-button" disabled={Number(record.id) === Number(user.id)} onClick={() => runAction(record, 'toggle')} type="button">{Number(record.id) === Number(user.id) ? 'Current account' : record.status === 'active' ? 'Deactivate' : 'Activate'}</button>}
                        {['pharmacy', 'stock', 'expiry'].includes(kind) && <button className="page-button" onClick={() => setStockMedicine(record)} type="button">Adjust stock</button>}
                        {kind === 'doctors' && <button className="page-button" onClick={() => setScheduleDoctor(record)} type="button">Schedule</button>}
                        {kind === 'billing' && <>
                          <button className="page-button" onClick={() => setInvoiceId(record.id)} type="button">Details / print</button>
                          {Number(record.balance_due) > 0 && record.payment_status !== 'cancelled' && <button className="page-button" onClick={() => setPaymentInvoice(record)} type="button">Add payment</button>}
                        </>}
                        {kind === 'portalAccounts' && record.status === 'pending' && <button className="page-button" onClick={() => runAction(record, 'approve')} type="button">Approve account</button>}
                        {kind === 'portalAccounts' && record.status === 'active' && <button className="page-button" onClick={() => { if (window.confirm(`Suspend portal access for ${record.patient_name}?`)) runAction(record, 'suspend'); }} type="button">Suspend</button>}
                        {kind === 'portalAccounts' && record.status === 'suspended' && <button className="page-button" onClick={() => runAction(record, 'activate')} type="button">Reactivate</button>}
                        {kind === 'appointments' && record.status === 'pending' && <>
                          <button className="page-button" onClick={() => runAction(record, 'approve')} type="button">Approve</button>
                          <button className="page-button" onClick={() => setDetailResource({ kind: 'appointments', id: record.id })} type="button">Reject</button>
                        </>}
                        {kind === 'appointments' && record.status === 'approved' && <>
                          <button className="page-button" onClick={() => runAction(record, 'complete')} type="button">Complete</button>
                          <button className="page-button" onClick={() => setDetailResource({ kind: 'appointments', id: record.id })} type="button">Cancel</button>
                        </>}
                        {kind === 'portalAnnouncements' && <button className="page-button" onClick={() => { if (window.confirm('Delete this announcement?')) runAction(record, 'delete'); }} type="button">Delete</button>}
                        {canDelete && !(kind === 'users' && Number(record.id) === Number(user.id)) && <button className="page-button" onClick={() => { if (window.confirm(`Delete this ${resource.title.toLowerCase()} record?`)) runAction(record, 'delete'); }} type="button">Delete</button>}
                      </td>}
                    </tr>
                  ))
                  : <tr><td className="empty-state" colSpan={resource.columns.length + Number(Boolean(hasActions))}>
                    {kind === 'stock' ? 'All stock levels are OK.' : kind === 'expiry' ? `No medicines expiring within ${appliedExpiryDays} days.` : kind === 'portalAccounts' ? 'No portal accounts found.' : kind === 'portalAnnouncements' ? 'No announcements yet. Create your first one.' : 'No records found.'}
                  </td></tr>}
            </tbody>
          </table>
        </div>
        <div className="table-footer">
          <span>Page {data.current_page} of {data.last_page}</span>
          <div><button className="page-button" disabled={page <= 1} onClick={() => setPage((value) => value - 1)} type="button">Previous</button><button className="page-button" disabled={page >= data.last_page} onClick={() => setPage((value) => value + 1)} type="button">Next</button></div>
        </div>
      </div>

      {formOpen && <ResourceForm
        kind={kind}
        resource={resource}
        user={user}
        initialRecord={editingRecord}
        prefillValues={initialFormValues}
        onClose={() => { setFormOpen(false); setEditingRecord(null); onClearFormLaunch(); }}
        onSubmit={submitForm}
      />}
      {scheduleDoctor && <ScheduleEditor doctor={scheduleDoctor} onClose={() => setScheduleDoctor(null)} onSaved={async () => {
        setScheduleDoctor(null);
        onMessage('Doctor schedule saved.');
        await load();
      }} />}
      {stockMedicine && <StockAdjustmentForm medicine={stockMedicine} onClose={() => setStockMedicine(null)} onSubmit={async (movement) => {
        await apiRequest(`/pharmacy/medicines/${stockMedicine.id}/adjust`, { method: 'POST', body: movement });
        setStockMedicine(null);
        onMessage('Stock movement recorded.');
        await load();
      }} />}
      {invoiceId && <InvoiceDetails
        invoiceId={invoiceId}
        refreshToken={invoiceDetailsVersion}
        onAddPayment={(invoice) => setPaymentInvoice(invoice)}
        onClose={() => setInvoiceId(null)}
      />}
      {paymentInvoice && <PaymentForm
        invoice={paymentInvoice}
        onClose={() => setPaymentInvoice(null)}
        onSubmit={async (payment) => {
          await apiRequest(`/billing/${paymentInvoice.id}/payment`, { method: 'POST', body: payment });
          setPaymentInvoice(null);
          setInvoiceDetailsVersion((version) => version + 1);
          await load();
          onMessage('Payment recorded.');
        }}
      />}
      {patientCard && <PatientCardPrint patient={patientCard} onClose={() => setPatientCard(null)} />}
      {detailResource && <ResourceDetails
        kind={detailResource.kind}
        id={detailResource.id}
        onClose={() => setDetailResource(null)}
        onPortalAccountAction={async (account, action) => {
          try {
            if (action === 'delete') {
              await apiRequest(`${resources.portalAccounts.endpoint}/${account.id}`, { method: 'DELETE' });
            } else {
              await apiRequest(`${resources.portalAccounts.endpoint}/${account.id}/${action}`, { method: 'POST', body: {} });
            }
            await load();
            if (action === 'delete') {
              setDetailResource(null);
              onMessage('Portal account deleted.');
            } else {
              onMessage(`Portal account ${action === 'activate' ? 'reactivated' : `${action}d`}.`);
            }
            return true;
          } catch (error) {
            onMessage(error.message);
            return false;
          }
        }}
        onAppointmentAction={async (appointment, action, reason) => {
          try {
            if (action === 'delete') {
              await apiRequest(`/appointments/${appointment.id}`, { method: 'DELETE' });
              setDetailResource(null);
              onMessage('Appointment deleted.');
            } else {
              await apiRequest(`/appointments/${appointment.id}/${action}`, {
                method: 'POST',
                body: reason === undefined ? {} : { reason },
              });
              const status = { approve: 'approved', reject: 'rejected', cancel: 'cancelled', complete: 'completed' }[action];
              onMessage(`Appointment ${status}.`);
            }
            await load();
            return true;
          } catch (error) {
            onMessage(error.message);
            return false;
          }
        }}
        onEditAppointment={(appointment) => {
          setDetailResource(null);
          setEditingRecord(appointment);
          setFormOpen(true);
        }}
        onBookAppointment={(patient) => {
          setDetailResource(null);
          onNavigate('appointments', {
            patient_id: patient.id,
            patient_name: patient.name,
            patient_code: patient.patient_id,
          });
        }}
        onEditPatient={(patient) => {
          setDetailResource(null);
          setEditingRecord(patient);
          setFormOpen(true);
        }}
        onEditMedicalRecord={(record) => {
          setDetailResource(null);
          setEditingRecord(record);
          setFormOpen(true);
        }}
        onPrintPatientCard={(patient) => {
          setDetailResource(null);
          setPatientCard(patient);
        }}
        onBookDoctorAppointment={(doctor) => {
          setDetailResource(null);
          onNavigate('appointments', { doctor_id: doctor.id });
        }}
        onEditDoctor={(doctor) => {
          setDetailResource(null);
          setEditingRecord(doctor);
          setFormOpen(true);
        }}
        onManageDoctorSchedule={(doctor) => {
          setDetailResource(null);
          setScheduleDoctor(doctor);
        }}
        onOpenRelated={(kind, id) => {
          if (kind === 'billing') {
            setDetailResource(null);
            setInvoiceId(id);
          } else {
            setDetailResource({ kind, id });
          }
        }}
        onCreateRecord={(appointment) => {
          setDetailResource(null);
          onNavigate('records', {
            appointment_id: appointment.id,
            patient_id: appointment.patient_id,
            patient_name: appointment.patient_name,
            patient_code: appointment.patient_code,
            doctor_id: appointment.doctor_id,
            visit_date: String(appointment.appointment_date).slice(0, 10),
          });
        }}
        onCreateInvoice={(appointment) => {
          setDetailResource(null);
          onNavigate('billing', {
            appointment_id: appointment.id,
            patient_id: appointment.patient_id,
            patient_name: appointment.patient_name,
            patient_code: appointment.patient_code,
            description: `Consultation with Dr. ${appointment.doctor_name || ''}`.trim(),
            item_type: 'consultation',
            quantity: '1',
            unit_price: String(appointment.consultation_fee || 0),
          });
        }}
        onCreateDispense={(record) => {
          setDetailResource(null);
          onNavigate('dispense', {
            record_id: record.id,
            patient_id: record.patient_id,
            patient_name: record.patient_name,
            patient_code: record.patient_code,
          });
        }}
        onCreateRecordInvoice={(record) => {
          setDetailResource(null);
          onNavigate('billing', {
            patient_id: record.patient_id,
            patient_name: record.patient_name,
            patient_code: record.patient_code,
          });
        }}
        canCreateRecord={['admin', 'doctor', 'receptionist'].includes(user.role)}
        canCreateInvoice={['admin', 'accountant', 'receptionist'].includes(user.role)}
        canCreateDispense={['admin', 'doctor'].includes(user.role)}
        canBookAppointment={['admin', 'doctor', 'receptionist'].includes(user.role)}
        canEditMedicalRecord={['admin', 'doctor', 'receptionist'].includes(user.role)}
        canEditPatient={['admin', 'receptionist'].includes(user.role)}
        canPrintPatientCard={['admin', 'receptionist'].includes(user.role)}
        canEditAppointment={kind === 'appointments'}
        canApproveAppointment={['admin', 'receptionist', 'doctor'].includes(user.role)}
        canCompleteAppointment={['admin', 'doctor'].includes(user.role)}
        canDeleteAppointment={['admin', 'receptionist'].includes(user.role)}
      />}
    </section>
  );
}

function PatientCardPrint({ patient, onClose }) {
  const age = calculateAge(patient.date_of_birth);

  return (
    <div className="patient-card-overlay">
      <section aria-labelledby="patient-card-title" aria-modal="true" className="patient-card-dialog" role="dialog">
        <div className="patient-card-actions">
          <button className="secondary-button" onClick={onClose} type="button">Close</button>
          <button className="primary-button" onClick={() => window.print()} type="button">Print card</button>
        </div>
        <article className="patient-card-print">
          <header className="patient-card-header">
            <strong>Carepoint Clinic</strong>
            <span>Patient identification card</span>
          </header>
          <div className="patient-card-body">
            {photoUrl(patient.photo) && <img alt="" className="patient-card-profile-image" src={photoUrl(patient.photo)} />}
            <h1 id="patient-card-title">{patient.name}</h1>
            <p className="patient-card-id">{patient.patient_id}</p>
            <dl>
              <dt>Gender</dt><dd>{patient.gender || '—'}</dd>
              <dt>Date of birth</dt><dd>{patient.date_of_birth || '—'}{age === null ? '' : ` (${age} years)`}</dd>
              <dt>Blood group</dt><dd>{patient.blood_group || 'Unknown'}</dd>
              <dt>Phone</dt><dd>{patient.phone || '—'}</dd>
              {patient.emergency_contact_name && <>
                <dt>Emergency contact</dt>
                <dd>{patient.emergency_contact_name}{patient.emergency_contact_phone ? ` · ${patient.emergency_contact_phone}` : ''}</dd>
              </>}
              {patient.allergies && <><dt>Allergies</dt><dd>{patient.allergies}</dd></>}
            </dl>
          </div>
          <footer>Registered {patient.created_at ? new Date(patient.created_at).toLocaleDateString() : '—'}</footer>
        </article>
      </section>
    </div>
  );
}

function ResourceDetails({
  kind,
  id,
  onClose,
  onPortalAccountAction,
  onAppointmentAction,
  onEditAppointment,
  onBookAppointment,
  onEditPatient,
  onEditMedicalRecord,
  onPrintPatientCard,
  onBookDoctorAppointment,
  onEditDoctor,
  onManageDoctorSchedule,
  onOpenRelated,
  onCreateRecord,
  onCreateInvoice,
  onCreateDispense,
  onCreateRecordInvoice,
  canCreateRecord,
  canCreateInvoice,
  canCreateDispense,
  canBookAppointment,
  canEditMedicalRecord,
  canEditPatient,
  canPrintPatientCard,
  canEditAppointment,
  canApproveAppointment,
  canCompleteAppointment,
  canDeleteAppointment,
}) {
  const [result, setResult] = useState(null);
  const [error, setError] = useState('');
  const [portalAccountActionPending, setPortalAccountActionPending] = useState(false);
  const [appointmentAction, setAppointmentAction] = useState('');
  const [appointmentActionPending, setAppointmentActionPending] = useState(false);
  const [appointmentReason, setAppointmentReason] = useState('');
  const endpoint = {
    patients: `/patients/${id}`,
    doctors: `/doctors/${id}`,
    records: `/medical-records/${id}`,
    appointments: `/appointments/${id}`,
    portalAccounts: `/portal/admin/accounts/${id}`,
  }[kind];
  const titles = {
    patients: 'Patient details',
    doctors: 'Doctor details',
    records: 'Medical record',
    appointments: 'Appointment details',
    portalAccounts: 'Patient portal account',
  };

  useEffect(() => {
    let active = true;
    apiRequest(endpoint)
      .then((response) => { if (active) setResult(response); })
      .catch((requestError) => { if (active) setError(requestError.message); });
    return () => { active = false; };
  }, [endpoint]);

  const person = result?.patient || result?.doctor || result?.record
    || result?.appointment || result?.account;
  const days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
  const schedule = result?.schedule || [];
  const vitalSigns = parseVitalSigns(result?.record?.vital_signs);

  async function handlePortalAccountAction(action) {
    setPortalAccountActionPending(true);
    const succeeded = await onPortalAccountAction(person, action);
    if (succeeded && action !== 'delete') {
      try {
        setResult(await apiRequest(endpoint));
      } catch (requestError) {
        setError(requestError.message);
      }
    }
    setPortalAccountActionPending(false);
  }

  async function handleAppointmentAction(action, reason) {
    setAppointmentActionPending(true);
    const succeeded = await onAppointmentAction(person, action, reason);
    if (succeeded) {
      setAppointmentAction('');
      setAppointmentReason('');
      if (action !== 'delete') {
        try {
          setResult(await apiRequest(endpoint));
          setError('');
        } catch (requestError) {
          setError(requestError.message);
        }
      }
    }
    setAppointmentActionPending(false);
  }

  return (
    <div className="modal-backdrop" onMouseDown={(event) => { if (event.target === event.currentTarget) onClose(); }}>
      <section aria-labelledby="resource-details-title" aria-modal="true" className="modal detail-modal" role="dialog">
        <div className="modal-heading">
          <div><p className="eyebrow">CLINIC WORKSPACE</p><h2 id="resource-details-title">{titles[kind]}</h2></div>
          <button className="icon-button" onClick={onClose} type="button" aria-label="Close">×</button>
        </div>
        {error && <p className="form-error" role="alert">{error}</p>}
        {!result && !error && <p>Loading details…</p>}
        {kind === 'patients' && result?.patient && <>
          <div className="detail-person">
            {photoUrl(person.photo) && <img alt="" src={photoUrl(person.photo)} />}
            <div><h3>{person.name}</h3><p>{person.patient_id} · {person.gender} · {calculateAge(person.date_of_birth) ?? '—'} years</p></div>
            <span className={`badge badge--${person.status}`}>{person.status}</span>
          </div>
          {canBookAppointment && <div className="form-actions">
            <button className="primary-button" onClick={() => onBookAppointment(person)} type="button">Book appointment</button>
            {canPrintPatientCard && <button className="secondary-button" onClick={() => onPrintPatientCard(person)} type="button">Print card</button>}
            {canEditPatient && <button className="secondary-button" onClick={() => onEditPatient(person)} type="button">Edit patient</button>}
          </div>}
          <div className="detail-grid">
            <DetailSection title="Personal details" entries={[
              ['Phone', person.phone], ['Alternate phone', person.phone_alt], ['Email', person.email],
              ['Date of birth', person.date_of_birth], ['Blood group', person.blood_group],
              ['Address', [person.address, person.city, person.province].filter(Boolean).join(', ')],
              ['Nationality', person.nationality], ['National ID', person.national_id],
              ['Marital status', person.marital_status], ['Occupation', person.occupation],
            ]} />
            <DetailSection title="Medical and emergency" entries={[
              ['Allergies', person.allergies], ['Chronic diseases', person.chronic_diseases],
              ['Insurance', person.insurance_provider], ['Insurance number', person.insurance_number],
              ['Emergency contact', person.emergency_contact_name],
              ['Emergency phone', person.emergency_contact_phone],
              ['Emergency relation', person.emergency_contact_relation], ['Notes', person.notes],
            ]} />
          </div>
          <DetailSection title={`Appointments (${result.appointments.length})`} entries={[]} />
          <DetailTable columns={['Reference', 'Doctor', 'Date', 'Type', 'Status']} rows={result.appointments.map((item) => [
            item.reference_no, item.doctor_name, `${item.appointment_date} ${item.appointment_time || ''}`,
            item.type, item.status,
          ])} rowActions={result.appointments.map((item) => ({ kind: 'appointments', id: item.id }))} onOpenRow={onOpenRelated} />
          <DetailSection title={`Medical records (${result.medicalRecords.length})`} entries={[]} />
          <DetailTable columns={['Record', 'Doctor', 'Visit date', 'Diagnosis']} rows={result.medicalRecords.map((item) => [
            item.record_no, item.doctor_name, item.visit_date, item.diagnosis,
          ])} rowActions={result.medicalRecords.map((item) => ({ kind: 'records', id: item.id }))} onOpenRow={onOpenRelated} />
          <DetailSection title={`Invoices (${result.invoices.length})`} entries={[]} />
          <DetailTable columns={['Invoice', 'Total', 'Paid', 'Balance', 'Status']} rows={result.invoices.map((item) => [
            item.invoice_no, item.total_amount, item.amount_paid, item.balance_due, item.payment_status,
          ])} rowActions={result.invoices.map((item) => ({ kind: 'billing', id: item.id }))} onOpenRow={onOpenRelated} />
        </>}
        {kind === 'doctors' && result?.doctor && <>
          <div className="detail-person">
            {photoUrl(person.photo) && <img alt="" src={photoUrl(person.photo)} />}
            <div><h3>{person.name}</h3><p>{person.doctor_id} · {person.specialization}</p></div>
            <span className={`badge badge--${person.status}`}>{person.status}</span>
          </div>
          <div className="form-actions">
            <button className="primary-button" onClick={() => onBookDoctorAppointment(person)} type="button">Book appointment</button>
            <button className="secondary-button" onClick={() => onManageDoctorSchedule(person)} type="button">Schedule</button>
            <button className="secondary-button" onClick={() => onEditDoctor(person)} type="button">Edit doctor</button>
          </div>
          <DetailSection title="Professional details" entries={[
            ['Department', person.department_name], ['Email', person.email], ['Phone', person.phone],
            ['Gender', person.gender], ['Date of birth', person.date_of_birth],
            ['Qualification', person.qualification], ['Experience', `${person.experience_years || 0} years`],
            ['Consultation fee', person.consultation_fee], ['Appointments', result.appointmentCount],
            ['Address', person.address], ['Biography', person.bio],
          ]} />
          <h3 className="detail-section-title">Weekly schedule</h3>
          <DetailTable columns={['Day', 'Start', 'End', 'Slot (min)', 'Max patients', 'Available']} rows={days.map((day, index) => {
            const item = schedule.find((entry) => Number(entry.day_of_week) === index);
            return [
              day,
              item?.start_time ? String(item.start_time).slice(0, 5) : '—',
              item?.end_time ? String(item.end_time).slice(0, 5) : '—',
              item?.slot_minutes || '—',
              item?.max_patients || '—',
              item ? Number(item.is_available) === 1 ? 'Yes' : 'No' : 'Off',
            ];
          })} />
        </>}
        {kind === 'records' && result?.record && <>
          <div className="detail-person"><div><h3>{person.record_no}</h3><p>{person.patient_name} · Dr. {person.doctor_name} · {person.visit_date}</p></div>
            {person.is_confidential ? <span className="badge badge--pending">Confidential</span> : null}
          </div>
          <div className="form-actions">
            {canEditMedicalRecord && <button className="secondary-button" onClick={() => onEditMedicalRecord(person)} type="button">Edit record</button>}
            <button className="secondary-button" onClick={() => onOpenRelated('patients', person.patient_id)} type="button">View patient</button>
          </div>
          <div className="detail-grid">
            <DetailSection title="Clinical details" entries={[
              ['Chief complaint', person.chief_complaint], ['Symptoms', person.symptoms],
              ['Diagnosis', person.diagnosis], ['Diagnosis code', person.diagnosis_code],
              ['Treatment', person.treatment], ['Clinical notes', person.clinical_notes],
              ['Follow-up date', person.follow_up_date], ['Follow-up notes', person.follow_up_notes],
            ]} />
            <DetailSection title="Patient information" entries={[
              ['Patient ID', person.patient_code], ['Gender', person.patient_gender],
              ['Date of birth', person.patient_dob], ['Blood group', person.blood_group],
              ['Allergies', person.allergies],
            ]} />
          </div>
          {Object.keys(vitalSigns).length > 0 && <DetailSection title="Vital signs" entries={Object.entries(vitalSigns).map(([key, value]) => [key.replaceAll('_', ' '), value])} />}
          <h3 className="detail-section-title">Prescriptions ({result.prescriptions.length})</h3>
          <DetailTable columns={['Prescription', 'Medicines', 'Status', 'Date']} rows={result.prescriptions.map((item) => [
            item.prescription_no, item.medicines, item.status, item.prescribed_date,
          ])} />
          {(canCreateDispense || canCreateInvoice) && <div className="form-actions">
            {canCreateDispense && <button className="secondary-button" onClick={() => onCreateDispense(person)} type="button">Dispense medicines</button>}
            {canCreateInvoice && <button className="primary-button" onClick={() => onCreateRecordInvoice(person)} type="button">Create invoice</button>}
          </div>}
        </>}
        {kind === 'appointments' && result?.appointment && <>
          <div className="detail-person"><div><h3>{person.reference_no}</h3><p>{person.patient_name} · Dr. {person.doctor_name}</p></div>
            <span className={`badge badge--${person.status}`}>{person.status}</span>
          </div>
          <DetailSection title="Appointment information" entries={[
            ['Patient ID', person.patient_code], ['Phone', person.patient_phone],
            ['Department', person.department_name], ['Specialization', person.specialization],
            ['Date', person.appointment_date], ['Time', person.appointment_time],
            ['Duration', `${person.duration_minutes} minutes`], ['Type', person.type],
            ['Consultation fee', person.consultation_fee], ['Booked by', person.booked_by_name],
            ['Reason', person.reason], ['Notes', person.notes],
            ['Rejection reason', person.rejection_reason], ['Cancellation reason', person.cancellation_reason],
          ]} />
          {person.status !== 'completed' && <div className="form-actions">
            {person.status === 'pending' && canApproveAppointment && <button className="primary-button" disabled={appointmentActionPending} onClick={() => handleAppointmentAction('approve')} type="button">Approve appointment</button>}
            {canEditAppointment && ['pending', 'approved'].includes(person.status) && <button className="secondary-button" disabled={appointmentActionPending} onClick={() => onEditAppointment(person)} type="button">Edit appointment</button>}
            {person.status === 'approved' && canCompleteAppointment && <button className="primary-button" disabled={appointmentActionPending} onClick={() => handleAppointmentAction('complete')} type="button">Mark completed</button>}
            {person.status === 'pending' && <button className="secondary-button" disabled={appointmentActionPending} onClick={() => setAppointmentAction('reject')} type="button">Reject</button>}
            {['pending', 'approved'].includes(person.status) && <button className="secondary-button" disabled={appointmentActionPending} onClick={() => setAppointmentAction('cancel')} type="button">Cancel appointment</button>}
            {canDeleteAppointment && <button className="page-button" disabled={appointmentActionPending} onClick={() => { if (window.confirm(`Permanently delete appointment ${person.reference_no}?`)) handleAppointmentAction('delete'); }} type="button">Delete appointment</button>}
          </div>}
          {appointmentAction && <form className="form-stack" onSubmit={(event) => {
            event.preventDefault();
            handleAppointmentAction(appointmentAction, appointmentReason);
          }}>
            <label>{appointmentAction === 'reject' ? 'Reason for rejection' : 'Reason for cancellation'}
              <textarea onChange={(event) => setAppointmentReason(event.target.value)} required={appointmentAction === 'reject'} rows="3" value={appointmentReason} />
            </label>
            <div className="form-actions">
              <button className="secondary-button" disabled={appointmentActionPending} onClick={() => { setAppointmentAction(''); setAppointmentReason(''); }} type="button">Keep appointment</button>
              <button className="primary-button" disabled={appointmentActionPending} type="submit">{appointmentActionPending ? 'Saving…' : appointmentAction === 'reject' ? 'Confirm rejection' : 'Confirm cancellation'}</button>
            </div>
          </form>}
          {person.status === 'completed' && (canCreateRecord || canCreateInvoice) && <div className="form-actions">
            {canCreateRecord && <button className="secondary-button" onClick={() => onCreateRecord(person)} type="button">Add medical record</button>}
            {canCreateInvoice && <button className="primary-button" onClick={() => onCreateInvoice(person)} type="button">Create invoice</button>}
          </div>}
        </>}
        {kind === 'portalAccounts' && result?.account && <>
          <div className="detail-person">{photoUrl(person.photo) && <img alt="" src={photoUrl(person.photo)} />}<div><h3>{person.name}</h3><p>{person.patient_code} · {person.email}</p></div>
            <span className={`badge badge--${person.status}`}>{person.status}</span>
          </div>
          <DetailSection title="Account information" entries={[
            ['Phone', person.phone], ['Gender', person.gender], ['Date of birth', person.date_of_birth],
            ['Blood group', person.blood_group],
            ['Email verified', person.email_verified_at], ['Approved by', person.approved_by_name],
            ['Approved at', person.approved_at], ['Registered', person.created_at],
            ['Last login', person.last_login_at], ['Last login IP', person.last_login_ip],
            ['Login attempts', person.login_attempts], ['Locked until', person.locked_until],
          ]} />
          <div className="form-actions">
            {person.status === 'pending' && <button className="primary-button" disabled={portalAccountActionPending} onClick={() => handlePortalAccountAction('approve')} type="button">Approve account</button>}
            {person.status === 'active' && <button className="secondary-button" disabled={portalAccountActionPending} onClick={() => { if (window.confirm('Suspend portal access for this patient?')) handlePortalAccountAction('suspend'); }} type="button">Suspend</button>}
            {person.status === 'suspended' && <button className="primary-button" disabled={portalAccountActionPending} onClick={() => handlePortalAccountAction('activate')} type="button">Reactivate</button>}
            <button className="secondary-button" onClick={() => onOpenRelated('patients', person.patient_id)} type="button">View patient record</button>
            <button className="page-button" disabled={portalAccountActionPending} onClick={() => { if (window.confirm('Permanently delete this portal account?')) handlePortalAccountAction('delete'); }} type="button">Delete portal account</button>
          </div>
          <h3 className="detail-section-title">Recent appointments</h3>
          <DetailTable columns={['Reference', 'Doctor', 'Date', 'Type', 'Department', 'Status']} rows={result.appointments.map((item) => [
            item.reference_no, item.doctor_name, `${item.appointment_date} ${item.appointment_time || ''}`,
            item.type, item.department_name, item.status,
          ])} />
          <h3 className="detail-section-title">Portal notifications</h3>
          <DetailTable columns={['Title', 'Message', 'Read', 'Date']} rows={result.notifications.map((item) => [
            item.title, item.message, item.is_read ? 'Yes' : 'No', item.created_at,
          ])} />
        </>}
      </section>
    </div>
  );
}

function DetailSection({ title, entries }) {
  return (
    <section className="detail-section">
      <h3>{title}</h3>
      <dl>{entries.filter(([, value]) => value !== null && value !== undefined && value !== '').map(([label, value]) => (
        <div key={label}><dt>{label}</dt><dd>{String(value)}</dd></div>
      ))}</dl>
    </section>
  );
}

function DetailTable({ columns, rows, rowActions, onOpenRow }) {
  return (
    <div className="table-scroll detail-table">
      <table>
        <thead><tr>{columns.map((column) => <th key={column}>{column}</th>)}{rowActions && <th>Details</th>}</tr></thead>
        <tbody>{rows.length
          ? rows.map((row, index) => <tr key={`${row[0]}-${index}`}>
            {row.map((value, cellIndex) => <td key={cellIndex}>{value == null || value === '' ? '—' : String(value)}</td>)}
            {rowActions && <td><button className="page-button" onClick={() => onOpenRow(rowActions[index].kind, rowActions[index].id)} type="button">Open</button></td>}
          </tr>)
          : <tr><td className="empty-state" colSpan={columns.length + Number(Boolean(rowActions))}>No records found.</td></tr>}
        </tbody>
      </table>
    </div>
  );
}

function parseVitalSigns(value) {
  if (!value) return {};
  if (typeof value !== 'string') return typeof value === 'object' && !Array.isArray(value) ? value : {};
  try {
    const parsed = JSON.parse(value);
    return parsed && typeof parsed === 'object' && !Array.isArray(parsed) ? parsed : {};
  } catch {
    return { 'unparsed vital signs': value };
  }
}

function calculateAge(dateOfBirth) {
  if (typeof dateOfBirth !== 'string') return null;
  const [year, month, day] = dateOfBirth.slice(0, 10).split('-').map(Number);
  if (!year || !month || !day) return null;
  const today = new Date();
  return Math.max(0, today.getFullYear() - year
    - (today.getMonth() + 1 < month || (today.getMonth() + 1 === month && today.getDate() < day) ? 1 : 0));
}

function ResourceForm({ kind, resource, user, initialRecord, prefillValues, onClose, onSubmit }) {
  const initialValues = Object.fromEntries(resource.fields.map((field) => {
    const value = initialRecord?.[field.name] ?? prefillValues?.[field.name];
    if (field.type === 'checkbox') {
      return [field.name, value == null ? Boolean(field.initial) : value === true || value === 1 || value === '1'];
    }
    return [field.name, value == null
      ? field.initial || (kind === 'appointments' && field.name === 'appointment_date' ? localDateKey(new Date()) : '')
      : (field.name === 'vital_signs' && typeof value === 'object'
        ? JSON.stringify(value, null, 2)
        : (field.name === 'appointment_time'
          ? String(value).slice(0, 5)
          : String(value)))];
  }));
  if (prefillValues?.appointment_id != null) {
    initialValues.appointment_id = String(prefillValues.appointment_id);
  }
  const [values, setValues] = useState(initialValues);
  const [invoiceItems, setInvoiceItems] = useState([{
    item_type: prefillValues?.item_type || 'consultation',
    description: prefillValues?.description || '',
    quantity: prefillValues?.quantity || '1',
    unit_price: prefillValues?.unit_price || '0',
  }]);
  const [photoFile, setPhotoFile] = useState(null);
  const [options, setOptions] = useState({ doctors: [], roles: [], categories: [], departments: [], doctorUsers: [] });
  const [appointmentSlots, setAppointmentSlots] = useState([]);
  const [slotsLoading, setSlotsLoading] = useState(false);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');
  const invoiceSubtotal = invoiceItems.reduce((sum, item) => sum + (Number(item.quantity) || 0) * (Number(item.unit_price) || 0), 0);
  const invoiceDiscount = values.discount_type === 'percent'
    ? invoiceSubtotal * (Number(values.discount_value) || 0) / 100
    : values.discount_type === 'fixed' ? Number(values.discount_value) || 0 : 0;
  const invoiceTax = Math.max(0, invoiceSubtotal - invoiceDiscount) * (Number(values.tax_rate) || 0) / 100;
  const invoiceTotal = Math.max(0, invoiceSubtotal - invoiceDiscount) + invoiceTax;
  const resourceLabel = {
    patients: 'patient',
    doctors: 'doctor',
    appointments: 'appointment',
    records: 'medical record',
    pharmacy: 'medicine',
    pharmacyCategories: 'medicine category',
    users: 'user',
    portalAnnouncements: 'announcement',
  }[kind] || kind.slice(0, -1);

  function updateInvoiceItem(index, field, value) {
    setInvoiceItems((current) => current.map((item, itemIndex) => (
      itemIndex === index ? { ...item, [field]: value } : item
    )));
  }

  useEffect(() => {
    const needsDoctors = resource.fields.some((field) => field.type === 'doctors');
    const needsRoles = resource.fields.some((field) => field.type === 'roles');
    const needsCategories = resource.fields.some((field) => field.type === 'categories');
    const needsDepartments = resource.fields.some((field) => field.type === 'departments');
    const needsDoctorUsers = kind === 'doctors' && user.role === 'admin';
    if (!needsDoctors && !needsRoles && !needsCategories && !needsDepartments && !needsDoctorUsers) {
      return;
    }
    const doctorUsersEndpoint = initialRecord?.id
      ? `/doctors/available-users?doctor_id=${encodeURIComponent(initialRecord.id)}`
      : '/doctors/available-users';
    Promise.all([
      needsDoctors ? apiRequest('/doctors/lookup') : Promise.resolve([]),
      needsRoles ? apiRequest('/users/roles') : Promise.resolve([]),
      needsCategories ? apiRequest('/pharmacy/categories?status=active') : Promise.resolve([]),
      needsDepartments ? apiRequest('/doctors/departments') : Promise.resolve([]),
      needsDoctorUsers ? apiRequest(doctorUsersEndpoint) : Promise.resolve([]),
    ]).then(([doctors, roles, categories, departments, doctorUsers]) => setOptions({
      doctors, roles, categories, departments, doctorUsers,
    })).catch((requestError) => setError(requestError.message));
  }, [kind, resource.fields, initialRecord?.id, user.role]);

  useEffect(() => {
    if (kind !== 'appointments' || !values.doctor_id || !values.appointment_date) {
      setAppointmentSlots([]);
      setSlotsLoading(false);
      return undefined;
    }

    let active = true;
    setAppointmentSlots([]);
    setSlotsLoading(true);
    setError('');
    apiRequest(`/appointments/slots?doctor_id=${encodeURIComponent(values.doctor_id)}&date=${encodeURIComponent(values.appointment_date)}`)
      .then((slots) => {
        if (!active) return;
        const available = slots.filter((slot) => slot.available).map((slot) => ({
          ...slot,
          time: slot.time.slice(0, 5),
        }));
        const existingTime = initialRecord
          && String(initialRecord.appointment_date).slice(0, 10) === values.appointment_date
          && Number(initialRecord.doctor_id) === Number(values.doctor_id)
          ? initialRecord.appointment_time?.slice(0, 5)
          : null;
        if (existingTime && !available.some((slot) => slot.time === existingTime)) {
          available.unshift({ time: existingTime, label: existingTime, available: true });
        }
        setAppointmentSlots(available);
        setValues((current) => {
          if (available.some((slot) => slot.time === current.appointment_time)) return current;
          return { ...current, appointment_time: available[0]?.time || '' };
        });
      })
      .catch((requestError) => { if (active) setError(requestError.message); })
      .finally(() => { if (active) setSlotsLoading(false); });
    return () => { active = false; };
  }, [kind, values.doctor_id, values.appointment_date, initialRecord]);

  async function submit(event) {
    event.preventDefault();
    setBusy(true);
    setError('');
    try {
      if (resource.fields.some((field) => field.name === 'patient_id' && field.required) && !values.patient_id) {
        throw new Error('Select a patient from the search results.');
      }
      if (kind === 'appointments' && !appointmentSlots.some((slot) => slot.time === values.appointment_time)) {
        throw new Error('Select an available appointment time.');
      }
      await onSubmit(kind === 'billing' ? { ...values, items: invoiceItems } : values, photoFile);
    } catch (submitError) {
      setError(submitError.message);
    } finally {
      setBusy(false);
    }
  }

  return (
    <div className="modal-backdrop" onMouseDown={(event) => { if (event.target === event.currentTarget) onClose(); }}>
      <section aria-labelledby="form-title" aria-modal="true" className="modal" role="dialog">
        <div className="modal-heading"><div><p className="eyebrow">{initialRecord ? 'EDIT RECORD' : 'NEW RECORD'}</p><h2 id="form-title">{kind === 'billing' ? 'New invoice' : `${initialRecord ? 'Edit' : 'Add'} ${resourceLabel}`}</h2></div><button className="icon-button" onClick={onClose} type="button" aria-label="Close">×</button></div>
        <form className="form-stack" onSubmit={submit}>
          <div className="form-grid">
            {kind === 'records' && initialRecord && <>
              <label className="form-field">Patient<input readOnly value={initialRecord.patient_name || ''} /></label>
              <label className="form-field">Doctor<input readOnly value={initialRecord.doctor_name || ''} /></label>
            </>}
            {resource.fields.filter((field) => !(kind === 'pharmacy' && initialRecord && field.name === 'quantity_in_stock')
              && !(kind === 'records' && initialRecord && ['patient_id', 'doctor_id'].includes(field.name))
              && !(kind === 'doctors' && user.role !== 'admin' && field.name === 'user_id')).map((field) => field.type === 'patients'
              ? <div className="form-field" key={field.name}>
                  <span>{field.label}</span>
                  <PatientSearchField
                    initialRecord={initialRecord || prefillValues}
                    onError={setError}
                    onSelect={(patientId) => setValues((current) => ({ ...current, [field.name]: patientId }))}
                  />
                </div>
              : <label className={field.type === 'textarea' ? 'form-field form-field--wide' : 'form-field'} key={field.name}>
                {field.label}
                {kind === 'appointments' && field.name === 'appointment_time'
                  ? <select disabled={slotsLoading || appointmentSlots.length === 0} onChange={(event) => setValues({ ...values, [field.name]: event.target.value })} required={field.required} value={values[field.name]}>
                    <option value="">{slotsLoading ? 'Loading available times…' : appointmentSlots.length ? 'Select available time…' : 'No available times'}</option>
                    {appointmentSlots.map((slot) => <option key={slot.time} value={slot.time}>{slot.label}</option>)}
                  </select>
                : field.type === 'checkbox'
                  ? <input checked={Boolean(values[field.name])} onChange={(event) => setValues({ ...values, [field.name]: event.target.checked })} type="checkbox" />
                : field.type === 'select'
                  ? <select onChange={(event) => setValues({ ...values, [field.name]: event.target.value })} required={field.required} value={values[field.name]}><option value="">Select…</option>{field.options.map((option) => <option key={option} value={option}>{option.replace('_', ' ')}</option>)}</select>
                  : field.type === 'doctors' || field.type === 'roles' || field.type === 'categories' || field.type === 'departments' || field.type === 'doctorUsers'
                    ? <select onChange={(event) => setValues({ ...values, [field.name]: event.target.value })} required={field.required} value={values[field.name]}><option value="">Select…</option>{options[field.type].map((option) => <option key={option.id} value={option.id}>{field.type === 'doctorUsers' ? `${option.name} (${option.email})${option.status === 'active' ? '' : ' · inactive'}` : option.name}</option>)}</select>
                    : field.type === 'textarea'
                      ? <textarea onChange={(event) => setValues({ ...values, [field.name]: event.target.value })} value={values[field.name]} />
                      : <input onChange={(event) => setValues({ ...values, [field.name]: event.target.value })} required={field.required && !(initialRecord && ['password', 'password_confirmation'].includes(field.name))} type={field.type || 'text'} value={values[field.name]} />}
              </label>)}
            {kind === 'users' && initialRecord?.photo && photoUrl(initialRecord.photo) && <div className="form-field form-field--wide"><span>Current photo</span><img alt={`${initialRecord.name} profile`} className="user-photo-preview" src={photoUrl(initialRecord.photo)} /></div>}
            {['patients', 'doctors', 'users'].includes(kind) && <label className="form-field form-field--wide">Photo (optional){kind === 'users' && <small>Maximum 2 MB.</small>}<input accept="image/jpeg,image/png,image/gif,image/webp" onChange={(event) => setPhotoFile(event.target.files?.[0] || null)} type="file" /></label>}
          </div>
          {kind === 'billing' && <section className="invoice-items-editor">
            <div className="dashboard-panel-heading"><h3>Invoice items</h3><button className="page-button" onClick={() => setInvoiceItems((current) => [...current, { item_type: 'other', description: '', quantity: '1', unit_price: '0' }])} type="button">Add item</button></div>
            <div className="table-scroll"><table className="invoice-items-table">
              <thead><tr><th>Type</th><th>Description</th><th>Qty</th><th>Unit price</th><th>Total</th><th>Actions</th></tr></thead>
              <tbody>{invoiceItems.map((item, index) => <tr key={index}>
                <td><select aria-label={`Item ${index + 1} type`} onChange={(event) => updateInvoiceItem(index, 'item_type', event.target.value)} value={item.item_type}>
                  {['consultation', 'medicine', 'lab_test', 'procedure', 'other'].map((type) => <option key={type} value={type}>{type.replaceAll('_', ' ')}</option>)}
                </select></td>
                <td><input aria-label={`Item ${index + 1} description`} maxLength="255" onChange={(event) => updateInvoiceItem(index, 'description', event.target.value)} required value={item.description} /></td>
                <td><input aria-label={`Item ${index + 1} quantity`} min="0.01" onChange={(event) => updateInvoiceItem(index, 'quantity', event.target.value)} required step="0.01" type="number" value={item.quantity} /></td>
                <td><input aria-label={`Item ${index + 1} unit price`} min="0" onChange={(event) => updateInvoiceItem(index, 'unit_price', event.target.value)} required step="0.01" type="number" value={item.unit_price} /></td>
                <td>{formatCurrency((Number(item.quantity) || 0) * (Number(item.unit_price) || 0))}</td>
                <td><button aria-label={`Remove item ${index + 1}`} className="page-button" disabled={invoiceItems.length === 1} onClick={() => setInvoiceItems((current) => current.filter((_, itemIndex) => itemIndex !== index))} type="button">Remove</button></td>
              </tr>)}</tbody>
              <tfoot><tr><th colSpan="4">Subtotal</th><td>{formatCurrency(invoiceSubtotal)}</td><td /></tr></tfoot>
            </table></div>
            <p className="invoice-total-summary">Discount: -{formatCurrency(Math.min(invoiceDiscount, invoiceSubtotal))} · Tax: {formatCurrency(invoiceTax)} · <strong>Total: {formatCurrency(invoiceTotal)}</strong></p>
          </section>}
          {error && <p className="form-error" role="alert">{error}</p>}
          <div className="form-actions"><button className="secondary-button" onClick={onClose} type="button">Cancel</button><button className="primary-button" disabled={busy || slotsLoading} type="submit">{busy ? 'Saving…' : kind === 'billing' ? 'Create invoice' : 'Save record'}</button></div>
        </form>
      </section>
    </div>
  );
}

function PatientSearchField({ initialRecord, onError, onSelect }) {
  const initialLabel = initialRecord?.patient_name
    ? `${initialRecord.patient_name} · ${initialRecord.patient_code || ''}`
    : '';
  const [query, setQuery] = useState(initialLabel);
  const [results, setResults] = useState([]);
  const [searched, setSearched] = useState(false);
  const [selectedLabel, setSelectedLabel] = useState(initialLabel);

  useEffect(() => {
    const term = query.trim();
    if (term.length < 2 || term === selectedLabel) {
      setResults([]);
      setSearched(false);
      return undefined;
    }
    let active = true;
    const timer = window.setTimeout(() => {
      apiRequest(`/patients/search?q=${encodeURIComponent(term)}`)
        .then((patients) => {
          if (active) {
            setResults(patients);
            setSearched(true);
          }
        })
        .catch((error) => { if (active) onError(error.message); });
    }, 250);
    return () => {
      active = false;
      window.clearTimeout(timer);
    };
  }, [query, selectedLabel, onError]);

  return <div className="patient-search-control">
    <input
      aria-label="Search patients by name, phone, or patient ID"
      autoComplete="off"
      onChange={(event) => {
        setQuery(event.target.value);
        setSelectedLabel('');
        onSelect('');
        onError('');
      }}
      placeholder="Search patient by name, phone, or ID…"
      value={query}
    />
    {results.length > 0 && <div className="patient-search-options" role="listbox">
      {results.map((patient) => <button key={patient.id} onClick={() => {
        const label = `${patient.name} · ${patient.patient_id}`;
        setQuery(label);
        setSelectedLabel(label);
        setResults([]);
        setSearched(false);
        onSelect(String(patient.id));
        onError('');
      }} type="button">
        <strong>{patient.name}</strong><small>{patient.patient_id} · {patient.phone}</small>
      </button>)}
    </div>}
    {searched && results.length === 0 && <small className="patient-search-empty">No active patients found.</small>}
  </div>;
}

function InvoiceDetails({ invoiceId, onClose, onAddPayment, refreshToken }) {
  const [receipt, setReceipt] = useState(null);
  const [error, setError] = useState('');
  useEffect(() => {
    let active = true;
    apiRequest(`/billing/${invoiceId}/receipt`)
      .then((response) => { if (active) setReceipt(response); })
      .catch((requestError) => { if (active) setError(requestError.message); });
    return () => { active = false; };
  }, [invoiceId, refreshToken]);

  const invoice = receipt?.invoice;
  return (
    <div className="modal-backdrop" onMouseDown={(event) => { if (event.target === event.currentTarget) onClose(); }}>
      <section aria-labelledby="invoice-title" aria-modal="true" className="modal invoice-modal" role="dialog">
        <div className="modal-heading no-print"><div><p className="eyebrow">BILLING</p><h2 id="invoice-title">Invoice details</h2></div><div>
          {invoice && Number(invoice.balance_due) > 0 && invoice.payment_status !== 'cancelled' && <button className="primary-button" onClick={() => onAddPayment(invoice)} type="button">Record payment</button>}
          <button className="secondary-button" disabled={!receipt} onClick={() => window.print()} type="button">Print receipt</button>
          <button className="icon-button" onClick={onClose} type="button" aria-label="Close">×</button>
        </div></div>
        {error && <p className="form-error" role="alert">{error}</p>}
        {!receipt ? <p>Loading invoice…</p> : <div className="printable-invoice">
          <header className="receipt-header">
            <h1>{receipt.clinicSettings?.clinic_name || 'Clinic'}</h1>
            <p>{receipt.clinicSettings?.clinic_address || ''}</p>
            <p>{[receipt.clinicSettings?.clinic_phone, receipt.clinicSettings?.clinic_email].filter(Boolean).join(' · ')}</p>
            <h2>Invoice {invoice.invoice_no}</h2>
            <p>Patient: {invoice.patient_name || '—'} · Patient ID: {invoice.patient_code || '—'} · Phone: {invoice.patient_phone || '—'}</p>
            <p>Created: {String(invoice.created_at || '').slice(0, 10)} · Due: {invoice.due_date || '—'}</p>
            {invoice.patient_address && <p>{invoice.patient_address}</p>}
          </header>
          <div className="table-scroll"><table><thead><tr><th>Item</th><th>Type</th><th>Qty</th><th>Unit price</th><th>Total</th></tr></thead><tbody>
            {receipt.items.map((item) => <tr key={item.id}><td>{item.description}</td><td>{String(item.item_type).replaceAll('_', ' ')}</td><td>{Number(item.quantity).toFixed(2)}</td><td>{formatCurrency(item.unit_price)}</td><td>{formatCurrency(item.total_price)}</td></tr>)}
          </tbody></table></div>
          <div className="receipt-totals">
            <p>Subtotal: {formatCurrency(invoice.subtotal)}</p>
            <p>Discount: {formatCurrency(invoice.discount_amount)}</p>
            <p>Tax ({invoice.tax_rate}%): {formatCurrency(invoice.tax_amount)}</p>
            <p><strong>Total: {formatCurrency(invoice.total_amount)}</strong></p>
            <p>Paid: {formatCurrency(invoice.amount_paid)} · Balance: {formatCurrency(invoice.balance_due)}</p>
            <p>Status: <span className={`badge badge--${invoice.payment_status}`}>{String(invoice.payment_status).replaceAll('_', ' ')}</span></p>
          </div>
          <h3>Payments</h3>
          {receipt.payments.length
            ? <div className="table-scroll"><table><thead><tr><th>Payment</th><th>Date</th><th>Method</th><th>Amount</th><th>Reference</th><th>Received by</th></tr></thead><tbody>{receipt.payments.map((payment) => <tr key={payment.id}><td>{payment.payment_no}</td><td>{String(payment.payment_date).slice(0, 10)}</td><td>{String(payment.payment_method).replaceAll('_', ' ')}</td><td>{formatCurrency(payment.amount_paid)}</td><td>{payment.transaction_ref || '—'}</td><td>{payment.received_by_name || '—'}</td></tr>)}</tbody></table></div>
            : <p>No payments have been recorded.</p>}
          {invoice.notes && <section><h3>Notes</h3><p>{invoice.notes}</p></section>}
          <footer className="receipt-footer">
            <p>Thank you for choosing {receipt.clinicSettings?.clinic_name || 'Clinic'}.</p>
            <p>This is a computer-generated receipt. No signature required.</p>
            <p>Printed: {new Date().toLocaleString()}</p>
          </footer>
        </div>}
      </section>
    </div>
  );
}

function PaymentForm({ invoice, onClose, onSubmit }) {
  const [values, setValues] = useState({
    amount_paid: invoice.balance_due || '',
    payment_method: 'cash',
    transaction_ref: '',
    notes: '',
  });
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');

  async function submit(event) {
    event.preventDefault();
    setBusy(true);
    setError('');
    try {
      await onSubmit(values);
    } catch (submitError) {
      setError(submitError.message);
    } finally {
      setBusy(false);
    }
  }

  return (
    <div className="modal-backdrop" onMouseDown={(event) => { if (event.target === event.currentTarget) onClose(); }}>
      <section aria-labelledby="payment-title" aria-modal="true" className="modal" role="dialog">
        <div className="modal-heading"><div><p className="eyebrow">INVOICE {invoice.invoice_no}</p><h2 id="payment-title">Record payment</h2></div><button className="icon-button" onClick={onClose} type="button" aria-label="Close">×</button></div>
        <form className="form-stack" onSubmit={submit}>
          <label>Amount<input required min="0.01" max={invoice.balance_due} step="0.01" type="number" value={values.amount_paid} onChange={(event) => setValues({ ...values, amount_paid: event.target.value })} /></label>
          <label>Payment method<select value={values.payment_method} onChange={(event) => setValues({ ...values, payment_method: event.target.value })}>{['cash', 'card', 'mobile_money', 'bank_transfer', 'insurance', 'waiver'].map((method) => <option key={method} value={method}>{method.replaceAll('_', ' ')}</option>)}</select></label>
          <label>Transaction reference<input maxLength="100" value={values.transaction_ref} onChange={(event) => setValues({ ...values, transaction_ref: event.target.value })} /></label>
          <label>Notes<textarea value={values.notes} onChange={(event) => setValues({ ...values, notes: event.target.value })} /></label>
          {error && <p className="form-error" role="alert">{error}</p>}
          <div className="form-actions"><button className="secondary-button" onClick={onClose} type="button">Cancel</button><button className="primary-button" disabled={busy} type="submit">{busy ? 'Recording…' : 'Record payment'}</button></div>
        </form>
      </section>
    </div>
  );
}

function StockAdjustmentForm({ medicine, onClose, onSubmit }) {
  const [type, setType] = useState('in');
  const [quantity, setQuantity] = useState('');
  const [reason, setReason] = useState('');
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');

  async function submit(event) {
    event.preventDefault();
    setBusy(true);
    setError('');
    try {
      const body = type === 'adjustment'
        ? { type, delta: Number(quantity), reason }
        : { type, quantity: Number(quantity), reason };
      await onSubmit(body);
    } catch (requestError) {
      setError(requestError.message);
    } finally {
      setBusy(false);
    }
  }

  return (
    <div className="modal-backdrop" onMouseDown={(event) => { if (event.target === event.currentTarget) onClose(); }}>
      <section aria-labelledby="stock-title" aria-modal="true" className="modal" role="dialog">
        <div className="modal-heading"><div><p className="eyebrow">{medicine.name} · In stock {medicine.quantity_in_stock}</p><h2 id="stock-title">Adjust inventory</h2></div><button className="icon-button" onClick={onClose} type="button" aria-label="Close">×</button></div>
        <form className="form-stack" onSubmit={submit}>
          <label>Movement type<select value={type} onChange={(event) => setType(event.target.value)}>{['in', 'out', 'adjustment', 'expired', 'returned'].map((value) => <option key={value} value={value}>{value.replaceAll('_', ' ')}</option>)}</select></label>
          <label>{type === 'adjustment' ? 'Adjustment delta (+/-)' : 'Quantity'}<input required min={type === 'adjustment' ? undefined : '1'} step="1" type="number" value={quantity} onChange={(event) => setQuantity(event.target.value)} /></label>
          <label>Reason<input maxLength="255" value={reason} onChange={(event) => setReason(event.target.value)} /></label>
          {error && <p className="form-error" role="alert">{error}</p>}
          <div className="form-actions"><button className="secondary-button" onClick={onClose} type="button">Cancel</button><button className="primary-button" disabled={busy} type="submit">{busy ? 'Saving…' : 'Save movement'}</button></div>
        </form>
      </section>
    </div>
  );
}

function DispensePage({ initialValues, onMessage }) {
  const [medicines, setMedicines] = useState([]);
  const [patientId, setPatientId] = useState(initialValues?.patient_id ? String(initialValues.patient_id) : '');
  const [patientSearchKey, setPatientSearchKey] = useState(0);
  const [items, setItems] = useState([{ medicine_id: '', quantity: '1' }]);
  const [notes, setNotes] = useState('');
  const [loading, setLoading] = useState(true);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');

  useEffect(() => {
    let active = true;
    apiRequest('/pharmacy/dispense/medicines').then((availableMedicines) => {
      if (active) setMedicines(availableMedicines);
    }).catch((error) => { if (active) onMessage(error.message); })
      .finally(() => { if (active) setLoading(false); });
    return () => { active = false; };
  }, [onMessage]);

  function updateItem(index, field, value) {
    setItems((current) => current.map((item, itemIndex) => itemIndex === index ? { ...item, [field]: value } : item));
  }

  async function submit(event) {
    event.preventDefault();
    setBusy(true);
    setError('');
    try {
      if (!patientId) throw new Error('Select a patient from the search results.');
      await apiRequest('/pharmacy/dispense', {
        method: 'POST',
        body: { patient_id: patientId, items, notes },
      });
      setItems([{ medicine_id: '', quantity: '1' }]);
      setPatientId('');
      setPatientSearchKey((current) => current + 1);
      setNotes('');
      onMessage('Medicines dispensed successfully.');
    } catch (error) {
      setError(error.message);
    } finally {
      setBusy(false);
    }
  }

  return (
    <section className="content-section">
      <div className="page-heading"><div><p className="eyebrow">PHARMACY</p><h1>Dispense medicine</h1><p>Record an issue against a patient and update inventory.</p></div></div>
      {loading ? <p>Loading available medicines…</p> : <form className="table-card form-stack dispense-form" onSubmit={submit}>
        <div className="form-field"><span>Patient</span><PatientSearchField initialRecord={initialValues} key={patientSearchKey} onError={setError} onSelect={setPatientId} /></div>
        {items.map((item, index) => <div className="dispense-line" key={index}>
          <label>Medicine<select required value={item.medicine_id} onChange={(event) => updateItem(index, 'medicine_id', event.target.value)}><option value="">Select medicine…</option>{medicines.map((medicine) => <option key={medicine.id} value={medicine.id}>{medicine.name}{medicine.strength ? ` · ${medicine.strength}` : ''} ({medicine.quantity_in_stock} {medicine.unit})</option>)}</select></label>
          <label>Quantity<input required min="1" max={medicines.find((medicine) => String(medicine.id) === item.medicine_id)?.quantity_in_stock || undefined} type="number" value={item.quantity} onChange={(event) => updateItem(index, 'quantity', event.target.value)} /></label>
          {items.length > 1 && <button className="page-button" onClick={() => setItems((current) => current.filter((_, itemIndex) => itemIndex !== index))} type="button">Remove</button>}
        </div>)}
        <button className="secondary-button" onClick={() => setItems((current) => [...current, { medicine_id: '', quantity: '1' }])} type="button">Add another medicine</button>
        <label>Notes<textarea value={notes} onChange={(event) => setNotes(event.target.value)} /></label>
        {error && <p className="form-error" role="alert">{error}</p>}
        <button className="primary-button" disabled={busy || !medicines.length} type="submit">{busy ? 'Recording…' : 'Dispense medicines'}</button>
      </form>}
    </section>
  );
}

function ScheduleEditor({ doctor, onClose, onSaved }) {
  const dayNames = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
  const slotOptions = [15, 20, 30, 45, 60];
  const [schedules, setSchedules] = useState([]);
  const [loading, setLoading] = useState(true);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState('');

  useEffect(() => {
    let active = true;
    apiRequest(`/doctors/${doctor.id}/schedule`)
      .then((existing) => {
        if (!active) return;
        const byDay = new Map(existing.map((item) => [Number(item.day_of_week), item]));
        setSchedules(dayNames.map((day, day_of_week) => {
          const item = byDay.get(day_of_week);
          const slotMinutes = Number(item?.slot_minutes);
          return {
            day,
            day_of_week,
            is_available: Boolean(item && Number(item.is_available)),
            start_time: item?.start_time ? String(item.start_time).slice(0, 5) : '09:00',
            end_time: item?.end_time ? String(item.end_time).slice(0, 5) : '17:00',
            slot_minutes: item ? (slotOptions.includes(slotMinutes) ? slotMinutes : slotOptions[0]) : 30,
            max_patients: item?.max_patients || 10,
          };
        }));
      })
      .catch((requestError) => { if (active) setError(requestError.message); })
      .finally(() => { if (active) setLoading(false); });
    return () => { active = false; };
  }, [doctor.id]);

  function update(dayIndex, name, value) {
    setSchedules((current) => current.map((item, index) => index === dayIndex ? { ...item, [name]: value } : item));
  }

  async function submit(event) {
    event.preventDefault();
    setBusy(true);
    setError('');
    try {
      await apiRequest(`/doctors/${doctor.id}/schedule`, { method: 'PUT', body: { schedules } });
      await onSaved();
    } catch (requestError) {
      setError(requestError.message);
    } finally {
      setBusy(false);
    }
  }

  return (
    <div className="modal-backdrop" onMouseDown={(event) => { if (event.target === event.currentTarget) onClose(); }}>
      <section aria-labelledby="schedule-title" aria-modal="true" className="modal schedule-modal" role="dialog">
        <div className="modal-heading"><div><p className="eyebrow">{doctor.name}</p><h2 id="schedule-title">Weekly schedule</h2></div><button className="icon-button" onClick={onClose} type="button" aria-label="Close">×</button></div>
        {loading ? <p>Loading schedule…</p> : <form className="form-stack" onSubmit={submit}>
          <div className="schedule-list">{schedules.map((item, index) => <div className="schedule-row" key={item.day}>
            <label className="schedule-day"><input checked={item.is_available} onChange={(event) => update(index, 'is_available', event.target.checked)} type="checkbox" />{item.day}</label>
            <label>From<input disabled={!item.is_available} onChange={(event) => update(index, 'start_time', event.target.value)} type="time" value={item.start_time} /></label>
            <label>To<input disabled={!item.is_available} onChange={(event) => update(index, 'end_time', event.target.value)} type="time" value={item.end_time} /></label>
            <label>Slot (min)<select disabled={!item.is_available} onChange={(event) => update(index, 'slot_minutes', Number(event.target.value))} value={item.slot_minutes}>{slotOptions.map((minutes) => <option key={minutes} value={minutes}>{minutes}</option>)}</select></label>
            <label>Max patients<input disabled={!item.is_available} min="1" max="50" onChange={(event) => update(index, 'max_patients', Number(event.target.value))} type="number" value={item.max_patients} /></label>
          </div>)}</div>
          {error && <p className="form-error" role="alert">{error}</p>}
          <div className="form-actions"><button className="secondary-button" onClick={onClose} type="button">Cancel</button><button className="primary-button" disabled={busy} type="submit">{busy ? 'Saving…' : 'Save schedule'}</button></div>
        </form>}
      </section>
    </div>
  );
}

function ReportsPage({ onMessage }) {
  const [report, setReport] = useState('appointments');
  const [dateFrom, setDateFrom] = useState(() => {
    const now = new Date();
    return localDateKey(new Date(now.getFullYear(), now.getMonth(), 1));
  });
  const [dateTo, setDateTo] = useState(() => localDateKey(new Date()));
  const [result, setResult] = useState(null);
  const [loading, setLoading] = useState(false);
  const [exporting, setExporting] = useState(false);
  const labels = {
    patients: 'Patients',
    appointments: 'Appointments',
    doctors: 'Doctors',
    pharmacy: 'Pharmacy',
    billing: 'Billing',
    revenue: 'Revenue',
  };

  useEffect(() => {
    let active = true;
    setLoading(true);
    apiRequest(`/reports/${report}?date_from=${dateFrom}&date_to=${dateTo}`)
      .then((response) => { if (active) setResult(response); })
      .catch((error) => { if (active) { setResult(null); onMessage(error.message); } })
      .finally(() => { if (active) setLoading(false); });
    return () => { active = false; };
  }, [report, dateFrom, dateTo, onMessage]);

  const reportData = result?.data;
  const rows = Array.isArray(reportData)
    ? reportData
    : reportData?.rows || reportData?.medicines || reportData?.daily || [];
  const dailyRevenue = report === 'revenue' && Array.isArray(reportData?.daily) ? reportData.daily : [];
  const maxDailyRevenue = Math.max(0, ...dailyRevenue.map((row) => Number(row.revenue) || 0));
  const columns = {
    patients: [['patient_id', 'Patient ID'], ['name', 'Name'], ['phone', 'Phone'], ['gender', 'Gender'], ['date_of_birth', 'Age'], ['status', 'Status'], ['created_at', 'Registered']],
    appointments: [['reference_no', 'Reference'], ['patient_name', 'Patient'], ['doctor_name', 'Doctor'], ['appointment_date', 'Date'], ['type', 'Type'], ['status', 'Status']],
    doctors: [['name', 'Doctor'], ['specialization', 'Specialization'], ['department_name', 'Department'], ['total_appointments', 'Total appointments'], ['completed', 'Completed'], ['status', 'Status']],
    pharmacy: [['medicine_code', 'Code'], ['name', 'Medicine'], ['category_name', 'Category'], ['quantity_in_stock', 'Stock'], ['total_dispensed', 'Dispensed'], ['price_per_unit', 'Price/unit'], ['status', 'Status']],
    billing: [['invoice_no', 'Invoice'], ['patient_name', 'Patient'], ['total_amount', 'Total'], ['amount_paid', 'Paid'], ['balance_due', 'Balance'], ['payment_status', 'Status'], ['created_at', 'Date']],
    revenue: [['date', 'Date'], ['revenue', 'Revenue'], ['transactions', 'Transactions']],
  }[report].map(([key, label]) => ({ key, label }));
  const totals = reportData?.totals;
  const breakdown = report === 'patients'
    ? reportData?.by_gender?.map((item) => `${item.gender}: ${item.cnt}`)
    : report === 'appointments'
      ? reportData?.by_status?.map((item) => `${item.status.replaceAll('_', ' ')}: ${item.cnt}`)
      : report === 'revenue'
        ? reportData?.by_method?.map((item) => `${item.payment_method.replaceAll('_', ' ')}: ${formatCurrency(item.total)} (${item.cnt})`)
        : [];
  const emptyReportMessage = {
    patients: 'No data for selected period.',
    appointments: 'No data for selected period.',
    doctors: 'No doctors found.',
    pharmacy: 'No data found.',
    billing: 'No data for selected period.',
    revenue: 'No revenue data for selected period.',
  }[report];

  async function exportCsv() {
    setExporting(true);
    try {
      const query = new URLSearchParams({ type: report, date_from: dateFrom, date_to: dateTo });
      const response = await fetch(`/api/reports/export/excel?${query}`, { credentials: 'include' });
      if (!response.ok) {
        const error = await response.json().catch(() => ({}));
        throw new Error(error.error || `Export failed (${response.status})`);
      }
      const blob = await response.blob();
      const url = URL.createObjectURL(blob);
      const link = document.createElement('a');
      link.href = url;
      link.download = `${report}_report.csv`;
      link.click();
      window.setTimeout(() => URL.revokeObjectURL(url), 1000);
    } catch (error) {
      onMessage(error.message);
    } finally {
      setExporting(false);
    }
  }

  async function exportPdf() {
    setExporting(true);
    try {
      const query = new URLSearchParams({ type: report, date_from: dateFrom, date_to: dateTo });
      const response = await fetch(`/api/reports/export/pdf?${query}`, { credentials: 'include' });
      if (!response.ok) {
        const error = await response.json().catch(() => ({}));
        throw new Error(error.error || `PDF export failed (${response.status})`);
      }
      const blob = await response.blob();
      const url = URL.createObjectURL(blob);
      const link = document.createElement('a');
      link.href = url;
      link.download = `${report}_report.pdf`;
      link.click();
      window.setTimeout(() => URL.revokeObjectURL(url), 1000);
    } catch (error) {
      onMessage(error.message);
    } finally {
      setExporting(false);
    }
  }

  return (
    <section className="content-section">
      <div className="page-heading"><div><p className="eyebrow">CLINIC WORKSPACE</p><h1>Reports</h1><p>Review operational and financial activity.</p></div></div>
      <div className="table-card">
        <div className="table-toolbar report-filters">
          <label>Report<select value={report} onChange={(event) => setReport(event.target.value)}>{Object.entries(labels).map(([key, label]) => <option key={key} value={key}>{label}</option>)}</select></label>
          <label>From<input type="date" value={dateFrom} onChange={(event) => setDateFrom(event.target.value)} /></label>
          <label>To<input type="date" value={dateTo} onChange={(event) => setDateTo(event.target.value)} /></label>
          <button className="secondary-button" disabled={exporting || loading} onClick={exportCsv} type="button">{exporting ? 'Exporting…' : 'Download CSV'}</button>
          <button className="secondary-button" disabled={exporting || loading} onClick={exportPdf} type="button">{exporting ? 'Exporting…' : 'Download PDF'}</button>
          <button className="secondary-button" disabled={loading || !result} onClick={() => window.print()} type="button">Print report</button>
        </div>
        <div className="report-printable">
          <header className="report-print-header">
            <h2>Carepoint Clinic — {labels[report]} Report</h2>
            <p>Period: {dateFrom} to {dateTo}</p>
          </header>
          {typeof reportData?.total === 'number' && <p className="report-summary">{report === 'revenue' ? 'Total revenue' : 'Total'}: {report === 'revenue' ? formatCurrency(reportData.total) : reportData.total}</p>}
          {totals && <p className="report-summary">Total billed: {formatCurrency(totals.total)} · Paid: {formatCurrency(totals.paid)} · Balance: {formatCurrency(totals.balance)}</p>}
          {breakdown?.length > 0 && <p className="report-summary">Breakdown: {breakdown.join(' · ')}</p>}
          {report === 'revenue' && <section className="revenue-chart-card" aria-label="Daily revenue">
            <h2>Daily Revenue</h2>
            {dailyRevenue.length
              ? <div className="revenue-chart-scroll">
                <ol className="revenue-chart" aria-label="Revenue by day">
                  {dailyRevenue.map((row) => {
                    const value = Number(row.revenue) || 0;
                    const height = maxDailyRevenue > 0 ? (value / maxDailyRevenue) * 100 : 0;
                    const date = String(row.date).slice(0, 10);
                    return <li key={date} className="revenue-chart-column" title={`${date}: ${value.toLocaleString()}`}>
                      <div className="revenue-chart-track"><span className="revenue-chart-bar" style={{ height: `${height}%` }} /></div>
                      <span className="revenue-chart-date">{date.slice(5)}</span>
                    </li>;
                  })}
                </ol>
              </div>
              : <p className="empty-state">No revenue data for selected period.</p>}
          </section>}
          <div className="table-scroll">
            <table>
              <thead><tr>{columns.map((column) => <th key={column.key}>{column.label}</th>)}</tr></thead>
              <tbody>{loading
                ? <tr><td className="empty-state" colSpan={Math.max(columns.length, 1)}>Loading report…</td></tr>
                : rows.length
                  ? rows.map((row, index) => <tr key={row.id || row.patient_id || row.reference_no || row.invoice_no || row.medicine_code || row.date || index}>{columns.map(({ key }) => {
                    const value = row[key];
                    if (value == null) return <td key={key}>—</td>;
                    if (key === 'date_of_birth') return <td key={key}>{calculateAge(value) ?? '—'}</td>;
                    if (key === 'name' && report === 'pharmacy') return <td key={key}>{value}{row.strength ? ` · ${row.strength}` : ''}</td>;
                    if (['total_amount', 'amount_paid', 'balance_due', 'price_per_unit', 'revenue'].includes(key)) return <td key={key}>{formatCurrency(value)}</td>;
                    if (['appointment_date', 'created_at', 'date'].includes(key)) return <td key={key}>{String(value).slice(0, 10)}</td>;
                    if (key === 'type') return <td key={key}>{String(value).replaceAll('_', ' ')}</td>;
                    if (key === 'status' || key === 'payment_status') return <td key={key}><span className={`badge badge--${value}`}>{String(value).replaceAll('_', ' ')}</span></td>;
                    return <td key={key}>{String(value)}</td>;
                  })}</tr>)
                  : <tr><td className="empty-state" colSpan={Math.max(columns.length, 1)}>{emptyReportMessage}</td></tr>}
              </tbody>
            </table>
          </div>
        </div>
        <p className="login-note">Use Download PDF for a report file, or Print report for the browser print dialog.</p>
      </div>
    </section>
  );
}

function AuditLogsPage({ onMessage }) {
  const defaultFilters = () => ({
    user_id: '',
    module: '',
    action: '',
    date_from: '',
    date_to: localDateKey(new Date()),
  });
  const [filters, setFilters] = useState(defaultFilters);
  const [appliedFilters, setAppliedFilters] = useState(defaultFilters);
  const [page, setPage] = useState(1);
  const [result, setResult] = useState(null);
  const [loading, setLoading] = useState(true);
  const [expandedLog, setExpandedLog] = useState(null);

  useEffect(() => {
    let active = true;
    const query = new URLSearchParams({ ...appliedFilters, page: String(page) });
    setLoading(true);
    apiRequest(`/audit-logs?${query}`)
      .then((response) => { if (active) setResult(response); })
      .catch((error) => { if (active) { setResult(null); onMessage(error.message); } })
      .finally(() => { if (active) setLoading(false); });
    return () => { active = false; };
  }, [appliedFilters, page, onMessage]);

  function updateFilter(event) {
    setFilters((current) => ({ ...current, [event.target.name]: event.target.value }));
  }

  function submitFilters(event) {
    event.preventDefault();
    setPage(1);
    setExpandedLog(null);
    setAppliedFilters({ ...filters });
  }

  function clearFilters() {
    const defaults = defaultFilters();
    setFilters(defaults);
    setAppliedFilters(defaults);
    setPage(1);
    setExpandedLog(null);
  }

  const logs = result?.data || [];
  return (
    <section className="content-section">
      <div className="page-heading"><div><p className="eyebrow">ADMINISTRATION</p><h1>Audit logs</h1><p>{result?.total ?? 0} entries</p></div></div>
      <div className="table-card">
        <form className="table-toolbar audit-filters" onSubmit={submitFilters}>
          <label>User<select name="user_id" onChange={updateFilter} value={filters.user_id}><option value="">All users</option>{(result?.users || []).map((item) => <option key={item.id} value={item.id}>{item.name}</option>)}</select></label>
          <label>Module<select name="module" onChange={updateFilter} value={filters.module}><option value="">All modules</option>{(result?.modules || []).map((module) => <option key={module} value={module}>{module}</option>)}</select></label>
          <label>Action<select name="action" onChange={updateFilter} value={filters.action}><option value="">All actions</option>{(result?.actions || []).map((action) => <option key={action} value={action}>{action.replaceAll('_', ' ')}</option>)}</select></label>
          <label>From<input name="date_from" onChange={updateFilter} type="date" value={filters.date_from} /></label>
          <label>To<input name="date_to" onChange={updateFilter} type="date" value={filters.date_to} /></label>
          <button className="secondary-button" disabled={loading} type="submit">Filter</button>
          <button className="page-button" disabled={loading} onClick={clearFilters} type="button">Clear</button>
        </form>
        <div className="table-scroll">
          <table>
            <thead><tr><th>Time</th><th>User</th><th>Action</th><th>Module</th><th>Record ID</th><th>IP address</th><th>Details</th></tr></thead>
            <tbody>{loading
              ? <tr><td className="empty-state" colSpan="7">Loading audit logs…</td></tr>
              : logs.length
                ? logs.map((log) => <Fragment key={log.id}>
                  <tr>
                    <td>{log.created_at}</td>
                    <td>{log.user_name || 'System'}</td>
                    <td>{String(log.action || '').replaceAll('_', ' ')}</td>
                    <td>{log.module}</td>
                    <td>{log.record_id ?? '—'}</td>
                    <td>{log.ip_address || '—'}</td>
                    <td>{log.details && log.details !== 'null'
                      ? <button className="page-button" onClick={() => setExpandedLog((current) => current === log.id ? null : log.id)} type="button">{expandedLog === log.id ? 'Hide' : 'View'}</button>
                      : '—'}</td>
                  </tr>
                  {expandedLog === log.id && <tr><td className="audit-log-details" colSpan={7}><pre>{typeof log.details === 'string' ? log.details : JSON.stringify(log.details, null, 2)}</pre></td></tr>}
                </Fragment>)
                : <tr><td className="empty-state" colSpan="7">No audit logs found.</td></tr>}
            </tbody>
          </table>
        </div>
        {result?.last_page > 1 && <div className="pagination">
          <button className="page-button" disabled={loading || page <= 1} onClick={() => setPage((current) => current - 1)} type="button">Previous</button>
          <span>Page {result.current_page} of {result.last_page}</span>
          <button className="page-button" disabled={loading || page >= result.last_page} onClick={() => setPage((current) => current + 1)} type="button">Next</button>
        </div>}
      </div>
    </section>
  );
}

function SettingsPage({ onMessage }) {
  const [values, setValues] = useState({});
  const [groups, setGroups] = useState({});
  const [loading, setLoading] = useState(true);
  const [busy, setBusy] = useState(false);

  useEffect(() => {
    let active = true;
    apiRequest('/settings')
      .then(({ settings }) => {
        if (!active) return;
        const nextValues = {};
        Object.entries(settings).forEach(([group, entries]) => {
          Object.values(entries).forEach((setting) => {
            nextValues[setting.key] = setting.value ?? '';
          });
        });
        setGroups(settings);
        setValues(nextValues);
      })
      .catch((error) => { if (active) onMessage(error.message); })
      .finally(() => { if (active) setLoading(false); });
    return () => { active = false; };
  }, [onMessage]);

  async function save(event) {
    event.preventDefault();
    setBusy(true);
    try {
      await apiRequest('/settings', { method: 'PUT', body: { settings: values } });
      onMessage('Settings saved.');
    } catch (error) {
      onMessage(error.message);
    } finally {
      setBusy(false);
    }
  }

  return (
    <section className="content-section">
      <div className="page-heading"><div><p className="eyebrow">ADMINISTRATION</p><h1>Settings</h1><p>Update clinic configuration.</p></div></div>
      {loading ? <p>Loading settings…</p> : (
        <form className="table-card settings-form" onSubmit={save}>
          {Object.entries(groups).map(([group, entries]) => (
            <fieldset className="settings-group" key={group}>
              <legend>{group}</legend>
              {Object.values(entries).map((setting) => setting.type === 'boolean'
                ? <label className="settings-toggle" key={setting.key}>
                  <span>{setting.label || setting.key.replaceAll('_', ' ')}</span>
                  <input
                    checked={String(values[setting.key]) === '1'}
                    onChange={(event) => setValues((current) => ({ ...current, [setting.key]: event.target.checked ? '1' : '0' }))}
                    type="checkbox"
                  />
                </label>
                : <label key={setting.key}>{setting.label || setting.key.replaceAll('_', ' ')}
                  <input
                    type={setting.type === 'number' ? 'number' : 'text'}
                    value={values[setting.key] ?? ''}
                    onChange={(event) => setValues((current) => ({ ...current, [setting.key]: event.target.value }))}
                  />
                </label>)}
            </fieldset>
          ))}
          <button className="primary-button" disabled={busy} type="submit">{busy ? 'Saving…' : 'Save settings'}</button>
        </form>
      )}
    </section>
  );
}

function ProfilePage({ onMessage, onUserUpdate }) {
  const [profile, setProfile] = useState(null);
  const [recentActivity, setRecentActivity] = useState([]);
  const [passwords, setPasswords] = useState({ current_password: '', new_password: '', new_password_confirmation: '' });
  const [passwordVisibility, setPasswordVisibility] = useState({});
  const [busy, setBusy] = useState(false);
  const passwordStrength = getPasswordStrength(passwords.new_password);

  useEffect(() => {
    let active = true;
    apiRequest('/profile')
      .then((response) => {
        if (active) {
          setProfile(response.user);
          setRecentActivity(response.recentActivity || []);
        }
      })
      .catch((error) => { if (active) onMessage(error.message); });
    return () => { active = false; };
  }, [onMessage]);

  async function saveProfile(event) {
    event.preventDefault();
    setBusy(true);
    try {
      const { user: updated } = await apiRequest('/profile', { method: 'PUT', body: profile });
      setProfile(updated);
      onUserUpdate((previous) => ({
        ...previous,
        ...updated,
        role: updated.role_slug || previous.role,
        roleName: updated.role_name || previous.roleName,
      }));
      onMessage('Profile updated.');
    } catch (error) {
      onMessage(error.message);
    } finally {
      setBusy(false);
    }
  }

  async function changePassword(event) {
    event.preventDefault();
    setBusy(true);
    try {
      await apiRequest('/profile/password', { method: 'POST', body: passwords });
      setPasswords({ current_password: '', new_password: '', new_password_confirmation: '' });
      onMessage('Password updated.');
    } catch (error) {
      onMessage(error.message);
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
      const { user: updated } = await apiRequest('/profile/avatar', { method: 'POST', body: formData });
      setProfile(updated);
      onUserUpdate((previous) => ({ ...previous, ...updated }));
      onMessage('Profile photo updated.');
    } catch (error) {
      onMessage(error.message);
    } finally {
      setBusy(false);
    }
  }

  if (!profile) return <section className="content-section"><p>Loading profile…</p></section>;
  return (
    <section className="content-section">
      <div className="page-heading"><div><p className="eyebrow">ACCOUNT</p><h1>My profile</h1><p>Manage your personal information and password.</p></div></div>
      <div className="profile-photo-card">
        <div className="profile-photo-image">{photoUrl(profile.photo)
          ? <img alt={`${profile.name} profile`} src={photoUrl(profile.photo)} />
          : profile.name?.slice(0, 1).toUpperCase()}</div>
        <div><h2>{profile.name}</h2><p>{profile.email}</p><span className="badge">{profile.role_name || profile.role_slug || 'Staff'}</span><p>JPG, PNG, GIF, or WebP; maximum 2 MB.</p>
          <label className="secondary-button file-picker-button">Choose photo<input accept="image/jpeg,image/png,image/gif,image/webp" disabled={busy} onChange={uploadPhoto} type="file" /></label>
        </div>
      </div>
      <div className="profile-summary-grid">
        <section className="table-card profile-summary-card">
          <h2>Account information</h2>
          <dl>
            <dt>Phone</dt><dd>{profile.phone || '—'}</dd>
            <dt>Gender</dt><dd>{profile.gender ? `${profile.gender.slice(0, 1).toUpperCase()}${profile.gender.slice(1)}` : '—'}</dd>
            <dt>Role</dt><dd>{profile.role_name || profile.role_slug || '—'}</dd>
            <dt>Status</dt><dd>{profile.status || '—'}</dd>
            <dt>Last login</dt><dd>{profile.last_login_at ? new Date(profile.last_login_at).toLocaleString() : '—'}</dd>
            <dt>Member since</dt><dd>{profile.created_at ? new Date(profile.created_at).toLocaleDateString() : '—'}</dd>
          </dl>
        </section>
        <section className="table-card profile-summary-card">
          <h2>Recent activity</h2>
          {recentActivity.length
            ? <ul>{recentActivity.slice(0, 8).map((activity, index) => (
              <li key={`${activity.created_at}-${index}`}>
                <strong>{String(activity.action || '').replaceAll('_', ' ')}</strong>
                <span>{activity.module ? ` · ${activity.module}` : ''}</span>
                <small>{activity.created_at ? new Date(activity.created_at).toLocaleString() : ''}</small>
              </li>
            ))}</ul>
            : <p className="login-note">No recent activity.</p>}
        </section>
      </div>
      <div className="profile-grid">
        <form className="table-card form-stack" onSubmit={saveProfile}>
          <h2>Personal information</h2>
          {['name', 'email', 'phone', 'gender'].map((field) => (
            <label key={field}>{field.replaceAll('_', ' ')}
              {field === 'gender'
                ? <select value={profile[field] || ''} onChange={(event) => setProfile({ ...profile, [field]: event.target.value })}><option value="">Select…</option>{['male', 'female', 'other'].map((value) => <option key={value} value={value}>{value}</option>)}</select>
                : <input required value={profile[field] || ''} type={field === 'email' ? 'email' : 'text'} onChange={(event) => setProfile({ ...profile, [field]: event.target.value })} />}
            </label>
          ))}
          <button className="primary-button" disabled={busy} type="submit">Save profile</button>
        </form>
        <form className="table-card form-stack" onSubmit={changePassword}>
          <h2>Change password</h2>
          {Object.entries({ current_password: 'Current password', new_password: 'New password', new_password_confirmation: 'Confirm new password' }).map(([field, label]) => (
            <label key={field}>{label}
              <div className="password-field">
                <input required type={passwordVisibility[field] ? 'text' : 'password'} value={passwords[field]} onChange={(event) => setPasswords({ ...passwords, [field]: event.target.value })} />
                <button aria-label={`${passwordVisibility[field] ? 'Hide' : 'Show'} ${label.toLowerCase()}`} className="password-visibility-button" onClick={() => setPasswordVisibility({ ...passwordVisibility, [field]: !passwordVisibility[field] })} type="button">{passwordVisibility[field] ? 'Hide' : 'Show'}</button>
              </div>
              {field === 'new_password' && passwordStrength && <div className="password-strength">
                <div aria-label="Password strength" aria-valuemax="5" aria-valuemin="0" aria-valuenow={passwordStrength.score} className="password-strength-track" role="meter">
                  <span style={{ backgroundColor: passwordStrength.color, width: passwordStrength.width }} />
                </div>
                <small style={{ color: passwordStrength.color }}>{passwordStrength.label}</small>
              </div>}
            </label>
          ))}
          <button className="primary-button" disabled={busy} type="submit">Update password</button>
        </form>
      </div>
    </section>
  );
}

function NotificationBell({ onMessage, onNavigate }) {
  const [notifications, setNotifications] = useState([]);
  const [unreadCount, setUnreadCount] = useState(0);
  const [open, setOpen] = useState(false);

  useEffect(() => {
    let active = true;
    apiRequest('/notifications?page=1')
      .then((response) => {
        if (active) {
          setNotifications((response.data || []).slice(0, 10));
          setUnreadCount(Number(response.unread_total) || 0);
        }
      })
      .catch((error) => { if (active) onMessage(error.message); });
    return () => { active = false; };
  }, [onMessage]);

  async function markRead(notification) {
    try {
      await apiRequest(`/notifications/${notification.id}/read`, { method: 'POST', body: {} });
      setNotifications((current) => current.map((item) => item.id === notification.id ? { ...item, is_read: 1 } : item));
      if (Number(notification.is_read) !== 1) {
        setUnreadCount((current) => Math.max(0, current - 1));
      }
    } catch (error) {
      onMessage(error.message);
    }
  }

  async function markAllRead() {
    try {
      await apiRequest('/notifications/read-all', { method: 'POST', body: {} });
      setNotifications((current) => current.map((notification) => ({ ...notification, is_read: 1 })));
      setUnreadCount(0);
    } catch (error) {
      onMessage(error.message);
    }
  }

  return (
    <div className="notification-menu">
      <button aria-expanded={open} aria-label={`Notifications${unreadCount ? `, ${unreadCount} unread` : ''}`} className="notification-bell" onClick={() => setOpen((current) => !current)} type="button">
        <span aria-hidden="true">♢</span>
        {unreadCount > 0 && <span className="notification-count">{unreadCount > 99 ? '99+' : unreadCount}</span>}
      </button>
      {open && <section aria-label="Recent notifications" className="notification-popover">
        <header><strong>Notifications</strong>{unreadCount > 0 && <button className="page-button" onClick={markAllRead} type="button">Mark all read</button>}</header>
        {notifications.length
          ? <ul>{notifications.map((notification) => {
            const destination = getNotificationDestination(notification.link);
            return <li className={Number(notification.is_read) === 1 ? '' : 'notification-popover-unread'} key={notification.id}>
              <strong>{notification.title || 'Notification'}</strong>
              <p>{notification.message}</p>
              <div>
                <small>{notification.created_at ? new Date(notification.created_at).toLocaleString() : ''}</small>
                {Number(notification.is_read) !== 1 && <button className="page-button" onClick={() => markRead(notification)} type="button">Mark read</button>}
                {destination && <button className="page-button" onClick={() => {
                  setOpen(false);
                  onNavigate(destination.page, null, destination.detail);
                }} type="button">View</button>}
              </div>
            </li>;
          })}</ul>
          : <p className="notification-popover-empty">No notifications yet.</p>}
        <footer><button className="page-button" onClick={() => { setOpen(false); onNavigate('notifications'); }} type="button">View all notifications</button></footer>
      </section>}
    </div>
  );
}

function GlobalPatientSearch({ onMessage, onNavigate }) {
  const [query, setQuery] = useState('');
  const [results, setResults] = useState([]);
  const [focused, setFocused] = useState(false);
  const [loading, setLoading] = useState(false);

  useEffect(() => {
    const term = query.trim();
    if (term.length < 2) {
      setResults([]);
      setLoading(false);
      return undefined;
    }

    let active = true;
    setLoading(true);
    const timer = window.setTimeout(() => {
      apiRequest(`/patients/search?q=${encodeURIComponent(term)}`)
        .then((patients) => { if (active) setResults(patients); })
        .catch((error) => { if (active) onMessage(error.message); })
        .finally(() => { if (active) setLoading(false); });
    }, 350);
    return () => {
      active = false;
      window.clearTimeout(timer);
    };
  }, [query, onMessage]);

  return (
    <div className="global-patient-search" onBlur={(event) => {
      if (!event.currentTarget.contains(event.relatedTarget)) setFocused(false);
    }}>
      <input aria-label="Search patients" onChange={(event) => setQuery(event.target.value)} onFocus={() => setFocused(true)} onKeyDown={(event) => {
        if (event.key === 'Escape') {
          setFocused(false);
          event.currentTarget.blur();
        }
      }} placeholder="Search patients…" value={query} />
      {focused && query.trim().length >= 2 && <div className="global-patient-results">
        {loading
          ? <p>Searching…</p>
          : results.length
          ? results.map((patient) => <button key={patient.id} onClick={() => {
            setFocused(false);
            setQuery('');
            onNavigate('patients', null, { kind: 'patients', id: patient.id });
          }} type="button">
            <strong>{patient.name}</strong><small>{patient.patient_id}{patient.phone ? ` · ${patient.phone}` : ''}</small>
          </button>)
          : <p>No matching patients.</p>}
      </div>}
    </div>
  );
}

function getPasswordStrength(value) {
  if (!value) return null;
  const score = [
    value.length >= 8,
    /[A-Z]/.test(value),
    /[a-z]/.test(value),
    /\d/.test(value),
    /[\W_]/.test(value),
  ].filter(Boolean).length;
  const levels = [
    { color: '#dc3545', label: 'Very Weak', width: '20%' },
    { color: '#fd7e14', label: 'Weak', width: '40%' },
    { color: '#ffc107', label: 'Fair', width: '60%' },
    { color: '#20c997', label: 'Good', width: '80%' },
    { color: '#198754', label: 'Strong', width: '100%' },
  ];
  return { ...levels[Math.max(0, score - 1)], score };
}

function navIcon(id) {
  return { dashboard: '◫', patients: '♧', doctors: '✚', appointments: '◷', appointmentCalendar: '▦', appointmentQueue: '☷', records: '▤', pharmacy: '⌂', billing: '$', reports: '▥', users: '♙', portalAccounts: '♙', portalAnnouncements: '▤', settings: '⚙', audit: '◷', notifications: '♢', profile: '◉' }[id];
}
