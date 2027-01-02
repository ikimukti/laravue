<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    protected function setUp(): void
    {
        parent::setUp();
        // Test tidak membangun aset Vite; tanpa ini GET / gagal
        // ViteManifestNotFoundException di CI/instalasi bersih.
        $this->withoutVite();
    }
}
