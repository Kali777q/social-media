# CloseCircle (private friends photo feed)

A lightweight, private, Instagram-style feed for a small friends group. Built with PHP + MySQL for easy deployment on shared hosts like InfinityFree.

## Features
- Email OTP login (passwordless)
- Private feed (no public pages, `noindex`)
- Post images with captions
- Delete your own posts
- Clean, modern UI (Tailwind CDN)

## IMPORTANT: Email on InfinityFree
- InfinityFree free hosting typically blocks outbound SMTP ports. Gmail SMTP with App Password will NOT work there.
- This project uses PHP `mail()` by default as a best-effort. It may or may not deliver.
- Workarounds:
  - Use a host that allows SMTP (then set the constants in `app/config.php`).
  - Use a transactional email HTTP API (Brevo, Mailgun, Postmark) via cURL. If you want this, ask and we’ll add it.

## Structure
- `public/` → upload to your web root (`htdocs/` on InfinityFree)
- `app/` → keep outside web root
- `uploads/` → image files (contains `.htaccess` to block script execution)

## Setup (InfinityFree)
1. Create a new MySQL database in the Control Panel; note host, name, user, pass.
2. Import `schema.sql` into that database (use phpMyAdmin).
3. In `app/config.php`, set DB credentials and app name.
   - Leave `MAIL_TRANSPORT` as `smtp` or set to `disabled` if mail is failing.
   - If your host supports SMTP, fill the Gmail SMTP fields and Gmail App Password.
4. Upload files:
   - Put contents of `public/` into `htdocs/`.
   - Put `app/` and `uploads/` at the same level as `htdocs/` (not inside `htdocs/`), if your host allows. If not, keep them inside but ensure `.htaccess` stays in `uploads/`.
5. Ensure `uploads/` is writable by the web server.
6. Visit your site, go to `/login`, enter email, and verify the code sent.

## Environment Variables (optional)
You can also set these via the host’s control panel to avoid editing files:
- `APP_DB_HOST`, `APP_DB_NAME`, `APP_DB_USER`, `APP_DB_PASS`
- `APP_MAIL_TRANSPORT`, `APP_MAIL_FROM_EMAIL`, `APP_MAIL_FROM_NAME`
- `APP_MAIL_SMTP_HOST`, `APP_MAIL_SMTP_PORT`, `APP_MAIL_SMTP_USERNAME`, `APP_MAIL_SMTP_PASSWORD`, `APP_MAIL_SMTP_ENCRYPTION`
- `APP_INVITE_CODE` (set any string to require an invite code to sign up)

## Security Notes
- All pages require auth except login. `robots.txt` disallows crawling.
- CSRF tokens on post/delete actions.
- Basic `.htaccess` headers and upload hardening.

## Customization
- Change `APP_NAME` in `app/config.php`.
- Tweak UI in `app/views/*` (Tailwind via CDN in `layout_header.php`).

## Roadmap
- Likes and comments
- Profile settings & display names
- Optional email API sender

