<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../helpers.php';

final class FeedController {
    private static function hasColumn(PDO $pdo, string $table, string $column): bool {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?');
        $stmt->execute([DB_NAME, $table, $column]);
        return (bool)$stmt->fetchColumn();
    }
	public static function show(): void {
		require_auth();
		$pdo = db();
		$tab = $_GET['tab'] ?? 'all';
		$hasUsername = self::hasColumn($pdo, 'users', 'username');
		$selectUser = 'u.email, u.avatar_path' . ($hasUsername ? ', u.username' : '');
		if ($tab === 'following') {
			$stmt = $pdo->prepare("SELECT p.id, p.user_id, p.caption, p.image_path, p.created_at, $selectUser FROM posts p JOIN users u ON u.id = p.user_id WHERE p.user_id IN (SELECT followee_id FROM follows WHERE follower_id = ?) ORDER BY p.id DESC LIMIT 100");
			$stmt->execute([current_user_id()]);
		} else {
			$stmt = $pdo->prepare("SELECT p.id, p.user_id, p.caption, p.image_path, p.created_at, $selectUser FROM posts p JOIN users u ON u.id = p.user_id ORDER BY p.id DESC LIMIT 100");
			$stmt->execute();
		}
		$posts = $stmt->fetchAll();
		// hydrate likes and comments
		$userId = current_user_id();
		foreach ($posts as &$post) {
			$s = $pdo->prepare('SELECT COUNT(*) AS c FROM likes WHERE post_id = ?');
			$s->execute([$post['id']]);
			$post['like_count'] = (int)$s->fetch()['c'];
			$s = $pdo->prepare('SELECT 1 FROM likes WHERE post_id = ? AND user_id = ?');
			$s->execute([$post['id'], $userId]);
			$post['liked_by_me'] = (bool)$s->fetchColumn();
			$s = $pdo->prepare('SELECT c.id, c.user_id, c.body, c.created_at, u.email, u.avatar_path FROM comments c JOIN users u ON u.id = c.user_id WHERE c.post_id = ? ORDER BY c.id ASC LIMIT 20');
			$s->execute([$post['id']]);
			$post['comments'] = $s->fetchAll();
			// following state
			$s = $pdo->prepare('SELECT 1 FROM follows WHERE follower_id = ? AND followee_id = ?');
			$s->execute([$userId, $post['user_id']]);
			$post['following'] = (bool)$s->fetchColumn();
		}
		require __DIR__ . '/../views/feed.php';
	}

	public static function createPost(): void {
		require_auth();
		if (!verify_csrf($_POST['csrf'] ?? '')) { http_response_code(400); echo 'Invalid CSRF'; return; }
		ensure_upload_dir();
		if (!isset($_FILES['media']) || $_FILES['media']['error'] !== UPLOAD_ERR_OK) {
			$_SESSION['flash'] = 'Please select a media file.';
			redirect('feed');
		}
		$caption = trim($_POST['caption'] ?? '');
		$finfo = finfo_open(FILEINFO_MIME_TYPE);
		$mime = finfo_file($finfo, $_FILES['media']['tmp_name']) ?: '';
		finfo_close($finfo);
		$allowed = json_decode(ALLOWED_MEDIA_TYPES, true);
		if (!in_array($mime, $allowed, true)) { $_SESSION['flash'] = 'Unsupported media type.'; redirect('feed'); }
		$maxBytes = MAX_UPLOAD_SIZE_MB * 1024 * 1024;
		if ($_FILES['media']['size'] > $maxBytes) { $_SESSION['flash'] = 'File too large.'; redirect('feed'); }
		$extMap = [
			'image/jpeg' => 'jpg',
			'image/png' => 'png',
			'image/webp' => 'webp',
			'video/mp4' => 'mp4',
			'video/webm' => 'webm',
			'video/ogg' => 'ogv',
		];
		$ext = $extMap[$mime] ?? 'bin';
		$filename = date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
		$dest = rtrim(UPLOAD_DIR, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $filename;
		if (!move_uploaded_file($_FILES['media']['tmp_name'], $dest)) {
			$_SESSION['flash'] = 'Failed to upload file.';
			redirect('feed');
		}
		$pdo = db();
		$stmt = $pdo->prepare('INSERT INTO posts (user_id, caption, image_path, created_at) VALUES (?, ?, ?, NOW())');
		$stmt->execute([current_user_id(), $caption, $filename]);
		redirect('feed');
	}

	public static function deletePost(): void {
		require_auth();
		if (!verify_csrf($_POST['csrf'] ?? '')) { http_response_code(400); echo 'Invalid CSRF'; return; }
		$id = (int)($_POST['id'] ?? 0);
		$pdo = db();
		$stmt = $pdo->prepare('SELECT image_path FROM posts WHERE id = ? AND user_id = ?');
		$stmt->execute([$id, current_user_id()]);
		$row = $stmt->fetch();
		if ($row) {
			$pdo->prepare('DELETE FROM posts WHERE id = ?')->execute([$id]);
			$path = rtrim(UPLOAD_DIR, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $row['image_path'];
			if (is_file($path)) { @unlink($path); }
		}
		redirect('feed');
	}

	public static function view(): void {
		require_auth();
		$id = (int)($_GET['id'] ?? 0);
		if ($id <= 0) { http_response_code(400); echo 'bad id'; return; }
		$pdo = db();
		if (!self::hasColumn($pdo, 'posts', 'views')) { echo 'noop'; return; }
		$pdo->prepare('UPDATE posts SET views = views + 1 WHERE id = ?')->execute([$id]);
		header('Content-Type: application/json'); echo json_encode(['ok'=>true]);
	}
}

