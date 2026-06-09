<?php

namespace Database\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

//Applies MySQL CHECK constraints without breaking SQLite test migrations.
final class MigrationChecks
{
    public static function mysql(string $sql): void
    {
        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement($sql);
        }
    }
}
