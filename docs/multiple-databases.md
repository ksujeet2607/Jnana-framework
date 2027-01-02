# Multiple databases

An application can use one database or many. Each connection has a name.

## Settings

Put this in `config/Config.php` under `db`, or return it from `config/db.php`:

```php
'db' => [
    'default' => 'main',
    'connections' => [
        'main' => [
            'driver' => 'pdo_mysql', 'host' => getenv('DB_HOST'), 'dbname' => getenv('DB_DATABASE'),
            'user' => getenv('DB_USERNAME'), 'password' => getenv('DB_PASSWORD'), 'charset' => 'utf8mb4',
        ],
        'reports' => [
            'driver' => 'pdo_pgsql', 'host' => getenv('REPORTS_DB_HOST'), 'port' => 5432, 'dbname' => 'reports',
            'user' => getenv('REPORTS_DB_USERNAME'), 'password' => getenv('REPORTS_DB_PASSWORD'),
            'entities' => ['app/Entities/Reports'],
        ],
    ],
],
```

- The settings are those of [Doctrine DBAL](https://www.doctrine-project.org/projects/doctrine-dbal/en/3.10/reference/configuration.html).
- `entities` says where the entity classes of this connection are. Without it: `app/Entities`. Doctrine also looks in the folders inside it, so give each database its own folder next to the others, for example `app/Entities/Main` and `app/Entities/Reports`.
- `default` is used when no name is given. Without `default`, the first connection is used.
- Names may contain letters, numbers, `-` and `_`.

The old form with a single connection directly under `db` still works. Its name is `default`.

## Use

| | Default connection | Connection "reports" |
|---|---|---|
| Anywhere | `db()`, `em()` | `db('reports')`, `em('reports')` |
| In a controller | `$this->database()`, `$this->em()` | `$this->database('reports')`, `$this->em('reports')` |
| Injected | `DatabaseInterface`, `EntityManagerInterface` | `#[Inject('db.reports')]`, `#[Inject('em.reports')]` |

```php
use DI\Attribute\Inject;
use Doctrine\ORM\EntityManagerInterface;

final class VisitService
{
    #[Inject('em.reports')]
    private EntityManagerInterface $reports;
}
```

`db()` gives a `DatabaseInterface`; its `getConnection()` is the Doctrine connection and `getPdo()` the PDO object of the same connection.

A connection opens at its first query. Connections you do not use cost nothing.

## Connections added while the application runs

For example, when every customer has a separate database:

```php
use Jnana\Database\ConnectionManager;

$connections = app(ConnectionManager::class);
$connections->add('customer', [
    'driver' => 'pdo_mysql', 'host' => $row['host'], 'dbname' => $row['database'], 'user' => $user, 'password' => $password,
    'entities' => ['app/Entities/Customer'],
]);

em('customer')->find(Invoice::class, 10);
```

Adding the same name again closes the old connection first. In a long-running job, call `remove('customer')` after each customer. Take the settings from your own records, never from the request.

Other methods: `has($name)`, `names()`, `defaultName()`, `close($name)`, `closeAll()`, and `createEntityManager($connection, $entityFolders)` for a connection you opened yourself.

## Good to know

- **Transactions belong to one connection.** If you save in two databases and the second one fails, the first one is not undone.
- **Entities belong to one entity manager.** Do not save an entity from `em()` with `em('reports')`, and do not link entities of two databases. Store the id instead.
- **SQL cannot join tables across connections.** Read from both and combine the results in PHP.
- **After an error while saving**, Doctrine closes the entity manager. `em('reports')` gives you a new one on the next call. An entity manager that was injected earlier stays closed.
- If your application binds its own `DatabaseInterface`, `db()` and `em()` without a name follow it. Names always come from the `db` setting or `add()`.
