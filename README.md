<p align="center"><img src="https://laravel.com/assets/img/components/logo-laravel.svg"></p>

<p align="center">
<a href="https://travis-ci.org/laravel/framework"><img src="https://travis-ci.org/laravel/framework.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://poser.pugx.org/laravel/framework/d/total.svg" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://poser.pugx.org/laravel/framework/v/stable.svg" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://poser.pugx.org/laravel/framework/license.svg" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel attempts to take the pain out of development by easing common tasks used in the majority of web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, yet powerful, providing tools needed for large, robust applications. A superb combination of simplicity, elegance, and innovation give you tools you need to build any application with which you are tasked.

## API CORS

API CORS is handled by Laravel's global `HandleCors` middleware using
[`config/cors.php`](config/cors.php), including preflight (`OPTIONS`) requests.
The existing public API policy is preserved: all origins, methods, and request
headers are allowed for `api/*`, without credentialed cookie requests.
Do not set CORS headers in route files; those files are skipped when routes are cached.

After deploying CORS changes, refresh the production caches:

```sh
php artisan config:cache
php artisan route:cache
```

Verify that an `OPTIONS` request with `Origin: https://sa.hidayagroup.com` and
`Access-Control-Request-Method: GET` to
`/api/checkout/dcb-t3/checkout-context` returns `204` with
`Access-Control-Allow-Origin: *` and `Access-Control-Allow-Methods: GET`.

## Duas Subcategory form

The Reciter dropdown in the shared create/edit form expands in normal document
flow, keeping description fields and Submit/Cancel actions unobscured. It closes
after selection. The clear (x) control has a separate click area from the arrow
and clears the Reciter without opening the menu. The shared Select2 initializer targets only `select.select2`
elements so it does not reinitialize generated containers.

After deploying Blade template changes, run `php artisan view:clear` (or rebuild
the view cache with `php artisan view:cache`).

## Large reciter chapter uploads

The create and edit forms do not impose a 200 MB file limit. Configure the web
server and PHP for the largest upload you intend to support: set
`upload_max_filesize` above that file size and `post_max_size` higher still to
allow for lyrics and multipart overhead. Also check any reverse proxy or web
server request-body limits (for example, Nginx `client_max_body_size`), upload
and request timeouts, and available temporary disk space. Restart or reload the
relevant services after changing their configuration. These limits apply before
Laravel receives the upload and cannot be raised by the controller.

## Learning Laravel

Laravel has the most extensive and thorough documentation and video tutorial library of any modern web application framework. The [Laravel documentation](https://laravel.com/docs) is thorough, complete, and makes it a breeze to get started learning the framework.

If you're not in the mood to read, [Laracasts](https://laracasts.com) contains over 900 video tutorials on a range of topics including Laravel, modern PHP, unit testing, JavaScript, and more. Boost the skill level of yourself and your entire team by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for helping fund on-going Laravel development. If you are interested in becoming a sponsor, please visit the Laravel [Patreon page](http://patreon.com/taylorotwell):

- **[Vehikl](http://vehikl.com)**
- **[Tighten Co.](https://tighten.co)**
- **[British Software Development](https://www.britishsoftware.co)**
- **[Styde](https://styde.net)**
- [Fragrantica](https://www.fragrantica.com)
- [SOFTonSOFA](https://softonsofa.com/)

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](http://laravel.com/docs/contributions).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell at taylor@laravel.com. All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](http://opensource.org/licenses/MIT).
