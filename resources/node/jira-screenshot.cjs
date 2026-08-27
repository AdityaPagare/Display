// Captures a screenshot of a *real* Jira dashboard page using a headless
// browser, since Jira's CSP (frame-ancestors) blocks embedding it in an
// iframe on our domain and a full top-level navigation there would kill
// the TV app's WebSocket connection.
//
// Each run launches its own throwaway Chromium profile (Puppeteer creates
// and cleans this up itself, so concurrent/killed runs can never collide on
// a shared lock the way a persistent --user-data-dir would on Windows — that
// was tried first and proved unreliable: Chromium's lock isn't purely
// file-existence-based, so a run killed by a timeout could leave the shared
// profile permanently "busy" for every run after it). Instead, the Jira
// session itself is persisted as a plain cookie jar file and re-injected
// into each fresh profile, so the (slower) interactive login below only
// runs once until the session actually expires.
//
// Usage: node jira-screenshot.cjs <dashboardUrl> <outputImagePath>
// Env:   JIRA_TV_EMAIL, JIRA_TV_PASSWORD, JIRA_COOKIES_PATH

const fs = require('node:fs');
const path = require('node:path');
const puppeteer = require('puppeteer');

const [, , dashboardUrl, outputPath] = process.argv;

if (!dashboardUrl || !outputPath) {
    console.error('Usage: node jira-screenshot.cjs <dashboardUrl> <outputImagePath>');
    process.exit(1);
}

const JIRA_EMAIL = process.env.JIRA_TV_EMAIL;
const JIRA_PASSWORD = process.env.JIRA_TV_PASSWORD;
const COOKIES_PATH = process.env.JIRA_COOKIES_PATH || './storage/app/jira-session-cookies.json';
const TMP_ROOT = process.env.JIRA_TMP_ROOT || './storage/app/jira-tmp-profiles';

// Puppeteer's own default temp profile dir depends on os.tmpdir(), which in
// turn depends on TEMP/TMP being set in the process environment — not a
// safe assumption for a web server worker process (Windows services often
// run with a minimal env that omits it, which surfaced as Puppeteer trying
// to mkdtemp() under a literal "undefined\temp\..." path). Using our own
// directory under the app avoids depending on that.
const runProfileDir = path.join(TMP_ROOT, `run-${Date.now()}-${Math.random().toString(16).slice(2)}`);
fs.mkdirSync(runProfileDir, { recursive: true });

// Best-effort cleanup can occasionally lose the race with a Windows file
// handle Chromium's crashpad-handler subprocess hasn't released yet, so a
// stray dir survives here and there. Rather than chase that timing exactly,
// sweep anything left over from more than 10 minutes ago on every run —
// self-heals instead of accumulating indefinitely.
try {
    const staleBefore = Date.now() - 10 * 60 * 1000;
    for (const entry of fs.readdirSync(TMP_ROOT)) {
        const match = entry.match(/^run-(\d+)-/);
        if (match && Number(match[1]) < staleBefore) {
            fs.rmSync(path.join(TMP_ROOT, entry), { recursive: true, force: true });
        }
    }
} catch (e) {
    // best effort
}

// Cookies imported via the Connectors page come from a browser extension
// (e.g. Cookie-Editor) exporting Chrome's cookies-API JSON shape, which
// differs slightly from what CDP's Network.setCookies expects — normalize
// the field names/values rather than assuming the import is already correct.
const SAME_SITE_MAP = { no_restriction: 'None', lax: 'Lax', strict: 'Strict', unspecified: undefined };

function normalizeCookie(cookie) {
    const normalized = {
        name: cookie.name,
        value: cookie.value,
        domain: cookie.domain,
        path: cookie.path || '/',
        secure: !!cookie.secure,
        httpOnly: !!cookie.httpOnly,
    };

    const expires = cookie.expires ?? cookie.expirationDate;
    if (typeof expires === 'number') normalized.expires = expires;

    if (cookie.sameSite) {
        const key = String(cookie.sameSite).toLowerCase();
        normalized.sameSite = SAME_SITE_MAP[key] ?? cookie.sameSite;
    }

    return normalized;
}

function loadCookies() {
    try {
        const raw = JSON.parse(fs.readFileSync(COOKIES_PATH, 'utf8'));
        return Array.isArray(raw) ? raw.map(normalizeCookie) : [];
    } catch (e) {
        return [];
    }
}

