<?php

namespace Jnana\Database;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Query\QueryBuilder;
use PDO;

/** One database connection. It opens when the first query runs. */
class Database implements DatabaseInterface
{
    private Connection $conn;

    /**
     * @param array $config Doctrine DBAL connection settings
     * @throws \Doctrine\DBAL\Exception
     */
    public function __construct(array $config)
    {
        $this->connect($config);
    }

    /**
     * Uses other settings from now on.
     *
     * @throws \Doctrine\DBAL\Exception
     */
    public function connect(array $config): void
    {
        if (isset($this->conn)) {
            $this->conn->close();
        }

        $this->conn = DriverManager::getConnection($config);
    }

    public function getConnection(): Connection
    {
        return $this->conn;
    }

    /** The PDO object of the same connection, so both share transactions. */
    public function getPdo(): PDO
    {
        $pdo = $this->conn->getNativeConnection();
        if (!$pdo instanceof PDO) {
            throw new \LogicException('This connection does not use PDO. Use getConnection(), or a driver that starts with "pdo_".');
        }

        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

        return $pdo;
    }

    public function createQueryBuilder(): QueryBuilder
    {
        return $this->conn->createQueryBuilder();
    }

    public function close(): void
    {
        $this->conn->close();
    }
}
