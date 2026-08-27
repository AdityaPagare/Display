<?php

namespace App\Http\Controllers\Connectors;

use App\Models\JiraConnection;
use App\Models\Device;
use App\Http\Controllers\Controller;
use App\Services\JiraScreenshotService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class JiraController extends Controller
{
    /**
     * Start Jira OAuth 2.0 authorization.
     */
    public function connect(Request $request)
    {
        $state = Str::random(64);

        // Store OAuth state in session
        $request->session()->put('jira_oauth_state', $state);

        $query = http_build_query([
            'audience' => 'api.atlassian.com',
            'client_id' => config('services.jira.client_id'),
            'scope' => config('services.jira.scope'),
            'redirect_uri' => config('services.jira.redirect_uri'),
            'state' => $state,
            'response_type' => 'code',
            'prompt' => 'consent',
        ]);

        $authorizationUrl =
            config('services.jira.authorize_url') . '?' . $query;

        return redirect($authorizationUrl);
    }

    /**
     * Jira OAuth callback.
     */
    public function callback(Request $request)
    {
        // Check if Atlassian returned an error
        if ($request->has('error')) {
            return response()->json([
                'success' => false,
                'error' => $request->get('error'),
                'description' => $request->get('error_description'),
            ], 400);
        }

        // Validate OAuth state
        $expectedState = $request->session()->pull('jira_oauth_state');

        if (
            !$expectedState ||
            !hash_equals($expectedState, $request->get('state', ''))
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid OAuth state.',
            ], 400);
        }

        // Get authorization code
        $code = $request->get('code');

        if (!$code) {
            return response()->json([
                'success' => false,
                'message' => 'Authorization code was not returned by Jira.',
            ], 400);
        }

        // Exchange authorization code for access token
        $tokenResponse = Http::asJson()->post(
            config('services.jira.token_url'),
            [
                'grant_type' => 'authorization_code',
                'client_id' => config('services.jira.client_id'),
                'client_secret' => config('services.jira.client_secret'),
                'code' => $code,
                'redirect_uri' => config('services.jira.redirect_uri'),
            ]
        );

        if ($tokenResponse->failed()) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to obtain Jira access token.',
                'jira_response' => $tokenResponse->json(),
            ], 400);
        }

        $tokens = $tokenResponse->json();

        // // Store Jira OAuth information in session
        // $request->session()->put('jira_access_token', $tokens['access_token']);
        // $request->session()->put('jira_refresh_token', $tokens['refresh_token'] ?? null);

        // Get Jira sites accessible by this OAuth connection
        $resourcesResponse = Http::withToken(
            $tokens['access_token']
        )
            ->acceptJson()
            ->get(
                config('services.jira.accessible_resources_url')
            );

        if ($resourcesResponse->failed()) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve Jira accessible resources.',
                'jira_response' => $resourcesResponse->json(),
            ], 400);
        }

        $resources = $resourcesResponse->json();

        if (empty($resources)) {
            return response()->json([
                'success' => false,
                'message' => 'No Jira sites are accessible for this account.',
            ], 400);
        }

        // For now use the first Jira site
        // $jiraSite = $resources[0];
        // // Store Jira connection in session
        // $request->session()->put('jira_connection', [
        //     'access_token' => $tokens['access_token'],
        //     'refresh_token' => $tokens['refresh_token'] ?? null,
        //     'cloud_id' => $jiraSite['id'] ?? null,
        //     'site_url' => $jiraSite['url'] ?? null,
        //     'site_name' => $jiraSite['name'] ?? null,
        //     'scopes' => $jiraSite['scopes'] ?? [],
        // ]);


        // // Store Jira site information in session
        // $request->session()->put('jira_cloud_id', $jiraSite['id'] ?? null);
        // $request->session()->put('jira_site_url', $jiraSite['url'] ?? null);
        // $request->session()->put('jira_site_name', $jiraSite['name'] ?? null);


        // For now use the first Jira site
        $jiraSite = $resources[0];

        // Persist Jira connection in the DB (not session) so any device —
        // including the webOS/Tizen TV apps — can use it, not just this browser.
        JiraConnection::query()->delete();

        JiraConnection::create([
            'access_token' => $tokens['access_token'],
            'refresh_token' => $tokens['refresh_token'] ?? null,
            'cloud_id' => $jiraSite['id'] ?? null,
            'site_url' => $jiraSite['url'] ?? null,
            'site_name' => $jiraSite['name'] ?? null,
            'expires_at' => isset($tokens['expires_in'])
                ? now()->addSeconds((int) $tokens['expires_in'])
                : null,
        ]);

        return redirect()->route('connectors.index')
            ->with('jira_connected', true)
            ->with('jira_message', 'Jira connected successfully.');
    }


    /**
     * Get Jira dashboards.
     */
    public function dashboards(Request $request)
    {
        // $accessToken = $request->session()->get('jira_access_token');
        // $cloudId = $request->session()->get('jira_cloud_id');

        $connection = JiraConnection::current();
        $accessToken = $connection?->getValidAccessToken();
        $cloudId = $connection?->cloud_id;

        \Log::info('[Jira] Dashboard connection check', [
            'connection_found' => $connection !== null,
            'cloud_id' => $cloudId,
            'has_access_token' => !empty($accessToken),
            'expires_at' => $connection?->expires_at,
        ]);

        if (!$accessToken || !$cloudId) {
            return response()->json([
                'success' => false,
                'message' => 'Jira is not connected. Please connect Jira first.',
            ], 401);
        }

        $response = Http::withToken($accessToken)
            ->acceptJson()
            ->get(
                "https://api.atlassian.com/ex/jira/{$cloudId}/rest/api/3/dashboard"
            );

        if ($response->failed()) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch Jira dashboards.',
                'status' => $response->status(),
                'jira_response' => $response->json(),
            ], $response->status());
        }

        return response()->json([
            'success' => true,
            'jira' => [
                'cloud_id' => $cloudId,
                //     'site_url' => $request->session()->get('jira_site_url'),
                //     'site_name' => $request->session()->get('jira_site_name'),
                // ],
                // 'dashboards' => $response->json(),

                'site_url' => $connection->site_url,
                'site_name' => $connection->site_name,
            ],
            'dashboards' => $response->json(),
        ]);
    }

    /**
 * Assign a Jira dashboard to a specific device and push it live.
 */


    public function deviceDashboard($deviceId)
{
    $device = Device::where('device_id', $deviceId)->first();

    if (!$device) {
        return response()->json([
            'success' => false,
            'message' => 'Device not found',
        ], 404);
    }

    if (!$device->jira_dashboard_id) {
        return response()->json([
            'success' => false,
            'message' => 'No Jira dashboard assigned to this device',
        ], 404);
    }

    return response()->json([
        'success' => true,
        'device_id' => $device->device_id,
        'dashboard_id' => (string) $device->jira_dashboard_id,
    ]);
}

