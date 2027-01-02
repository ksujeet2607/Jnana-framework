<?php

use Doctrine\ORM\EntityManagerInterface;
use Jnana\Database\ConnectionManager;
use Jnana\Database\DatabaseInterface;

if (!function_exists('db')) {
    /** db() is the default connection, db('reports') the one with that name in config/db.php. */
    function db(?string $name = null): DatabaseInterface
    {
        return $name === null ? app(DatabaseInterface::class) : app(ConnectionManager::class)->database($name);
    }
}

if (!function_exists('em')) {
    /** em() is the default entity manager, em('reports') the one of that connection. */
    function em(?string $name = null): EntityManagerInterface
    {
        return $name === null ? app(EntityManagerInterface::class) : app(ConnectionManager::class)->entityManager($name);
    }
}
