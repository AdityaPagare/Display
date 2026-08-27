<?php

namespace App\Console\Commands;

use App\Models\JiraConnection;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;

/**
 * Opens a real, visible browser window for a human to log in to Jira in —
 * including the CAPTCHA and any MFA/email-code step, which the automated
 * screenshot capture can't and shouldn't do itself. Must be run from an
 * interactive terminal on a machine with a desktop session (not by the web
 * server), since it needs to actually show a window.
 */
class JiraInteractiveLogin extends Command
{
    protected $signature = 'jira:login {dashboardId? : A dashboard ID to open — any dashboard works, this just needs a Jira page to log in on}';

    protected $description = 'Open a visible browser window to manually log in to Jira for the TV screenshot feature';

    public function handle(): int
    {
        $connection = JiraConnection::current();

        if (!$connection?->site_url) {
            $this->error('Jira is not connected yet — connect it from the Connectors page first.');
            return self::FAILURE;
        }

        $dashboardId = $this->argument('dashboardId') ?? '10000';
        $dashboardUrl = rtrim($connection->site_url, '/') . '/jira/dashboards/' . urlencode($dashboardId);

        $this->info("Opening a Chrome window to {$dashboardUrl} — log in there, including any CAPTCHA or email code.");
        $this->info('This terminal will wait for you; it detects automatically once you reach the dashboard.');

        $result = Process::path(base_path())
            ->timeout(600)
            ->env([
                'JIRA_COOKIES_PATH' => storage_path('app/jira-session-cookies.json'),
                'JIRA_LOGIN_PROFILE_ROOT' => storage_path('app/jira-login-profile'),
            ])
            ->run(
                ['node', resource_path('node/jira-interactive-login.cjs'), $dashboardUrl],
                fn ($type, $output) => $this->output->write($output)
            );

        if (!$result->successful()) {
            $this->error('Login did not complete: ' . trim($result->errorOutput() ?: $result->output()));
            return self::FAILURE;
        }

        $this->info('Session saved. The TV display will pick it up on its next refresh.');
        return self::SUCCESS;
    }
}
