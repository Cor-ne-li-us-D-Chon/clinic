<?php
/**
 * Notification Controller
 */
class NotificationController extends BaseController
{
    public function index(): void
    {
        $page   = $this->currentPage();
        $perPage = 20;
        $offset  = ($page - 1) * $perPage;
        $userId  = $this->authId();

        $notifications = Database::select(
            "SELECT * FROM notifications WHERE user_id = ?
             ORDER BY created_at DESC LIMIT ? OFFSET ?",
            [$userId, $perPage, $offset]
        );

        $total = (int)(Database::selectOne(
            "SELECT COUNT(*) AS cnt FROM notifications WHERE user_id = ?",
            [$userId]
        )['cnt'] ?? 0);

        $this->view('profile.notifications', [
            'pageTitle'     => 'Notifications',
            'breadcrumb'    => ['Notifications' => false],
            'notifications' => $notifications,
            'paginator'     => [
                'data'         => $notifications,
                'total'        => $total,
                'per_page'     => $perPage,
                'current_page' => $page,
                'last_page'    => max(1, (int) ceil($total / $perPage)),
                'from'         => $total > 0 ? $offset + 1 : 0,
                'to'           => min($offset + $perPage, $total),
            ],
        ]);
    }

    public function markRead(string $id): void
    {
        Csrf::validate();
        Database::update(
            "UPDATE notifications SET is_read = 1, read_at = NOW()
             WHERE id = ? AND user_id = ?",
            [(int)$id, $this->authId()]
        );

        if ($this->isAjax()) {
            $this->json(['success' => true]);
            return;
        }
        $this->back();
    }

    public function readAll(): void
    {
        Csrf::validate();
        Database::update(
            "UPDATE notifications SET is_read = 1, read_at = NOW() WHERE user_id = ?",
            [$this->authId()]
        );

        Flash::success('All notifications marked as read.');
        $this->redirect(url('notifications'));
    }

    /**
     * Static helper: create a notification for a user
     */
    public static function create(
        int $userId,
        string $type,
        string $title,
        string $message,
        string $link = '',
        string $icon = 'bell'
    ): void {
        try {
            Database::insert(
                "INSERT INTO notifications (user_id, type, title, message, icon, link, is_read, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, 0, NOW())",
                [$userId, $type, $title, $message, $icon, $link]
            );
        } catch (Throwable $e) {
            Logger::error('Notification create failed: ' . $e->getMessage());
        }
    }
}
