<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Tests\Support\SafeTestDatabase;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();
        // Executado antes de RefreshDatabase ou qualquer migrate:fresh.
        SafeTestDatabase::assertSafe($app);

        return $app;
    }
}
