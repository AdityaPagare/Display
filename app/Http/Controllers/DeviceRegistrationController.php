<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Device;
use App\Events\DevicePaired;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Storage;
use App\Models\ContentSequence;
use App\Models\ContentSequenceItem;
use Illuminate\Support\Facades\Hash;
use Exception;

class DeviceRegistrationController extends Controller
{
    public function show_display()
    {
        $devices = Device::paginate(10);
        $totalDevices = $devices->count();
        $onlineCount = $devices->filter(fn($d) => $d->is_online)->count();
        $offlineCount = $devices->filter(fn($d) => $d->status === 'paired' && !$d->is_online)->count();
        $warningCount = $devices->filter(fn($d) => $d->status === 'pending')->count();
        
        return view('display', compact('devices', 'totalDevices', 'onlineCount', 'offlineCount', 'warningCount'));
    }

    public function show_pair()
    {
        $devices = Device::all();
        $totalDevices = $devices->count();
        $pendingDevices = Device::where('status', '!=', 'paired')->get();
        $samplePairingCode = $pendingDevices->first()?->pairing_code ?? 'HRC-4827';
        return view('pair', compact('devices', 'totalDevices', 'samplePairingCode'));
    }

    public function show_tv()
    {
        $devices = Device::all();
        $totalDevices = $devices->count();
        return view('tv', compact('devices', 'totalDevices'));
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'device_id' => 'required|string|max:255|regex:/^[a-zA-Z0-9\-_]+$/',
            'hardware' => 'nullable|array',
            'hardware.duid' => 'nullable|string|max:255',
            'hardware.mac' => 'nullable|string|max:255',
            'hardware.model' => 'nullable|string|max:255',
            'hardware.manufacturer' => 'nullable|string|max:255',
            'hardware.serial' => 'nullable|string|max:255',
            'hardware.firmware' => 'nullable|string|max:255',
            'hardware.resolution' => 'nullable|string|max:255',
            'hardware.platform' => 'nullable|string|max:255',
        ]);

        $deviceId = $validated['device_id'];
        $hardware = $validated['hardware'] ?? [];

        $device = Device::firstOrNew(['device_id' => $deviceId]);

        if ($device->exists && $device->device_secret) {

            $token = $request->bearerToken();
            if (!$token) {
                abort(403, 'Missing device token');
            }
            try {
                $authenticatedDevice = auth('device')->setToken($token)->authenticate();
                if (!$authenticatedDevice || $authenticatedDevice->device_id !== $device->device_id) {
                    abort(403, 'Token does not match device');
                }
            } catch (\Exception $e) {
                abort(403, 'Invalid or expired device token');
            }
            
            $signature = $request->header('X-Tizen-Client-Signature');
            $expected = hash_hmac('sha256', $request->getContent(), $device->device_secret);
            if (!$signature || !hash_equals($expected, $signature)) {
                abort(403, 'Invalid device signature');
            }
        }

        $device->fill([
            'duid' => $hardware['duid'] ?? null,
            'mac_address' => $hardware['mac'] ?? null,
            'model' => $hardware['model'] ?? null,
            'manufacturer' => $hardware['manufacturer'] ?? null,
            'serial' => $hardware['serial'] ?? null,
            'firmware' => $hardware['firmware'] ?? null,
            'resolution' => $hardware['resolution'] ?? null,
            'platform' => $hardware['platform'] ?? null,
        ]);

        if (!$device->exists) {
            $device->status = 'pending';
        }

        if ($device->status !== 'paired') {
            if (!$device->pairing_code || $device->pairing_code_expires_at?->isPast()) {
                $device->pairing_code = $this->generatePairingCode();
                $device->pairing_code_expires_at = now()->addMinutes(15);
            }
        }

        $device->save();

        if($device->last_content_type == 'slideshow')
        {
            $sequence = ContentSequence::with('items')->findOrFail($device->last_sequence_id);

                $slideUrls = $sequence->items->map(function ($item) {
                // SharePoint-sourced images (see SharePointController::
                // assignFolderSlideshow) are named with this prefix and
                // aren't pre-cropped to a TV's aspect ratio the way manually
                // uploaded content usually is, so they get letterboxed
                // instead of stretched. Kept as a separate field rather than
                // a URL query param, since the client signs the exact URL
                // string for content.show's device-auth check.
                $isSharePointImage = str_starts_with($item->filename, 'sharepoint_');

                return [
                    'url'  => url("/storage/{$item->filename}"),
                    'type' => $item->type,
                    'fit'  => $isSharePointImage ? 'contain' : null,
                ];
            })->values()->toArray();

            $slide_duration_seconds = $sequence->slide_duration_seconds;
        }else{
            $filename = basename(parse_url($device->last_content_url, PHP_URL_PATH));
            $signedLastContentUrl = $device->last_content_url
            ? //URL::temporarySignedRoute('content.show', now()->addHours(24), ['filename' => $filename])
            url("/storage/{$filename}")
            : null;        
        }

        return response()->json([
            'device_id' => $device->device_id,
            'status' => $device->status,
            'pairing_code' => $device->status !== 'paired' ? $device->pairing_code : null,
            'pairing_code_expires_at' => $device->status !== 'paired' ? $device->pairing_code_expires_at?->toIso8601String() : null,
            'device_secret' => (!$device->exists || !$device->getOriginal('device_secret')) ? null : null,
            'last_content_url' => $slideUrls ?? $signedLastContentUrl,
            'slide_duration_seconds'=> $slide_duration_seconds ?? null,
            'last_content_type' => $device->last_content_type,
            'content_started_at' => $device->content_started_at?->toIso8601String(),
            'default_content' => url('/welcome.png'),//URL::temporarySignedRoute('content.show', now()->addHours(24), ['filename' => 'welcome.png']),
            'device_auth_url' => URL::temporarySignedRoute('device.broadcast.auth',now()->addHours(24),['device_id' => $device->device_id]),
            'jira' => $device->last_content_type === 'jira_dashboard'
    ? [
        'site_url' => \App\Models\JiraConnection::current()?->site_url,
        'dashboard_id' => $device->jira_dashboard_id,
    ]
    : null,
            'powerbi' => $device->last_content_type === 'powerbi_report'
    ? [
        'report_id' => $device->powerbi_report_id,
    ]
    : null,
            'sharepoint' => $device->last_content_type === 'sharepoint_file'
    ? [
        'item_id' => $device->sharepoint_item_id,
    ]
    : null,
        ]);

        
    }

    public function pair(Request $request)
    {
        $request->validate([
            'pairing_code' => 'required|string',
            'name' => 'required|string',
            'location' => 'nullable|string',
            'department' => 'nullable|string',
            'site' => 'nullable|string',
        ]);
        $code = strtoupper(trim($request->pairing_code));
        $device = Device::where('pairing_code', $code)
            ->where('pairing_code_expires_at', '>', now())
            ->first();
        if (!$device) {
            return response()->json(['message' => 'Invalid pairing code.'], 422);
        }

        if ($device->pairing_code_expires_at?->isPast()) {
            return response()->json(['message' => 'This pairing code has expired. Please check the display for a new code.'], 422);
        }

        // Generate a per-device secret at the moment of pairing
        $deviceSecret = Str::random(64);

        $device->update([
            'name' => $request->name,
            'location' => $request->location,
            'department' => $request->department,
            'site' => $request->site,
            'status' => 'paired',
            'paired_at' => now(),
            'pairing_code' => null,
            'pairing_code_expires_at' => null,
            'device_secret' => $deviceSecret,
        ]);

        $deviceToken = \PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth::customClaims([
            'type' => 'device',
            'exp' => now()->addDays(30)->timestamp,
        ])->fromUser($device);

        // Pass the secret into the event so it reaches the device over the WebSocket
        broadcast(new \App\Events\DevicePaired($device->device_id, $deviceSecret, $deviceToken));

        $welcomeUrl = url("/welcome.png");//URL::temporarySignedRoute('content.show', now()->addHours(24), ['filename' => 'welcome.png']);
        broadcast(new \App\Events\ContentImage(
            $device->device_id,
            $welcomeUrl,
            'image',
            now()->toIso8601String()
        ));

        $devices = Device::all();
        $totalDevices = Device::count();
        $onlineCount = Device::where('status', 'online')->count();
        $offlineCount = Device::where('status', 'offline')->count();

        return response()->json([
            'message' => 'Device paired successfully',
            'device_id' => $device->device_id,
            'status' => $device->status,
        ]);
        // return view('pair', compact('devices', 'totalDevices', 'onlineCount', 'offlineCount'));
    }

    public function pushContent(Request $request)
    {
        $request->validate([
            'device_ids' => 'required|array|min:1',
            'device_ids.*' => ['string', Rule::exists('devices', 'device_id')->where('status', 'paired')],
            'image_url' => ['nullable', 'string', 'max:255', function ($attribute, $value, $fail) {
                if (!$value) return;
                $filename = basename(parse_url($value, PHP_URL_PATH));
                if (!Storage::disk('signed_content')->exists($filename)) {
                    $fail('The selected content file does not exist.');
                }
            }],
            'type' => 'nullable|string|in:image,video',
            'sequence_id' => 'nullable|exists:content_sequences,id',
        ]);

        if ($request->boolean('is_scheduled')) {
            $request->validate([
                'start_date' => 'required|date',
                'end_date' => 'required|date|after_or_equal:start_date',
                'start_time' => 'required',
                'end_time' => 'required',
            ]);
        }

        if (!$request->image_url && !$request->sequence_id) {
            return response()->json(['message' => 'Either image_url or sequence_id is required.'], 422);
        }

        $startedAt = now();
        // $updated = [];
        $contentType = $request->sequence_id ? 'slideshow' : ($request->type ?? 'image');
        $isScheduled = $request->boolean('is_scheduled');
        $processedDevices = [];

        if ($isScheduled) {
            $schedule = \App\Models\ContentSchedule::create([
                'name' => 'Schedule Push - ' . now()->format('Y-m-d H:i'),
                'type' => $contentType,
                'content_url' => $request->image_url,
                'content_sequence_id' => $request->sequence_id,
                'start_date' => $request->start_date,
                'end_date' => $request->end_date,
                'start_time' => $request->start_time,
                'end_time' => $request->end_time,
                'days_of_week' => $request->days_of_week, 
            ]);

            $schedule->devices()->sync($request->device_ids);

            foreach ($request->device_ids as $deviceId) {
                broadcast(new \App\Events\ScheduleUpdated($deviceId));
            }

            return response()->json([
                'message' => 'Successfully registered a unified ContentSchedule across ' . count($request->device_ids) . ' screen channels.'
            ]);
        }
        
        if ($request->sequence_id) {
            $sequence = ContentSequence::with('items')->findOrFail($request->sequence_id);

            $slideUrls = $sequence->items->map(function ($item) {
                // SharePoint-sourced images aren't pre-cropped to a TV's
                // aspect ratio the way manually uploaded content usually is,
                // so they get letterboxed instead of stretched. Kept as a
                // separate field rather than a URL query param, since the
                // client signs the exact URL string for content.show's
                // device-auth check.
                $isSharePointImage = str_starts_with($item->filename, 'sharepoint_');

                return [
                    'url'  => url("/storage/{$item->filename}"),
                    'type' => $item->type, // 'image' | 'video'
                    'fit'  => $isSharePointImage ? 'contain' : null,
                ];
            })->values()->toArray();

            foreach ($request->device_ids as $deviceId) {
                Device::where('device_id', $deviceId)->update([
                    'last_content_url' => null,
                    'last_content_type' => 'slideshow',
                    'last_sequence_id' => $sequence->id,
                    'content_started_at' => $startedAt,
                ]);

                broadcast(new \App\Events\ContentImage(
                    $deviceId, null, 'slideshow', $startedAt->toIso8601String(),
                    $slideUrls, $sequence->slide_duration_seconds
                ));

                $processedDevices[] = $deviceId;
            }
        } else {
            //$type = $request->type ?? 'image';
            $filename = basename(parse_url($request->image_url, PHP_URL_PATH));
            $url = url("/storage/{$filename}"); //URL::temporarySignedRoute('content.show', now()->addHours(24), ['filename' => $filename]);

            foreach ($request->device_ids as $deviceId) {
                Device::where('device_id', $deviceId)->update([
                    'last_content_url' => $request->image_url,
                    'last_content_type' => $contentType,
                    'last_sequence_id' => null,
                    'content_started_at' => $startedAt,
                ]);

                broadcast(new \App\Events\ContentImage($deviceId, $url, $contentType, $startedAt->toIso8601String()));
                $processedDevices[] = $deviceId;
            }
        }

        return response()->json(['message' => count($processedDevices) . ' device(s) updated', 'devices' => $processedDevices]);
    }

    public function screenShareSignal(Request $request)
    {
        $request->validate([
            'device_id' => 'required|string',
            'type' => 'required|string|in:offer,answer,ice',
            'payload' => 'required|array',
            'sender' => 'required|string|in:admin,tv',
        ]);

        broadcast(new \App\Events\ScreenShareSignal(
            $request->device_id,
            $request->type,
            $request->payload,
            $request->sender
        ));

        return response()->json(['message' => 'Signal sent']);
    }

    public function uploadContent(Request $request)
    {
        $request->validate([
            'files' => 'required|array|min:1',
            'files.*' => 'required|file|mimes:jpg,jpeg,png,gif,mp4,mov,webm|max:512000',
            'name' => 'nullable|string|max:255',
            'slide_duration_seconds' => 'nullable|integer|min:2|max:300',
        ]);

        $uploadedFiles = [];

        foreach ($request->file('files') as $file) {
            $extension = strtolower($file->getClientOriginalExtension());
            $filename = 'content_' . time() . '_' . Str::random(6) . '.' . $extension;
            $file->storeAs('', $filename, 'signed_content');

            $type = in_array($extension, ['mp4', 'mov', 'webm']) ? 'video' : 'image';
            $uploadedFiles[] = ['filename' => $filename, 'type' => $type];
        }

        if (count($uploadedFiles) === 1) {
            $file = $uploadedFiles[0];
            return response()->json([
                'filename' => $file['filename'],
                'type' => $file['type'],
                'url' => url("/storage/{$file['filename']}"),//URL::temporarySignedRoute('content.show', now()->addHours(24), ['filename' => $file['filename']]),
            ]);
        }
        
        $sequence = ContentSequence::create([
            'name' => $request->name ?? ('Sequence ' . now()->format('Y-m-d H:i')),
            'slide_duration_seconds' => $request->slide_duration_seconds ?? 8,
        ]);

        foreach ($uploadedFiles as $index => $file) {
            ContentSequenceItem::create([
                'content_sequence_id' => $sequence->id,
                'filename' => $file['filename'],
                'type' => $file['type'],
                'order' => $index,
            ]);
        }

        return response()->json([
            'is_sequence' => true,
            'sequence_id' => $sequence->id,
            'name' => $sequence->name,
            'slide_count' => count($uploadedFiles),
        ]);
    }

    private function generatePairingCode(): string
    {
        do {
            $code = strtoupper(Str::random(4));
            // Remove confusing characters (0/O, 1/I/L)
            $code = str_replace(['0', 'O', '1', 'I', 'L'], ['2', '3', '4', '5', '6'], $code);
        } while (Device::where('pairing_code', $code)->exists());

        return $code;
    }

    public function login()
    {
        return view('login');
    }

    public function post_login(Request $request)
    {
        // 1. Validate the incoming request
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required|string|min:6',
        ]);

        // If validation fails, redirect back immediately
        if ($validator->fails()) {
            return redirect()->route('login') 
                ->withErrors($validator)
                ->withInput(); 
        }

        $credentials = $request->only('email', 'password');
        
        if (!Auth::attempt($credentials)) {
            return back()->withErrors(['email' => 'Invalid credentials.']);
        }
        
        $user = Auth::user();

        if ($user->must_change_password) {
            // Generate a genuinely strong, random new password
            $newPassword = Str::password(16, symbols: true);

            $user->update([
                'password' => Hash::make($newPassword),
                'must_change_password' => false,
            ]);

            session()->flash('one_time_new_password', $newPassword);

            return redirect()->route('password.rotated');
        }
        
        return redirect()->route('display');
    }

    public function post_logout(Request $request)
    {
        Auth::logout();
        
        return redirect()->route('login');
    }

    public function destroy($id)
    {
        try {
            // Locate the device or fail gracefully with a 404 response
            $device = Device::where('device_id', $id)->firstOrFail();

            // 1. Clean up pivot records first to avoid database FK violations
            // $device->schedules()->detach();

            // 2. Perform the deletion
            $device->delete();

            return response()->json([
                'success' => true,
                'message' => "Device '{$device->name}' was successfully removed."
            ]);

        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to remove device: ' . $e->getMessage()
            ], 500);
        }
    }
}
