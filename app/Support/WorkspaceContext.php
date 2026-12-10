<?php

namespace App\Support;

class WorkspaceContext
{
    public static function isAdministration(): bool
    {
        // Navigation context only: authorization remains enforced by gates and policies.
        return auth()->user()?->isAdmin() ?? false;
    }
}
