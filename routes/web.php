<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DeviceRegistrationController;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Config;
use Illuminate\Http\Request;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ContentScheduleController;
use App\Http\Controllers\Connectors\JiraController;
use App\Http\Controllers\ConnectorController;
use App\Http\Controllers\Connectors\PowerBiController;
use App\Http\Controllers\Connectors\SharePointController;


// Route::get('/', function () {
//     return view('welcome');
// });

Route::get('/',[DeviceRegistrationController::class, 'login'])->name('login');
Route::post('/login',[DeviceRegistrationController::class, 'post_login'])->middleware('throttle:login')->name('post_login');
Route::post('/logout', [DeviceRegistrationController::class, 'post_logout'])->name('logout')->middleware('auth');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/display',[DeviceRegistrationController::class, 'show_display'])->name('display');
    // Connectors
    Route::get('/connectors', [ConnectorController::class, 'index'])->name('connectors.index');
    Route::get('/pair',[DeviceRegistrationController::class, 'show_pair'])->name('pair');
    Route::get('/tv-client',[DeviceRegistrationController::class, 'show_tv'])->name('tv');
    Route::post('/devices/pair', [DeviceRegistrationController::class, 'pair'])->middleware('throttle:10,1')->name('devices.pair');

    Route::get('/devices/pair', function () { abort(404); });

    Route::post('/devices/push-content', [DeviceRegistrationController::class, 'pushContent'])->name('devices.bulk-action');
 
    Route::get('/devices/push-content', function () { abort(404); });

    Route::post('/screenshare/signal', [DeviceRegistrationController::class, 'screenShareSignal']);
 
    Route::get('/screenshare/signal', function () { abort(404); });

    Route::post('/devices/upload-content', [DeviceRegistrationController::class, 'uploadContent']);
 
    Route::get('/devices/upload-content', function () { abort(404); });
    
});

    // Jira OAuth 2.0
    Route::get('/connectors/jira/connect', [JiraController::class, 'connect'])->name('jira.connect');

    Route::get('/connectors/jira/callback', [JiraController::class, 'callback'])->name('jira.callback');

    Route::get('/connectors/jira/issues/{issueKey}',[JiraController::class, 'issue'])->name('jira.issue');

    Route::get('/connectors/jira/dashboards', [JiraController::class, 'dashboards'])->name('jira.dashboards');   

    Route::get('/connectors/jira/dashboards/{dashboardId}/gadgets', [JiraController::class, 'dashboardGadgets'])->name('jira.dashboard.gadgets');   
    
    Route::get('/connectors/jira/dashboard/{dashboardId}',[JiraController::class, 'dashboard'])->name('jira.dashboard');

    Route::get('/connectors/jira/dashboard-image/{dashboardId}',[JiraController::class, 'dashboardScreenshot'])->name('jira.dashboard.screenshot');

    Route::get('/connectors/jira/issues/assigned', [JiraController::class, 'assignedIssues'])->name('jira.issues.assigned');

    Route::post('/connectors/jira/assign-dashboard', [JiraController::class, 'assignDashboard'])->name('jira.assign-dashboard');

    Route::get('/connectors/jira/device/{deviceId}',[JiraController::class, 'deviceDashboard'])->name('jira.device.dashboard');

    Route::delete('/connectors/jira/disconnect', [JiraController::class, 'disconnect'])->name('jira.disconnect');


    // Power BI delegated OAuth 2.0
    Route::get('/connectors/powerbi/connect', [PowerBiController::class, 'connect'])->name('powerbi.connect');

    Route::get('/connectors/powerbi/callback', [PowerBiController::class, 'callback'])->name('powerbi.callback');

    Route::get('/connectors/powerbi/workspaces', [PowerBiController::class, 'workspaces'])->name('powerbi.workspaces');

    Route::get('/connectors/powerbi/workspaces/{workspaceId}/reports', [PowerBiController::class, 'reports'])->name('powerbi.reports');

    Route::post('/connectors/powerbi/assign-report', [PowerBiController::class, 'assignReport'])->name('powerbi.assign-report');

    Route::get('/connectors/powerbi/device/{deviceId}', [PowerBiController::class, 'deviceReport'])->name('powerbi.device.report');

    Route::delete('/connectors/powerbi/disconnect', [PowerBiController::class, 'disconnect'])->name('powerbi.disconnect');


