<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../helpers.php';

final class NotificationController {
    public static function index(): void {
        require_auth();
        $pdo = db();
        $stmt = $pdo->prepare('SELECT n.id, n.type, n.ref_id, n.created_at, n.is_read, u.email AS actor_email FROM notifications n JOIN users u ON u.id = n.actor_id WHERE n.user_id = ? ORDER BY n.id DESC LIMIT 100');
        $stmt->execute([current_user_id()]);
        $items = $stmt->fetchAll();
        require __DIR__ . '/../views/notifications.php';
    }

    public static function markRead(): void {
        require_auth();
        if (!verify_csrf($_POST['csrf'] ?? '')) { http_response_code(400); echo 'Invalid CSRF'; return; }
        $pdo = db();
        $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?')->execute([current_user_id()]);
        redirect('notifications');
    }
}


