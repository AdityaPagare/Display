<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'reverb_client' => [
        'host' => env('REVERB_HOST'),
        'port' => env('REVERB_PORT'),
        'key'  => env('REVERB_APP_KEY'),
    ],

    // Jira OAuth 2.0 configuration
    'jira' => [
        'client_id' => env('JIRA_CLIENT_ID'),
        'client_secret' => env('JIRA_CLIENT_SECRET'),
        'redirect_uri' => env('JIRA_REDIRECT_URI'),
        'scope' => env('JIRA_SCOPE', 'read:jira-work'),

        'authorize_url' => 'https://auth.atlassian.com/authorize',
        'token_url' => 'https://auth.atlassian.com/oauth/token',
        'accessible_resources_url' => 'https://api.atlassian.com/oauth/token/accessible-resources',
    ],

    // Power BI delegated OAuth 2.0 configuration (Azure AD)
    'powerbi' => [
        'client_id' => env('POWERBI_CLIENT_ID'),
        'client_secret' => env('POWERBI_CLIENT_SECRET'),
        'tenant_id' => env('POWERBI_TENANT_ID'),
        'redirect_uri' => env('POWERBI_REDIRECT_URI'),
        'scope' => env(
            'POWERBI_SCOPE',
            'https://analysis.windows.net/powerbi/api/Report.Read.All ' .
                'https://analysis.windows.net/powerbi/api/Dashboard.Read.All ' .
                'https://analysis.windows.net/powerbi/api/Workspace.Read.All ' .
                'offline_access openid profile'
        ),
    ],
    // SharePoint delegated OAuth 2.0 configuration (Azure AD / Microsoft Graph)
    'sharepoint' => [
        'client_id' => env('SHAREPOINT_CLIENT_ID'),
        'client_secret' => env('SHAREPOINT_CLIENT_SECRET'),
        'tenant_id' => env('SHAREPOINT_TENANT_ID'),
        'redirect_uri' => env('SHAREPOINT_REDIRECT_URI'),
        'scope' => env(
            'SHAREPOINT_SCOPE',
            'https://graph.microsoft.com/Sites.Read.All ' .
                'https://graph.microsoft.com/Files.Read.All ' .
                'offline_access openid profile'
        ),
    ],

];
