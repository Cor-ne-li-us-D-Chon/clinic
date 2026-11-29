<?php
/**
 * Role Middleware
 * Restricts route access based on user role
 *
 * Usage: 'role:admin,receptionist'
 */
class RoleMiddleware
{
    public function handle(array $params = []): void
    {
        // $params is an array of allowed role slugs
        if (empty($params)) {
            return;
        }

        $userRole = Session::getUserRole();

        // Admin always has access
        if ($userRole === 'admin') {
            return;
        }

        // Flatten comma-separated params (e.g. ['admin,receptionist'] → ['admin','receptionist'])
        $allowed = [];
        foreach ($params as $p) {
            foreach (explode(',', $p) as $role) {
                $allowed[] = trim($role);
            }
        }

        if (!in_array($userRole, $allowed)) {
            Flash::error('You do not have permission to access this page.');

            if (isAjax()) {
                jsonResponse(['error' => 'Forbidden.'], 403);
            }

            http_response_code(403);
            if (file_exists(VIEWS_PATH . '/errors/403.php')) {
                require VIEWS_PATH . '/errors/403.php';
            } else {
                echo '<h1>403 - Access Denied</h1>';
            }
            exit;
        }
    }
}
