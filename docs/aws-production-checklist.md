# AWS Production Checklist

This project should perform noticeably better on AWS than on local Windows/XAMPP because the Quran search path is already fast and the remaining delay is coming from local bootstrap overhead.

## Recommended Stack

- EC2 or ECS on Linux
- Nginx in front of PHP-FPM
- PHP 8.1 or newer with OPCache enabled
- MySQL or RDS MySQL in the same AWS region
- Redis for cache and, if needed, sessions and queues
- Supervisor or systemd for Laravel queue workers if you switch `QUEUE_DRIVER` away from `sync`

## Production .env Template

Use this as the starting point for the AWS server `.env` file. Replace every placeholder before launch.

```dotenv
APP_NAME="Hidaya"
APP_ENV=production
APP_KEY=base64:GENERATE_WITH_PHP_ARTISAN_KEY_GENERATE_SHOW
APP_DEBUG=false
APP_LOG_LEVEL=warning
APP_URL=https://api.your-domain.com
TELESCOPE_ENABLED=false

DB_CONNECTION=mysql
DB_HOST=your-rds-endpoint.amazonaws.com
DB_PORT=3306
DB_DATABASE=hidaya
DB_USERNAME=hidaya_user
DB_PASSWORD=change_me
DB_PREFIX=
DB_SOCKET=

BROADCAST_DRIVER=log
CACHE_DRIVER=redis
SESSION_DRIVER=file
QUEUE_DRIVER=sync

REDIS_HOST=your-redis-endpoint.cache.amazonaws.com
REDIS_PASSWORD=null
REDIS_PORT=6379

SES_KEY=
SES_SECRET=
SES_REGION=us-east-2

MAIL_DRIVER=smtp
MAIL_HOST=smtp.domain.com
MAIL_PORT=587
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=no-reply@your-domain.com
MAIL_FROM_NAME="Hidaya"

AWS_KEY=
AWS_SECRET=
AWS_REGION=us-east-2
AWS_BUCKET=your-s3-bucket

PUSHER_APP_ID=
PUSHER_APP_KEY=
PUSHER_APP_SECRET=

CAPTCHA_SECRET=
CAPTCHA_SITEKEY=

DATE_FORMAT_PHP=m/d/Y
DATE_FORMAT_JS=mm/dd/yy

ADMIN_EMAIL=admin@your-domain.com
STRIPE_SECRET=
COMMISSION=10

FILESYSTEM_DISK=s3
CDN_URL=https://your-cloudfront-domain.cloudfront.net/

IOS_SHARED_SECRET=

ADMIN_STATION_ID=1
ADMIN_STATION_URL=http://radio.your-domain.com/radio/8000/radio.mp3

INFOBIP_FROM=Hidaya.me
INFOBIP_USERNAME=
INFOBIP_PASSWORD=

DCB_T3_CLIENT_KEY=
DCB_T3_CLIENT_SECRET=

ELASTICSEARCH_ENABLED=true
ELASTICSEARCH_HOST=http://127.0.0.1:9200
ELASTICSEARCH_QURAN_VERSES_INDEX=verses
ELASTICSEARCH_TIMEOUT=2
ELASTICSEARCH_USERNAME=
ELASTICSEARCH_PASSWORD=
ELASTICSEARCH_VERIFY_SSL=true
QURAN_DEEP_PHP_FALLBACK=false
```

## Deploy Commands

Run these on the AWS server from the project root after pulling the code and creating the production `.env` file.

```bash
composer install --no-dev --optimize-autoloader
php artisan key:generate --show
php artisan config:clear
php artisan cache:clear
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

If you make changes to modules, routes, or env values later, refresh the caches again:

```bash
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

## PHP Runtime Settings

These matter more for your current latency than more search-query tuning.

- Enable `opcache.enable=1`
- Enable `opcache.validate_timestamps=0` in production
- Set enough `opcache.memory_consumption` for the app, for example `256`
- Use PHP-FPM, not `php artisan serve`

## App-Specific Notes

- This app uses `predis`, and `composer.lock` already includes it, so Redis-backed cache is a valid production choice.
- `config/filesystems.php` reads `FILESYSTEM_DISK`, not `FILESYSTEM_DRIVER`, so production should set `FILESYSTEM_DISK=s3`.
- `config/queue.php` reads `QUEUE_DRIVER`; keep `sync` unless you also provision queue workers.
- The search endpoint was moved out of `auth:api`, which reduces request startup cost for public Quran search.
- `QURAN_DEEP_PHP_FALLBACK=false` is recommended in production when Elasticsearch is healthy and SQL/token matching is sufficient.

## Security Cleanup

The checked-in `.env.example` previously contained real-looking credentials and a real app key. That file has been sanitized, but you should still rotate any secret that may already have been shared, especially:

- mail credentials
- CAPTCHA keys
- InfoBip credentials
- DCB credentials
- app key if it was ever used outside local development

## Expected Result

Given your latest logs, the search logic itself is already in the tens-of-milliseconds range. On a correctly configured AWS production stack, the remaining multi-second local delay should drop substantially because the bottleneck appears to be local bootstrap overhead rather than controller work.