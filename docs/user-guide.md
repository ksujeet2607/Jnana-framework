# User guide

How to build an application with Jnana. Each part is short and has an example.

1. [Folders](#1-folders)
2. [Settings](#2-settings)
3. [Routes and controllers](#3-routes-and-controllers)
4. [Pages](#4-pages)
5. [Forms and validation](#5-forms-and-validation)
6. [Databases](#6-databases)
7. [Middleware](#7-middleware)
8. [Sign-in and permissions](#8-sign-in-and-permissions)
9. [Files](#9-files)
10. [Your own services](#10-your-own-services)
11. [Commands](#11-commands)
12. [Before you go live](#12-before-you-go-live)

## 1. Folders

| Folder | What goes there |
|---|---|
| `app/Controllers` | Classes that answer requests |
| `app/Entities` | Doctrine entities (database tables as classes) |
| `app/Services` | Your own logic |
| `app/Validators` | Form rules, one class per form |
| `app/Providers` | Service providers, found automatically |
| `config` | Settings |
| `public/views` | Pages; `layout` and `component` are inside it |
| `storage` | Logs, cache and uploads. PHP must be able to write here |

## 2. Settings

Passwords and everything that differs between computers go in `.env`. Files in `config/` read them.

```php
// config/Config.php
return [
    'routes' => ['App\\Controllers'],
    'auth_strategy' => 'file',          // or 'database'
    'pre_controller_middlewares' => [
        \Jnana\Middleware\SecurityHeadersMiddleware::class,
        \Jnana\Middleware\MaintenanceMiddleware::class,
        \Jnana\Middleware\CsrfMiddleware::class,
    ],
    'post_controller_middlewares' => [
        \Jnana\Middleware\ClearOldInputMiddleware::class,
    ],
];
```

Every other file in `config/` is available under its own name: `config/Uploads.php` is `$config->get('Uploads.max_bytes')`.

Settings the framework reads from `.env`:

| Name | Meaning |
|---|---|
| `APP_ENV` | `production`, `development` or `maintenance` |
| `APP_DEBUG` | `true` only while developing |
| `CACHING` | `true` compiles a page again only after it, its layout or its components changed |
| `DEFAULT_DOMAIN` | Where visitors go when they must sign in first. Without it: `/` |
| `TRUSTED_PROXIES` | Addresses of your own proxies, such as `10.0.0.0/8,192.168.1.5`. Only needed behind a proxy |
| `DATE_FORMAT` | Date format of your forms, for `normalizeDate()` |
| `SESSION_*`, `CSRF_TOKEN_LIFETIME`, `LOGIN_RATE_LIMIT_*` | See [security](security.md) and [login rate limit](security-phase-2.md) |

## 3. Routes and controllers

A route is written above the method that answers it. Nothing else has to be registered.

```php
namespace App\Controllers;

use Jnana\Http\Response;
use Jnana\Routes\Get;
use Jnana\Routes\Post;
use Jnana\Routes\RouteGroup;

#[RouteGroup('/books')]
final class BookController extends BaseController
{
    #[Get('')]
    public function index(): Response
    {
        return $this->render('books/index', ['title' => 'Books']);
    }

    #[Get('/{id:\d+}')]
    public function show(string $id): Response
    {
        return $this->json(['id' => (int) $id]);
    }

    #[Post('/save')]
    public function save(): Response
    {
        return $this->redirect('/books')->withSuccess('Book saved.');
    }
}
```

Answers you can return:

| Code | Result |
|---|---|
| `$this->render('books/index', [...])` | A page |
| `$this->json([...], 201)` | JSON, with a status |
| `$this->text('Hello')` | Plain text |
| `$this->redirect('/books')->withError('...')` | Another page, with a message |
| `$this->response->download($path, 'list.pdf', 'application/pdf')` | A file |
| a text or an array | Sent as a page or as JSON |

The request is in `$this->request`: `getQueryParam('page', 1)`, `getPostParam('name')`, `getJsonBody()`, `getFile('photo')`, `getClientIp()`.

To stop with an error page, throw `RouteNotFoundException` (404), `ForbiddenException` (403) or `TooManyRequestsException` (429) from `Jnana\Exceptions`. Your own error pages go in `public/views/errors/404.php` and so on.

Do not name your own controller methods `render`, `json`, `text`, `redirect`, `noContent`, `em` or `database`: the base controller uses these names.

## 4. Pages

```html
<!-- public/views/books/index.php -->
{% extends "main" %}

{% block content %}
    <h1>{{{ $title }}}</h1>
    {% foreach $books as $book %}
        <p>{{{ $book['name'] }}}</p>
    {% endforeach %}
    {% include pager %}
{% endblock %}
```

```html
<!-- public/views/layout/main.layout.php -->
<!doctype html>
<html><body>{% yield content %}</body></html>
```

| Write | Meaning |
|---|---|
| `{{{ $name }}}` | Shows a value safely. **Use this for everything people can type** |
| `{{ $html }}` | Shows a value as it is. Only for HTML you made yourself |
| `{% extends "main" %}` | Uses `layout/main.layout.php` |
| `{% block content %}` ... `{% endblock %}` | Fills a place in the layout |
| `{% yield content %}` | That place, in the layout |
| `{% include pager %}` | Adds `component/pager.com.php` |
| `{% if $a > 1 %}`, `{% elseif $a %}`, `{% else %}`, `{% endif %}` | Condition |
| `{% foreach $list as $row %}`, `{% endforeach %}` | Loop. No brackets around it |

Normal PHP works too; there, use `esc($value)`. A component cannot include another component. Components and layouts share the variables of the page, so give variables inside them their own names.

## 5. Forms and validation

Every form needs the security token:

```html
<form method="post" action="/books/save">
    {{ csrf_token() }}
    <input name="name" value="<?= old('name') ?>">
    <button>Save</button>
</form>
```

`old()` gives back what was typed and is already safe to print. Passwords are never kept.

```php
$errors = $this->request->validate([
    'name'          => 'required|maxlength:100',
    'email'         => 'nullable|email',
    'status'        => 'required|in:new,used',
    'authors.*.name' => 'required',      // every row of a list
]);

if ($errors !== []) {
    return $this->redirect('/books')->withError($errors);
}

$data = $this->request->validated();
```

`validated()` returns everything that was sent, with amounts turned into numbers. Pick the fields you need from it; do not store all of it blindly.

| Rule | Checks |
|---|---|
| `required` | Not empty |
| `nullable` | May be empty; the other rules are then skipped |
| `numeric`, `amount` | A number; `amount` also accepts `1,250.50` |
| `min:1`, `max:10`, `min_value:0`, `max_value:99.5` | Size of a number |
| `minlength:3`, `maxlength:50` | Number of characters |
| `email`, `alphanum_dash`, `regex:/^[A-Z]+$/` | Format |
| `date:Y-m-d` | A real date in this format |
| `in:a,b`, `not_in:a,b` | One of these values, or none of them |
| `array` | A list |
| `callback:method`, or a function | Your own check: return `true`, or the message |

After the first problem the other rules of a field are skipped. Add `no_bail` to see all problems. For larger forms, extend `Jnana\Validation\BaseValidator`, fill `$rules` and `$messages`, and call `$this->request->validate(BookValidator::class)`.

PUT, PATCH and DELETE from a form: add `<input type="hidden" name="_method" value="DELETE">` and use `#[Route('DELETE', '/books/{id}')]`.

## 6. Databases

One database:

```php
// config/Config.php
'db' => [
    'driver' => 'pdo_mysql', 'host' => getenv('DB_HOST'), 'dbname' => getenv('DB_DATABASE'),
    'user' => getenv('DB_USERNAME'), 'password' => getenv('DB_PASSWORD'), 'charset' => 'utf8mb4',
],
```

```php
// Plain SQL. Always pass values separately, never inside the SQL text.
$books = db()->getConnection()->fetchAllAssociative('SELECT * FROM books WHERE status = ?', ['new']);

// Entities
$book = em()->find(Book::class, 5);
em()->persist($book);
em()->flush();
```

Several databases have names, and you ask for them by name:

```php
db('reports')->getConnection()->fetchOne('SELECT COUNT(*) FROM visits');
em('reports')->find(Visit::class, 1);
```

Everything about this is in [Multiple databases](multiple-databases.md).

## 7. Middleware

A middleware runs around a request. Create one with the `make:middleware` command.

```php
final class WorkingHoursMiddleware implements MiddlewareInterface
{
    public function process(Request $request, Response $response, callable $next): Response
    {
        if ((int) date('G') < 8) {
            return $response->setStatusCode(503)->setBody('We open at 8.');   // stops here
        }

        return $next($request, $response);                                    // goes on
    }
}
```

Use it for everything (`pre_controller_middlewares` in `config/Config.php`), for one controller (`#[Middleware(WorkingHoursMiddleware::class)]`) or for one route (`#[Get('/shop', [WorkingHoursMiddleware::class])]`).

If a middleware does not call `$next()`, the controller does not run. Headers set by global middleware are sent with every answer, error pages included.

## 8. Sign-in and permissions

```php
#[Post('/login', [LoginRateLimitMiddleware::class])]
public function login(): Response
{
    $ok = auth()->authenticate((string) $this->request->getPostParam('username'), (string) $this->request->getPostParam('password'));

    return $ok ? $this->redirect('/') : $this->redirect('/login')->withError((string) auth()->getLastError());
}
```

Protect a controller or a method:

```php
#[Authorize(roles: ['admin'])]
#[Permission('books.delete')]
#[Guard(MyGuard::class, ['roles' => ['admin']])]   // your own rule
```

In code: `auth()->check()`, `auth()->user()`, `auth()->can('books.delete')`. Hiding a button is not protection; always protect the route too. More: [authorization](authorization.md).

## 9. Files

```php
$file = $this->request->getFile('photo');
$saved = app(SecureFileUploadService::class)->store($file, 'photos', $this->request);
// $saved['path'] goes into your database
```

Files are checked by their contents, get a random name and are stored outside the public folder. Allowed types and size are in `config/Uploads.php`. Send a file back with `$this->response->download(...)` after you checked that this person may see it.

## 10. Your own services

Ask for a class in the constructor, and you get it:

```php
final class BookController extends BaseController
{
    public function __construct(private readonly BookService $books) {}
}
```

Interfaces need one line in `config/Dependencies.php`, under `bindings`. Anywhere else, use `app(BookService::class)`.

Cache: ask for `Psr\SimpleCache\CacheInterface` and use `get()` and `set()`. The data is kept in `storage/framework/temp/app-cache`.

## 11. Commands

| Command | What it does |
|---|---|
| `make:controller Book` | Creates `app/Controllers/BookController.php` |
| `make:middleware WorkingHours` | Creates `app/Middlewares/WorkingHoursMiddleware.php` |
| `maintenance on`, `off`, `status` | Shows the maintenance page to visitors |

Your application registers these commands in its own command line file.

## 12. Before you go live

- `APP_ENV=production`, `APP_DEBUG=false`, `CACHING=true`.
- `SESSION_COOKIE_SECURE=1` with HTTPS.
- `.env`, `config`, `storage` and `vendor` cannot be opened in a browser.
- `storage` is writable for PHP.
- Behind a proxy or load balancer: set `TRUSTED_PROXIES`, or every visitor seems to have the same address.
- The page cache (`CacheServeMiddleware` and `CacheSaveMiddleware`) keeps only pages without a form, for visitors who are not signed in.
