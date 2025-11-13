<?php
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/FeedController.php';
require_once __DIR__ . '/controllers/ProfileController.php';
require_once __DIR__ . '/controllers/InteractController.php';
require_once __DIR__ . '/controllers/LiveController.php';
require_once __DIR__ . '/controllers/ChatController.php';
require_once __DIR__ . '/controllers/GoogleAuthController.php';
require_once __DIR__ . '/controllers/UsersController.php';
require_once __DIR__ . '/controllers/StoryController.php';
require_once __DIR__ . '/controllers/NotificationController.php';

function handle_request(string $path, string $method): void {
	$path = trim($path, '/');
	if ($path === '') { $path = 'feed'; }

	// Static robots for privacy
	if ($path === 'robots.txt') {
		header('Content-Type: text/plain');
		echo "User-agent: *\nDisallow: /\n";
		exit;
	}

		switch ($path) {
		case 'login':
				(match ($method) {
					'GET' => AuthController::loginPage(...),
					'POST' => GoogleAuthController::start(...),
					default => AuthController::loginPage(...),
				})();
			break;
			case 'verify':
				redirect('login');
				break;
		case 'logout':
			AuthController::logout();
			break;
		case 'google/start':
			GoogleAuthController::start();
			break;
		case 'google/callback':
			GoogleAuthController::callback();
			break;
		case 'feed':
			(match ($method) {
				'GET' => FeedController::show(...),
				'POST' => FeedController::createPost(...),
				default => FeedController::show(...),
			})();
			break;
		case 'stories/list':
			StoryController::list();
			break;
		case 'stories/create':
			($method === 'POST') ? StoryController::create() : redirect('feed');
			break;
		case 'delete-post':
			(match ($method) {
				'POST' => FeedController::deletePost(...),
				default => redirect('feed'),
			})();
			break;
		case 'like':
			($method === 'POST') ? InteractController::like() : redirect('feed');
			break;
		case 'unlike':
			($method === 'POST') ? InteractController::unlike() : redirect('feed');
			break;
		case 'comment':
			($method === 'POST') ? InteractController::comment() : redirect('feed');
			break;
		case 'delete-comment':
			($method === 'POST') ? InteractController::deleteComment() : redirect('feed');
			break;
		case 'follow':
			($method === 'POST') ? InteractController::follow() : redirect('profile');
			break;
		case 'unfollow':
			($method === 'POST') ? InteractController::unfollow() : redirect('profile');
			break;
		case 'profile':
			ProfileController::show();
			break;
		case 'profile/avatar':
			($method === 'POST') ? ProfileController::uploadAvatar() : redirect('profile');
			break;
		case 'profile/update':
			($method === 'POST') ? ProfileController::updateProfile() : redirect('profile');
			break;
		case 'discover':
			UsersController::discover();
			break;
		case 'users/search':
			UsersController::search();
			break;
		case 'messages':
			require_auth();
			require __DIR__ . '/views/messages.php';
			break;
		case 'chat/stream':
			ChatController::stream();
			break;
		case 'chat/markRead':
			($method === 'POST') ? ChatController::markRead() : redirect('messages');
			break;
		case 'notifications':
			NotificationController::index();
			break;
		case 'notifications/read':
			($method === 'POST') ? NotificationController::markRead() : redirect('notifications');
			break;
		case 'live':
			(match ($method) {
				'GET' => LiveController::show(...),
				'POST' => LiveController::post(...),
				default => LiveController::show(...),
			})();
			break;
		case 'posts/view':
			FeedController::view();
			break;
		case 'live/create-room':
			($method === 'POST') ? LiveController::createRoom() : redirect('live');
			break;
		case 'live/join':
			($method === 'POST') ? LiveController::joinRoom() : redirect('live');
			break;
		case 'live/leave':
			($method === 'POST') ? LiveController::leaveRoom() : redirect('live');
			break;
		case 'live/signal':
			($method === 'POST') ? LiveController::signal() : redirect('live');
			break;
		case 'live/poll':
			LiveController::poll();
			break;
		case 'chat/send':
			($method === 'POST') ? ChatController::send() : redirect('profile');
			break;
		case 'chat/list':
			ChatController::list();
			break;
		case 'chat/conversations':
			ChatController::conversations();
			break;
		default:
			http_response_code(404);
			require __DIR__ . '/views/404.php';
	}
}

