<?php

namespace App\Filament\Concerns;

use App\Enums\AdminRole;

trait ChecksAdminRole
{
    public static function canViewAny(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->adminRole() === AdminRole::Operator;
    }

    public static function canEdit($record): bool
    {
        return auth()->user()?->adminRole() === AdminRole::Operator;
    }

    public static function canDelete($record): bool
    {
        return auth()->user()?->adminRole() === AdminRole::Operator;
    }

    public static function canDeleteAny(): bool
    {
        return auth()->user()?->adminRole() === AdminRole::Operator;
    }
}
