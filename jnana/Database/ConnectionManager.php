<?php

declare(strict_types=1);

namespace Jnana\Database;

use Core\ApplicationPaths;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\ORMSetup;
use InvalidArgumentException;

/**
 * All database connections of the application, by name.
 *
 * The "db" setting (in config/Config.php, or the file config/db.php) holds either one connection, as before, or several:
 *
 *   return [
 *       'default' => 'main',
 *       'connections' => [
 *           'main'    => ['driver' => 'pdo_mysql', 'host' => ..., 'dbname' => ..., 'user' => ..., 'password' => ...],
 *           'reports' => ['driver' => 'pdo_pgsql', ..., 'entities' => ['app/Entities/Reports']],
 *       ],
 *   ];
 *
 * A connection is opened when it is first used, and then shared for the rest of the request.
 */
final class ConnectionManager
{
    public const DEFAULT_NAME = 'default';
    private const DEFAULT_ENTITIES = ['app/Entities'];

    private string $default;
    /** @var array<string,array<string,mixed>> */
    private array $settings = [];
    /** @var array<string,Database> */
    private array $databases = [];
    /** @var array<string,EntityManagerInterface> */
    private array $entityManagers = [];

    /** @param array<string,mixed> $config The "db" setting */
    public function __construct(array $config, private readonly ApplicationPaths $paths, private readonly bool $debug = false)
    {
        if (!array_key_exists('connections', $config)) {
            $config = ['default' => self::DEFAULT_NAME, 'connections' => $config === [] ? [] : [self::DEFAULT_NAME => $config]];
        }
        if (!is_array($config['connections'])) {
            throw new InvalidArgumentException('"connections" in the "db" setting must be a list of named connections.');
        }

        foreach ($config['connections'] as $name => $settings) {
            if (!is_array($settings)) {
                throw new InvalidArgumentException("Database connection \"{$name}\" must be an array of settings.");
            }
            $this->add((string) $name, $settings);
        }

        $this->default = (string) ($config['default'] ?? array_key_first($this->settings) ?? self::DEFAULT_NAME);
        if ($this->settings !== [] && !isset($this->settings[$this->default])) {
            throw new InvalidArgumentException("The default database connection \"{$this->default}\" is not in the list of connections.");
        }
    }

    public function defaultName(): string
    {
        return $this->default;
    }

    /** @return list<string> */
    public function names(): array
    {
        return array_map('strval', array_keys($this->settings));
    }

    public function has(?string $name = null): bool
    {
        return isset($this->settings[$name ?? $this->default]);
    }

    /**
     * Adds a connection while the application runs, for example the database of one customer.
     * An open connection with the same name is closed first.
     *
     * @param array<string,mixed> $settings Doctrine DBAL settings, and optionally "entities": directories with entity classes
     */
    public function add(string $name, array $settings): void
    {
        if (preg_match('/^[A-Za-z0-9_-]{1,64}$/D', $name) !== 1) {
            throw new InvalidArgumentException('A connection name may contain letters, numbers, dashes and underscores.');
        }

        $this->close($name);
        $this->settings[$name] = $settings;
    }

    /** Closes a connection and forgets its settings. */
    public function remove(string $name): void
    {
        $this->close($name);
        unset($this->settings[$name]);
    }

    public function database(?string $name = null): Database
    {
        $name ??= $this->default;

        return $this->databases[$name] ??= new Database($this->connectionSettings($name));
    }

    public function connection(?string $name = null): Connection
    {
        return $this->database($name)->getConnection();
    }

    /** The entity manager works on the same connection as connection($name), so they share transactions. */
    public function entityManager(?string $name = null): EntityManagerInterface
    {
        $name ??= $this->default;
        $manager = $this->entityManagers[$name] ?? null;

        // Doctrine closes an entity manager after a failed write; the next caller gets a new one.
        if ($manager === null || !$manager->isOpen()) {
            $connection = $this->connection($name);
            $manager = $this->createEntityManager($connection, $this->settings[$name]['entities'] ?? self::DEFAULT_ENTITIES);
            $this->entityManagers[$name] = $manager;
        }

        return $manager;
    }

    /**
     * A new entity manager for a connection the application opened itself.
     *
     * @param string|list<string> $entities Directories with entity classes
     */
    public function createEntityManager(Connection $connection, string|array $entities = self::DEFAULT_ENTITIES): EntityManagerInterface
    {
        return new EntityManager($connection, $this->ormConfiguration($entities));
    }

    /** Closes a connection. It opens again when it is used the next time. */
    public function close(string $name): void
    {
        if (isset($this->entityManagers[$name]) && $this->entityManagers[$name]->isOpen()) {
            $this->entityManagers[$name]->close();
        }
        if (isset($this->databases[$name])) {
            $this->databases[$name]->close();
        }
        unset($this->entityManagers[$name], $this->databases[$name]);
    }

    public function closeAll(): void
    {
        foreach (array_keys($this->databases) as $name) {
            $this->close((string) $name);
        }
    }

    /** @return array<string,mixed> */
    private function connectionSettings(string $name): array
    {
        if (!isset($this->settings[$name])) {
            throw new InvalidArgumentException($this->settings === []
                ? 'No database connection is configured. Add one to the "db" setting.'
                : "There is no database connection \"{$name}\". Known connections: " . implode(', ', $this->names()) . '.');
        }

        return array_diff_key($this->settings[$name], ['entities' => true]);
    }

    private function ormConfiguration(mixed $directories): \Doctrine\ORM\Configuration
    {
        $paths = array_map(
            // A relative path starts at the application root.
            fn(mixed $path): string => is_dir((string) $path) && preg_match('#^(/|\\\\|[A-Za-z]:)#', (string) $path) === 1 ? (string) $path : $this->paths->app((string) $path),
            array_values((array) $directories)
        );

        $proxies = $this->paths->app('app/Proxies');
        // PHP 8.4 and later can do this without generated classes.
        $native = PHP_VERSION_ID >= 80400 && method_exists(\Doctrine\ORM\Configuration::class, 'enableNativeLazyObjects');
        if (!$native && !is_dir($proxies) && !@mkdir($proxies, 0775, true) && !is_dir($proxies)) {
            throw new \RuntimeException("Could not create the proxy directory: {$proxies}");
        }

        $configuration = ORMSetup::createAttributeMetadataConfiguration($paths, $this->debug, $proxies);
        $configuration->setProxyNamespace('App\\Proxies');
        if ($native) {
            $configuration->enableNativeLazyObjects(true);
        }

        return $configuration;
    }
}