public function assignDashboard(Request $request)
{
    $request->validate([
        'dashboard_id'  => 'required|string',
        'device_id'     => 'required_without:device_ids|string|exists:devices,device_id',
        'device_ids'    => 'required_without:device_id|array',
        'device_ids.*'  => 'string|exists:devices,device_id',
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
            'jira_dashboard_id'  => $request->dashboard_id,
            'last_content_type'  => 'jira_dashboard',
            'last_content_url'   => null,
            'last_sequence_id'   => null,
            'content_started_at' => now(),
        ]);

        try {
           broadcast(new \App\Events\ContentImage(
    $device->device_id,
    (string) $request->dashboard_id,
    'jira_dashboard',
    now()->toIso8601String(),
    null,
    null,
    \App\Models\JiraConnection::current()?->site_url
));
        } catch (\Throwable $e) {
            \Log::warning('[Jira] Live push failed, device will pick up dashboard on next reconnect', [
                'device_id' => $device->device_id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    $count = $devices->count();

    return response()->json([
        'success' => true,
        'message' => $count === 1
            ? 'Dashboard is now displaying on ' . $devices->first()->name
            : "Dashboard is now displaying on {$count} devices.",
    ]);
}

    /**
     * Screenshot of the real, live Jira dashboard page (headless-browser
     * rendered) — for the TV app, which polls this instead of trying to
     * iframe/navigate to Jira directly (see JiraScreenshotService).
     */
    public function dashboardScreenshot(Request $request, string $dashboardId, JiraScreenshotService $screenshots)
    {
        $connection = JiraConnection::current();

        if (!$connection?->site_url) {
            return response('Jira is not connected.', 401);
        }

        $dashboardUrl = rtrim($connection->site_url, '/') . '/jira/dashboards/' . urlencode($dashboardId);

        try {
            $image = $screenshots->capture($dashboardId, $dashboardUrl);
        } catch (\Throwable $e) {
            \Log::error('[Jira] Dashboard screenshot failed', [
                'dashboard_id' => $dashboardId,
                'error' => $e->getMessage(),
            ]);

            return response('Failed to capture Jira dashboard.', 502);
        }

        return response($image, 200)
            ->header('Content-Type', 'image/jpeg')
            ->header('Cache-Control', 'no-store');
    }

    /**
     * Get gadgets from a Jira dashboard.
     */
    public function dashboardGadgets(Request $request, string $dashboardId)
    {
        // $accessToken = $request->session()->get('jira_access_token');
        // $cloudId = $request->session()->get('jira_cloud_id');

        $connection = JiraConnection::current();
       $accessToken = $connection?->getValidAccessToken();
        $cloudId = $connection?->cloud_id;

        if (!$accessToken || !$cloudId) {
            return response()->json([
                'success' => false,
                'message' => 'Jira is not connected. Please connect Jira first.',
            ], 401);
        }

        $response = Http::withToken($accessToken)
            ->acceptJson()
            ->get(
                "https://api.atlassian.com/ex/jira/{$cloudId}/rest/api/3/dashboard/{$dashboardId}/gadget"
            );

        if ($response->failed()) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch Jira dashboard gadgets.',
                'status' => $response->status(),
                'jira_response' => $response->json(),
            ], $response->status());
        }

        return response()->json([
            'success' => true,
            'dashboard_id' => $dashboardId,
            'gadgets' => $response->json(),
        ]);
    }

    /**
     * Get a complete Jira dashboard for BioDisplay.
     */
    public function dashboard(Request $request, string $dashboardId)
    {
        // $accessToken = $request->session()->get('jira_access_token');
        // $cloudId = $request->session()->get('jira_cloud_id');


        $connection = JiraConnection::current();
        $accessToken = $connection?->getValidAccessToken();
        $cloudId = $connection?->cloud_id;

        if (!$accessToken || !$cloudId) {
            return response()->json([
                'success' => false,
                'message' => 'Jira is not connected. Please connect Jira first.',
            ], 401);
        }

        /*
    |--------------------------------------------------------------------------
    | 1. Get Jira dashboards
    |--------------------------------------------------------------------------
    */

        $dashboardResponse = Http::withToken($accessToken)
            ->acceptJson()
            ->get(
                "https://api.atlassian.com/ex/jira/{$cloudId}/rest/api/3/dashboard"
            );

        if ($dashboardResponse->failed()) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch Jira dashboards.',
                'status' => $dashboardResponse->status(),
                'jira_response' => $dashboardResponse->json(),
            ], $dashboardResponse->status());
        }

        $dashboards = $dashboardResponse->json()['dashboards'] ?? [];

        /*
    |--------------------------------------------------------------------------
    | 2. Find requested dashboard
    |--------------------------------------------------------------------------
    */

        $selectedDashboard = collect($dashboards)
            ->firstWhere('id', (string) $dashboardId);

        if (!$selectedDashboard) {
            return response()->json([
                'success' => false,
                'message' => 'Jira dashboard not found.',
                'dashboard_id' => $dashboardId,
            ], 404);
        }

        /*
    |--------------------------------------------------------------------------
    | 3. Get dashboard gadgets
    |--------------------------------------------------------------------------
    */

        $gadgetsResponse = Http::withToken($accessToken)
            ->acceptJson()
            ->get(
                "https://api.atlassian.com/ex/jira/{$cloudId}/rest/api/3/dashboard/{$dashboardId}/gadget"
            );

        if ($gadgetsResponse->failed()) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch Jira dashboard gadgets.',
                'status' => $gadgetsResponse->status(),
                'jira_response' => $gadgetsResponse->json(),
            ], $gadgetsResponse->status());
        }

        $gadgets = $gadgetsResponse->json()['gadgets'] ?? [];

        /*
    |--------------------------------------------------------------------------
    | 4. Get live data for "Assigned to Me"
    |--------------------------------------------------------------------------
    */

        $assignedIssues = [];

        $assignedIssuesResponse = Http::withToken($accessToken)
            ->acceptJson()
            ->get(
                "https://api.atlassian.com/ex/jira/{$cloudId}/rest/api/3/search/jql",
                [
                    'jql' => 'assignee = currentUser() ORDER BY updated DESC',
                    'maxResults' => 20,
                    'fields' => 'summary,status,priority,assignee,project,duedate,updated',
                ]
            );

        if ($assignedIssuesResponse->successful()) {

            $rawIssues = $assignedIssuesResponse->json()['issues'] ?? [];

            $assignedIssues = collect($rawIssues)
                ->map(function ($issue) {

                    $fields = $issue['fields'] ?? [];

                    return [
                        'id' => $issue['id'] ?? null,

                        'key' => $issue['key'] ?? null,

                        'summary' => $fields['summary'] ?? null,

                        'status' => [
                            'id' => $fields['status']['id'] ?? null,
                            'name' => $fields['status']['name'] ?? null,
                            'category' => $fields['status']['statusCategory']['name'] ?? null,
                        ],

                        'priority' => [
                            'id' => $fields['priority']['id'] ?? null,
                            'name' => $fields['priority']['name'] ?? null,
                        ],

                        'assignee' => [
                            'account_id' => $fields['assignee']['accountId'] ?? null,
                            'display_name' => $fields['assignee']['displayName'] ?? null,
                        ],

                        'project' => [
                            'id' => $fields['project']['id'] ?? null,
                            'key' => $fields['project']['key'] ?? null,
                            'name' => $fields['project']['name'] ?? null,
                        ],

                        'due_date' => $fields['duedate'] ?? null,

                        'updated' => $fields['updated'] ?? null,
                    ];
                })
                ->values()
                ->all();
        }

        /*
    |--------------------------------------------------------------------------
    | 5. Normalize gadgets for BioDisplay
    |--------------------------------------------------------------------------
    */

        $normalizedGadgets = collect($gadgets)
            ->map(function ($gadget) use ($assignedIssues) {

                $type = 'unknown';
                $data = [];

                $moduleKey = $gadget['moduleKey'] ?? '';
                $uri = $gadget['uri'] ?? '';

                /*
             * Identify gadget type
             */

                if (
                    str_contains($moduleKey, 'introduction-dashboard-item')
                ) {
                    $type = 'introduction';

                    $data = [
                        'message' => 'Welcome to Jira',
                    ];
                } elseif (
                    str_contains($uri, 'project-gadget')
                ) {
                    $type = 'project';

                    $data = [
                        'projects' => [],
                    ];
                } elseif (
                    str_contains($uri, 'assigned-to-me-gadget')
                ) {
                    $type = 'assigned-to-me';

                    $data = [
                        'issues' => $assignedIssues,
                        'total' => count($assignedIssues),
                    ];
                } elseif (
                    str_contains($uri, 'activitystream-gadget')
                ) {
                    $type = 'activity-stream';

                    $data = [
                        'activities' => [],
                    ];
                }

                return [
                    'id' => $gadget['id'] ?? null,
                    'title' => $gadget['title'] ?? null,
                    'type' => $type,
                    'color' => $gadget['color'] ?? null,

                    'position' => [
                        'row' => $gadget['position']['row'] ?? 0,
                        'column' => $gadget['position']['column'] ?? 0,
                    ],

                    'data' => $data,
                ];
            })
            ->values()
            ->all();

        /*
    |--------------------------------------------------------------------------
    | 6. Return complete BioDisplay dashboard
    |--------------------------------------------------------------------------
    */

        return response()->json([
            'success' => true,

            // 'jira' => [
            //     'cloud_id' => $cloudId,
            //     'site_url' => $request->session()->get('jira_site_url'),
            //     'site_name' => $request->session()->get('jira_site_name'),
            // ],

            // 'dashboard' => [

            'jira' => [
                'cloud_id' => $cloudId,
                'site_url' => $connection->site_url,
                'site_name' => $connection->site_name,
            ],

            'dashboard' => [
                'id' => $selectedDashboard['id'] ?? $dashboardId,
                'name' => $selectedDashboard['name'] ?? 'Jira Dashboard',
                'is_favourite' => $selectedDashboard['isFavourite'] ?? false,
                'is_writable' => $selectedDashboard['isWritable'] ?? false,

                'gadgets' => $normalizedGadgets,
            ],
        ]);
    }

    /**
     * Get issues assigned to the current Jira user.
     */
    public function assignedIssues(Request $request)
    {
        // $accessToken = $request->session()->get('jira_access_token');
        // $cloudId = $request->session()->get('jira_cloud_id');

        $connection = JiraConnection::current();
        $accessToken = $connection?->getValidAccessToken();
        $cloudId = $connection?->cloud_id;

        if (!$accessToken || !$cloudId) {
            return response()->json([
                'success' => false,
                'message' => 'Jira is not connected. Please connect Jira first.',
            ], 401);
        }

        $jql = 'assignee = currentUser() ORDER BY updated DESC';

        $response = Http::withToken($accessToken)
            ->acceptJson()
            ->get(
                "https://api.atlassian.com/ex/jira/{$cloudId}/rest/api/3/search/jql",
                [
                    'jql' => $jql,
                    'maxResults' => 20,
                    'fields' => 'summary,status,priority,assignee,project,duedate,updated',
                ]
            );

        if ($response->failed()) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch assigned Jira issues.',
                'status' => $response->status(),
                'jira_response' => $response->json(),
            ], $response->status());
        }

        $data = $response->json();

        return response()->json([
            'success' => true,

            'jira' => [
                'cloud_id' => $cloudId,
                //     'site_url' => $request->session()->get('jira_site_url'),
                //     'site_name' => $request->session()->get('jira_site_name'),
                // ],

                // 'issues' => $data['issues'] ?? [],


                'site_url' => $connection->site_url,
                'site_name' => $connection->site_name,
            ],

            'issues' => $data['issues'] ?? [],
        ]);
    }

    /**
     * Get Jira issue details.
     */
    public function issue(Request $request, string $issueKey)
    {
        // Check if Jira is connected
        // $jiraConnection = session('jira_connection');

        // if (!$jiraConnection) {
        //     return response()->json([
        //         'success' => false,
        //         'message' => 'Jira is not connected. Please connect Jira first.',
        //     ], 401);
        // }

        // $accessToken = $jiraConnection['access_token'];
        // $cloudId = $jiraConnection['cloud_id'];
        // Check if Jira is connected
        $jiraConnection = JiraConnection::current();

        if (!$jiraConnection) {
            return response()->json([
                'success' => false,
                'message' => 'Jira is not connected. Please connect Jira first.',
            ], 401);
        }

        $accessToken = $jiraConnection->access_token;
        $cloudId = $jiraConnection->cloud_id;
        if (!$accessToken || !$cloudId) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid Jira connection.',
            ], 401);
        }

        // Call Jira API
        $response = Http::withToken($accessToken)
            ->acceptJson()
            ->get(
                "https://api.atlassian.com/ex/jira/{$cloudId}/rest/api/3/issue/" .
                    urlencode($issueKey)
            );

        if ($response->failed()) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve Jira issue.',
                'jira_response' => $response->json(),
            ], $response->status());
        }

        $issue = $response->json();

        return response()->json([
            'success' => true,

            'jira' => [
                'cloud_id' => $cloudId,
                // 'site_url' => $jiraConnection['site_url'] ?? null,
                // 'site_name' => $jiraConnection['site_name'] ?? null,
                'site_url' => $jiraConnection->site_url,
                'site_name' => $jiraConnection->site_name,
            ],

            'issue' => $issue,
        ]);
    }


    public function disconnect(Request $request)
{
    JiraConnection::query()->delete();

    return redirect()->route('connectors.index')
        ->with('jira_disconnected', true)
        ->with('jira_message', 'Jira has been disconnected.');
}
}
