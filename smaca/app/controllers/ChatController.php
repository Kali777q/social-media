<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../helpers.php';

final class ChatController {
    private static function hasColumn(PDO $pdo, string $table, string $column): bool {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?');
        $stmt->execute([DB_NAME, $table, $column]);
        return (bool)$stmt->fetchColumn();
    }
    public static function conversations(): void {
        require_auth();
        $pdo = db();
        $me = current_user_id();
        $hasRead = self::hasColumn($pdo, 'messages', 'read_at');
        $hasAttach = self::hasColumn($pdo, 'messages', 'attachment_type');
        $sql = 'SELECT u.id, u.email, u.avatar_path,
            (SELECT m.body FROM messages m WHERE (m.sender_id = u.id AND m.receiver_id = ?) OR (m.sender_id = ? AND m.receiver_id = u.id) ORDER BY m.id DESC LIMIT 1) AS last_body,';
        if ($hasAttach) {
            $sql .= ' (SELECT m.attachment_type FROM messages m WHERE (m.sender_id = u.id AND m.receiver_id = ?) OR (m.sender_id = ? AND m.receiver_id = u.id) ORDER BY m.id DESC LIMIT 1) AS last_attachment_type,';
        } else {
            $sql .= ' NULL AS last_attachment_type,';
        }
        $sql .= ' (SELECT m.created_at FROM messages m WHERE (m.sender_id = u.id AND m.receiver_id = ?) OR (m.sender_id = ? AND m.receiver_id = u.id) ORDER BY m.id DESC LIMIT 1) AS last_created_at,';
        if ($hasRead) {
            $sql .= ' (SELECT COUNT(*) FROM messages m WHERE m.sender_id = u.id AND m.receiver_id = ? AND m.read_at IS NULL) AS unread_count ';
        } else {
            $sql .= ' NULL AS unread_count ';
        }
        $sql .= ' FROM users u WHERE u.id IN (
              SELECT DISTINCT CASE WHEN sender_id = ? THEN receiver_id ELSE sender_id END AS peer
              FROM messages WHERE sender_id = ? OR receiver_id = ?
            ) ORDER BY last_created_at DESC, u.id DESC LIMIT 100';
        $params = [$me,$me];
        if ($hasAttach) { $params[] = $me; $params[] = $me; }
        $params[] = $me; $params[] = $me; // for last_created_at
        if ($hasRead) { $params[] = $me; }
        $params[] = $me; $params[] = $me; $params[] = $me; // IN list
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        header('Content-Type: application/json');
        echo json_encode($stmt->fetchAll());
    }
    public static function list(): void {
        require_auth();
        $peerId = (int)($_GET['peer'] ?? 0);
        if ($peerId <= 0) { http_response_code(400); echo 'Missing peer'; return; }
        $pdo = db();
        $since = (int)($_GET['since'] ?? 0);
        $hasAttach = self::hasColumn($pdo, 'messages', 'attachment_path');
        if ($hasAttach) {
            $sql = 'SELECT m.id, m.sender_id, m.receiver_id, m.body, m.attachment_path, m.attachment_type, m.created_at FROM messages m WHERE ((m.sender_id = ? AND m.receiver_id = ?) OR (m.sender_id = ? AND m.receiver_id = ?))';
        } else {
            $sql = 'SELECT m.id, m.sender_id, m.receiver_id, m.body, m.created_at FROM messages m WHERE ((m.sender_id = ? AND m.receiver_id = ?) OR (m.sender_id = ? AND m.receiver_id = ?))';
        }
        $params = [current_user_id(), $peerId, $peerId, current_user_id()];
        if ($since > 0) { $sql .= ' AND m.id > ?'; $params[] = $since; }
        $sql .= ' ORDER BY m.id ASC LIMIT 200';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        header('Content-Type: application/json');
        echo json_encode($stmt->fetchAll());
    }

    public static function send(): void {
        require_auth();
        if (!verify_csrf($_POST['csrf'] ?? '')) { http_response_code(400); echo 'Invalid CSRF'; return; }
        $peerId = (int)($_POST['peer'] ?? 0);
        $body = trim($_POST['body'] ?? '');
        if ($peerId <= 0) { redirect('profile'); }
        if ($body === '' && empty($_FILES['attachment'])) { redirect('profile'); }
        $len = function_exists('mb_strlen') ? mb_strlen($body) : strlen($body);
        if ($len > 1000) { $_SESSION['flash'] = 'Message too long'; redirect('profile'); }
        $pdo = db();
        $hasAttach = self::hasColumn($pdo, 'messages', 'attachment_path');
        $attachmentPath = null; $attachmentType = null;
        if ($hasAttach && isset($_FILES['attachment']) && $_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
            ensure_upload_dir();
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $_FILES['attachment']['tmp_name']) ?: '';
            finfo_close($finfo);
            $allowed = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
            if (isset($allowed[$mime])) {
                $ext = $allowed[$mime];
                $filename = 'msg_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                $dest = rtrim(UPLOAD_DIR, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $filename;
                if (move_uploaded_file($_FILES['attachment']['tmp_name'], $dest)) {
                    $attachmentPath = $filename;
                    $attachmentType = $mime;
                }
            }
        }
        if ($hasAttach) {
            $stmt = $pdo->prepare('INSERT INTO messages (sender_id, receiver_id, body, attachment_path, attachment_type, created_at) VALUES (?, ?, ?, ?, ?, NOW())');
            $stmt->execute([current_user_id(), $peerId, $body, $attachmentPath, $attachmentType]);
        } else {
            $stmt = $pdo->prepare('INSERT INTO messages (sender_id, receiver_id, body, created_at) VALUES (?, ?, ?, NOW())');
            $stmt->execute([current_user_id(), $peerId, $body]);
        }
        if (strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch') {
            header('Content-Type: application/json'); echo json_encode(['ok' => true]); return;
        }
        redirect('profile');
    }

    public static function markRead(): void {
        require_auth();
        if (!verify_csrf($_POST['csrf'] ?? '')) { http_response_code(400); echo 'Invalid CSRF'; return; }
        $peerId = (int)($_POST['peer'] ?? 0);
        if ($peerId <= 0) { http_response_code(400); echo 'Missing peer'; return; }
        $pdo = db();
        if (self::hasColumn($pdo, 'messages', 'read_at')) {
            $stmt = $pdo->prepare('UPDATE messages SET read_at = NOW() WHERE sender_id = ? AND receiver_id = ? AND read_at IS NULL');
            $stmt->execute([$peerId, current_user_id()]);
        }
        header('Content-Type: application/json'); echo json_encode(['ok'=>true]);
    }

    public static function stream(): void {
        require_auth();
        // SSE headers
        header('Content-Type: text/event-stream');
        header('Cache-Control: no-cache');
        header('Connection: keep-alive');
        @ini_set('output_buffering', 'off');
        @ini_set('zlib.output_compression', '0');
        @ob_implicit_flush(true);
        echo ":ok\n\n"; // comment line to open stream
        $pdo = db();
        $peerId = (int)($_GET['peer'] ?? 0);
        if ($peerId <= 0) { echo "event: error\n" . 'data: ' . json_encode(['error'=>'Missing peer']) . "\n\n"; return; }
        $since = (int)($_GET['since'] ?? 0);
        $me = current_user_id();
        // If no since provided, start from latest id to avoid dumping history
        if ($since === 0) {
            $stmt = $pdo->prepare('SELECT IFNULL(MAX(id),0) FROM messages WHERE (sender_id=? AND receiver_id=?) OR (sender_id=? AND receiver_id=?)');
            $stmt->execute([$me,$peerId,$peerId,$me]);
            $since = (int)$stmt->fetchColumn();
        }
        $loops = 30; // ~30s
        while ($loops-- > 0) {
            $stmt = $pdo->prepare('SELECT id, sender_id, receiver_id, body, created_at FROM messages WHERE id > ? AND ((sender_id=? AND receiver_id=?) OR (sender_id=? AND receiver_id=?)) ORDER BY id ASC');
            $stmt->execute([$since, $me, $peerId, $peerId, $me]);
            $rows = $stmt->fetchAll();
            if ($rows) {
                $since = (int)end($rows)['id'];
                echo 'data: ' . json_encode(['messages'=>$rows,'since'=>$since]) . "\n\n";
            } else {
                // heartbeat
                echo ":hb\n\n";
            }
            if (function_exists('fastcgi_finish_request')) { @flush(); } else { @ob_flush(); @flush(); }
            sleep(1);
        }
    }
}


