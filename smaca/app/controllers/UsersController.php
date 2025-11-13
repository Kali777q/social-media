<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../helpers.php';

final class UsersController {
    public static function discover(): void {
        require_auth();
        $q = trim($_GET['q'] ?? '');
        $pdo = db();
        if ($q !== '') {
            $stmt = $pdo->prepare('SELECT id, email FROM users WHERE email LIKE ? ORDER BY id DESC LIMIT 50');
            $stmt->execute(['%' . $q . '%']);
        } else {
            $stmt = $pdo->query('SELECT id, email FROM users ORDER BY id DESC LIMIT 50');
        }
        $users = $stmt->fetchAll();
        // mark following state
        foreach ($users as &$u) {
            $s = $pdo->prepare('SELECT 1 FROM follows WHERE follower_id = ? AND followee_id = ?');
            $s->execute([current_user_id(), $u['id']]);
            $u['following'] = (bool)$s->fetchColumn();
        }
        require __DIR__ . '/../views/discover.php';
    }

    public static function search(): void {
        require_auth();
        $q = trim($_GET['q'] ?? '');
        if ($q === '') { header('Content-Type: application/json'); echo json_encode([]); return; }
        $pdo = db();
        $stmt = $pdo->prepare('SELECT id, email, avatar_path FROM users WHERE email LIKE ? ORDER BY id DESC LIMIT 10');
        $stmt->execute(['%' . $q . '%']);
        header('Content-Type: application/json');
        echo json_encode($stmt->fetchAll());
    }
}


