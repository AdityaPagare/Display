// One-time, human-driven Jira login. Run this yourself from a terminal
// (not spawned by the web server) — it opens a REAL, visible Chrome window.
// Log in normally in that window, including the CAPTCHA and any email
// verification code. Because it's the same browser/machine that will later
// run the headless captures, Atlassian treats it as an already-verified
// device afterward instead of a stranger — which is why cookies exported
// from your everyday browser didn't work (different device/session
// fingerprint).
//
// Usage: node jira-interactive-login.cjs <dashboardUrl>
// Env:   JIRA_COOKIES_PATH

const fs = require('node:fs');
const path = require('node:path');
const puppeteer = require('puppeteer');

const dashboardUrl = process.argv[2];
if (!dashboardUrl) {
    console.error('Usage: node jira-interactive-login.cjs <dashboardUrl>');
    process.exit(1);
}

const COOKIES_PATH = process.env.JIRA_COOKIES_PATH || './storage/app/jira-session-cookies.json';
// A fresh profile every run — reusing one across attempts risks a stale
// service-worker cache in it serving a cached "success" response for the
// dashboard API during the check below even before you've actually finished
// logging in, which is exactly what caused the last two attempts to save an
// incomplete, logged-out cookie set (missing the real session token).
const PROFILE_DIR = path.join(
    process.env.JIRA_LOGIN_PROFILE_ROOT || './storage/app/jira-login-profile',
    `attempt-${Date.now()}`
);

function saveCookies(cookies) {
    fs.mkdirSync(path.dirname(COOKIES_PATH), { recursive: true });
    fs.writeFileSync(COOKIES_PATH, JSON.stringify(cookies), 'utf8');
}

// Login actually completes in two stages: id.atlassian.com sets its own
// account-level cloud.session.token first, and only on the final redirect
// back to the Jira site itself does aplswd.atlassian.net get its own
// tenant.session.token — which is the one the dashboard page actually
// needs. Matching any "*.session.token" cookie regardless of domain (as
// the previous version did) caught the account-level one too early, before
// the site-level one existed yet. Requiring it on the actual site host is
// what distinguishes "logged into Atlassian" from "logged into this Jira".
function hasSiteSessionToken(cookies, siteHost) {
    return cookies.some((c) => /session\.token$/i.test(c.name) && c.domain.replace(/^\./, '') === siteHost);
}

async function waitForAuthenticated(client, siteHost, timeoutMs) {
    const deadline = Date.now() + timeoutMs;

    while (Date.now() < deadline) {
        const { cookies } = await client.send('Network.getAllCookies');
        if (hasSiteSessionToken(cookies, siteHost)) return cookies;
        await new Promise((resolve) => setTimeout(resolve, 1500));
    }

    throw new Error('Timed out waiting for login to complete.');
}

(async () => {
    fs.mkdirSync(PROFILE_DIR, { recursive: true });

    console.log('Opening a Chrome window — log in to Jira there (CAPTCHA, email code, whatever it asks).');
    console.log('Leave this terminal running; it will detect once you reach the dashboard and save the session automatically.');

    const browser = await puppeteer.launch({
        headless: false,
        userDataDir: PROFILE_DIR,
        args: ['--window-size=1280,900'],
        defaultViewport: null,
    });

    try {
        const page = await browser.newPage();
        const client = await page.createCDPSession();
        await client.send('Network.setCacheDisabled', { cacheDisabled: true });

        await page.goto(dashboardUrl, { waitUntil: 'networkidle2', timeout: 120000 });

        console.log('Waiting for you to finish logging in...');

        const siteHost = new URL(dashboardUrl).hostname;

        let cookies;
        try {
            cookies = await waitForAuthenticated(client, siteHost, 10 * 60 * 1000); // 10 minutes to complete login by hand
        } catch (e) {
            console.error(e.message + ' Run this again when ready.');
            process.exit(1);
        }

        saveCookies(cookies);

        console.log(`Session saved (${cookies.length} cookies, including the session token) to ${COOKIES_PATH}.`);
        console.log('You can close this window now — the TV display will pick up the session on its next refresh.');
    } finally {
        await browser.close();
        fs.rmSync(PROFILE_DIR, { recursive: true, force: true });
    }
})().catch((err) => {
    console.error('Failed:', err.message || err);
    process.exit(1);
});
