<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DeviceRegistrationController;
use App\Models\Device;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;


Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');


Route::post('/devices/register', [DeviceRegistrationController::class, 'register'])->middleware('throttle:10,1');

Route::post('/device-broadcasting-auth/{device_id}', function (Request $request, $device_id) {
    $channelName = $request->input('channel_name');
    $socketId = $request->input('socket_id');

    if ($channelName !== "private-device.{$device_id}") {
        abort(403);
    }

    $reverbKey = config('broadcasting.connections.reverb.key');
    $reverbSecret = config('broadcasting.connections.reverb.secret');
    $signature = hash_hmac('sha256', "{$socketId}:{$channelName}", $reverbSecret);

    return response()->json(['auth' => "{$reverbKey}:{$signature}"]);
})->name('device.broadcast.auth')->middleware(['signed', 'throttle:60,1']);

Route::get('/app-config', function () {
    return response()->json([
        'reverb_key' => config('reverb.apps.apps.0.key'),
        'reverb_host' => config('reverb.servers.reverb.host'),
        'reverb_port' => config('reverb.servers.reverb.port'),
        'backend_host' => config('app.url'),
    ]);
});

Route::post('/devices/{device_id}/heartbeat', function (Request $request, $device_id) {
    $device = Device::where('device_id', $device_id)->first();

    if (!$device || $device->status !== 'paired') {
        abort(404);
    }

    // Same per-device HMAC check as register()
    if ($device->device_secret) {
        $signature = $request->header('X-Tizen-Client-Signature');
        $expected = hash_hmac('sha256', $request->getContent(), $device->device_secret);
        if (!$signature || !hash_equals($expected, $signature)) {
            abort(403, 'Invalid device signature');
        }
    }

    $device->update(['last_seen_at' => now()]);

    return response()->json(['status' => 'ok']);
})->middleware(['auth:device', 'throttle:60,1']);

Route::post('/devices/{device_id}/refresh-token', function (Request $request, $device_id) {
    $device = Device::where('device_id', $device_id)
        ->where('status', 'paired')
        ->first();

    if (!$device || !$device->device_secret) {
        abort(404);
    }

    $signature = $request->header('X-Tizen-Client-Signature');
    $expected = hash_hmac('sha256', $request->getContent(), $device->device_secret);
    if (!$signature || !hash_equals($expected, $signature)) {
        abort(403, 'Invalid device signature');
    }

    $newToken = JWTAuth::customClaims([
        'type' => 'device',
        'exp' => now()->addDays(30)->timestamp,
    ])->fromUser($device);

    return response()->json(['device_token' => $newToken]);
})->middleware('throttle:10,1');

Route::get('/tizen-app/config', function () {
    $config = [
        'BACKEND_HOST' => config('app.url'),
        'REVERB_HOST'  => config('services.reverb_client.host'),
        'REVERB_PORT'  => (int) config('services.reverb_client.port'),
        'REVERB_KEY'   => config('services.reverb_client.key'),
    ];

    $js = 'window.CONFIG = ' . json_encode($config, JSON_UNESCAPED_SLASHES) . ';';

    return response($js, 200)
        ->header('Content-Type', 'application/javascript; charset=utf-8')
        ->header('Access-Control-Allow-Origin', '*')
        ->header('Access-Control-Allow-Methods', 'GET');
});

Route::get('/android-app/config', function () {
    $config = [
        'BACKEND_HOST' => config('app.url'),
        'REVERB_HOST'  => config('services.reverb_client.host'),
        'REVERB_PORT'  => (int) config('services.reverb_client.port'),
        'REVERB_KEY'   => config('services.reverb_client.key'),
    ];

    $js = 'window.CONFIG = ' . json_encode($config, JSON_UNESCAPED_SLASHES) . ';';

    return response($js, 200)
        ->header('Content-Type', 'application/javascript; charset=utf-8')
        ->header('Access-Control-Allow-Origin', '*')
        ->header('Access-Control-Allow-Methods', 'GET');
});

Route::get('/webos-app/config', function () {
    $config = [
        'BACKEND_HOST' => config('app.url'),
        'REVERB_HOST'  => config('services.reverb_client.host'),
        'REVERB_PORT'  => (int) config('services.reverb_client.port'),
        'REVERB_KEY'   => config('services.reverb_client.key'),
    ];

    $js = 'window.CONFIG = ' . json_encode($config, JSON_UNESCAPED_SLASHES) . ';';

    return response($js, 200)
        ->header('Content-Type', 'application/javascript; charset=utf-8')
        ->header('Access-Control-Allow-Origin', '*')
        ->header('Access-Control-Allow-Methods', 'GET');
});
