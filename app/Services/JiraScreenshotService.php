<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use RuntimeException;

/**
 * Renders the real Jira dashboard page with a headless browser and returns
 * a screenshot. Jira's CSP blocks embedding the page in an iframe from our
 * domain, and a full top-level navigation there would kill the TV app's
 * WebSocket connection — so this is the only way to show the actual Jira
 * UI while keeping live push-to-switch working.
 */
class JiraScreenshotService
{
    protected const FRESH_FOR_SECONDS = 8;
    // The interactive login flow (only runs once until the session expires)
    // can legitimately take 60-70s in its worst case across all its waits,
    // so needs real headroom beyond a normal capture — a login attempt that
    // hit this timeout showed up as confusing partial output mixed with
    // Windows' own "process could not be terminated" noise.
    protected const PROCESS_TIMEOUT_SECONDS = 100;
    // Must stay comfortably above PROCESS_TIMEOUT_SECONDS so the lock can
    // never expire while a render is still legitimately running — otherwise
    // a second request could sneak in and launch a second Chromium against
    // the same profile dir while the first is still using it.
    protected const LOCK_TIMEOUT_SECONDS = 130;

    public function capture(string $dashboardId, string $dashboardUrl): string
    {
        $cachePath = $this->cachePath($dashboardId);

        if ($this->isFresh($cachePath)) {
            return File::get($cachePath);
        }

        $lock = Cache::lock("jira_screenshot_lock_{$dashboardId}", self::LOCK_TIMEOUT_SECONDS);

        return $lock->block(self::PROCESS_TIMEOUT_SECONDS + 10, function () use ($dashboardId, $dashboardUrl, $cachePath) {
            // Another request may have refreshed it while we were waiting for the lock.
            if ($this->isFresh($cachePath)) {
                return File::get($cachePath);
            }

            $this->render($dashboardUrl, $cachePath);

            return File::get($cachePath);
        });
    }

    protected function isFresh(string $cachePath): bool
    {
        return File::exists($cachePath)
            && (time() - File::lastModified($cachePath)) < self::FRESH_FOR_SECONDS;
    }

    protected function cachePath(string $dashboardId): string
    {
        $path = storage_path('app/jira-screenshots/' . $dashboardId . '.jpg');
        File::ensureDirectoryExists(dirname($path));

        return $path;
    }

    protected function render(string $dashboardUrl, string $outputPath): void
    {
        $scriptPath = resource_path('node/jira-screenshot.cjs');
        $tempPath = $outputPath . '.tmp-' . uniqid();

        $result = Process::path(base_path())
            ->timeout(self::PROCESS_TIMEOUT_SECONDS)
            ->env($this->nodeEnvironment())
            ->run(['node', $scriptPath, $dashboardUrl, $tempPath]);

        if (!$result->successful() || !File::exists($tempPath)) {
            File::delete($tempPath);

            Log::error('[Jira] Screenshot capture failed', [
                'dashboard_url' => $dashboardUrl,
                'exit_code' => $result->exitCode(),
                'error' => trim($result->errorOutput()),
            ]);

            throw new RuntimeException(
                'Failed to capture Jira dashboard: ' . (trim($result->errorOutput()) ?: 'unknown error')
            );
        }

        File::move($tempPath, $outputPath);
    }

    /**
     * The web server worker's process environment only contains what Laravel
     * loaded from .env — verified via a direct dump (see PR discussion) that
     * NONE of the normal Windows system variables Node/Chromium need (PATH,
     * SystemRoot, TEMP, USERPROFILE, ...) are inherited here. Without these,
     * failures show up in confusing, indirect ways: `node`/`taskkill` not
     * found, Puppeteer's own os.tmpdir()-based bookkeeping crashing, and
     * Chromium's DNS resolver failing outright. Symfony Process merges this
     * on top of whatever the worker does have, so this only needs to cover
     * what's actually missing.
     */
    protected function nodeEnvironment(): array
    {
        $windir = getenv('WINDIR') ?: getenv('SystemRoot') ?: 'C:\\Windows';
        $system32 = $windir . '\\System32';
        $tempDir = $this->writableTempDir();

        $path = (string) getenv('PATH');
        if (!str_contains(strtolower($path), strtolower($system32))) {
            $path = trim($path . PATH_SEPARATOR . $system32 . PATH_SEPARATOR . $windir, PATH_SEPARATOR);
        }

        return [
            'JIRA_TV_EMAIL' => (string) config('services.jira.tv_email'),
            'JIRA_TV_PASSWORD' => (string) config('services.jira.tv_password'),
            'JIRA_COOKIES_PATH' => storage_path('app/jira-session-cookies.json'),
            'JIRA_TMP_ROOT' => storage_path('app/jira-tmp-profiles'),
            'JIRA_LOGIN_DEBUG_PATH' => storage_path('app/jira-login-debug.jpg'),
            'PATH' => $path,
            'SystemRoot' => $windir,
            'windir' => $windir,
            'SystemDrive' => getenv('SystemDrive') ?: 'C:',
            'ComSpec' => getenv('ComSpec') ?: ($windir . '\\system32\\cmd.exe'),
            'TEMP' => $tempDir,
            'TMP' => $tempDir,
            'USERPROFILE' => getenv('USERPROFILE') ?: $tempDir,
            'PATHEXT' => getenv('PATHEXT') ?: '.COM;.EXE;.BAT;.CMD',
        ];
    }

    protected function writableTempDir(): string
    {
        $dir = storage_path('app/tmp');
        File::ensureDirectoryExists($dir);

        return $dir;
    }
}
