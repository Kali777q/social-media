<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../helpers.php';

final class LiveController {
	public static function show(): void {
		require_auth();
		$pdo = db();
		// Active rooms for everyone to see
        $rooms = $pdo->query('SELECT r.id, r.title, r.owner_id, r.started_at, u.email FROM live_rooms r JOIN users u ON u.id = r.owner_id WHERE r.is_active = 1 ORDER BY r.started_at DESC LIMIT 50')->fetchAll();
		// Text messages (legacy live chat)
		$stmt = $pdo->query('SELECT l.id, l.user_id, l.body, l.created_at, u.email FROM live_messages l JOIN users u ON u.id = l.user_id ORDER BY l.id DESC LIMIT 50');
		$messages = $stmt->fetchAll();
		$partial = isset($_GET['partial']);
		if ($partial) {
			require __DIR__ . '/../views/live_messages.php';
			return;
		}
		require __DIR__ . '/../views/live.php';
	}

	public static function post(): void {
		require_auth();
		if (!verify_csrf($_POST['csrf'] ?? '')) { http_response_code(400); echo 'Invalid CSRF'; return; }
		$body = trim($_POST['body'] ?? '');
		if ($body === '' || mb_strlen($body) > 240) { redirect('live'); }
		$pdo = db();
		$stmt = $pdo->prepare('INSERT INTO live_messages (user_id, body, created_at) VALUES (?, ?, NOW())');
		$stmt->execute([current_user_id(), $body]);
		redirect('live');
	}

    public static function createRoom(): void {
        require_auth();
        if (!verify_csrf($_POST['csrf'] ?? '')) { http_response_code(400); echo 'Invalid CSRF'; return; }
        $title = trim($_POST['title'] ?? 'Live session');
        if ($title === '' || mb_strlen($title) > 120) { $title = 'Live session'; }
        $pdo = db();
        $pdo->prepare('INSERT INTO live_rooms (owner_id, title, is_active, started_at) VALUES (?, ?, 1, NOW())')->execute([current_user_id(), $title]);
        $roomId = (int)$pdo->lastInsertId();
        $pdo->prepare('INSERT IGNORE INTO live_participants (room_id, user_id, joined_at) VALUES (?, ?, NOW())')->execute([$roomId, current_user_id()]);
        redirect('live?room=' . $roomId);
    }

    public static function joinRoom(): void {
        require_auth();
        $roomId = (int)($_POST['room_id'] ?? 0);
        if ($roomId <= 0) { redirect('live'); }
        if (!verify_csrf($_POST['csrf'] ?? '')) { http_response_code(400); echo 'Invalid CSRF'; return; }
        $pdo = db();
        $pdo->prepare('INSERT IGNORE INTO live_participants (room_id, user_id, joined_at) VALUES (?, ?, NOW())')->execute([$roomId, current_user_id()]);
        redirect('live?room=' . $roomId);
    }

    public static function leaveRoom(): void {
        require_auth();
        $roomId = (int)($_POST['room_id'] ?? 0);
        if ($roomId <= 0) { redirect('live'); }
        if (!verify_csrf($_POST['csrf'] ?? '')) { http_response_code(400); echo 'Invalid CSRF'; return; }
        $pdo = db();
        $pdo->prepare('DELETE FROM live_participants WHERE room_id = ? AND user_id = ?')->execute([$roomId, current_user_id()]);
        // If owner leaves, end room
        $stmt = $pdo->prepare('SELECT owner_id FROM live_rooms WHERE id = ?');
        $stmt->execute([$roomId]);
        $ownerId = (int)($stmt->fetchColumn() ?: 0);
        if ($ownerId === current_user_id()) {
            $pdo->prepare('UPDATE live_rooms SET is_active = 0, ended_at = NOW() WHERE id = ?')->execute([$roomId]);
        }
        redirect('live');
    }

    public static function signal(): void {
        require_auth();
        $roomId = (int)($_POST['room_id'] ?? 0);
        $type = trim($_POST['type'] ?? '');
        $payload = trim($_POST['payload'] ?? '');
        if ($roomId <= 0 || $type === '' || $payload === '') { http_response_code(400); echo 'Bad request'; return; }
        if (!verify_csrf($_POST['csrf'] ?? '')) { http_response_code(400); echo 'Invalid CSRF'; return; }
        $pdo = db();
        $stmt = $pdo->prepare('INSERT INTO live_signals (room_id, from_user_id, to_user_id, type, payload, created_at) VALUES (?, ?, NULL, ?, ?, NOW())');
        $stmt->execute([$roomId, current_user_id(), $type, $payload]);
        header('Content-Type: application/json');
        echo json_encode(['ok' => true]);
    }

    public static function poll(): void {
        require_auth();
        $roomId = (int)($_GET['room_id'] ?? 0);
        $sinceId = (int)($_GET['since_id'] ?? 0);
        if ($roomId <= 0) { http_response_code(400); echo 'Bad request'; return; }
        $pdo = db();
        $stmt = $pdo->prepare('SELECT id, from_user_id, type, payload, created_at FROM live_signals WHERE room_id = ? AND id > ? ORDER BY id ASC LIMIT 200');
        $stmt->execute([$roomId, $sinceId]);
        header('Content-Type: application/json');
        $msgs = $stmt->fetchAll();
        // also include participants list for convenience
        $p = $pdo->prepare('SELECT user_id FROM live_participants WHERE room_id = ?');
        $p->execute([$roomId]);
        echo json_encode(['signals' => $msgs, 'participants' => $p->fetchAll()]);
    }
}

