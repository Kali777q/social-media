<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../helpers.php';

final class StoryController {
    public static function list(): void {
        require_auth();
        $pdo = db();
        $stmt = $pdo->prepare('SELECT s.id, s.user_id, s.media_path, s.media_type, s.caption, s.created_at, u.email FROM stories s JOIN users u ON u.id = s.user_id WHERE s.expires_at > NOW() ORDER BY s.created_at DESC LIMIT 100');
        $stmt->execute();
        header('Content-Type: application/json');
        echo json_encode($stmt->fetchAll());
    }

    public static function create(): void {
        require_auth();
        if (!verify_csrf($_POST['csrf'] ?? '')) { http_response_code(400); echo 'Invalid CSRF'; return; }
        if (!isset($_FILES['media']) || $_FILES['media']['error'] !== UPLOAD_ERR_OK) { $_SESSION['flash'] = 'Select a story media'; redirect('feed'); }
        ensure_upload_dir();
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $_FILES['media']['tmp_name']) ?: '';
        finfo_close($finfo);
        $allowed = json_decode(ALLOWED_MEDIA_TYPES, true);
        if (!in_array($mime, $allowed, true)) { $_SESSION['flash'] = 'Unsupported media'; redirect('feed'); }
        $extMap = [ 'image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','video/mp4'=>'mp4','video/webm'=>'webm','video/ogg'=>'ogv'];
        $ext = $extMap[$mime] ?? 'bin';
        $filename = 'story_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $dest = rtrim(UPLOAD_DIR, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $filename;
        if (!move_uploaded_file($_FILES['media']['tmp_name'], $dest)) { $_SESSION['flash'] = 'Upload failed'; redirect('feed'); }
        $caption = trim($_POST['caption'] ?? '');
        $pdo = db();
        $stmt = $pdo->prepare('INSERT INTO stories (user_id, media_path, media_type, caption, created_at, expires_at) VALUES (?, ?, ?, ?, NOW(), DATE_ADD(NOW(), INTERVAL 24 HOUR))');
        $stmt->execute([current_user_id(), $filename, $mime, $caption]);
        redirect('feed');
    }
}


