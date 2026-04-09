<?php

declare(strict_types=1);

namespace App\Controllers;

abstract class BaseController
{
    /** @var array<string, mixed>|null */
    protected ?array $currentUser;

    /** @param array<string, mixed>|null $currentUser */
    public function __construct(?array $currentUser = null)
    {
        $this->currentUser = $currentUser;
    }
}
