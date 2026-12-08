<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();
        // The existing users migration uses MySQL CONCAT in a generated column.
        if (config('database.default') === 'sqlite') {
            DB::connection()->getPdo()->sqliteCreateFunction(
                'concat', fn (...$parts) => implode('', $parts), -1, \PDO::SQLITE_DETERMINISTIC,
            );
        }

        return $app;
    }
}
