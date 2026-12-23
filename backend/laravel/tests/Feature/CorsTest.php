<?php

namespace Tests\Feature;

use Tests\TestCase;

class CorsTest extends TestCase
{
    public function test_local_frontend_preflight_is_allowed_for_the_api(): void
    {
        config([
            'cors.paths' => ['api/*'],
            'cors.allowed_origins' => ['http://127.0.0.1:5500'],
            'cors.allowed_methods' => ['*'],
            'cors.allowed_headers' => ['*'],
        ]);

        $this->withHeaders([
            'Origin' => 'http://127.0.0.1:5500',
            'Access-Control-Request-Method' => 'GET',
            'Access-Control-Request-Headers' => 'authorization,content-type',
        ])->options('/api/media')
            ->assertNoContent()
            ->assertHeader('Access-Control-Allow-Origin', 'http://127.0.0.1:5500');
    }
}
