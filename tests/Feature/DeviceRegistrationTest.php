<?php

namespace Tests\Feature;

use App\Models\Device;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeviceRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_webos_device_can_register_without_signature(): void
    {
        $deviceId = 'webos-test-'.uniqid();

        $response = $this->postJson('/api/devices/register', [
            'device_id' => $deviceId,
            'hardware' => [
                'platform' => 'webos',
                'model' => 'LG-WebOS-Test',
                'duid' => 'test-duid',
            ],
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'device_id' => $deviceId,
            'status' => 'pending',
        ]);

        $device = Device::where('device_id', $deviceId)->first();

        $this->assertNotNull($device);
        $this->assertEquals('webos', $device->platform);
    }
}
