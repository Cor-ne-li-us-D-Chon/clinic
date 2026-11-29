<?php
/**
 * Global Helper Functions
 * Clinic Management System
 */

// ─── URL & Redirect ───────────────────────────────────────────────────────────

if (!function_exists('redirect')) {
    function redirect(string $url): void
    {
        header('Location: ' . $url);
        exit;
    }
}

if (!function_exists('url')) {
    function url(string $path = ''): string
    {
        return BASE_URL . '/' . ltrim($path, '/');
    }
}

if (!function_exists('asset')) {
    function asset(string $path): string
    {
        return ASSETS_URL . '/' . ltrim($path, '/');
    }
}

if (!function_exists('uploadUrl')) {
    function uploadUrl(string $path, string $default = ''): string
    {
        if (empty($path)) {
            return $default ? ASSETS_URL . '/' . ltrim($default, '/') : '';
        }
        return UPLOAD_URL . '/' . ltrim($path, '/');
    }
}

if (!function_exists('previousUrl')) {
    function previousUrl(): string
    {
        return $_SERVER['HTTP_REFERER'] ?? BASE_URL . '/dashboard';
    }
}

// ─── Request ──────────────────────────────────────────────────────────────────

if (!function_exists('isAjax')) {
    function isAjax(): bool
    {
        return isset($_SERVER['HTTP_X_REQUESTED_WITH']) &&
               strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }
}

if (!function_exists('request')) {
    function request(string $key = null, mixed $default = null): mixed
    {
        if ($key === null) {
            return array_merge($_GET, $_POST);
        }
        return $_POST[$key] ?? $_GET[$key] ?? $default;
    }
}

if (!function_exists('method')) {
    function method(string $method): string
    {
        return '<input type="hidden" name="_method" value="' . strtoupper($method) . '">';
    }
}

// ─── Response ─────────────────────────────────────────────────────────────────

if (!function_exists('jsonResponse')) {
    function jsonResponse(mixed $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}

// ─── Security ─────────────────────────────────────────────────────────────────

if (!function_exists('e')) {
    /** HTML-escape a string */
    function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
}

if (!function_exists('clean')) {
    /** Strip tags and trim */
    function clean(string $value): string
    {
        return trim(strip_tags($value));
    }
}

if (!function_exists('sanitizeInput')) {
    function sanitizeInput(array $data): array
    {
        $result = [];
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $result[$key] = sanitizeInput($value);
            } else {
                $result[$key] = trim(htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'));
            }
        }
        return $result;
    }
}

if (!function_exists('csrfField')) {
    function csrfField(): string
    {
        return Csrf::field();
    }
}

if (!function_exists('csrfToken')) {
    function csrfToken(): string
    {
        return Csrf::token();
    }
}

// ─── Flash / Session ──────────────────────────────────────────────────────────

if (!function_exists('flash')) {
    function flash(string $type, string $message): void
    {
        Flash::$type($message);
    }
}

if (!function_exists('old')) {
    function old(string $key, mixed $default = ''): mixed
    {
        return Session::old($key) ?? $default;
    }
}

if (!function_exists('flashMessages')) {
    function flashMessages(): string
    {
        return Flash::render();
    }
}

if (!function_exists('validationError')) {
    function validationError(string $field): string
    {
        $errors = $_SESSION['_flash']['_validation_errors'] ?? [];
        if (isset($errors[$field])) {
            return '<div class="invalid-feedback d-block">' . e($errors[$field]) . '</div>';
        }
        return '';
    }
}

if (!function_exists('hasError')) {
    function hasError(string $field): string
    {
        $errors = $_SESSION['_flash']['_validation_errors'] ?? [];
        return isset($errors[$field]) ? 'is-invalid' : '';
    }
}

// ─── Date / Time ──────────────────────────────────────────────────────────────

if (!function_exists('formatDate')) {
    function formatDate(?string $date, string $format = 'd/m/Y'): string
    {
        if (empty($date)) {
            return '—';
        }
        $ts = strtotime($date);
        return $ts ? date($format, $ts) : '—';
    }
}

if (!function_exists('formatDateTime')) {
    function formatDateTime(?string $datetime, string $format = 'd/m/Y H:i'): string
    {
        return formatDate($datetime, $format);
    }
}