function saveCookies(cookies) {
    try {
        fs.mkdirSync(path.dirname(COOKIES_PATH), { recursive: true });
        fs.writeFileSync(COOKIES_PATH, JSON.stringify(cookies), 'utf8');
    } catch (e) {
        console.error('[jira-screenshot] Failed to save session cookies:', e.message);
    }
}

function isLoginUrl(url) {
    return url.includes('id.atlassian.com') || url.includes('/login');
}

// Jira's SPA loads its shell first (URL unchanged, empty body) and only
// redirects to id.atlassian.com/login a few seconds later, once its
// auth-check API calls come back 401/403 — so checking page.url() right
// after `goto()` resolves is too early, and how long it takes varies.
// Rather than a blind fixed wait, this watches the actual dashboard-data
// API response (the definitive signal either way) and also polls
// page.url() as a backup in case the redirect fires without that request.
function waitForAuthOutcome(page, timeoutMs) {
    return new Promise((resolve) => {
        let settled = false;

        const finish = (result) => {
            if (settled) return;
            settled = true;
            page.off('response', onResponse);
            clearInterval(poll);
            clearTimeout(timer);
            resolve(result);
        };

        const onResponse = (response) => {
            const url = response.url();
            if (url.includes('/rest/dashboards/1.0/') && url.includes('.json')) {
                finish(response.ok() ? 'loaded' : 'login');
            }
        };

        page.on('response', onResponse);

        const poll = setInterval(() => {
            if (isLoginUrl(page.url())) finish('login');
        }, 250);

        const timer = setTimeout(() => finish('timeout'), timeoutMs);
    });
}

async function firstVisible(page, selectors, timeout) {
    for (const selector of selectors) {
        try {
            const el = await page.waitForSelector(selector, { visible: true, timeout });
            if (el) return selector;
        } catch (e) {
            // try the next selector
        }
    }
    return null;
}

const LOGIN_DEBUG_PATH = process.env.JIRA_LOGIN_DEBUG_PATH || './storage/app/jira-login-debug.jpg';

async function saveLoginDebugState(page, note) {
    try {
        await page.screenshot({ path: LOGIN_DEBUG_PATH, type: 'jpeg', quality: 70 });
        const title = await page.title().catch(() => '');
        console.error(`[jira-screenshot] Login debug (${note}): url=${page.url()} title=${JSON.stringify(title)} screenshot=${LOGIN_DEBUG_PATH}`);
    } catch (e) {
        console.error('[jira-screenshot] Failed to save login debug screenshot:', e.message);
    }
}

async function login(page) {
    if (!JIRA_EMAIL || !JIRA_PASSWORD) {
        throw new Error('Jira session expired and JIRA_TV_EMAIL / JIRA_TV_PASSWORD are not configured.');
    }

    console.error('[jira-screenshot] Session expired — logging in...');

    try {
        const usernameSelector = await firstVisible(
            page,
            ['#username', 'input[name="username"]', 'input[type="email"]'],
            15000
        );
        if (!usernameSelector) {
            await saveLoginDebugState(page, 'no email field found');
            throw new Error('Could not find Jira login email field (page layout may have changed).');
        }

        await page.type(usernameSelector, JIRA_EMAIL, { delay: 20 });

        const continueSelector = await firstVisible(page, ['#login-submit', 'button[type="submit"]'], 5000);
        if (continueSelector) await page.click(continueSelector);

        const passwordSelector = await firstVisible(
            page,
            ['#password', 'input[name="password"]', 'input[type="password"]'],
            15000
        );
        if (!passwordSelector) {
            await saveLoginDebugState(page, 'no password field found after email step');
            throw new Error('Could not find Jira login password field (SSO/2FA, or a "verify it\'s you" step, may be blocking automated login — see debug screenshot).');
        }

        await page.type(passwordSelector, JIRA_PASSWORD, { delay: 20 });

        const submitSelector = await firstVisible(page, ['#login-submit', 'button[type="submit"]'], 5000);
        if (submitSelector) await page.click(submitSelector);

        await page.waitForNavigation({ waitUntil: 'networkidle2', timeout: 30000 }).catch(() => {});

        if (isLoginUrl(page.url())) {
            await saveLoginDebugState(page, 'still on login page after submitting credentials');
            throw new Error('Still on the Jira login page after submitting credentials — check JIRA_TV_EMAIL/JIRA_TV_PASSWORD, or this Jira site may require SSO/2FA/a verification step which automated login cannot complete (see debug screenshot).');
        }

        console.error('[jira-screenshot] Login successful.');
    } catch (err) {
        if (!err.message.includes('debug screenshot')) {
            await saveLoginDebugState(page, `unexpected error: ${err.message}`);
        }
        throw err;
    }
}

