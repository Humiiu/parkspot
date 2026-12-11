<?php

namespace Tests;

use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Pastikan feature test tetap lolos walaupun config cache (php artisan optimize) aktif di lokal.
        $this->withoutMiddleware(ValidateCsrfToken::class);
    }
}