if (!function_exists('timeAgo')) {
    function timeAgo(string $datetime): string
    {
        $seconds = time() - strtotime($datetime);
        if ($seconds < 60)      return 'just now';
        if ($seconds < 3600)    return floor($seconds / 60) . ' minutes ago';
        if ($seconds < 86400)   return floor($seconds / 3600) . ' hours ago';
        if ($seconds < 604800)  return floor($seconds / 86400) . ' days ago';
        if ($seconds < 2592000) return floor($seconds / 604800) . ' weeks ago';
        if ($seconds < 31536000)return floor($seconds / 2592000) . ' months ago';
        return floor($seconds / 31536000) . ' years ago';
    }
}

if (!function_exists('calculateAge')) {
    function calculateAge(?string $dob): int
    {
        if (empty($dob)) {
            return 0;
        }
        return (int) date_diff(date_create($dob), date_create('today'))->y;
    }
}

// ─── String ───────────────────────────────────────────────────────────────────

if (!function_exists('generateReference')) {
    /**
     * Generate a unique reference number, e.g. PAT-20240101-0001
     */
    function generateReference(string $prefix = 'REF'): string
    {
        return strtoupper($prefix) . '-' . date('Ymd') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
    }
}

if (!function_exists('slugify')) {
    function slugify(string $text): string
    {
        $text = preg_replace('~[^\pL\d]+~u', '-', $text);
        $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
        $text = preg_replace('~[^-\w]+~', '', $text);
        $text = trim($text, '-');
        $text = preg_replace('~-+~', '-', $text);
        return strtolower($text ?: 'n-a');
    }
}

if (!function_exists('truncate')) {
    function truncate(string $text, int $length = 100, string $suffix = '...'): string
    {
        if (mb_strlen($text) <= $length) {
            return $text;
        }
        return mb_substr($text, 0, $length) . $suffix;
    }
}

if (!function_exists('initials')) {
    function initials(string $name): string
    {
        $words = explode(' ', trim($name));
        $ini   = '';
        foreach ($words as $word) {
            $ini .= strtoupper(mb_substr($word, 0, 1));
        }
        return substr($ini, 0, 2);
    }
}

if (!function_exists('maskEmail')) {
    function maskEmail(string $email): string
    {
        [$local, $domain] = explode('@', $email);
        $masked = substr($local, 0, 2) . str_repeat('*', max(0, strlen($local) - 2));
        return $masked . '@' . $domain;
    }
}

// ─── Numbers / Currency ───────────────────────────────────────────────────────

if (!function_exists('formatMoney')) {
    function formatMoney(float $amount, string $currency = 'RWF'): string
    {
        return $currency . ' ' . number_format($amount, 0, '.', ',');
    }
}

if (!function_exists('formatNumber')) {
    function formatNumber(float $number, int $decimals = 0): string
    {
        return number_format($number, $decimals, '.', ',');
    }
}

// ─── Status Badges ────────────────────────────────────────────────────────────

if (!function_exists('statusBadge')) {
    function statusBadge(string $status): string
    {
        $map = [
            'active'    => 'success',
            'inactive'  => 'secondary',
            'pending'   => 'warning',
            'approved'  => 'success',
            'rejected'  => 'danger',
            'cancelled' => 'secondary',
            'completed' => 'primary',
            'paid'      => 'success',
            'partial'   => 'warning',
            'no_show'   => 'dark',
        ];
        $color = $map[strtolower($status)] ?? 'secondary';
        $label = ucfirst(str_replace('_', ' ', $status));
        return "<span class=\"badge bg-{$color}\">{$label}</span>";
    }
}

// ─── Pagination ───────────────────────────────────────────────────────────────