// SharePoint delegated OAuth 2.0 (Microsoft Graph)
    Route::get('/connectors/sharepoint/connect', [SharePointController::class, 'connect'])->name('sharepoint.connect');

    Route::get('/connectors/sharepoint/callback', [SharePointController::class, 'callback'])->name('sharepoint.callback');

    Route::get('/connectors/sharepoint/sites', [SharePointController::class, 'sites'])->name('sharepoint.sites');

    Route::get('/connectors/sharepoint/sites/{siteId}/files',[SharePointController::class, 'files'])->name('sharepoint.files');

    Route::post('/connectors/sharepoint/assign-file', [SharePointController::class, 'assignFile'])->name('sharepoint.assign-file');

    Route::post('/connectors/sharepoint/assign-slideshow', [SharePointController::class, 'assignFolderSlideshow'])->name('sharepoint.assign-slideshow');

    Route::get('/connectors/sharepoint/device/{deviceId}',[SharePointController::class, 'deviceFile'])->name('sharepoint.device.file');

    Route::delete('/connectors/sharepoint/disconnect', [SharePointController::class, 'disconnect'])->name('sharepoint.disconnect');

    

Route::get('/content-sequences', function () {
    return \App\Models\ContentSequence::withCount('items')->latest()->get();
})->middleware('auth');

// Route (no auth middleware needed — signature itself is the auth):
Route::get('/storage/{filename}', function (Request $request, $filename) {
    if ($request->isMethod('OPTIONS')) {
        return response('', 200);
    }

    if (basename($filename) !== $filename) {
        abort(404);
    }
    if (!Storage::disk('signed_content')->exists($filename)) {
        abort(404);
    }

    $deviceId = $request->input('device_id');
    $expires = $request->input('expires');
    $signature = $request->header('X-Tizen-Client-Signature');

    if (!$deviceId || !$signature || !$expires) {
        abort(403, 'Missing device authentication');
    }

    if (now()->timestamp > (int) $expires) {
        abort(403, 'Request expired');
    }

    $device = \App\Models\Device::where('device_id', $deviceId)->first();
    if (!$device || !$device->device_secret) {
        abort(403, 'Unknown device');
    }

    $normalizedUrl = $request->schemeAndHttpHost() . $request->getPathInfo() . '?device_id=' . $deviceId . '&expires=' . $expires;
    $expected = hash_hmac('sha256', $normalizedUrl, $device->device_secret);

    if (!hash_equals($expected, $signature)) {
        abort(403, 'Invalid device signature');
    }

    return Storage::disk('signed_content')->response($filename);
})->name('content.show')->where('filename', '[^/]+');

Route::get('/password-rotated', function () {
    $newPassword = session('one_time_new_password');

    if (!$newPassword) {
        // Someone navigating here directly without just rotating — send them along normally
        return redirect()->route('display');
    }

    return view('password-rotated', ['newPassword' => $newPassword]);
})->middleware('auth')->name('password.rotated');

Route::delete('/devices/{id}', [DeviceRegistrationController::class, 'destroy'])->name('devices.destroy');

// Route::get('/schedules', [ContentScheduleController::class, 'index'])->name('schedules.index');
// Route::post('/schedules', [ContentScheduleController::class, 'store'])->name('schedules.store');
// Route::put('/schedules/{id}', [ContentScheduleController::class, 'update'])->name('schedules.update');
// Route::delete('/schedules/{id}', [ContentScheduleController::class, 'destroy'])->name('schedules.destroy');
Route::get('/mobileview', fn () => view('mobileview'))->name('mobileview');
 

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


// Route::get('/pair',[DeviceRegistrationController::class, 'show_pair']);
