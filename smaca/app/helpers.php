<?php
function base_url(string $path = ''): string {
	$base = rtrim(APP_BASE_URL, '/');
	$path = ltrim($path, '/');
	return $base . ($path ? '/' . $path : '/');
}

function redirect(string $path): void {
	header('Location: ' . base_url($path));
	exit;
}

function is_logged_in(): bool {
	return isset($_SESSION['user_id']);
}

function require_auth(): void {
	if (!is_logged_in()) {
		redirect('login');
	}
}

function current_user_id(): ?int {
	return $_SESSION['user_id'] ?? null;
}

function csrf_token(): string {
	if (empty($_SESSION['csrf_token'])) {
		$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
	}
	return $_SESSION['csrf_token'];
}

function verify_csrf(string $token): bool {
	return hash_equals($_SESSION['csrf_token'] ?? '', $token);
}

function e(string $value): string {
	return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function ensure_upload_dir(): void {
	if (!is_dir(UPLOAD_DIR)) {
		mkdir(UPLOAD_DIR, 0755, true);
	}
}

function gravatar_url(string $email, int $size = 64): string {
    $hash = md5(strtolower(trim($email)));
    return 'https://www.gravatar.com/avatar/' . $hash . '?s=' . $size . '&d=identicon';
}

function avatar_url(?string $avatarPath, string $email, int $size = 64): string {
    if (!empty($avatarPath)) {
        return base_url('uploads/' . ltrim($avatarPath, '/'));
    }
    return gravatar_url($email, $size);
}

