# Changelog

## 3.0.0

See [UPGRADE.md](UPGRADE.md) for what to check.

### New
- Several database connections by name: `db('reports')`, `em('reports')`, `#[Inject('em.reports')]`, and `ConnectionManager` to add connections while the application runs.
- PHP 8.5: no deprecated calls in the framework; native lazy objects for Doctrine on PHP 8.4 and later; dompdf 3 allowed.
- `TooManyRequestsException` (429 with `Retry-After`), `TRUSTED_PROXIES`, IPv6 and ranges for the maintenance allow list, `Response::addDefaultHeader()`.
- User guide, guide for multiple databases, upgrade guide.

### Removed
- The company entity manager: `DbManager`, `Foundation::$companyEm`, `SessionManager::DB_NAME` and `DB_NAME_KEY`.

### Security
- Headers of `SecurityHeadersMiddleware` were set on a response that was never sent.
- Anyone could pretend to have another IP address with `X-Forwarded-For`, and so pass the maintenance allow list.
- The page cache could show a page of one signed-in person to another.
- Validation missed empty values in lists, and numbers in `not_in`.
- A POST could call itself GET with `_method` and skip the CSRF check.
- Password hashes and typed passwords are no longer kept in the session. Sign-in errors no longer tell whether an account exists.
- Values of a model are escaped in `Form`, field names in flash messages, and file names in downloads.

### Fixed
- Blank pages and refused forms when several people opened a page at the same moment.
- With `CACHING=true`, changes to a page were not shown.
- `{{{ }}}` in templates, `View::share()`, `view()`, `Loader`, `InputSanitizer::validateInt()` and `normalizeDate()` stopped with an error.
- The page cache middleware and `TenantContext` could not be created by the container.
- The error page itself failed for some database errors, and half a page could appear above it.
- A global middleware that returned a response did not stop the controller.
- `Response::json()` ignored the status; downloads ignored the headers.
- Too many sign-in attempts showed error 500 instead of 429.
- Text and arrays returned by a controller work as documented.
- A wrong form value such as `date[]=x` gives an error message instead of error 500.
- `redirect()` without messages no longer shows `[]`; lists of errors no longer show `<br>` as text.
- `make:middleware` created a class that could not be used.
- Pagination links keep other values in the address. `amountToWords()`, `sort_array_desc()`, `obfuscate_mobile()` and `unlinkFile()` give the right result.
- The database port was ignored for PDO.
