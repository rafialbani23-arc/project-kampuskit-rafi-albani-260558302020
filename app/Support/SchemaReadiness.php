<?php

namespace App\Support;

use Illuminate\Support\Facades\Schema;

/** Request-scoped capabilities: pending migrations never cause invalid SQL. */
class SchemaReadiness
{
    private array $columns = [];

    public function table(string $table): bool
    {
        return $this->columns[$table] ??= Schema::hasTable($table);
    }

    public function column(string $table, string $column): bool
    {
        return $this->columns[$table.'.'.$column] ??= Schema::hasColumn($table, $column);
    }
}
