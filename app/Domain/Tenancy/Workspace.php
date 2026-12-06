<?php

namespace App\Domain\Tenancy;

use Illuminate\Support\Str;
use Stringable;

final readonly class Workspace implements Stringable
{
    public function __construct(
        public WorkspaceType $type,
        public string $id,
    ) {}

    public static function parse(?string $value): ?self
    {
        if ($value === null || ! str_contains($value, ':')) {
            return null;
        }

        [$type, $id] = explode(':', $value, 2);
        $type = WorkspaceType::tryFrom($type);

        return $type !== null && Str::isUuid($id) ? new self($type, $id) : null;
    }

    public function __toString(): string
    {
        return "{$this->type->value}:{$this->id}";
    }
}
