<?php

namespace Jnana\Contracts;

use Jnana\Http\Request;

interface GuardInterface
{
    /**
     * Throw UnauthorizedException or ForbiddenException to deny access; returning means access is allowed.
     */
    public function authorize(Request $request): void;
}