<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../helpers.php';

final class GoogleAuthController {
	public static function start(): void {
		$clientId = GOOGLE_CLIENT_ID;
		$redirectUri = GOOGLE_REDIRECT_URI;
		if ($clientId === '' || $redirectUri === '') {
			$_SESSION['flash'] = 'Google Sign-In not configured.';
			redirect('login');
		}
		$state = bin2hex(random_bytes(16));
		$_SESSION['google_oauth_state'] = $state;
		$params = [
			'client_id' => $clientId,
			'redirect_uri' => $redirectUri,
			'response_type' => 'code',
			'scope' => 'openid email profile',
			'state' => $state,
			'access_type' => 'online',
			'include_granted_scopes' => 'true',
		];
		$url = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params);
		header('Location: ' . $url);
		exit;
	}

	public static function callback(): void {
		$code = $_GET['code'] ?? '';
		$state = $_GET['state'] ?? '';
		if (!$code || !$state || !hash_equals($_SESSION['google_oauth_state'] ?? '', $state)) {
			$_SESSION['flash'] = 'Invalid Google auth response.';
			redirect('login');
		}
		unset($_SESSION['google_oauth_state']);
		$token = self::exchangeCodeForToken($code);
		if (!$token) { $_SESSION['flash'] = 'Failed to sign in with Google.'; redirect('login'); }
		$userinfo = self::fetchUserInfo($token);
		if (!$userinfo || empty($userinfo['email'])) { $_SESSION['flash'] = 'Google profile missing email.'; redirect('login'); }
		$email = strtolower(trim($userinfo['email']));
		$pdo = db();
		$stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
		$stmt->execute([$email]);
		$row = $stmt->fetch();
		if (!$row) {
			$pdo->prepare('INSERT INTO users (email, created_at) VALUES (?, NOW())')->execute([$email]);
			$userId = (int)$pdo->lastInsertId();
		} else {
			$userId = (int)$row['id'];
		}
		$_SESSION = [
			'session_regenerated' => true,
			'user_id' => $userId,
			'csrf_token' => bin2hex(random_bytes(32)),
		];
		if (ini_get('session.use_cookies')) { session_regenerate_id(true); }
		redirect('feed');
	}

	private static function exchangeCodeForToken(string $code): ?string {
		$payload = [
			'code' => $code,
			'client_id' => GOOGLE_CLIENT_ID,
			'client_secret' => GOOGLE_CLIENT_SECRET,
			'redirect_uri' => GOOGLE_REDIRECT_URI,
			'grant_type' => 'authorization_code',
		];
		$ch = curl_init('https://oauth2.googleapis.com/token');
		curl_setopt_array($ch, [
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_POST => true,
			CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
			CURLOPT_POSTFIELDS => http_build_query($payload),
			CURLOPT_TIMEOUT => 20,
		]);
		$res = curl_exec($ch);
		$err = curl_error($ch);
		curl_close($ch);
		if ($err || !$res) { return null; }
		$data = json_decode($res, true);
		return $data['access_token'] ?? null;
	}

	private static function fetchUserInfo(string $accessToken): ?array {
		$ch = curl_init('https://openidconnect.googleapis.com/v1/userinfo');
		curl_setopt_array($ch, [
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $accessToken],
			CURLOPT_TIMEOUT => 20,
		]);
		$res = curl_exec($ch);
		$err = curl_error($ch);
		curl_close($ch);
		if ($err || !$res) { return null; }
		$data = json_decode($res, true);
		return is_array($data) ? $data : null;
	}
}

