# Jnana Framework

A small PHP framework: attribute routes, dependency injection, middleware, templates, validation, security and one or more databases through Doctrine.

**Requirements:** PHP 8.2 or later, including PHP 8.5.

```bash
composer require jnana/framework
```

To start a new project, use the ready-made application: `composer create-project jnana/jnana my-app`.

## Guides

- **[User guide](docs/user-guide.md)** - start here: routes, controllers, pages, forms, databases and security, with examples.
- [Multiple databases](docs/multiple-databases.md) - several connections in one application.
- [Upgrade guide](UPGRADE.md) - moving from version 2 to 3.
- [Changelog](CHANGELOG.md)

## Reference

- [Architecture](docs/architecture.md)
- [Installation and application paths](docs/installation-and-paths.md)
- [Routing and middleware](docs/routing-and-middleware.md)
- [Configuration and dependency injection](docs/configuration-and-di.md)
- [HTTP, controllers and views](docs/http-controllers-and-views.md)
- [Database and security](docs/database-and-security.md)
- [Security](docs/security.md), [authorization](docs/authorization.md), [login rate limit](docs/security-phase-2.md), [errors, audit log and uploads](docs/security-phase-4.md), [record access](docs/security-phase-5.md), [tenant data](docs/security-phase-6.md)
- [Maintenance and troubleshooting](docs/maintenance-and-troubleshooting.md)
