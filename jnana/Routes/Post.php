<?php

namespace Jnana\Routes;

#[\Attribute(\Attribute::TARGET_METHOD|\Attribute::IS_REPEATABLE)]
class Post extends Route
{
    public function __construct(string $routePath, array $middlewares = [])
    {
        parent ::__construct('POST', $routePath, $middlewares);
    }

}