(async () => {
    const browser = await puppeteer.launch({
        headless: 'new',
        userDataDir: runProfileDir,
        args: [
            '--window-size=1920,1080',
            '--no-sandbox',
            '--disable-dev-shm-usage',
            // Chromium's async DNS resolver can fail outright when launched
            // from a restricted Windows service context (no interactive
            // session) — falls back to the OS resolver, which works fine here.
            '--disable-features=AsyncDns',
        ],
        defaultViewport: { width: 1920, height: 1080 },
        // Default launch discovers the DevTools endpoint by parsing Chromium's
        // stdout for its "listening on ws://" line — fragile when Node itself
        // is spawned nested inside another process's stdio handling (PHP's
        // Process facade here), which surfaced as launches reliably timing
        // out (misreported by Puppeteer as "already running" — see
        // BrowserLauncher.ts, which blames any post-launch failure on a
        // pre-existing lockfile without checking the real cause). Pipe
        // transport talks over a dedicated file descriptor instead, sidestepping
        // that stdout-parsing path entirely.
        pipe: true,
    });

    try {
        const page = await browser.newPage();
        const client = await page.createCDPSession();

        const savedCookies = loadCookies();
        if (savedCookies.length) {
            await client.send('Network.setCookies', { cookies: savedCookies });
        }

        const outcomePromise = waitForAuthOutcome(page, 8000);
        // 'networkidle2' can simply never fire here — Jira's SPA keeps making
        // background analytics/logging calls continuously, so the network
        // never actually goes quiet. waitForAuthOutcome() (already running
        // concurrently) is the real readiness signal; this just needs the
        // page's own navigation/JS to have started.
        await page.goto(dashboardUrl, { waitUntil: 'domcontentloaded', timeout: 30000 });
        let outcome = await outcomePromise;

        if (outcome !== 'login' && isLoginUrl(page.url())) outcome = 'login'; // in case goto() itself already landed on the redirect

        if (outcome === 'login') {
            await login(page);

            const secondOutcomePromise = waitForAuthOutcome(page, 8000);
            // 'networkidle2' can simply never fire here — Jira's SPA keeps making
        // background analytics/logging calls continuously, so the network
        // never actually goes quiet. waitForAuthOutcome() (already running
        // concurrently) is the real readiness signal; this just needs the
        // page's own navigation/JS to have started.
        await page.goto(dashboardUrl, { waitUntil: 'domcontentloaded', timeout: 30000 });
            const secondOutcome = await secondOutcomePromise;

            if (secondOutcome === 'login' || isLoginUrl(page.url())) {
                throw new Error('Still redirected to the Jira login page after authenticating — check JIRA_TV_EMAIL/JIRA_TV_PASSWORD.');
            }

            const { cookies } = await client.send('Network.getAllCookies');
            saveCookies(cookies);
        }

        // Dashboard gadgets fetch their data async after the shell loads — give them a moment to settle.
        await new Promise((resolve) => setTimeout(resolve, 1500));

        // Every capture launches a fresh throwaway profile (see comment at
        // top), so Atlassian's cookie-consent banner has no "already
        // dismissed" state to remember and would otherwise show up across
        // the whole dashboard on every single refresh. Best-effort dismiss —
        // if the banner isn't there (or its markup changes), just move on.
        await page.evaluate(() => {
            const byId = document.getElementById('onetrust-accept-btn-handler');
            if (byId) { byId.click(); return; }
            const byText = [...document.querySelectorAll('button')]
                .find((b) => b.textContent.trim().toLowerCase() === 'accept all');
            if (byText) byText.click();
        }).catch(() => {});
        await new Promise((resolve) => setTimeout(resolve, 300));

        await page.screenshot({ path: outputPath, type: 'jpeg', quality: 85 });

        console.error('[jira-screenshot] Screenshot saved:', outputPath);
    } finally {
        await browser.close();
        try {
            fs.rmSync(runProfileDir, { recursive: true, force: true });
        } catch (e) {
            // best effort — the startup sweep above will catch it next time if this fails
        }
    }
})().catch((err) => {
    console.error('[jira-screenshot] Failed:', err.message || err);
    process.exit(1);
});
