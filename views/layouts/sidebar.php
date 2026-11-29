<?php $role = Session::getUserRole(); $user = Session::getUser(); ?>

<nav id="sidebar" class="sidebar">

    <!-- Brand -->
    <div class="sidebar-brand">
        <div class="sidebar-brand-icon">
            <i class="bi bi-hospital-fill"></i>
        </div>
        <div class="brand-text">
            <div class="brand-name"><?= e(APP_NAME) ?></div>
            <div class="brand-sub">ULAK – Nyanza Campus</div>
        </div>
        <button id="sidebar-toggle-btn" class="btn btn-link ms-auto p-0 text-secondary d-lg-none" style="line-height:1;">
            <i class="bi bi-x-lg" style="font-size:1rem;"></i>
        </button>
    </div>

    <!-- User Info -->
    <div class="sidebar-user">
        <img src="<?= avatarUrl($user['photo'] ?? null, $user['name'] ?? 'U') ?>"
             alt="<?= e($user['name'] ?? 'User') ?>"
             class="sidebar-user-avatar">
        <div class="overflow-hidden">
            <div class="sidebar-user-name text-truncate"><?= e($user['name'] ?? 'User') ?></div>
            <div class="sidebar-user-role"><?= e($role) ?></div>
        </div>
    </div>

    <!-- Navigation -->
    <div class="sidebar-nav" id="sidebar-nav">
        <ul class="nav flex-column">

            <!-- Dashboard -->
            <li class="nav-item">
                <a href="<?= url('dashboard') ?>" class="nav-link <?= isActive('/dashboard') ?>">
                    <i class="bi bi-speedometer2 nav-icon"></i>
                    <span>Dashboard</span>
                </a>
            </li>

            <?php if (in_array($role, ['admin', 'receptionist', 'doctor'])): ?>
            <!-- Patients -->
            <li class="nav-item">
                <a href="<?= url('patients') ?>" class="nav-link <?= isActive('/patients') ?>">
                    <i class="bi bi-people nav-icon"></i>
                    <span>Patients</span>
                </a>
            </li>
            <?php endif; ?>

            <?php if (in_array($role, ['admin', 'receptionist'])): ?>
            <!-- Doctors -->
            <li class="nav-item">
                <a href="<?= url('doctors') ?>" class="nav-link <?= isActive('/doctors') ?>">
                    <i class="bi bi-person-badge nav-icon"></i>
                    <span>Doctors</span>
                </a>
            </li>
            <?php endif; ?>

            <!-- Appointments -->
            <li class="nav-item">
                <?php
                try {
                    $pendingCount = (int)(Database::selectOne(
                        "SELECT COUNT(*) AS cnt FROM appointments WHERE status = 'pending' AND deleted_at IS NULL"
                    )['cnt'] ?? 0);
                } catch (Throwable $e) { $pendingCount = 0; }
                ?>
                <a href="<?= url('appointments') ?>" class="nav-link <?= isActive('/appointments') ?>">
                    <i class="bi bi-calendar-check nav-icon"></i>
                    <span>Appointments</span>
                    <?php if ($pendingCount > 0): ?>
                    <span class="sidebar-badge bg-warning text-dark ms-auto"><?= $pendingCount ?></span>
                    <?php endif; ?>
                </a>
            </li>

            <?php if (in_array($role, ['admin', 'doctor', 'receptionist'])): ?>
            <!-- Medical Records -->
            <li class="nav-item">
                <a href="<?= url('records') ?>" class="nav-link <?= isActive('/records') ?>">
                    <i class="bi bi-file-medical nav-icon"></i>
                    <span>Medical Records</span>
                </a>
            </li>
            <?php endif; ?>

            <?php if (in_array($role, ['admin', 'pharmacist', 'doctor'])): ?>
            <!-- Pharmacy (collapsible) -->
            <?php $pharmacyOpen = str_contains($_SERVER['REQUEST_URI'] ?? '', '/pharmacy'); ?>
            <li class="nav-item">
                <a href="#pharmacyMenu"
                   class="nav-link <?= $pharmacyOpen ? 'active' : '' ?>"
                   data-bs-toggle="collapse"
                   aria-expanded="<?= $pharmacyOpen ? 'true' : 'false' ?>">
                    <i class="bi bi-capsule nav-icon"></i>
                    <span>Pharmacy</span>
                    <i class="bi bi-chevron-down nav-arrow"></i>
                </a>
                <div class="collapse <?= $pharmacyOpen ? 'show' : '' ?>" id="pharmacyMenu">
                    <ul class="nav flex-column sidebar-submenu">
                        <li class="nav-item">
                            <a href="<?= url('pharmacy') ?>" class="nav-link <?= isActive('/pharmacy', '/pharmacy') ?>">
                                <i class="bi bi-grid-3x3-gap nav-icon-sm"></i>
                                <span>Overview</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="<?= url('pharmacy/medicines') ?>" class="nav-link <?= isActive('/pharmacy/medicines') ?>">
                                <i class="bi bi-capsule-pill nav-icon-sm"></i>
                                <span>Medicines</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="<?= url('pharmacy/dispense') ?>" class="nav-link <?= isActive('/pharmacy/dispense') ?>">
                                <i class="bi bi-bag-plus nav-icon-sm"></i>
                                <span>Dispense</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="<?= url('pharmacy/stock') ?>" class="nav-link <?= isActive('/pharmacy/stock') ?>">
                                <i class="bi bi-box-seam nav-icon-sm"></i>
                                <span>Stock</span>
                            </a>
                        </li>
                    </ul>
                </div>
            </li>
            <?php endif; ?>

            <?php if (in_array($role, ['admin', 'accountant', 'receptionist'])): ?>
            <!-- Billing -->
            <li class="nav-item">
                <a href="<?= url('billing') ?>" class="nav-link <?= isActive('/billing') ?>">
                    <i class="bi bi-receipt nav-icon"></i>
                    <span>Billing</span>
                </a>
            </li>
            <?php endif; ?>

            <?php if (in_array($role, ['admin', 'accountant'])): ?>
            <!-- Reports -->
            <li class="nav-item">
                <a href="<?= url('reports') ?>" class="nav-link <?= isActive('/reports') ?>">
                    <i class="bi bi-bar-chart-line nav-icon"></i>
                    <span>Reports</span>
                </a>
            </li>
            <?php endif; ?>

            <!-- Divider -->
            <li class="nav-divider"></li>

            <!-- Notifications -->
            <li class="nav-item">
                <a href="<?= url('notifications') ?>" class="nav-link <?= isActive('/notifications') ?>">
                    <i class="bi bi-bell nav-icon"></i>
                    <span>Notifications</span>
                </a>
            </li>

            <!-- Profile -->
            <li class="nav-item">
                <a href="<?= url('profile') ?>" class="nav-link <?= isActive('/profile') ?>">
                    <i class="bi bi-person-circle nav-icon"></i>
                    <span>My Profile</span>
                </a>
            </li>

            <?php if ($role === 'admin'): ?>
            <!-- Administration section -->
            <li class="nav-section-label">
                <span>Administration</span>
            </li>
            <li class="nav-item">
                <a href="<?= url('admin/users') ?>" class="nav-link <?= isActive('/admin/users') ?>">
                    <i class="bi bi-people-fill nav-icon"></i>
                    <span>User Management</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= url('admin/audit-logs') ?>" class="nav-link <?= isActive('/admin/audit-logs') ?>">
                    <i class="bi bi-shield-check nav-icon"></i>
                    <span>Audit Logs</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= url('admin/settings') ?>" class="nav-link <?= isActive('/admin/settings') ?>">
                    <i class="bi bi-gear nav-icon"></i>
                    <span>Settings</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= url('admin/portal-accounts') ?>" class="nav-link <?= isActive('/admin/portal-accounts') ?>">
                    <i class="bi bi-person-badge nav-icon"></i>
                    <span>Portal Accounts</span>
                    <?php
                    try {
                        $portalPending = (int)(Database::selectOne(
                            "SELECT COUNT(*) AS cnt FROM patient_accounts WHERE status = 'pending'"
                        )['cnt'] ?? 0);
                        if ($portalPending > 0):
                    ?>
                    <span class="sidebar-badge bg-warning text-dark ms-auto"><?= $portalPending ?></span>
                    <?php endif; } catch (Throwable $e) {} ?>
                </a>
            </li>
            <?php endif; ?>

        </ul>
    </div><!-- /sidebar-nav -->

    <!-- Footer / Logout -->
    <div class="sidebar-footer">
        <form action="<?= url('logout') ?>" method="POST">
            <?= csrfField() ?>
            <button type="submit" class="nav-link w-100 text-start border-0 bg-transparent"
                    style="color:rgba(248,113,113,0.85);">
                <i class="bi bi-box-arrow-right nav-icon" style="color:inherit;"></i>
                <span>Sign Out</span>
            </button>
        </form>
    </div>

</nav>
