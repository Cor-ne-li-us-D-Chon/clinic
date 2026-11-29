<?php
/**
 * Web Routes
 * Clinic Management System
 */

$router = new Router();

// ─── Public Routes (Guest Only) ───────────────────────────────────────────────
$router->group(['prefix' => '', 'middleware' => ['guest']], function (Router $r) {
    $r->get('/',            'AuthController@showLogin',    'login');
    $r->get('/login',       'AuthController@showLogin',    'login.show');
    $r->post('/login',      'AuthController@login',        'login.submit');
    $r->get('/forgot-password', 'AuthController@showForgotPassword', 'forgot.show');
    $r->post('/forgot-password', 'AuthController@forgotPassword',    'forgot.submit');
    $r->get('/reset-password/{token}', 'AuthController@showResetPassword', 'reset.show');
    $r->post('/reset-password',        'AuthController@resetPassword',      'reset.submit');
});

// ─── Auth Routes (Logged In) ──────────────────────────────────────────────────
$router->group(['middleware' => ['auth']], function (Router $r) {

    // Logout
    $r->post('/logout', 'AuthController@logout', 'logout');

    // Dashboard (role-based redirect)
    $r->get('/dashboard', 'DashboardController@index', 'dashboard');

    // Profile
    $r->get('/profile',            'ProfileController@show',           'profile.show');
    $r->post('/profile/update',    'ProfileController@update',         'profile.update');
    $r->post('/profile/password',  'ProfileController@changePassword', 'profile.password');
    $r->post('/profile/avatar',    'ProfileController@updateAvatar',   'profile.avatar');

    // ─── Admin Only ────────────────────────────────────────────────────────────
    $r->group(['prefix' => '/admin', 'middleware' => ['role:admin']], function (Router $r) {

        // User Management
        $r->get('/users',              'UserController@index',    'admin.users');
        $r->get('/users/create',       'UserController@create',   'admin.users.create');
        $r->post('/users/store',       'UserController@store',    'admin.users.store');
        $r->get('/users/{id}/edit',    'UserController@edit',     'admin.users.edit');
        $r->post('/users/{id}/update', 'UserController@update',   'admin.users.update');
        $r->delete('/users/{id}',      'UserController@destroy',  'admin.users.delete');
        $r->post('/users/{id}/toggle', 'UserController@toggle',   'admin.users.toggle');

        // Settings
        $r->get('/settings',         'SettingsController@index',  'admin.settings');
        $r->post('/settings/update', 'SettingsController@update', 'admin.settings.update');

        // Audit Logs
        $r->get('/audit-logs',       'AuditController@index',     'admin.audit');

        // Activity Logs
        $r->get('/activity-logs',    'AuditController@activity',  'admin.activity');
    });

    // ─── Patients ──────────────────────────────────────────────────────────────
    $r->group(['prefix' => '/patients', 'middleware' => ['role:admin,receptionist,doctor']], function (Router $r) {
        $r->get('/',                 'PatientController@index',   'patients.index');
        $r->get('/create',           'PatientController@create',  'patients.create');
        $r->post('/store',           'PatientController@store',   'patients.store');
        $r->get('/search',           'PatientController@search',  'patients.search');
        $r->get('/export/pdf',       'PatientController@exportPdf',   'patients.pdf');
        $r->get('/export/excel',     'PatientController@exportExcel', 'patients.excel');
        $r->get('/{id}',             'PatientController@show',    'patients.show');
        $r->get('/{id}/edit',        'PatientController@edit',    'patients.edit');
        $r->post('/{id}/update',     'PatientController@update',  'patients.update');
        $r->delete('/{id}',          'PatientController@destroy', 'patients.delete');
        $r->get('/{id}/card',        'PatientController@card',    'patients.card');
    });

    // ─── Doctors ───────────────────────────────────────────────────────────────
    $r->group(['prefix' => '/doctors', 'middleware' => ['role:admin,receptionist']], function (Router $r) {
        $r->get('/',                 'DoctorController@index',   'doctors.index');
        $r->get('/create',           'DoctorController@create',  'doctors.create');
        $r->post('/store',           'DoctorController@store',   'doctors.store');
        $r->get('/{id}',             'DoctorController@show',    'doctors.show');
        $r->get('/{id}/edit',        'DoctorController@edit',    'doctors.edit');
        $r->post('/{id}/update',     'DoctorController@update',  'doctors.update');
        $r->delete('/{id}',          'DoctorController@destroy', 'doctors.delete');
        $r->get('/{id}/schedule',    'DoctorController@schedule','doctors.schedule');
        $r->post('/{id}/schedule',   'DoctorController@saveSchedule', 'doctors.schedule.save');
    });

    // ─── Appointments ─────────────────────────────────────────────────────────
    $r->group(['prefix' => '/appointments'], function (Router $r) {
        $r->get('/',                    'AppointmentController@index',    'appointments.index');
        $r->get('/create',              'AppointmentController@create',   'appointments.create');
        $r->post('/store',              'AppointmentController@store',    'appointments.store');
        $r->get('/calendar',            'AppointmentController@calendar', 'appointments.calendar');
        $r->get('/queue',               'AppointmentController@queue',    'appointments.queue');
        $r->get('/slots',               'AppointmentController@slots',    'appointments.slots');
        $r->get('/{id}',                'AppointmentController@show',     'appointments.show');
        $r->get('/{id}/edit',           'AppointmentController@edit',     'appointments.edit');
        $r->post('/{id}/update',        'AppointmentController@update',   'appointments.update');
        $r->post('/{id}/approve',       'AppointmentController@approve',  'appointments.approve');
        $r->post('/{id}/reject',        'AppointmentController@reject',   'appointments.reject');
        $r->post('/{id}/cancel',        'AppointmentController@cancel',   'appointments.cancel');
        $r->post('/{id}/complete',      'AppointmentController@complete', 'appointments.complete');
        $r->delete('/{id}',             'AppointmentController@destroy',  'appointments.delete');
    });

    // ─── Medical Records ──────────────────────────────────────────────────────
    $r->group(['prefix' => '/records', 'middleware' => ['role:admin,doctor,receptionist']], function (Router $r) {
        $r->get('/',               'MedicalRecordController@index',    'records.index');
        $r->get('/create',         'MedicalRecordController@create',   'records.create');
        $r->post('/store',         'MedicalRecordController@store',    'records.store');
        $r->get('/patient/{id}',   'MedicalRecordController@byPatient','records.patient');
        $r->get('/{id}',           'MedicalRecordController@show',     'records.show');
        $r->get('/{id}/edit',      'MedicalRecordController@edit',     'records.edit');
        $r->post('/{id}/update',   'MedicalRecordController@update',   'records.update');
    });

    // ─── Pharmacy ─────────────────────────────────────────────────────────────
    $r->group(['prefix' => '/pharmacy', 'middleware' => ['role:admin,pharmacist,doctor']], function (Router $r) {
        $r->get('/',                    'PharmacyController@index',        'pharmacy.index');
        $r->get('/medicines',           'PharmacyController@medicines',    'pharmacy.medicines');
        $r->get('/medicines/create',    'PharmacyController@createMedicine', 'pharmacy.medicines.create');
        $r->post('/medicines/store',    'PharmacyController@storeMedicine',  'pharmacy.medicines.store');
        $r->get('/medicines/{id}/edit', 'PharmacyController@editMedicine',   'pharmacy.medicines.edit');
        $r->post('/medicines/{id}/update', 'PharmacyController@updateMedicine', 'pharmacy.medicines.update');
        $r->delete('/medicines/{id}',   'PharmacyController@deleteMedicine', 'pharmacy.medicines.delete');
        $r->get('/categories',          'PharmacyController@categories',   'pharmacy.categories');
        $r->get('/dispense',            'PharmacyController@dispense',     'pharmacy.dispense');
        $r->post('/dispense/store',     'PharmacyController@storeDispense','pharmacy.dispense.store');
        $r->get('/stock',               'PharmacyController@stock',        'pharmacy.stock');
        $r->get('/expiry',              'PharmacyController@expiry',       'pharmacy.expiry');
    });

    // ─── Billing ──────────────────────────────────────────────────────────────
    $r->group(['prefix' => '/billing', 'middleware' => ['role:admin,accountant,receptionist']], function (Router $r) {
        $r->get('/',                  'BillingController@index',       'billing.index');
        $r->get('/create',            'BillingController@create',      'billing.create');
        $r->post('/store',            'BillingController@store',       'billing.store');
        $r->get('/{id}',              'BillingController@show',        'billing.show');
        $r->post('/{id}/payment',     'BillingController@addPayment',  'billing.payment');
        $r->get('/{id}/receipt',      'BillingController@receipt',     'billing.receipt');
        $r->get('/{id}/print',        'BillingController@printReceipt','billing.print');
        $r->delete('/{id}',           'BillingController@destroy',     'billing.delete');
    });

    // ─── Reports ──────────────────────────────────────────────────────────────
    $r->group(['prefix' => '/reports', 'middleware' => ['role:admin,accountant']], function (Router $r) {
        $r->get('/',              'ReportController@index',       'reports.index');
        $r->get('/patients',      'ReportController@patients',    'reports.patients');
        $r->get('/appointments',  'ReportController@appointments','reports.appointments');
        $r->get('/doctors',       'ReportController@doctors',     'reports.doctors');
        $r->get('/pharmacy',      'ReportController@pharmacy',    'reports.pharmacy');
        $r->get('/billing',       'ReportController@billing',     'reports.billing');
        $r->get('/revenue',       'ReportController@revenue',     'reports.revenue');
        $r->get('/export/pdf',    'ReportController@exportPdf',   'reports.pdf');
        $r->get('/export/excel',  'ReportController@exportExcel', 'reports.excel');
    });

    // ─── Notifications ────────────────────────────────────────────────────────
    $r->get('/notifications',           'NotificationController@index',  'notifications.index');
    $r->post('/notifications/{id}/read', 'NotificationController@markRead', 'notifications.read');
    $r->post('/notifications/read-all', 'NotificationController@readAll', 'notifications.readAll');
});

