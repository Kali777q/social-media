<?php
// Configuration - fill these values for your environment

// App
define('APP_NAME', 'SMACA');
define('APP_BASE_URL', '/'); // adjust if deployed in subfolder

// Database
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'smaca');
define('DB_USER', 'smaca');
define('DB_PASS', 'StrongPass123!');
// Add charset used by PDO DSN
define('DB_CHARSET', 'utf8mb4');

// Email/OTP removed - no mail configuration needed

// (Removed Brevo/Mailtrap) — SMTP only

// Security
define('SESSION_NAME', 'closecircle_sess');
define('INVITE_CODE', getenv('APP_INVITE_CODE') ?: ''); // optional, set to restrict signups
define('DEBUG_MAIL', getenv('APP_DEBUG_MAIL') ? (bool)getenv('APP_DEBUG_MAIL') : false);

// Uploads
define('UPLOAD_DIR', __DIR__ . '/../public/uploads');
define('UPLOAD_BASE_URL', APP_BASE_URL . 'uploads');
define('MAX_UPLOAD_SIZE_MB', 25);
define('ALLOWED_MEDIA_TYPES', json_encode([
    'image/jpeg','image/png','image/webp',
    'video/mp4','video/webm','video/ogg'
]));

// Google OAuth 2.0 (free). Set these in your environment or here.
define('GOOGLE_CLIENT_ID', getenv('APP_GOOGLE_CLIENT_ID') ?: '1067083663859-9l8v05nfh29use7s5oa7n47l29ovlnch.apps.googleusercontent.com');
define('GOOGLE_CLIENT_SECRET', getenv('APP_GOOGLE_CLIENT_SECRET') ?: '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');
define('GOOGLE_REDIRECT_URI', 'https://simpson-colony-equipment-ventures.trycloudflare.com/google/callback');

