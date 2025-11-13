<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../helpers.php';

final class ProfileController {
    private static function hasColumn(PDO $pdo, string $table, string $column): bool {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?');
        $stmt->execute([DB_NAME, $table, $column]);
        return (bool)$stmt->fetchColumn();
    }
    public static function show(): void {
        require_auth();
        $pdo = db();
        $viewUser = null;
        $usernameParam = trim($_GET['u'] ?? '');
        if ($usernameParam !== '' && self::hasColumn($pdo, 'users', 'username')) {
            $s = $pdo->prepare('SELECT id, email, created_at, avatar_path, username, bio FROM users WHERE username = ?');
            $s->execute([$usernameParam]);
            $viewUser = $s->fetch();
        }
        if (!$viewUser) {
            $viewId = (int)($_GET['id'] ?? current_user_id());
            if ($viewId <= 0) { $viewId = current_user_id(); }
            $select = 'id, email, created_at, avatar_path';
            if (self::hasColumn($pdo, 'users', 'username')) { $select .= ', username'; }
            if (self::hasColumn($pdo, 'users', 'bio')) { $select .= ', bio'; }
            $stmt = $pdo->prepare("SELECT $select FROM users WHERE id = ?");
            $stmt->execute([$viewId]);
            $viewUser = $stmt->fetch();
        }
        $user = $viewUser ?: [];
        $viewId = (int)($user['id'] ?? 0);
        $stmt = $pdo->prepare('SELECT COUNT(*) AS c FROM posts WHERE user_id = ?');
        $stmt->execute([$viewId]);
        $count = (int)$stmt->fetch()['c'];
        // Follows stats
        $s = $pdo->prepare('SELECT COUNT(*) FROM follows WHERE followee_id = ?');
        $s->execute([$viewId]);
        $followers = (int)$s->fetchColumn();
        $s = $pdo->prepare('SELECT COUNT(*) FROM follows WHERE follower_id = ?');
        $s->execute([$viewId]);
        $following = (int)$s->fetchColumn();
        // following state from me to viewed user
        $isFollowing = false;
        if ($viewId !== current_user_id()) {
            $s = $pdo->prepare('SELECT 1 FROM follows WHERE follower_id = ? AND followee_id = ?');
            $s->execute([current_user_id(), $viewId]);
            $isFollowing = (bool)$s->fetchColumn();
        }
        // Load posts list (with optional views column)
        $hasViews = self::hasColumn($pdo, 'posts', 'views');
        $selectPosts = 'id, image_path, created_at' . ($hasViews ? ', views' : '');
        $ps = $pdo->prepare("SELECT $selectPosts FROM posts WHERE user_id = ? ORDER BY id DESC LIMIT 30");
        $ps->execute([$viewId]);
        $myPosts = $ps->fetchAll();
        require __DIR__ . '/../views/profile.php';
    }

    public static function updateProfile(): void {
        require_auth();
        if (!verify_csrf($_POST['csrf'] ?? '')) { http_response_code(400); echo 'Invalid CSRF'; return; }
        $pdo = db();
        $fields = [];
        $params = [];
        if (self::hasColumn($pdo, 'users', 'username') && isset($_POST['username'])) {
            $u = trim($_POST['username']);
            if ($u !== '') { $fields[] = 'username = ?'; $params[] = $u; }
        }
        if (self::hasColumn($pdo, 'users', 'bio') && isset($_POST['bio'])) {
            $b = trim($_POST['bio']);
            $fields[] = 'bio = ?'; $params[] = $b;
        }
        if ($fields) {
            $sql = 'UPDATE users SET ' . implode(', ', $fields) . ' WHERE id = ?';
            $params[] = current_user_id();
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $_SESSION['flash'] = 'Profile updated';
        }
        redirect('profile');
    }

    public static function uploadAvatar(): void {
        require_auth();
        if (!verify_csrf($_POST['csrf'] ?? '')) { http_response_code(400); echo 'Invalid CSRF'; return; }
        if (!isset($_FILES['avatar']) || $_FILES['avatar']['error'] !== UPLOAD_ERR_OK) { $_SESSION['flash'] = 'Select an image'; redirect('profile'); }
        ensure_upload_dir();
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $_FILES['avatar']['tmp_name']) ?: '';
        finfo_close($finfo);
        $allowed = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
        if (!isset($allowed[$mime])) { $_SESSION['flash'] = 'Unsupported image'; redirect('profile'); }
        $ext = $allowed[$mime];
        $filename = 'avatar_' . (int)current_user_id() . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $dest = rtrim(UPLOAD_DIR, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $filename;
        if (!move_uploaded_file($_FILES['avatar']['tmp_name'], $dest)) { $_SESSION['flash'] = 'Upload failed'; redirect('profile'); }
        $pdo = db();
        $pdo->prepare('UPDATE users SET avatar_path = ? WHERE id = ?')->execute([$filename, current_user_id()]);
        $_SESSION['flash'] = 'Profile picture updated';
        redirect('profile');
    }
}
