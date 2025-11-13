<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../helpers.php';
// Mailer removed; Google OAuth is the only login path.

final class AuthController {
	public static function loginPage(): void {
		if (is_logged_in()) { redirect('feed'); }
		require __DIR__ . '/../views/auth_login.php';
	}


	public static function logout(): void {
		$_SESSION = [];
		if (ini_get('session.use_cookies')) {
			$params = session_get_cookie_params();
			setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
		}
		session_destroy();
		redirect('login');
	}

// OTP flow removed
}

