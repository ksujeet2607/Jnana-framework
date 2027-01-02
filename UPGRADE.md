# Upgrade from 2.x to 3.0

```bash
composer require "jnana/framework:^3.0" -W
```

`-W` lets Composer also update dompdf to version 3, which works without warnings on PHP 8.5.

Most applications need no changes. Check these points:

1. **Company databases are removed.** `Jnana\Database\DbManager`, `Foundation::$companyEm` and the constants `SessionManager::DB_NAME` and `DB_NAME_KEY` are gone. Use [named connections](docs/multiple-databases.md): `app(ConnectionManager::class)->add('customer', [...])` and `em('customer')`. The tenant helpers and the `company_id` field of a user still work.
2. **Global middleware can stop a request.** A `pre_controller_middlewares` class that returns a response without calling `$next()` now ends the request. Before, the controller ran anyway. Make sure yours call `$next($request, $response)` when the request may go on.
3. **Security headers are now really sent.** `SecurityHeadersMiddleware` had no effect in 2.x. With `X-Frame-Options: SAMEORIGIN`, other websites can no longer show your pages in a frame, and `Permissions-Policy` switches off camera, microphone and location. Change this in `config/Security.php` under `headers` if you need it.
4. **Behind a proxy, set `TRUSTED_PROXIES`** in `.env`. `getClientIp()` and `get_ip()` no longer believe `X-Forwarded-For` from everyone.
5. **Validation is stricter.** Missing values in lists (`items.*.name`) are found by `required`, and an empty `nullable` value no longer skips the rows after it. Some forms may show errors that were missed before.
6. **Signed-in users no longer carry their password hash.** `auth()->user()` has no password field with the built-in strategies. Read it from the database where you need it.
7. **`_method` accepts only PUT, PATCH and DELETE.**
8. **`getPdo()` is the same connection as `getConnection()`**, so both are in the same transaction. Before, it was a second connection.
9. **`Symfony\Contracts\Cache\CacheInterface` is now a Symfony cache.** For `get($key)` and `set($key, $value)` ask for `Psr\SimpleCache\CacheInterface`. Cached data moved to `storage/framework/temp/app-cache`.
10. **Controllers that have their own method named `database()`** must rename it; the base controller now has one.
