<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../helpers.php';

final class InteractController {
    public static function follow(): void {
        require_auth();
        if (!verify_csrf($_POST['csrf'] ?? '')) { http_response_code(400); echo 'Invalid CSRF'; return; }
        $targetId = (int)($_POST['user_id'] ?? 0);
        if ($targetId <= 0 || $targetId === current_user_id()) { redirect('profile'); }
        $pdo = db();
        $stmt = $pdo->prepare('INSERT IGNORE INTO follows (follower_id, followee_id, created_at) VALUES (?, ?, NOW())');
        $stmt->execute([current_user_id(), $targetId]);
		// notify user
		$pdo->prepare('INSERT INTO notifications (user_id, actor_id, type, ref_id, created_at) VALUES (?, ?, "follow", ?, NOW())')
			->execute([$targetId, current_user_id(), $targetId]);
        redirect('profile');
    }

    public static function unfollow(): void {
        require_auth();
        if (!verify_csrf($_POST['csrf'] ?? '')) { http_response_code(400); echo 'Invalid CSRF'; return; }
        $targetId = (int)($_POST['user_id'] ?? 0);
        if ($targetId <= 0 || $targetId === current_user_id()) { redirect('profile'); }
        $pdo = db();
        $stmt = $pdo->prepare('DELETE FROM follows WHERE follower_id = ? AND followee_id = ?');
        $stmt->execute([current_user_id(), $targetId]);
        redirect('profile');
    }
	public static function like(): void {
		require_auth();
		if (!verify_csrf($_POST['csrf'] ?? '')) { http_response_code(400); echo 'Invalid CSRF'; return; }
		$postId = (int)($_POST['post_id'] ?? 0);
		$pdo = db();
		$stmt = $pdo->prepare('INSERT IGNORE INTO likes (post_id, user_id, created_at) VALUES (?, ?, NOW())');
		$stmt->execute([$postId, current_user_id()]);
		// notify post owner
		$u = $pdo->prepare('SELECT user_id FROM posts WHERE id = ?');
		$u->execute([$postId]);
		$ownerId = (int)($u->fetchColumn() ?: 0);
		if ($ownerId && $ownerId !== current_user_id()) {
			$pdo->prepare('INSERT INTO notifications (user_id, actor_id, type, ref_id, created_at) VALUES (?, ?, "like", ?, NOW())')
				->execute([$ownerId, current_user_id(), $postId]);
		}
		redirect('feed');
	}

	public static function unlike(): void {
		require_auth();
		if (!verify_csrf($_POST['csrf'] ?? '')) { http_response_code(400); echo 'Invalid CSRF'; return; }
		$postId = (int)($_POST['post_id'] ?? 0);
		$pdo = db();
		$stmt = $pdo->prepare('DELETE FROM likes WHERE post_id = ? AND user_id = ?');
		$stmt->execute([$postId, current_user_id()]);
		redirect('feed');
	}

	public static function comment(): void {
		require_auth();
		if (!verify_csrf($_POST['csrf'] ?? '')) { http_response_code(400); echo 'Invalid CSRF'; return; }
		$postId = (int)($_POST['post_id'] ?? 0);
		$body = trim($_POST['body'] ?? '');
		if ($body === '') { redirect('feed'); }
		if (mb_strlen($body) > 500) { $_SESSION['flash'] = 'Comment too long'; redirect('feed'); }
		$pdo = db();
		$stmt = $pdo->prepare('INSERT INTO comments (post_id, user_id, body, created_at) VALUES (?, ?, ?, NOW())');
		$stmt->execute([$postId, current_user_id(), $body]);
		// notify post owner
		$u = $pdo->prepare('SELECT user_id FROM posts WHERE id = ?');
		$u->execute([$postId]);
		$ownerId = (int)($u->fetchColumn() ?: 0);
		if ($ownerId && $ownerId !== current_user_id()) {
			$pdo->prepare('INSERT INTO notifications (user_id, actor_id, type, ref_id, created_at) VALUES (?, ?, "comment", ?, NOW())')
				->execute([$ownerId, current_user_id(), $postId]);
		}
		redirect('feed');
	}

	public static function deleteComment(): void {
		require_auth();
		if (!verify_csrf($_POST['csrf'] ?? '')) { http_response_code(400); echo 'Invalid CSRF'; return; }
		$id = (int)($_POST['id'] ?? 0);
		$pdo = db();
		// Allow deletion if author of comment or owner of post
		$stmt = $pdo->prepare('SELECT c.post_id, c.user_id, p.user_id AS post_owner FROM comments c JOIN posts p ON p.id = c.post_id WHERE c.id = ?');
		$stmt->execute([$id]);
		$row = $stmt->fetch();
		if ($row && ((int)$row['user_id'] === current_user_id() || (int)$row['post_owner'] === current_user_id())) {
			$pdo->prepare('DELETE FROM comments WHERE id = ?')->execute([$id]);
		}
		redirect('feed');
	}
}

