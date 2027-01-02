<?php

namespace Core;

use DI\Container;

/**
 * Gets application classes by their full or short name, such as "ReportService" for App\Services\ReportService.
 * Returns null when there is no such class.
 */
class Loader
{
    /** @var array<string,object> */
    private array $loaded = [];

    public function __construct(private Container $container)
    {
    }

    public function controller(string $controller)
    {
        return $this->load($controller, 'App\\Controllers\\');
    }

    public function entity($entity)
    {
        return $this->load($entity, 'App\\Entities\\');
    }

    public function service($service)
    {
        return $this->load($service, 'App\\Services\\');
    }

    public function helper($helper)
    {
        return $this->load($helper, 'App\\Helpers\\');
    }

    private function load(string $name, string $namespace): ?object
    {
        $class = class_exists($name) ? ltrim($name, '\\') : $namespace . $name;
        if (!class_exists($class)) {
            return null;
        }

        return $this->loaded[$class] ??= $this->container->get($class);
    }
}
