<?php
/**
 * Base Controller
 * Shared functionality: view rendering, redirects, JSON responses, auth helpers
 */
abstract class BaseController
{
    protected array $viewData = [];

    public function __construct()
    {
        // Share common data with all views
        $this->viewData = [
            'currentUser' => Session::getUser(),
            'userRole'    => Session::getUserRole(),
            'userId'      => Session::getUserId(),
            'appName'     => APP_NAME,
            'baseUrl'     => BASE_URL,
            'assetsUrl'   => ASSETS_URL,
            'uploadUrl'   => UPLOAD_URL,
        ];
    }

    // ─── View Rendering ───────────────────────────────────────────────────────

    /**
     * Render a view file inside the main layout
     *
     * @param string $view      Relative path in views/ (e.g. 'patients/index')
     * @param array  $data      Variables to extract into the view
     * @param string $layout    Layout file in views/layouts/ (default: 'main')
     */
    protected function view(string $view, array $data = [], string $layout = 'main'): void
    {
        $data = array_merge($this->viewData, $data);

        // Make all data variables available in view
        extract($data, EXTR_SKIP);

        $viewFile   = VIEWS_PATH . '/' . str_replace('.', '/', $view) . '.php';
        $layoutFile = VIEWS_PATH . '/layouts/' . $layout . '.php';

        if (!file_exists($viewFile)) {
            throw new RuntimeException("View [{$view}] not found at: {$viewFile}");
        }

        // Buffer the view content
        ob_start();
        require $viewFile;
        $content = ob_get_clean();

        // Render inside layout (if exists)
        if ($layout && file_exists($layoutFile)) {
            require $layoutFile;
        } else {
            echo $content;
        }
    }

    /**
     * Render a view without a layout (partials, AJAX responses)
     */
    protected function partial(string $view, array $data = []): void
    {
        $data = array_merge($this->viewData, $data);
        extract($data, EXTR_SKIP);

        $viewFile = VIEWS_PATH . '/' . str_replace('.', '/', $view) . '.php';
        if (!file_exists($viewFile)) {
            throw new RuntimeException("Partial [{$view}] not found.");
        }

        require $viewFile;
    }

    // ─── Response Helpers ─────────────────────────────────────────────────────

    protected function json(mixed $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    protected function redirect(string $url): void
    {
        header('Location: ' . $url);
        exit;
    }

    protected function back(): void
    {
        $this->redirect($_SERVER['HTTP_REFERER'] ?? BASE_URL . '/dashboard');
    }

    // ─── Auth Helpers ─────────────────────────────────────────────────────────

    protected function auth(): ?array
    {
        return Session::getUser();
    }

    protected function authId(): ?int
    {
        return Session::getUserId();
    }

    protected function authRole(): string
    {
        return Session::getUserRole();
    }

    protected function hasRole(string ...$roles): bool
    {
        return in_array(Session::getUserRole(), $roles);
    }

    // ─── Request Helpers ──────────────────────────────────────────────────────

    protected function input(string $key, mixed $default = null): mixed
    {
        return $_POST[$key] ?? $_GET[$key] ?? $default;
    }

    protected function post(string $key, mixed $default = null): mixed
    {
        return $_POST[$key] ?? $default;
    }

    protected function get(string $key, mixed $default = null): mixed
    {
        return $_GET[$key] ?? $default;
    }

    protected function all(): array
    {
        return array_merge($_GET, $_POST);
    }

    protected function isPost(): bool
    {
        return $_SERVER['REQUEST_METHOD'] === 'POST';
    }

    protected function isAjax(): bool
    {
        return isset($_SERVER['HTTP_X_REQUESTED_WITH']) &&
               strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }

    protected function currentPage(): int
    {
        return max(1, (int) ($_GET['page'] ?? 1));
    }

    protected function perPage(): int
    {
        $requested = (int) ($_GET['per_page'] ?? DEFAULT_PER_PAGE);
        return in_array($requested, [10, 15, 25, 50, 100]) ? $requested : DEFAULT_PER_PAGE;
    }

    // ─── Validation Shorthand ─────────────────────────────────────────────────

    protected function validate(array $rules, array $messages = []): array
    {
        $v = Validator::make($this->all(), $rules, $messages);

        if ($v->fails()) {
            Session::flashInput($this->all());
            Session::flash('_validation_errors', $v->errors());
            Flash::error('Please correct the errors below.');

            if ($this->isAjax()) {
                $this->json(['errors' => $v->errors()], 422);
            }

            $this->back();
        }

        return $v->validated();
    }

    protected function validationErrors(): array
    {
        return Session::get('_flash')['_validation_errors'] ?? [];
    }
}
