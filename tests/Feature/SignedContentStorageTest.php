<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SignedContentStorageTest extends TestCase
{
    use RefreshDatabase;

    private function makeDevice(string $secret = 'test-device-secret'): Device
    {
        return Device::create([
            'device_id' => 'device-'.uniqid(),
            'name' => 'Test Device',
            'status' => 'paired',
            'device_secret' => $secret,
        ]);
    }

    private function signedUrl(string $filename, Device $device, int $expiresInSeconds = 300): array
    {
        $path = "/storage/{$filename}";
        $expires = now()->addSeconds($expiresInSeconds)->timestamp;

        $normalizedUrl = url($path).'?device_id='.$device->device_id.'&expires='.$expires;
        $signature = hash_hmac('sha256', $normalizedUrl, $device->device_secret);

        $query = '?device_id='.$device->device_id.'&expires='.$expires;

        return [$path.$query, $signature];
    }

    public function test_uploading_a_file_stores_it_on_the_signed_content_disk(): void
    {
        Storage::fake('signed_content');

        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/devices/upload-content', [
            'files' => [UploadedFile::fake()->image('photo.jpg')],
        ]);

        $response->assertStatus(200);

        $filename = $response->json('filename');

        $this->assertNotNull($filename);
        Storage::disk('signed_content')->assertExists($filename);
    }

    public function test_valid_signature_returns_content(): void
    {
        Storage::fake('signed_content');

        $device = $this->makeDevice();
        $filename = 'content_test_valid.jpg';
        Storage::disk('signed_content')->put($filename, 'fake-image-bytes');

        [$url, $signature] = $this->signedUrl($filename, $device);

        $response = $this->withHeaders([
            'X-Tizen-Client-Signature' => $signature,
        ])->get($url);

        $response->assertStatus(200);
        $this->assertEquals('fake-image-bytes', $response->streamedContent());
    }

    public function test_missing_signature_returns_403(): void
    {
        Storage::fake('signed_content');

        $device = $this->makeDevice();
        $filename = 'content_test_missing_sig.jpg';
        Storage::disk('signed_content')->put($filename, 'fake-image-bytes');

        $expires = now()->addMinutes(5)->timestamp;

        $response = $this->get("/storage/{$filename}?device_id={$device->device_id}&expires={$expires}");

        $response->assertStatus(403);
    }

    public function test_invalid_signature_returns_403(): void
    {
        Storage::fake('signed_content');

        $device = $this->makeDevice();
        $filename = 'content_test_invalid_sig.jpg';
        Storage::disk('signed_content')->put($filename, 'fake-image-bytes');

        $expires = now()->addMinutes(5)->timestamp;

        $response = $this->withHeaders([
            'X-Tizen-Client-Signature' => 'not-the-correct-signature',
        ])->get("/storage/{$filename}?device_id={$device->device_id}&expires={$expires}");

        $response->assertStatus(403);
    }

    public function test_expired_signature_returns_403(): void
    {
        Storage::fake('signed_content');

        $device = $this->makeDevice();
        $filename = 'content_test_expired.jpg';
        Storage::disk('signed_content')->put($filename, 'fake-image-bytes');

        [$url, $signature] = $this->signedUrl($filename, $device, -300);

        $response = $this->withHeaders([
            'X-Tizen-Client-Signature' => $signature,
        ])->get($url);

        $response->assertStatus(403);
    }

    public function test_nonexistent_filename_returns_404(): void
    {
        Storage::fake('signed_content');

        $device = $this->makeDevice();

        [$url, $signature] = $this->signedUrl('does-not-exist.jpg', $device);

        $response = $this->withHeaders([
            'X-Tizen-Client-Signature' => $signature,
        ])->get($url);

        $response->assertStatus(404);
    }
}
