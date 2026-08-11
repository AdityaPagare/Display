<?php

namespace App\Http\Controllers\Connectors;
use App\Models\JiraConnection;
use App\Http\Controllers\Controller;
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

        return response()->json([
            'success' => true,
            'message' => 'Jira connected successfully.',

            'jira' => [
                'cloud_id' => $jiraSite['id'] ?? null,
                'name' => $jiraSite['name'] ?? null,
                'url' => $jiraSite['url'] ?? null,
                'scopes' => $jiraSite['scopes'] ?? [],
            ],

            // Don't expose actual tokens
            'token_received' => !empty($tokens['access_token']),
            'refresh_token_received' => !empty($tokens['refresh_token']),
        ]);
    }


    /**
     * Get Jira dashboards.
     */
    public function dashboards(Request $request)
    {
        // $accessToken = $request->session()->get('jira_access_token');
        // $cloudId = $request->session()->get('jira_cloud_id');

          $connection = JiraConnection::current();
        $accessToken = $connection?->access_token;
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
     * Get gadgets from a Jira dashboard.
     */
    public function dashboardGadgets(Request $request, string $dashboardId)
    {
        // $accessToken = $request->session()->get('jira_access_token');
        // $cloudId = $request->session()->get('jira_cloud_id');

         $connection = JiraConnection::current();
        $accessToken = $connection?->access_token;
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
    $accessToken = $connection?->access_token;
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
        $accessToken = $connection?->access_token;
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
}
