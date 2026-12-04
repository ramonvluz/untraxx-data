<?php

namespace Tests\Feature;

use RuntimeException;
use Tests\Support\SafeTestDatabase;
use Tests\TestCase;

class TestDatabaseGuardTest extends TestCase
{
    public function test_wrong_database_is_rejected_before_any_destructive_operation(): void
    {
        config(['database.connections.mysql.database' => 'untraxx_data']);
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Testes bloqueados');
        SafeTestDatabase::assertSafe($this->app);
    }
}
