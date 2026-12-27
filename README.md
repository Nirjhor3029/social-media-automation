# Social Media Automation (Laravel admin panel)

Admin panel for WhatsApp automation: manage subscribers (linked WhatsApp numbers), customers and groups,
message templates, broadcasts and chatbot questions. It controls the companion Node engine
([whastapp-automation](https://github.com/Nirjhor3029/whastapp-automation)) which holds the real WhatsApp connections.

```
Browser ──> this Laravel app ──(X-API-Key)──> Node engine ──> WhatsApp
                  ^                                │
                  └──── chatbot questions/answers ─┘
```

## Requirements

- PHP 8.2 or newer with `exif`, `fileinfo`, `pdo_mysql`, `mbstring`, `gd` or `imagick`
- Composer 2
- MySQL / MariaDB
- The Node engine running (for QR connect, status, group sync and broadcasts)
- Laravel 12 (installed by Composer)

## Setup

```bash
git clone https://github.com/Nirjhor3029/social-media-automation.git
cd social-media-automation
composer install
cp .env.example .env
php artisan key:generate
```

1. Create an empty database, for example `social_media_automation`, and set `DB_*` in `.env`.
2. Set the engine connection in `.env`:

   ```env
   SMA_BASE_URL=http://localhost:3000
   SMA_API_KEY=<same value as API_KEY in the Node engine .env>
   ```

3. Migrate, seed and link storage:

   ```bash
   php artisan migrate --seed
   php artisan storage:link
   ```

4. Serve the app. With Laragon the folder `www/social-media-automation` becomes
   `http://social-media-automation.test`. Without it, run `php artisan serve`.

The Node engine calls this app for the chatbot at `http://social-media-automation.test/api/v1/whatsapp/...`.
If your URL is different, set `WAPP_QUERIES_API_URL` and `WAPP_ANSWER_API_URL` in the Node `.env`.

### Default login

The seeder creates `admin@admin.com` with the password `password`. **Change it right after the first login**
and never leave the default on a server.

### Start order

1. Start the Node engine (`npm start` in its folder).
2. Open the admin panel and log in.
3. Add a WhatsApp Subscriber, press connect, scan the QR with the phone.

## Sending OTP/messages from your own app

See [`docs/SEND-OTP-GUIDE.md`](docs/SEND-OTP-GUIDE.md) — connect your number here, then call the Node
engine directly from your own app's backend.

## Roles and permissions

Two seeded roles: **Admin** (everything) and **User** (own data only). Non-admin users only see their own
customers, groups, subscribers, queries and templates. Only Admin can manage users, roles and permissions.

## Chatbot API

Public endpoints used by the Node engine:

- `GET /api/v1/whatsapp/queries?sessionId=` lists the questions for a subscriber
- `GET /api/v1/whatsapp/answer?sessionId=&question_id=` returns one answer

They are not authenticated yet and identify a subscriber only by its `sessionId`. Do not expose this app
publicly until that is added.

## Security notes

- Keep `.env` out of git. Set `APP_ENV=production` and `APP_DEBUG=false` on any real server.
- Use a MySQL user with a password, not an empty-password `root`.
- `SMA_API_KEY` is sent only to `SMA_BASE_URL`.
- Run `composer audit` after dependency changes. It is clean at the time of the Laravel 12 upgrade.
- Message template bodies are rendered unescaped, so only trusted users should have template permissions.

## Troubleshooting

- **401 or 503 from the engine:** `SMA_API_KEY` and the Node `API_KEY` do not match, or the Node key is empty.
- **`RelationNotFoundException` or 403 on a page:** run `php artisan optimize:clear` and check the user's role permissions.
- **Chatbot silent:** check `WAPP_*_API_URL` in the Node `.env` and that the subscriber's `session` equals the Node session id.
- **Login page shows a PDO deprecation:** already handled in `config/database.php` for PHP 8.5.

## Tests

```bash
php artisan test
```

`ExampleTest` is the default Laravel test and fails because `/` redirects to `/login`.

## License

MIT
