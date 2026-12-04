<?php

namespace Tests\Support;

use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class SafeTestDatabase
{
    public static function assertSafe(Application $app): void
    {
        if (! $app->environment('testing') || $app->configurationIsCached()
            || config('database.default') !== 'mysql'
            || config('database.connections.mysql.database') !== 'untraxx_data_test'
            || filled(config('database.connections.mysql.url'))) {
            throw new RuntimeException('Testes bloqueados: utilize testing, sem configuração em cache, e exclusivamente o banco untraxx_data_test.');
        }

        if (DB::connection('mysql')->selectOne('SELECT DATABASE() AS name')->name !== 'untraxx_data_test') {
            throw new RuntimeException('Testes bloqueados: o banco conectado não é untraxx_data_test.');
        }
    }
}