if (!function_exists('paginationLinks')) {
    function paginationLinks(array $paginator, string $url = ''): string
    {
        $current  = (int) $paginator['current_page'];
        $last     = (int) $paginator['last_page'];
        $total    = (int) $paginator['total'];
        $from     = (int) $paginator['from'];
        $to       = (int) $paginator['to'];

        if ($last <= 1) {
            return '';
        }

        $base  = $url ?: strtok($_SERVER['REQUEST_URI'] ?? '/', '?');
        $query = $_GET;

        $html  = '<nav aria-label="Page navigation">';
        $html .= '<div class="d-flex justify-content-between align-items-center">';
        $html .= "<small class=\"text-muted\">Showing {$from}–{$to} of {$total} records</small>";
        $html .= '<ul class="pagination pagination-sm mb-0">';

        // Previous
        $prevDisabled = $current <= 1 ? ' disabled' : '';
        $prevPage     = max(1, $current - 1);
        $query['page'] = $prevPage;
        $html .= "<li class=\"page-item{$prevDisabled}\"><a class=\"page-link\" href=\"{$base}?" . http_build_query($query) . "\">«</a></li>";

        // Page numbers (window of 5)
        $start = max(1, $current - 2);
        $end   = min($last, $current + 2);

        if ($start > 1) {
            $query['page'] = 1;
            $html .= "<li class=\"page-item\"><a class=\"page-link\" href=\"{$base}?" . http_build_query($query) . "\">1</a></li>";
            if ($start > 2) {
                $html .= '<li class="page-item disabled"><span class="page-link">…</span></li>';
            }
        }

        for ($p = $start; $p <= $end; $p++) {
            $active = $p === $current ? ' active' : '';
            $query['page'] = $p;
            $html .= "<li class=\"page-item{$active}\"><a class=\"page-link\" href=\"{$base}?" . http_build_query($query) . "\">{$p}</a></li>";
        }

        if ($end < $last) {
            if ($end < $last - 1) {
                $html .= '<li class="page-item disabled"><span class="page-link">…</span></li>';
            }
            $query['page'] = $last;
            $html .= "<li class=\"page-item\"><a class=\"page-link\" href=\"{$base}?" . http_build_query($query) . "\">{$last}</a></li>";
        }

        // Next
        $nextDisabled = $current >= $last ? ' disabled' : '';
        $nextPage     = min($last, $current + 1);
        $query['page'] = $nextPage;
        $html .= "<li class=\"page-item{$nextDisabled}\"><a class=\"page-link\" href=\"{$base}?" . http_build_query($query) . "\">»</a></li>";

        $html .= '</ul></div></nav>';

        return $html;
    }
}

// ─── Auth ─────────────────────────────────────────────────────────────────────

if (!function_exists('auth')) {
    function auth(): ?array
    {
        return Session::getUser();
    }
}

if (!function_exists('authId')) {
    function authId(): ?int
    {
        return Session::getUserId();
    }
}

if (!function_exists('authRole')) {
    function authRole(): string
    {
        return Session::getUserRole();
    }
}

if (!function_exists('hasRole')) {
    function hasRole(string ...$roles): bool
    {
        return in_array(Session::getUserRole(), $roles);
    }
}

if (!function_exists('isAdmin')) {
    function isAdmin(): bool
    {
        return Session::getUserRole() === 'admin';
    }
}

// ─── Misc ─────────────────────────────────────────────────────────────────────

if (!function_exists('dd')) {
    function dd(mixed ...$vars): void
    {
        foreach ($vars as $v) {
            echo '<pre style="background:#1e1e1e;color:#d4d4d4;padding:20px;border-radius:6px;overflow:auto;font-size:13px;">';
            echo htmlspecialchars(print_r($v, true));
            echo '</pre>';
        }
        exit;
    }
}

if (!function_exists('dump')) {
    function dump(mixed ...$vars): void
    {
        foreach ($vars as $v) {
            echo '<pre style="background:#1e1e1e;color:#d4d4d4;padding:20px;border-radius:6px;overflow:auto;font-size:13px;">';
            echo htmlspecialchars(print_r($v, true));
            echo '</pre>';
        }
    }
}

if (!function_exists('generateToken')) {
    function generateToken(int $length = 64): string
    {
        return bin2hex(random_bytes($length / 2));
    }
}

if (!function_exists('hashPassword')) {
    function hashPassword(string $password): string
    {
        return password_hash($password, PASSWORD_BCRYPT, [
            'cost' => (int) env('BCRYPT_ROUNDS', 12),
        ]);
    }
}

if (!function_exists('verifyPassword')) {
    function verifyPassword(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }
}

if (!function_exists('isActive')) {
    /** Returns Bootstrap 'active' class if current URI matches */
    function isActive(string $path, string $exact = ''): string
    {
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        if ($exact) {
            return $uri === $exact ? 'active' : '';
        }
        return str_contains($uri, $path) ? 'active' : '';
    }
}

if (!function_exists('avatarUrl')) {
    function avatarUrl(?string $photo, string $name = 'U'): string
    {
        if ($photo && file_exists(UPLOAD_PATH . '/' . $photo)) {
            return UPLOAD_URL . '/' . $photo;
        }
        // Use local SVG placeholder (no external dependency)
        return ASSETS_URL . '/images/default-avatar.svg';
    }
}
