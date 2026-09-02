<?php

namespace App\Http\Controllers\Connectors;

use App\Models\SharePointConnection;
use App\Models\Device;
use App\Models\ContentSequence;
use App\Models\ContentSequenceItem;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SharePointController extends Controller
{
    /**
     * Start SharePoint delegated OAuth 2.0 authorization (Azure AD / Microsoft Graph).
     */
    public function connect(Request $request)
    {
        $state = Str::random(64);

        $request->session()->put('sharepoint_oauth_state', $state);

        $query = http_build_query([
            'client_id' => config('services.sharepoint.client_id'),
            'response_type' => 'code',
            'redirect_uri' => config('services.sharepoint.redirect_uri'),
            'response_mode' => 'query',
            'scope' => config('services.sharepoint.scope'),
            'state' => $state,
            'prompt' => 'select_account',
        ]);

        $authorizationUrl = 'https://login.microsoftonline.com/'
            . config('services.sharepoint.tenant_id')
            . '/oauth2/v2.0/authorize?' . $query;

        return redirect($authorizationUrl);
    }

    /**
     * SharePoint / Azure AD OAuth callback.
     */
    public function callback(Request $request)
    {
        if ($request->has('error')) {
            return response()->json([
                'success' => false,
                'error' => $request->get('error'),
                'description' => $request->get('error_description'),
            ], 400);
        }

        $expectedState = $request->session()->pull('sharepoint_oauth_state');

        if (
            !$expectedState ||
            !hash_equals($expectedState, $request->get('state', ''))
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid OAuth state.',
            ], 400);
        }

        $code = $request->get('code');

        if (!$code) {
            return response()->json([
                'success' => false,
                'message' => 'Authorization code was not returned by Microsoft.',
            ], 400);
        }

        $tenantId = config('services.sharepoint.tenant_id');

        $tokenResponse = Http::asForm()->post(
            "https://login.microsoftonline.com/{$tenantId}/oauth2/v2.0/token",
            [
                'grant_type' => 'authorization_code',
                'client_id' => config('services.sharepoint.client_id'),
                'client_secret' => config('services.sharepoint.client_secret'),
                'code' => $code,
                'redirect_uri' => config('services.sharepoint.redirect_uri'),
                'scope' => config('services.sharepoint.scope'),
            ]
        );

        if ($tokenResponse->failed()) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to obtain SharePoint access token.',
                'response' => $tokenResponse->json(),
            ], 400);
        }

        $tokens = $tokenResponse->json();

        $accountName = null;
        $accountEmail = null;

        $meResponse = Http::withToken($tokens['access_token'])
            ->acceptJson()
            ->get('https://graph.microsoft.com/v1.0/me');

        if ($meResponse->successful()) {
            $me = $meResponse->json();
            $accountName = $me['displayName'] ?? null;
            $accountEmail = $me['mail'] ?? $me['userPrincipalName'] ?? null;
        }

        SharePointConnection::query()->delete();

        SharePointConnection::create([
            'access_token' => $tokens['access_token'],
            'refresh_token' => $tokens['refresh_token'] ?? null,
            'tenant_id' => $tenantId,
            'account_name' => $accountName,
            'account_email' => $accountEmail,
            'expires_at' => isset($tokens['expires_in'])
                ? now()->addSeconds((int) $tokens['expires_in'])
                : null,
        ]);

        return redirect()->route('connectors.index')
            ->with('sharepoint_connected', true)
            ->with('sharepoint_message', 'SharePoint connected successfully.');
    }

    /**
     * Search/list SharePoint sites the signed-in account has access to.
     */
    public function sites(Request $request)
    {
        $connection = SharePointConnection::current();
        $accessToken = $connection?->getValidAccessToken();

        if (!$accessToken) {
            return response()->json([
                'success' => false,
                'message' => 'SharePoint is not connected. Please connect SharePoint first.',
            ], 401);
        }

        $search = $request->get('q', '*');

        $response = Http::withToken($accessToken)
            ->acceptJson()
            ->get('https://graph.microsoft.com/v1.0/sites', [
                'search' => $search,
            ]);

        if ($response->failed()) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch SharePoint sites.',
                'status' => $response->status(),
                'response' => $response->json(),
            ], $response->status());
        }

        return response()->json([
            'success' => true,
            'sharepoint' => [
                'account_name' => $connection->account_name,
                'account_email' => $connection->account_email,
            ],
            'sites' => $response->json()['value'] ?? [],
        ]);
    }

    /**
     * List files/folders in a site's default document library.
     * Pass ?folder_id= to browse into a subfolder.
     */
    public function files(Request $request, string $siteId)
    {
        $connection = SharePointConnection::current();
        $accessToken = $connection?->getValidAccessToken();

        if (!$accessToken) {
            return response()->json([
                'success' => false,
                'message' => 'SharePoint is not connected. Please connect SharePoint first.',
            ], 401);
        }

        $folderId = $request->get('folder_id');

        $path = $folderId
            ? "https://graph.microsoft.com/v1.0/sites/{$siteId}/drive/items/{$folderId}/children"
            : "https://graph.microsoft.com/v1.0/sites/{$siteId}/drive/root/children";

        $response = Http::withToken($accessToken)
            ->acceptJson()
            ->get($path);

        if ($response->failed()) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch SharePoint files.',
                'status' => $response->status(),
                'response' => $response->json(),
            ], $response->status());
        }

        $items = collect($response->json()['value'] ?? [])->map(function ($item) {
            return [
                'id' => $item['id'],
                'name' => $item['name'],
                'is_folder' => isset($item['folder']),
                'drive_id' => $item['parentReference']['driveId'] ?? null,
                'mime_type' => $item['file']['mimeType'] ?? null,
            ];
        });

        return response()->json([
            'success' => true,
            'site_id' => $siteId,
            'folder_id' => $folderId,
            'items' => $items->values(),
        ]);
    }

    /**
     * Assign a SharePoint file to one or more devices and push it live.
     * Mirrors PowerBiController::assignReport().
     */
    public function assignFile(Request $request)
    {
        $request->validate([
            'site_id' => 'required|string',
            'drive_id' => 'required|string',
            'item_id' => 'required|string',
            'file_name' => 'nullable|string',
            'device_id' => 'required_without:device_ids|string|exists:devices,device_id',
            'device_ids' => 'required_without:device_id|array',
            'device_ids.*' => 'string|exists:devices,device_id',
        ]);

        $deviceIds = $request->filled('device_ids') ? $request->device_ids : [$request->device_id];

        $devices = Device::whereIn('device_id', $deviceIds)
            ->where('status', 'paired')
            ->get();

        if ($devices->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'No valid paired devices found.',
            ], 404);
        }

        foreach ($devices as $device) {
            $device->update([
                'sharepoint_site_id' => $request->site_id,
                'sharepoint_drive_id' => $request->drive_id,
                'sharepoint_item_id' => $request->item_id,
                'sharepoint_file_name' => $request->file_name,
                'last_content_type' => 'sharepoint_file',
                'last_content_url' => null,
                'last_sequence_id' => null,
                'content_started_at' => now(),
            ]);

            try {
                broadcast(new \App\Events\ContentImage(
                    $device->device_id,
                    (string) $request->item_id,
                    'sharepoint_file',
                    now()->toIso8601String(),
                    null,
                    null,
                    null
                ));
            } catch (\Throwable $e) {
                \Log::warning('[SharePoint] Live push failed, device will pick up file on next reconnect', [
                    'device_id' => $device->device_id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $count = $devices->count();

        return response()->json([
            'success' => true,
            'message' => $count === 1
                ? 'File is now displaying on ' . $devices->first()->name
                : "File is now displaying on {$count} devices.",
        ]);
    }

    /**
     * Turn a set of images picked from a SharePoint folder into a slideshow
     * and push it live to one or more devices. Each image is downloaded once
     * from Graph and cached on the same signed_content disk that uploaded
     * slideshow images use, so this rides the exact same playback path on
     * the TV clients (renderSlideshow) — no client-side changes needed.
     */
    public function assignFolderSlideshow(Request $request)
    {
        $request->validate([
            'site_id' => 'required|string',
            'drive_id' => 'required|string',
            'items' => 'required|array|min:1',
            'items.*.item_id' => 'required|string',
            'items.*.name' => 'nullable|string',
            'duration_seconds' => 'nullable|integer|min:2|max:300',
            'sequence_name' => 'nullable|string',
            'device_id' => 'required_without:device_ids|string|exists:devices,device_id',
            'device_ids' => 'required_without:device_id|array',
            'device_ids.*' => 'string|exists:devices,device_id',
        ]);

        $connection = SharePointConnection::current();
        $accessToken = $connection?->getValidAccessToken();

        if (!$accessToken) {
            return response()->json([
                'success' => false,
                'message' => 'SharePoint is not connected. Please connect SharePoint first.',
            ], 401);
        }

        $deviceIds = $request->filled('device_ids') ? $request->device_ids : [$request->device_id];

        $devices = Device::whereIn('device_id', $deviceIds)
            ->where('status', 'paired')
            ->get();

        if ($devices->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'No valid paired devices found.',
            ], 404);
        }

        $driveId = $request->drive_id;
        $downloaded = [];

        foreach ($request->items as $index => $item) {
            $itemId = $item['item_id'];
            $originalName = $item['name'] ?? 'image';

            $fileResponse = Http::withToken($accessToken)
                ->get("https://graph.microsoft.com/v1.0/drives/{$driveId}/items/{$itemId}/content");

            if ($fileResponse->failed()) {
                \Log::warning('[SharePoint] Failed to download image for slideshow', [
                    'item_id' => $itemId,
                    'status' => $fileResponse->status(),
                ]);
                continue;
            }

            $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION)) ?: 'jpg';
            $filename = 'sharepoint_' . time() . '_' . Str::random(6) . '.' . $extension;

            Storage::disk('signed_content')->put($filename, $fileResponse->body());

            $downloaded[] = [
                'filename' => $filename,
                'order' => $index,
            ];
        }

        if (empty($downloaded)) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to download any of the selected images from SharePoint.',
            ], 502);
        }

        $sequence = ContentSequence::create([
            'name' => $request->sequence_name ?? ('SharePoint - ' . now()->format('Y-m-d H:i')),
            'slide_duration_seconds' => $request->duration_seconds ?? 8,
        ]);

        foreach ($downloaded as $file) {
            ContentSequenceItem::create([
                'content_sequence_id' => $sequence->id,
                'filename' => $file['filename'],
                'type' => 'image',
                'order' => $file['order'],
            ]);
        }

        // 'fit' => 'contain' tells the TV client to preserve this image's
        // aspect ratio (letterboxed) instead of stretching it to fill the
        // screen — SharePoint images are rarely pre-cropped to a TV's aspect
        // ratio the way manually uploaded content usually is. This rides
        // alongside the URL rather than as a query param on it, since the
        // client signs the exact URL string for content.show's device-auth
        // check and an extra param there would break that signature.
        $slideUrls = collect($downloaded)->map(fn ($file) => [
            'url' => url("/storage/{$file['filename']}"),
            'type' => 'image',
            'fit' => 'contain',
        ])->values()->toArray();

        $startedAt = now();

        foreach ($devices as $device) {
            $device->update([
                'last_content_type' => 'slideshow',
                'last_sequence_id' => $sequence->id,
                'last_content_url' => null,
                'sharepoint_site_id' => $request->site_id,
                'sharepoint_drive_id' => $driveId,
                'sharepoint_item_id' => null,
                'sharepoint_file_name' => $sequence->name,
                'content_started_at' => $startedAt,
            ]);

            try {
                broadcast(new \App\Events\ContentImage(
                    $device->device_id,
                    null,
                    'slideshow',
                    $startedAt->toIso8601String(),
                    $slideUrls,
                    $sequence->slide_duration_seconds
                ));
            } catch (\Throwable $e) {
                \Log::warning('[SharePoint] Live slideshow push failed, device will pick up on next reconnect', [
                    'device_id' => $device->device_id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $count = $devices->count();

        return response()->json([
            'success' => true,
            'message' => $count === 1
                ? 'Slideshow (' . count($downloaded) . ' image(s)) is now displaying on ' . $devices->first()->name
                : 'Slideshow (' . count($downloaded) . ' image(s)) is now displaying on ' . $count . ' devices.',
        ]);
    }

    /**
     * What the TV client polls: generates a FRESH preview embed URL every
     * time it's called, since Graph preview URLs expire. The client just
     * re-calls this every ~30-45 minutes and swaps the iframe src.
     */
    public function deviceFile(string $deviceId)
    {
        $device = Device::where('device_id', $deviceId)->first();

        if (!$device) {
            return response()->json([
                'success' => false,
                'message' => 'Device not found',
            ], 404);
        }

        if (!$device->sharepoint_item_id) {
            return response()->json([
                'success' => false,
                'message' => 'No SharePoint file assigned to this device',
            ], 404);
        }

        $connection = SharePointConnection::current();
        $accessToken = $connection?->getValidAccessToken();

        if (!$accessToken) {
            return response()->json([
                'success' => false,
                'message' => 'SharePoint is not connected.',
            ], 401);
        }

        $previewResponse = Http::withToken($accessToken)
            ->acceptJson()
            ->post(
                "https://graph.microsoft.com/v1.0/drives/{$device->sharepoint_drive_id}/items/{$device->sharepoint_item_id}/preview",
                [
                    // 'page' => 1, // optionally pin to a page for multi-page docs
                ]
            );

        if ($previewResponse->failed()) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to generate preview URL.',
                'status' => $previewResponse->status(),
                'response' => $previewResponse->json(),
            ], $previewResponse->status());
        }

        $preview = $previewResponse->json();

        return response()->json([
            'success' => true,
            'device_id' => $device->device_id,
            'file_name' => $device->sharepoint_file_name,
            'embed_url' => $preview['getUrl'] ?? null,
        ]);
    }

    public function disconnect(Request $request)
    {
        SharePointConnection::query()->delete();

        return redirect()->route('connectors.index')
            ->with('sharepoint_disconnected', true)
            ->with('sharepoint_message', 'SharePoint has been disconnected.');
    }
}
