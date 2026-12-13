<?php

namespace Tests\Feature;

use App\Services\DemoDataService;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_the_application_returns_a_successful_response(): void
    {
        app(DemoDataService::class)->loadDemoPreset();

        $response = $this->get('/');

        $response->assertStatus(200);
    }
}
