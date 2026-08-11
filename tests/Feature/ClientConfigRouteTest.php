<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ClientConfigRouteTest extends TestCase
{
    public static function platformProvider(): array
    {
        return [
            ['tizen-app'],
            ['android-app'],
            ['webos-app'],
        ];
    }

    private function assertConfigResponse($response): void
    {
        $response->assertStatus(200);

        $contentType = $response->headers->get('Content-Type');
        $this->assertStringStartsWith('application/javascript', $contentType);

        $this->assertEquals('*', $response->headers->get('Access-Control-Allow-Origin'));

        $body = $response->getContent();
        $this->assertStringStartsWith('window.CONFIG = ', $body);
        $this->assertStringEndsWith(';', $body);

        $json = substr($body, strlen('window.CONFIG = '), -1);
        $config = json_decode($json, true);

        $this->assertIsArray($config);
        $this->assertArrayHasKey('BACKEND_HOST', $config);
        $this->assertArrayHasKey('REVERB_HOST', $config);
        $this->assertArrayHasKey('REVERB_PORT', $config);
        $this->assertArrayHasKey('REVERB_KEY', $config);
    }

    #[DataProvider('platformProvider')]
    public function test_web_config_route_returns_valid_config(string $platform): void
    {
        $response = $this->get("/{$platform}/config");

        $this->assertConfigResponse($response);
    }

    #[DataProvider('platformProvider')]
    public function test_api_config_route_returns_valid_config(string $platform): void
    {
        $response = $this->get("/api/{$platform}/config");

        $this->assertConfigResponse($response);
    }
}
