<?php

namespace App\Enums;

enum AdminRole: string
{
    case Operator = 'operator';
    case Viewer = 'viewer';

    public function canMutate(): bool
    {
        return $this === self::Operator;
    }

    public function label(): string
    {
        return match ($this) {
            self::Operator => 'Operator',
            self::Viewer => 'Viewer',
        };
    }
}
