<?php

namespace App\Http\Controllers\Connectors;

use App\Models\PowerBiConnection;
use App\Models\Device;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class PowerBiController extends Controller
{
    /**
     * Start Power BI delegated OAuth 2.0 authorization (Azure AD).
     */
    public function connect(Request $request)
    {
        $state = Str::random(64);

        $request->session()->put('powerbi_oauth_state', $state);

        \Log::info('[PowerBI] connect() stored state', [
    'session_id' => $request->session()->getId(),
    'state' => $state,
]);

        $query = http_build_query([
            'client_id' => config('services.powerbi.client_id'),
            'response_type' => 'code',
            'redirect_uri' => config('services.powerbi.redirect_uri'),
            'response_mode' => 'query',
            'scope' => config('services.powerbi.scope'),
            'state' => $state,
            'prompt' => 'select_account',
        ]);

        $authorizationUrl = 'https://login.microsoftonline.com/'
            . config('services.powerbi.tenant_id')
            . '/oauth2/v2.0/authorize?' . $query;

        return redirect($authorizationUrl);
    }

    /**
     * Power BI / Azure AD OAuth callback.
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

        $expectedState = $request->session()->pull('powerbi_oauth_state');

        \Log::info('[PowerBI] callback() pulled state', [
    'session_id' => $request->session()->getId(),
    'expected' => $expectedState,
    'received' => $request->get('state'),
]);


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

        $tenantId = config('services.powerbi.tenant_id');

        // Exchange authorization code for tokens.
        $tokenResponse = Http::asForm()->post(
            "https://login.microsoftonline.com/{$tenantId}/oauth2/v2.0/token",
            [
                'grant_type' => 'authorization_code',
                'client_id' => config('services.powerbi.client_id'),
                'client_secret' => config('services.powerbi.client_secret'),
                'code' => $code,
                'redirect_uri' => config('services.powerbi.redirect_uri'),
                'scope' => config('services.powerbi.scope'),
            ]
        );

        if ($tokenResponse->failed()) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to obtain Power BI access token.',
                'response' => $tokenResponse->json(),
            ], 400);
        }

        $tokens = $tokenResponse->json();

        // Get the signed-in user's display name/email via Microsoft Graph
        // (nice-to-have for the admin UI — not required for embedding).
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

        // Persist in the DB (not session) so any device can use it,
        // same reasoning as JiraConnection.
        PowerBiConnection::query()->delete();

        PowerBiConnection::create([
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
            ->with('powerbi_connected', true)
            ->with('powerbi_message', 'Power BI connected successfully.');
    }

    /**
     * List workspaces the signed-in account has access to.
     */
    public function workspaces(Request $request)
    {
        $connection = PowerBiConnection::current();
        $accessToken = $connection?->getValidAccessToken();

        if (!$accessToken) {
            return response()->json([
                'success' => false,
                'message' => 'Power BI is not connected. Please connect Power BI first.',
            ], 401);
        }

        $response = Http::withToken($accessToken)
            ->acceptJson()
            ->get('https://api.powerbi.com/v1.0/myorg/groups');

        if ($response->failed()) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch Power BI workspaces.',
                'status' => $response->status(),
                'response' => $response->json(),
            ], $response->status());
        }

        return response()->json([
            'success' => true,
            'powerbi' => [
                'account_name' => $connection->account_name,
                'account_email' => $connection->account_email,
            ],
            'workspaces' => $response->json()['value'] ?? [],
        ]);
    }

    /**
     * List reports within a given workspace.
     */
    public function reports(Request $request, string $workspaceId)
    {
        $connection = PowerBiConnection::current();
        $accessToken = $connection?->getValidAccessToken();

        if (!$accessToken) {
            return response()->json([
                'success' => false,
                'message' => 'Power BI is not connected. Please connect Power BI first.',
            ], 401);
        }

        $response = Http::withToken($accessToken)
            ->acceptJson()
            ->get("https://api.powerbi.com/v1.0/myorg/groups/{$workspaceId}/reports");

        if ($response->failed()) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch Power BI reports.',
                'status' => $response->status(),
                'response' => $response->json(),
            ], $response->status());
        }

        return response()->json([
            'success' => true,
            'workspace_id' => $workspaceId,
            'reports' => $response->json()['value'] ?? [],
        ]);
    }

    /**
     * Assign a Power BI report to one or more devices and push it live.
     * Mirrors JiraController::assignDashboard().
     */
    public function assignReport(Request $request)
    {
        $request->validate([
            'report_id' => 'required|string',
            'workspace_id' => 'required|string',
            'report_name' => 'nullable|string',
            'embed_url' => 'required|string',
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
                'powerbi_report_id' => $request->report_id,
                'powerbi_workspace_id' => $request->workspace_id,
                'powerbi_report_name' => $request->report_name,
                'powerbi_embed_url' => $request->embed_url,
                'last_content_type' => 'powerbi_report',
                'last_content_url' => null,
                'last_sequence_id' => null,
                'content_started_at' => now(),
            ]);

            try {
                broadcast(new \App\Events\ContentImage(
                    $device->device_id,
                    (string) $request->report_id,
                    'powerbi_report',
                    now()->toIso8601String(),
                    null,
                    null,
                    null
                ));
            } catch (\Throwable $e) {
                \Log::warning('[PowerBI] Live push failed, device will pick up report on next reconnect', [
                    'device_id' => $device->device_id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $count = $devices->count();

        return response()->json([
            'success' => true,
            'message' => $count === 1
                ? 'Report is now displaying on ' . $devices->first()->name
                : "Report is now displaying on {$count} devices.",
        ]);
    }

    /**
     * What the TV client polls: returns the assigned report plus a FRESH
     * access token every time, so the client never has to handle its own
     * token refresh logic — just re-call this before the token's ~1hr expiry.
     */
    public function deviceReport(string $deviceId)
    {
        $device = Device::where('device_id', $deviceId)->first();

        if (!$device) {
            return response()->json([
                'success' => false,
                'message' => 'Device not found',
            ], 404);
        }

        if (!$device->powerbi_report_id) {
            return response()->json([
                'success' => false,
                'message' => 'No Power BI report assigned to this device',
            ], 404);
        }

        $connection = PowerBiConnection::current();
        $accessToken = $connection?->getValidAccessToken();

        if (!$accessToken) {
            return response()->json([
                'success' => false,
                'message' => 'Power BI is not connected.',
            ], 401);
        }

        return response()->json([
            'success' => true,
            'device_id' => $device->device_id,
            'report_id' => $device->powerbi_report_id,
            'workspace_id' => $device->powerbi_workspace_id,
            'embed_url' => $device->powerbi_embed_url,
            'access_token' => $accessToken,
            'token_type' => 'Aad',
        ]);
    }

    public function disconnect(Request $request)
    {
        PowerBiConnection::query()->delete();

        return redirect()->route('connectors.index')
            ->with('powerbi_disconnected', true)
            ->with('powerbi_message', 'Power BI has been disconnected.');
    }
}