// ═══════════════════════════════════════════════════════════════════════════
// ─── Patient Portal Routes ───────────────────────────────────────────────────
// ═══════════════════════════════════════════════════════════════════════════

// ── Portal Guest routes (redirect away if already logged into portal) ─────
$router->group(['prefix' => '/portal', 'middleware' => ['portal_guest']], function (Router $r) {
    $r->get('/login',                        'PatientPortalController@showLogin',          'portal.login');
    $r->post('/login',                       'PatientPortalController@login',              'portal.login.submit');
    $r->get('/register',                     'PatientPortalController@showRegister',       'portal.register');
    $r->post('/register',                    'PatientPortalController@register',           'portal.register.submit');
    $r->get('/forgot-password',              'PatientPortalController@showForgotPassword', 'portal.forgot');
    $r->post('/forgot-password',             'PatientPortalController@forgotPassword',     'portal.forgot.submit');
    $r->get('/reset-password/{token}',       'PatientPortalController@showResetPassword',  'portal.reset');
    $r->post('/reset-password',              'PatientPortalController@resetPassword',      'portal.reset.submit');
});

// ── Portal authenticated routes ────────────────────────────────────────────
$router->group(['prefix' => '/portal', 'middleware' => ['portal_auth']], function (Router $r) {

    // Logout
    $r->post('/logout', 'PatientPortalController@logout', 'portal.logout');

    // Dashboard
    $r->get('/dashboard', 'PatientDashboardController@index', 'portal.dashboard');

    // Appointments
    $r->get('/appointments',                  'PatientAppointmentController@index',             'portal.appointments');
    $r->get('/appointments/book',             'PatientAppointmentController@create',            'portal.appointments.book');
    $r->post('/appointments/store',           'PatientAppointmentController@store',             'portal.appointments.store');
    $r->get('/appointments/doctors',          'PatientAppointmentController@doctorsByDepartment','portal.appointments.doctors');
    $r->get('/appointments/slots',            'PatientAppointmentController@slots',             'portal.appointments.slots');
    $r->get('/appointments/schedule-info',    'PatientAppointmentController@scheduleInfo',      'portal.appointments.schedule');
    $r->get('/appointments/{id}',             'PatientAppointmentController@show',              'portal.appointments.show');
    $r->post('/appointments/{id}/cancel',     'PatientAppointmentController@cancel',            'portal.appointments.cancel');

    // Medical Records (read-only)
    $r->get('/records',     'PatientProfileController@medicalRecords', 'portal.records');
    $r->get('/records/{id}','PatientProfileController@showRecord',     'portal.records.show');

    // Profile
    $r->get('/profile',              'PatientProfileController@show',          'portal.profile');
    $r->post('/profile/update',      'PatientProfileController@update',        'portal.profile.update');
    $r->post('/profile/password',    'PatientProfileController@changePassword','portal.profile.password');
    $r->post('/profile/avatar',      'PatientProfileController@updateAvatar',  'portal.profile.avatar');

    // Notifications
    $r->get('/notifications',                    'PatientProfileController@notifications',       'portal.notifications');
    $r->post('/notifications/{id}/read',         'PatientProfileController@markNotificationRead','portal.notifications.read');
});

// ── Admin: Portal Account Management (inside existing admin auth group) ────
$router->group(['prefix' => '/admin', 'middleware' => ['auth', 'role:admin']], function (Router $r) {
    $r->get('/portal-accounts',                'AdminPortalController@index',       'admin.portal.accounts');
    $r->get('/portal-accounts/{id}',           'AdminPortalController@show',        'admin.portal.accounts.show');
    $r->post('/portal-accounts/{id}/approve',  'AdminPortalController@approve',     'admin.portal.accounts.approve');
    $r->post('/portal-accounts/{id}/suspend',  'AdminPortalController@suspend',     'admin.portal.accounts.suspend');
    $r->post('/portal-accounts/{id}/activate', 'AdminPortalController@activate',    'admin.portal.accounts.activate');
    $r->delete('/portal-accounts/{id}',        'AdminPortalController@destroy',     'admin.portal.accounts.delete');
    $r->get('/portal-announcements',           'AdminPortalController@announcements','admin.portal.announcements');
    $r->post('/portal-announcements/store',    'AdminPortalController@storeAnnouncement','admin.portal.announcements.store');
    $r->post('/portal-announcements/{id}/delete','AdminPortalController@deleteAnnouncement','admin.portal.announcements.delete');});

return $router;
