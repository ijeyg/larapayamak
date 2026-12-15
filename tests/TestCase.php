<?php

namespace Ijeyg\Larapayamak\Tests;

use Ijeyg\Larapayamak\LarapayamakServiceProvider;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Http;
use Orchestra\Testbench\TestCase as Orchestra;

class TestCase extends Orchestra
{
    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
    }

    protected function responseBody(JsonResponse $response): string
    {
        $body = $response->getContent();
        $this->assertIsString($body);

        return $body;
    }

    protected function getPackageProviders($app)
    {
        return [
            LarapayamakServiceProvider::class,
        ];
    }
}
