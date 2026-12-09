<?php

namespace App\Domain\Workspaces;

use RuntimeException;

/** A refusal shown to the user as a validation message; the key is under lang app.php. */
final class ActionRefused extends RuntimeException
{
    /** @param  array<string, string|int>  $replace */
    public function __construct(public readonly string $key, public readonly array $replace = [])
    {
        parent::__construct($key);
    }

    public function translated(): string
    {
        return __($this->key, $this->replace);
    }
}
