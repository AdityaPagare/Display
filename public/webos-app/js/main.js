// ==========================================
// DOM Elements
// ==========================================
// const deviceIdSpan = document.getElementById('device-id');
const statusBadge = document.getElementById('status-badge');
const qrScreen = document.getElementById('qr-screen');
const contentScreen = document.getElementById('content-screen');
const qrCodeContainer = document.getElementById('qr-code');
const qrDeviceId = document.getElementById('qr-device-id');
const canvas = document.getElementById('displayCanvas');
const video = document.getElementById('displayVideo');
const messageDiv = document.getElementById('message');
const locationDisplay = document.getElementById('location-display');
const ctx = canvas.getContext('2d');

let defaultContentUrl = null;

// ==========================================
// Runtime Environment Config Fallbacks
// ==========================================


// ==========================================
// 1. Device ID 
// ==========================================
function getTizenUUID() {
    return new Promise((resolve) => {
        let resolved = false;
        const safeResolve = (value) => {
            if (!resolved) {
                resolved = true;
                resolve(value);
            }
        };

        setTimeout(() => safeResolve(null), 1500);

        try {
            if (typeof tizen !== 'undefined' && tizen.systeminfo) {
                tizen.systeminfo.getCapability(
                    "http://tizen.org/feature/device.duid",
                    function(duid) { safeResolve(duid); },
                    function() { safeResolve(null); }
                );
            } else {
                safeResolve(null);
            }
        } catch (e) {
            console.error('getTizenUUID threw:', e);
            safeResolve(null);
        }
    });
}

function getBrowserFingerprint() {
    let stored = localStorage.getItem('device_uuid');
    if (!stored) {
        stored = crypto.randomUUID();
        localStorage.setItem('device_uuid', stored);
    }
    return stored;
}

// True only on a genuine webOS TV runtime. window.webOS is defined simply by
// loading webOSTV.js (true in ANY browser, including a plain desktop dev
// browser — confirmed by inspecting the shipped SDK and by real-browser
// testing), so it cannot be used to detect a real TV. window.PalmSystem is
// the actual native-bridge marker the webOS runtime injects — webOSTV.js
// itself relies on this same check internally (e.g. platformBack() does
// `if (window.PalmSystem && window.PalmSystem.platformBack) ...`).
function isRealWebOSTV() {
    return typeof window.PalmSystem !== 'undefined';
}

// ==========================================
// 1b. webOS LGUDID Consent Gate
// ==========================================
// LGUDID is personal/device-identifying data behind LG's official Device
// Unique ID API, so we never request it without an observed, explicit
// opt-in from whoever has the remote. The decision is persisted so we only
// ever ask once per browser/profile.
const WEBOS_CONSENT_KEY = 'webos_lgudid_consent';

function getWebOSConsentDecision() {
    try {
        return localStorage.getItem(WEBOS_CONSENT_KEY);
    } catch (e) {
        return null;
    }
}

function setWebOSConsentDecision(value) {
    try {
        localStorage.setItem(WEBOS_CONSENT_KEY, value);
    } catch (e) {
        console.error('Failed to persist webOS consent decision:', e);
    }
}

// No-op on Tizen/plain-browser (!isRealWebOSTV() — no window.PalmSystem, so
// not a genuine webOS TV runtime). On a real webOS TV, shows the consent
// screen once and waits for an explicit remote OK (grant) / Back (decline),
// with a safe 15s timeout defaulting to decline.
function ensureWebOSConsent() {
    return new Promise((resolve) => {
        if (!isRealWebOSTV()) {
            resolve();
            return;
        }

        const existing = getWebOSConsentDecision();
        if (existing === 'granted' || existing === 'declined') {
            resolve();
            return;
        }

        const consentScreen = document.getElementById('consent-screen');
        if (!consentScreen) {
            // Screen missing for some reason — fail safe to declined rather than hang.
            setWebOSConsentDecision('declined');
            resolve();
            return;
        }

        consentScreen.style.display = 'flex';

        let decided = false;
        let timeoutId = null;

        const finish = (decision) => {
            if (decided) return;
            decided = true;
            document.removeEventListener('keydown', onKeyDown);
            clearTimeout(timeoutId);
            setWebOSConsentDecision(decision);
            consentScreen.style.display = 'none';
            console.log('[BioDisplay][webOS] Consent decision:', decision);
            resolve();
        };

        const onKeyDown = (event) => {
            if (event.keyCode === 13) {
                finish('granted');
            } else if (event.keyCode === 461) {
                finish('declined');
            }
        };

        document.addEventListener('keydown', onKeyDown);
        timeoutId = setTimeout(() => finish('declined'), 15000);
    });
}

// webOS LGUDID via LG's official Device Unique ID API (webOSTV-dev.js's
// window.webOSDev.LGUDID). Cached for the lifetime of the session — LGUDID
// must be stable and is never re-fetched or re-prompted once resolved.
let cachedLGUDID; // undefined = not yet attempted; null = attempted, unavailable

async function getWebOSLGUDID() {
    if (cachedLGUDID !== undefined) {
        return cachedLGUDID;
    }

    const result = await new Promise((resolve) => {
        let resolved = false;
        const safeResolve = (value) => {
            if (!resolved) {
                resolved = true;
                resolve(value);
            }
        };

        setTimeout(() => safeResolve(null), 1500);

        if (typeof webOSDev === 'undefined' || !webOSDev.LGUDID) {
            safeResolve(null);
            return;
        }

        try {
            webOSDev.LGUDID({
                onSuccess: (res) => {
                    console.log('[BioDisplay][webOS] LGUDID obtained:', res);
                    if (res && res.id) {
                        alert('LGUDID: ' + res.id);
                    } else {
                        alert('LGUDID onSuccess fired but no id in response: ' + JSON.stringify(res));
                    }
                    safeResolve(res && res.id ? res.id : null);
                },
                onFailure: (err) => {
                    console.warn('[BioDisplay][webOS] LGUDID request failed:', err);
                    safeResolve(null);
                },
            });
        } catch (e) {
            console.error('getWebOSLGUDID threw:', e);
            safeResolve(null);
        }
    });

    cachedLGUDID = result;
    return cachedLGUDID;
}

// webOS device UUID: only requests the real LGUDID once explicit consent
// has been granted; otherwise (not a real webOS TV / no consent yet /
// declined) resolves null and getDeviceUUID() falls through to
// getBrowserFingerprint() below.
async function getWebOSUUID() {
    if (!isRealWebOSTV()) return null;
    if (getWebOSConsentDecision() !== 'granted') return null;
    return await getWebOSLGUDID();
}

function getTizenHardwareInfo() {
    return new Promise((resolve) => {
        const info = {
            duid: 'Not Available', mac: 'Not Available', model: 'Not Available',
            manufacturer: 'Not Available', serial: 'Not Available',
            firmware: 'Not Available', resolution: 'Not Available', platform: 'Browser'
        };

        if (typeof tizen === 'undefined' || !tizen.systeminfo) {
            resolve(info);
            return;
        }

        info.platform = 'Tizen';

        function safeCapability(feature, key) {
            return new Promise((res) => {
                let done = false;
                const finish = (val) => { if (!done) { done = true; res(val); } };
                setTimeout(() => finish(), 1000); 
                try {
                    tizen.systeminfo.getCapability(
                        feature,
                        (val) => { info[key] = val; finish(); },
                        () => finish()
                    );
                } catch (e) { finish(); }
            });
        }

        function safePropertyValue(prop, callback) {
            return new Promise((res) => {
                let done = false;
                const finish = () => { if (!done) { done = true; res(); } };
                setTimeout(finish, 1000);
                try {
                    tizen.systeminfo.getPropertyValue(prop, (val) => { callback(val); finish(); }, finish);
                } catch (e) { finish(); }
            });
        }

        const promises = [
            safeCapability("http://tizen.org/feature/device.duid", "duid"),
            safeCapability("http://tizen.org/feature/device.model", "model"),
            safeCapability("http://tizen.org/feature/device.manufacturer", "manufacturer"),
            safeCapability("http://tizen.org/feature/device.serial", "serial"),
            safeCapability("http://tizen.org/feature/platform.version", "firmware"),
            safePropertyValue("WIFI_NETWORK", (wifi) => { if (wifi && wifi.macAddress) info.mac = wifi.macAddress; }),
            safePropertyValue("DISPLAY", (display) => { if (display) info.resolution = display.resolutionWidth + 'x' + display.resolutionHeight; })
        ];

        Promise.all(promises).then(() => resolve(info));
    });
}

// webOS-specific hardware probe. Baselines off window.screen for resolution
// (always available). Only attempts anything webOS-API-specific
// (getSystemInfo, LGUDID, webOS.deviceInfo(), manufacturer) when this is a
// genuine webOS TV (isRealWebOSTV() — window.webOS alone is present in ANY
// browser that merely loaded webOSTV.js, so it's not a safe real-TV check;
// see isRealWebOSTV()'s comment above). When getSystemInfo does run, it's
// preferred for model/firmware, falling back to webOS.deviceInfo() for any
// field getSystemInfo didn't cover (a key LG's TV doesn't support for that
// model simply doesn't appear in the response — not a hard failure). duid is
// only populated from the cached LGUDID when consent has already been
// granted (reuses getWebOSLGUDID()'s cache — never triggers a second Luna
// call or a second consent prompt).
async function getWebOSHardwareInfo() {
    const info = {
        duid: 'Not Available', mac: 'Not Available', model: 'Not Available',
        manufacturer: 'Not Available', serial: 'Not Available',
        firmware: 'Not Available', resolution: 'Not Available', platform: 'webOS'
    };

    if (window.screen && window.screen.width && window.screen.height) {
        info.resolution = window.screen.width + 'x' + window.screen.height;
    }

    if (!isRealWebOSTV() || typeof webOS === 'undefined') {
        return info;
    }

    console.log('[BioDisplay][webOS] Platform detected');
    info.manufacturer = 'LG';

    if (getWebOSConsentDecision() === 'granted') {
        try {
            const lgudid = await getWebOSLGUDID();
            if (lgudid) info.duid = lgudid;
        } catch (e) {
            console.error('getWebOSHardwareInfo LGUDID lookup threw:', e);
        }
    }

    // getSystemInfo — same safe Promise+timeout guard pattern used throughout this file.
    await new Promise((resolve) => {
        let resolved = false;
        const safeResolve = () => {
            if (!resolved) {
                resolved = true;
                resolve();
            }
        };

        setTimeout(safeResolve, 1500);

        try {
            if (!webOS.service || !webOS.service.request) {
                safeResolve();
                return;
            }
            webOS.service.request('luna://com.webos.service.tv.systemproperty', {
                method: 'getSystemInfo',
                parameters: { keys: ['modelName', 'firmwareVersion', 'boardType', 'sdkVersion', 'UHD', '_3d'] },
                onSuccess: (res) => {
                    if (res) {
                        if (res.modelName) info.model = res.modelName;
                        if (res.firmwareVersion) info.firmware = res.firmwareVersion;
                        console.log('[BioDisplay][webOS] Hardware information obtained', {
                            boardType: res.boardType, sdkVersion: res.sdkVersion, uhd: res.UHD, support3d: res._3d
                        });
                    }
                    safeResolve();
                },
                onFailure: (err) => {
                    console.warn('[BioDisplay][webOS] getSystemInfo failed:', err);
                    safeResolve();
                },
            });
        } catch (e) {
            console.error('getWebOSHardwareInfo getSystemInfo threw:', e);
            safeResolve();
        }
    });

    if (!webOS.deviceInfo) {
        return info;
    }

    await new Promise((resolve) => {
        let resolved = false;
        const safeResolve = () => {
            if (!resolved) {
                resolved = true;
                resolve();
            }
        };

        setTimeout(safeResolve, 1500);

        try {
            webOS.deviceInfo((deviceInfo) => {
                if (deviceInfo) {
                    if (deviceInfo.screenWidth && deviceInfo.screenHeight) {
                        info.resolution = deviceInfo.screenWidth + 'x' + deviceInfo.screenHeight;
                    }
                    if (info.model === 'Not Available' && deviceInfo.modelName) info.model = deviceInfo.modelName;
                    if (info.firmware === 'Not Available' && deviceInfo.version) info.firmware = deviceInfo.version;
                    console.log('[BioDisplay][webOS] Device information obtained');
                }
                safeResolve();
            });
        } catch (e) {
            console.error('getWebOSHardwareInfo threw:', e);
            safeResolve();
        }
    });

    return info;
}

// Dispatcher: routes to the webOS hardware probe on a genuine webOS TV
// (isRealWebOSTV()), falls back to the Tizen probe when the tizen global is
// present (which already has its own Tizen-specific detail-gathering), and
// otherwise (neither a real webOS TV nor Tizen — e.g. plain-browser
// dev/testing, where window.webOS may still be defined merely because
// webOSTV.js was loaded, but isRealWebOSTV() correctly says no) uses the
// webOS probe anyway, since its baseline already reads window.screen for a
// real WIDTHxHEIGHT resolution — getTizenHardwareInfo()'s own browser
// fallback only sets platform: 'Browser' and leaves resolution untouched, so
// routing plain-browser requests through it would report resolution as
// 'Not Available' instead of the real screen size. Note this doesn't change
// which function gets called in the non-real-TV case (both the true-branch
// and the final else already led to getWebOSHardwareInfo() — the real
// behavior change for that case lives inside getWebOSHardwareInfo() itself,
// which now no-ops its webOS-API-specific work unless isRealWebOSTV()).
// Returns the same info shape either way (duid, mac, model, manufacturer,
// serial, firmware, resolution, platform) so registerDevice() doesn't need
// any changes.
function getPlatformHardwareInfo() {
    if (isRealWebOSTV()) {
        return getWebOSHardwareInfo();
    }
    if (typeof tizen !== 'undefined') {
        return getTizenHardwareInfo();
    }
    return getWebOSHardwareInfo();
}

async function getDeviceUUID() {
    const tizenUUID = await getTizenUUID();
    if (tizenUUID) return tizenUUID;
    const webOSUUID = await getWebOSUUID();
    if (webOSUUID) return webOSUUID;
    return getBrowserFingerprint();
}

// ==========================================
// 2. QR Code Generate 
// ==========================================
function generateQRCode(deviceId, hardwareInfo, pairingCode) {
    
    const pairUrl = `${CONFIG.BACKEND_HOST}/pair?code=${pairingCode}`;

    // document.getElementById('qr-code').innerHTML = '';
    qrCodeContainer.innerHTML = '';

    try {
        new QRCode(qrCodeContainer, {
            text: pairingCode,
            width: 230,
            height: 230,
            colorDark: '#000000',
            colorLight: '#ffffff',
            correctLevel: QRCode.CorrectLevel.L
        });
        console.log('QR Code Generated Successfully!');
    } catch (error) {
        console.error('QR Code Generation Failed:', error);
        qrCodeContainer.innerHTML = '<div style="background:white;padding:20px;border-radius:8px;color:#000;font-size:14px;font-family:monospace;word-break:break-all;max-width:230px;text-align:center;">' + deviceId + '</div>';
    }
}

// ==========================================
// 3. Main App Flow
// ==========================================
async function initApp() {
    await ensureWebOSConsent();

    updateBootStatus('Detecting device...');
    const deviceId = await getDeviceUUID();

    await ensureFreshToken(deviceId);
    
    const hardwareInfo = await getPlatformHardwareInfo();

    // ==========================================
    // Jira Dashboard Test
    // ==========================================
   const jiraDashboard = await fetchJiraDashboard();

if (jiraDashboard) {
    console.log('=================================');
    console.log('[Jira] Dashboard loaded successfully');
    console.log('[Jira] Dashboard ID:', jiraDashboard.dashboard.id);
    console.log('[Jira] Dashboard Name:', jiraDashboard.dashboard.name);
    console.log('[Jira] Gadgets:', jiraDashboard.dashboard.gadgets);
    console.log('=================================');
} else {
    console.warn('[Jira] Dashboard could not be loaded');
}

    const regData = await registerDevice(deviceId, hardwareInfo);

    if (typeof webOS !== 'undefined') {
        console.log('[BioDisplay][webOS] Device registration completed');
    }

    defaultContentUrl = regData.default_content;

    // Now connect, using the signed auth URL returned by registration
    connectWebSocket(deviceId, regData.device_auth_url);

    const registered = regData.status === 'paired';

    hideBootScreen();
    
   if (!registered) {
    statusBadge.textContent = '● Unregistered';
    statusBadge.className = 'status-unregistered';

    if (regData.pairing_code) {
        generateQRCode(deviceId, hardwareInfo, regData.pairing_code);
        qrDeviceId.innerHTML =
            `Enter Code: <span style="color:#00A651; font-weight:800; font-size:32px; letter-spacing:6px;">${regData.pairing_code}</span>`;

        startPairingCodeCountdown(regData.pairing_code_expires_at);
    } else {
        qrDeviceId.textContent = 'Waiting for code...';
    }

    qrScreen.style.display = 'flex';
    contentScreen.style.display = 'none';
    locationDisplay.textContent = 'Location: Not Assigned';

} else {

    startHeartbeat(deviceId);

    statusBadge.textContent = '● Registered';
    statusBadge.className = 'status-registered';

    qrScreen.style.display = 'none';
    contentScreen.style.display = 'flex';

    locationDisplay.textContent = 'Location: Assigned';


    // ==========================================
    // SHOW JIRA DASHBOARD
    // ==========================================

    if (jiraDashboard) {

        console.log('[Jira] Showing dashboard on TV');

        renderJiraDashboard(jiraDashboard);

    } else {

        console.warn('[Jira] Dashboard unavailable - showing normal content');

        // ==========================================
        // NORMAL CONTENT
        // ==========================================

        if (regData.last_content_type === 'slideshow') {

            renderSlideshow(
                regData.last_content_url,
                regData.slide_duration_seconds
            );

        } else {

            if (regData.last_content_url) {

                if (regData.last_content_type === 'video') {

                    renderVideo(regData.last_content_url);

                } else {

                    renderImageOnCanvas(regData.last_content_url);

                }

            } else {

                renderImageOnCanvas(regData.default_content);

            }
        }
    }
}
}

// ==========================================
// 5. Start App
// ==========================================
document.addEventListener('DOMContentLoaded', () => {
    Promise.race([
        initApp(),
        new Promise((_, reject) => setTimeout(() => reject(new Error('Boot timeout')), 20000)),
    ]).catch((e) => {
        console.error('App initialization issue:', e);
        updateBootStatus('Taking longer than expected...');
        setTimeout(hideBootScreen, 2000);
    });
});

// ==========================================
// 6. WebSocket Connection (Fixed HTTPS & Host context)
// ==========================================
let currentDeviceId = null;
let ws = null;

function connectWebSocket(deviceId, deviceAuthUrl) {
    currentDeviceId = deviceId;
    const isSecure = window.location.protocol === 'https:';
    const wsProtocol = isSecure ? 'wss://' : 'ws://';
    const wsHost = (CONFIG.REVERB_HOST && CONFIG.REVERB_HOST !== 'undefined')
        ? CONFIG.REVERB_HOST
        : window.location.hostname;
    const connectionUri = `${wsProtocol}${wsHost}:${CONFIG.REVERB_PORT}/app/${CONFIG.REVERB_KEY}`;

    console.log('Attempting WS connection to URI:', connectionUri);
    ws = new WebSocket(connectionUri);

    ws.onopen = () => {
        console.log('WebSocket connection opened, waiting for socket_id...');
    };

    ws.onmessage = async (msg) => {
        try {
            const data = JSON.parse(msg.data);
            console.log('WS message:', data);

            // Handle the initial connection handshake — this is where socket_id arrives
            if (data.event === 'pusher:connection_established') {
                const connData = JSON.parse(data.data);
                const socketId = connData.socket_id;
                const channelName = `private-device.${deviceId}`;

                // Ask our backend to authorize this specific socket + channel
                const authResp = await fetch(deviceAuthUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: new URLSearchParams({
                        socket_id: socketId,
                        channel_name: channelName,
                    }),
                });

                if (!authResp.ok) {
                    console.error('Channel auth failed:', authResp.status);
                    return;
                }

                const authData = await authResp.json();

                console.log('Subscribing to private channel:', channelName);
                ws.send(JSON.stringify({
                    event: 'pusher:subscribe',
                    data: {
                        channel: channelName,
                        auth: authData.auth,
                    },
                }));
                return;
            }

            if (data.event === 'content.image') {
                const payload = JSON.parse(data.data);

                if (payload.type === 'default') {
                    stopSlideshow();
                    renderImageOnCanvas(defaultContentUrl); // no CONFIG.DEFAULT_CONTENT_URL needed — just use this variable
                } else if (payload.type === 'slideshow' && payload.slides && payload.slides.length) {
                    renderSlideshow(payload.slides, payload.slide_duration_seconds);
                } else {
                    stopSlideshow();
                    payload.type === 'video' ? renderVideo(payload.image_url) : renderImageOnCanvas(payload.image_url);
                }
                
            }
            if (data.event === 'device.paired') {
                console.log('Device just paired! Switching screens.');
                startHeartbeat(deviceId);
                const payload = JSON.parse(data.data);
                if (payload.device_secret) {
                    saveDeviceSecret(payload.device_secret,payload.device_token);
                    console.log('Device secret received and stored.');
                }

                statusBadge.textContent = '● Registered';
                statusBadge.className = 'status-registered';
                qrScreen.style.display = 'none';
                contentScreen.style.display = 'flex';
                locationDisplay.textContent = 'Location: Assigned';
                messageDiv.style.display = 'block';
                messageDiv.textContent = 'Paired! Waiting for content...';
            }
            if (data.event === 'screenshare.signal') {
                const payload = JSON.parse(data.data);
                handleScreenShareSignal(currentDeviceId, payload.type, payload.payload, payload.sender);
            }
        } catch (e) {
            console.error('WS message parse error:', e);
        }
    };

    ws.onerror = (err) => console.error('WebSocket error encounters:', err);
    ws.onclose = () => {
        console.warn('WebSocket closed. Reconnecting in 3s...');
        setTimeout(() => connectWebSocket(currentDeviceId, deviceAuthUrl), 3000);
    };
}

// ==========================================
// Jira Dashboard
// ==========================================
async function fetchJiraDashboard(dashboardId) {
    try {
        console.log('[Jira] Fetching dashboard...');

        const response = await fetch(
           `${CONFIG.BACKEND_HOST}/connectors/jira/dashboard/10000`,
        // `${CONFIG.BACKEND_HOST}/connectors/jira/dashboard/${dashboardId}`,
            {
                method: 'GET',
                credentials: 'include',
                headers: {
                    'Accept': 'application/json'
                }
            }
        );

        if (!response.ok) {
            throw new Error(
                `Jira dashboard request failed: ${response.status}`
            );
        }

        const data = await response.json();

        console.log('[Jira] Dashboard response:', data);

        if (!data.success) {
            throw new Error(
                data.message || 'Failed to load Jira dashboard'
            );
        }

        return data;

    } catch (error) {
        console.error('[Jira] Dashboard fetch failed:', error);
        return null;
    }
}
function renderJiraDashboard(dashboard) {
    if (!dashboard) {
        console.error('[Jira] No dashboard data to render');
        return;
    }

    console.log('[Jira] Rendering dashboard:', dashboard.name);

    qrScreen.style.display = 'none';
    contentScreen.style.display = 'flex';

    // Hide existing media elements
    canvas.style.display = 'none';
    video.style.display = 'none';
    messageDiv.style.display = 'none';

    // Create dashboard container
    let jiraContainer = document.getElementById('jira-dashboard');

    if (!jiraContainer) {
        jiraContainer = document.createElement('div');
        jiraContainer.id = 'jira-dashboard';

        jiraContainer.style.width = '100%';
        jiraContainer.style.height = '100%';
        jiraContainer.style.overflow = 'auto';
        jiraContainer.style.background = '#ffffff';
        jiraContainer.style.color = '#172b4d';
        jiraContainer.style.padding = '30px';
        jiraContainer.style.boxSizing = 'border-box';
        jiraContainer.style.fontFamily = 'Arial, sans-serif';

        contentScreen.appendChild(jiraContainer);
    }

    jiraContainer.innerHTML = '';

    // Dashboard title
    const title = document.createElement('h1');
    title.textContent = dashboard.name || 'Jira Dashboard';

    title.style.margin = '0 0 25px 0';
    title.style.fontSize = '36px';

    jiraContainer.appendChild(title);

    // Gadget grid
    const grid = document.createElement('div');

    grid.style.display = 'grid';
    grid.style.gridTemplateColumns = 'repeat(2, 1fr)';
    grid.style.gap = '20px';

    jiraContainer.appendChild(grid);

    const gadgets = dashboard.gadgets || [];

    gadgets.forEach((gadget) => {
        const card = document.createElement('div');

        card.style.background = '#f4f5f7';
        card.style.border = '1px solid #dfe1e6';
        card.style.borderRadius = '10px';
        card.style.padding = '20px';
        card.style.minHeight = '180px';
        card.style.boxSizing = 'border-box';

        const gadgetTitle = document.createElement('h2');

        gadgetTitle.textContent =
            gadget.title || gadget.type || 'Jira Gadget';

        gadgetTitle.style.marginTop = '0';
        gadgetTitle.style.fontSize = '24px';

        card.appendChild(gadgetTitle);

        // Assigned to Me
        if (gadget.type === 'assigned-to-me') {
            const issues = gadget.data?.issues || [];

            if (!issues.length) {
                const empty = document.createElement('p');
                empty.textContent = 'No assigned issues';
                card.appendChild(empty);
            } else {
                issues.forEach((issue) => {
                    const issueDiv = document.createElement('div');

                    issueDiv.style.padding = '10px 0';
                    issueDiv.style.borderBottom = '1px solid #ddd';

                    issueDiv.innerHTML = `
                        <strong>${issue.key || ''}</strong>
                        <span> - ${issue.summary || ''}</span>
                        <br>
                        <small>
                            Status: ${issue.status?.name || 'N/A'}
                            |
                            Priority: ${issue.priority?.name || 'N/A'}
                        </small>
                    `;

                    card.appendChild(issueDiv);
                });
            }
        }

        // Introduction gadget
        else if (gadget.type === 'introduction') {
            const message = document.createElement('p');

            message.textContent =
                gadget.data?.message || 'Welcome to Jira';

            message.style.fontSize = '20px';

            card.appendChild(message);
        }

        // Project gadget
        else if (gadget.type === 'project') {
            const text = document.createElement('p');

            text.textContent = 'Project information';

            card.appendChild(text);
        }

        // Activity stream
        else if (gadget.type === 'activity-stream') {
            const text = document.createElement('p');

            text.textContent = 'Activity stream';

            card.appendChild(text);
        }

        // Unknown gadget
        else {
            const text = document.createElement('p');

            text.textContent =
                `Gadget type: ${gadget.type || 'unknown'}`;

            card.appendChild(text);
        }

        grid.appendChild(card);
    });

    console.log('[Jira] Dashboard rendered successfully');
}

// ==========================================
// Jira Dashboard Renderer
// ==========================================

function renderJiraDashboard(jiraData) {

    if (!jiraData || !jiraData.dashboard) {
        console.warn('[Jira] No dashboard data available');
        return;
    }

    const dashboard = jiraData.dashboard;

    const dashboardElement = document.getElementById('jira-dashboard');
    const titleElement = document.getElementById('jira-dashboard-title');
    const siteElement = document.getElementById('jira-dashboard-site');
    const gadgetsElement = document.getElementById('jira-gadgets');

    if (!dashboardElement || !gadgetsElement) {
        console.error('[Jira] Dashboard DOM elements not found');
        return;
    }

    // Show dashboard
    dashboardElement.style.display = 'block';

    // Hide normal content
    canvas.style.display = 'none';
    video.style.display = 'none';

    if (messageDiv) {
        messageDiv.style.display = 'none';
    }

    // Dashboard title
    titleElement.textContent =
        dashboard.name || 'Jira Dashboard';

    // Jira site
    if (jiraData.jira) {
        siteElement.textContent =
            jiraData.jira.site_name ||
            jiraData.jira.site_url ||
            '';
    }

    // Clear old gadgets
    gadgetsElement.innerHTML = '';

    // Render each gadget
    const gadgets = dashboard.gadgets || [];

    console.log('[Jira] Rendering', gadgets.length, 'gadgets');

    gadgets.forEach((gadget) => {

        const gadgetElement = document.createElement('div');
        gadgetElement.className = 'jira-gadget';

        const title = document.createElement('div');
        title.className = 'jira-gadget-title';
        title.textContent = gadget.title || 'Jira Gadget';

        gadgetElement.appendChild(title);

        // Introduction gadget
        if (gadget.type === 'introduction') {

            const welcome = document.createElement('div');
            welcome.className = 'jira-welcome';

            welcome.textContent =
                gadget.data?.message || 'Welcome to Jira';

            gadgetElement.appendChild(welcome);
        }

        // Assigned to Me gadget
        else if (gadget.type === 'assigned-to-me') {

            const issues = gadget.data?.issues || [];

            if (issues.length === 0) {

                const empty = document.createElement('div');
                empty.className = 'jira-gadget-empty';
                empty.textContent = 'No issues assigned to you.';

                gadgetElement.appendChild(empty);

            } else {

                const issueContainer = document.createElement('div');
                issueContainer.className = 'jira-issues';

                issues.forEach((issue) => {

                    const issueElement =
                        document.createElement('div');

                    issueElement.className = 'jira-issue';

                    issueElement.innerHTML = `
                        <div class="jira-issue-key">
                            ${escapeHtml(issue.key || '')}
                        </div>

                        <div class="jira-issue-summary">
                            ${escapeHtml(issue.summary || '')}
                        </div>

                        <div class="jira-issue-status">
                            Status:
                            ${escapeHtml(issue.status?.name || 'Unknown')}
                        </div>
                    `;

                    issueContainer.appendChild(issueElement);
                });

                gadgetElement.appendChild(issueContainer);
            }
        }

        // Project gadget
        else if (gadget.type === 'project') {

            const projectList =
                document.createElement('div');

            projectList.className =
                'jira-project-list';

            const projects =
                gadget.data?.projects || [];

            if (projects.length === 0) {

                const empty =
                    document.createElement('div');

                empty.className =
                    'jira-gadget-empty';

                empty.textContent =
                    'Project information is not available yet.';

                projectList.appendChild(empty);

            } else {

                projects.forEach((project) => {

                    const item =
                        document.createElement('div');

                    item.className =
                        'jira-project-item';

                    item.textContent =
                        project.name ||
                        project.key ||
                        'Project';

                    projectList.appendChild(item);
                });
            }

            gadgetElement.appendChild(projectList);
        }

        // Activity stream
        else if (gadget.type === 'activity-stream') {

            const activity =
                document.createElement('div');

            activity.className =
                'jira-activity';

            activity.textContent =
                'Activity stream';

            gadgetElement.appendChild(activity);
        }

        // Unknown gadget
        else {

            const empty =
                document.createElement('div');

            empty.className =
                'jira-gadget-empty';

            empty.textContent =
                'Unsupported Jira gadget';

            gadgetElement.appendChild(empty);
        }

        gadgetsElement.appendChild(gadgetElement);
    });

    console.log('[Jira] Dashboard rendered on screen');
}


// Prevent Jira data from being inserted as raw HTML
function escapeHtml(value) {

    return String(value)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

// ==========================================
// 7. Data Sync (Register & Render Engines)
// ==========================================
async function registerDevice(deviceId, hardwareInfo) {
    try {
        const body = {
            device_id: deviceId,
            hardware: hardwareInfo,
        };

        const res = await signedFetch(`${CONFIG.BACKEND_HOST}/api/devices/register`, body);

        if (res.status === 403) {
            console.error('Device registration rejected: invalid or missing device signature');
        }

        return await res.json();
    } catch (e) {
        console.error('Device registration failed:', e);
        return { status: 'pending' };
    }
}

async function renderImageOnCanvas(imageUrl, quiet = false) { // added async
    if (peerConnection) {
        peerConnection.close();
        peerConnection = null;
        video.srcObject = null;
    }
    qrScreen.style.display = 'none';
    contentScreen.style.display = 'flex';
    video.pause();
    video.style.display = 'none';

    if (!quiet) {
        canvas.style.display = 'none';
        showContentLoading('Loading image...');
    }

    canvas.width = canvas.parentElement.clientWidth;
    canvas.height = canvas.parentElement.clientHeight;

    try {
        const blobUrl = await fetchSecureContent(imageUrl, currentDeviceId);
        const img = new Image();
        img.crossOrigin = 'anonymous';
        img.onload = () => {
            if (!quiet) hideContentLoading();
            canvas.style.display = 'block';
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
            URL.revokeObjectURL(blobUrl); // fine here — image is already decoded/drawn by this point
        };
        img.onerror = (e) => {
            console.error('Image load failed:', imageUrl, e);
            if (!quiet) showContentLoading('Unable to load content');
        };
        img.src = blobUrl;
    } catch (e) {
        console.error('Secure fetch failed:', e);
        if (!quiet) showContentLoading('Unable to load content');
    }
}

async function renderVideo(videoUrl, onEndedCallback = null) {
    if (peerConnection) {
        peerConnection.close();
        peerConnection = null;
        video.srcObject = null;
    }
    console.log('Rendering video:', videoUrl);
    qrScreen.style.display = 'none';
    contentScreen.style.display = 'flex';
    canvas.style.display = 'none';
    video.style.display = 'none';

    showContentLoading('Loading video...');

    try {
        const blobUrl = await fetchSecureContent(videoUrl, currentDeviceId);
        video.src = blobUrl;
        video.load();

        video.oncanplay = () => {
            hideContentLoading();
            video.style.display = 'block';
        };

        video.onerror = (e) => {
            console.error('Video load failed:', videoUrl, e);
            showContentLoading('Unable to load content');
            if (onEndedCallback) onEndedCallback(); // don't get stuck on a broken slide
        };

        video.onended = onEndedCallback || null;

        video.play().catch(e => console.error('Video play failed:', e));
    } catch (e) {
        console.error('Secure fetch failed:', e);
        showContentLoading('Unable to load content');
        if (onEndedCallback) onEndedCallback();
    }
}

// ==========================================
// 8. Screen Share (WebRTC receiver)
// ==========================================
let peerConnection = null;

function setupScreenShareReceiver(deviceId) {
    const config = {
        iceServers: [{ urls: 'stun:stun.l.google.com:19302' }]
    };

    peerConnection = new RTCPeerConnection(config);

    peerConnection.ontrack = (event) => {
        console.log('Received remote stream');
        qrScreen.style.display = 'none';
        contentScreen.style.display = 'flex';
        messageDiv.style.display = 'none';
        canvas.style.display = 'none';
        video.style.display = 'block';
        video.srcObject = event.streams[0];
        video.play().catch(e => console.error('Play failed:', e));
    };

    peerConnection.onicecandidate = (event) => {
        if (event.candidate) {
            sendSignal(deviceId, 'ice', event.candidate.toJSON(), 'tv');
        }
    };
}

async function handleScreenShareSignal(deviceId, type, payload, sender) {
    if (sender === 'tv') return;

    if (type === 'offer') {
        if (!peerConnection) setupScreenShareReceiver(deviceId);
        await peerConnection.setRemoteDescription(new RTCSessionDescription(payload));
        const answer = await peerConnection.createAnswer();
        await peerConnection.setLocalDescription(answer);
        sendSignal(deviceId, 'answer', { type: answer.type, sdp: answer.sdp }, 'tv');
    }

    if (type === 'ice' && peerConnection) {
        try {
            await peerConnection.addIceCandidate(new RTCIceCandidate(payload));
        } catch (e) {
            console.error('Failed to add ICE candidate:', e);
        }
    }
}

async function sendSignal(deviceId, type, payload, sender) {
    try {
        await fetch(`${CONFIG.BACKEND_HOST}/api/screenshare/signal`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ device_id: deviceId, type, payload, sender })
        });
    } catch (e) {
        console.error('Signal send failed:', e);
    }
}

// ==========================================
// 9. Auto-hide Top Bar
// ==========================================
const topBar = document.getElementById('top-bar');
let hideBarTimeout = null;

function showTopBar() {
    topBar.classList.add('visible');
    clearTimeout(hideBarTimeout);
    hideBarTimeout = setTimeout(() => {
        topBar.classList.remove('visible');
    }, 3000);
}

function saveDeviceSecret(secret,token) {
    try {
        localStorage.setItem('device_secret', secret);
        localStorage.setItem('device_token', token);
    } catch (e) {
        console.error('Failed to save device secret and token:', e);
    }
}

function getStoredDeviceSecret() {
    return localStorage.getItem('device_secret'); // synchronous, no need to await
}

function getStoredDeviceToken() {
    return localStorage.getItem('device_token');
}

async function hmacSha256(message, secret) {
    try {
        const encoder = new TextEncoder();
        const keyData = encoder.encode(secret);
        const msgData = encoder.encode(message);

        const cryptoKey = await crypto.subtle.importKey(
            'raw',
            keyData,
            { name: 'HMAC', hash: 'SHA-256' },
            false,
            ['sign']
        );

        const signatureBuffer = await crypto.subtle.sign('HMAC', cryptoKey, msgData);

        // Convert to HEX instead of base64 — matches PHP's hash_hmac() default output
        const bytes = new Uint8Array(signatureBuffer);
        const hex = Array.from(bytes)
            .map(b => b.toString(16).padStart(2, '0'))
            .join('');
        return hex;
    } catch (e) {
        console.error('HMAC signing failed:', e);
        throw e;
    }
}

async function signedFetch(url, bodyObj) {
    const body = JSON.stringify(bodyObj);
    const secret = getStoredDeviceSecret();
    const token = getStoredDeviceToken();

    if (!secret) {
        console.warn('No device secret available — sending unsigned request (pre-pairing).');
        const headers = { 'Content-Type': 'application/json' };
        if (token) headers['Authorization'] = `Bearer ${token}`;
        return fetch(url, {
            method: 'POST',
            headers,
            body,
        });
    }

    const signature = await hmacSha256(body, secret);
    const headers = {
        'Content-Type': 'application/json',
        'X-Tizen-Client-Signature': signature,
    };
    if (token) headers['Authorization'] = `Bearer ${token}`;

    return fetch(url, {
        method: 'POST',
        headers,
        body,
    });
}

let heartbeatInterval = null;

function startHeartbeat(deviceId) {
    if (heartbeatInterval) clearInterval(heartbeatInterval);

    heartbeatInterval = setInterval(async () => {
        await ensureFreshToken(deviceId);
        try {
            const res = await signedFetch(`${CONFIG.BACKEND_HOST}/api/devices/${deviceId}/heartbeat`, {});
            if (!res.ok) {
                console.warn('Heartbeat failed:', res.status);
            }
        } catch (e) {
            console.warn('Heartbeat request failed:', e);
        }
    }, 30000);
}

function updateBootStatus(message) {
    const el = document.getElementById('boot-status-text');
    if (el) el.textContent = message;
}

function hideBootScreen() {
    const bootScreen = document.getElementById('boot-screen');
    const topBar = document.getElementById('top-bar');
    const bottomBar = document.getElementById('bottom-bar');

    if (bootScreen) {
        bootScreen.classList.add('fade-out');
        setTimeout(() => { bootScreen.style.display = 'none'; }, 400); // match CSS fadeOut duration
    }
    if (topBar) topBar.style.display = 'flex';
    if (bottomBar) bottomBar.style.display = 'flex';
}

function showContentLoading(text = 'Loading...') {
    if (!messageDiv) return;
    const textSpan = messageDiv.querySelector('span');
    if (textSpan) {
        textSpan.textContent = text;
    } else {
        messageDiv.textContent = text; // fallback if there's no inner span
    }
    messageDiv.style.display = 'flex';
}

function hideContentLoading() {
    if (messageDiv) messageDiv.style.display = 'none';
}

function isTokenExpiringSoon(token, bufferMinutes = 60) {
    try {
        const payload = JSON.parse(atob(token.split('.')[1]));
        const expiresAt = payload.exp * 1000;
        return Date.now() > (expiresAt - bufferMinutes * 60 * 1000);
    } catch (e) {
        return true;
    }
}

async function ensureFreshToken(deviceId) {
    const token = getStoredDeviceToken();
    const secret = getStoredDeviceSecret();

    if (!secret) return; // nothing to refresh with yet (pre-pairing)

    if (!token || isTokenExpiringSoon(token)) {
        try {
            const res = await signedFetch(`${CONFIG.BACKEND_HOST}/api/devices/${deviceId}/refresh-token`, {});
            if (res.ok) {
                const data = await res.json();
                saveDeviceCredentials(secret, data.device_token);
                console.log('Device token refreshed.');
            } else {
                console.warn('Token refresh failed:', res.status);
            }
        } catch (e) {
            console.warn('Token refresh request failed:', e);
        }
    }
}

let slideshowTimer = null;
let slideshowIndex = 0;
let slideshowItems = [];
let slideshowDuration = 8;

function renderSlideshow(items, durationSeconds = 8) {
    stopSlideshow();
    slideshowItems = items;
    slideshowDuration = durationSeconds;
    slideshowIndex = 0;
    showSlide(true);
}

function showSlide(isFirst = false) {
    const item = slideshowItems[slideshowIndex];
    if (!item) return;

    clearSlideTimer();

    if (item.type === 'video') {
        renderSlideVideo(item.url);
    } else {
        renderImageOnCanvas(item.url, !isFirst);
        slideshowTimer = setTimeout(advanceSlide, slideshowDuration * 1000);
    }
}

function advanceSlide() {
    clearSlideTimer();
    slideshowIndex = (slideshowIndex + 1) % slideshowItems.length;
    showSlide(false);
}

function clearSlideTimer() {
    if (slideshowTimer) { clearTimeout(slideshowTimer); slideshowTimer = null; }
}

function stopSlideshow() {
    clearSlideTimer();
    slideshowIndex = 0;
    slideshowItems = [];
    video.onended = null;
}

function renderSlideVideo(videoUrl) {
    renderVideo(videoUrl, advanceSlide);
    // safety net: if the TV's decoder hangs and onended never fires
    slideshowTimer = setTimeout(advanceSlide, 5 * 60 * 1000);
}

function renderImageOnCanvasQuiet(imageUrl) {
    if (peerConnection) {
        peerConnection.close();
        peerConnection = null;
        video.srcObject = null;
    }
    console.log('Rendering image:', imageUrl);

    qrScreen.style.display = 'none';
    contentScreen.style.display = 'flex';
    messageDiv.style.display = 'none';

    video.pause();
    video.style.display = 'none';
    canvas.style.display = 'none';

    //showContentLoading('Loading image...');

    canvas.width = canvas.parentElement.clientWidth;
    canvas.height = canvas.parentElement.clientHeight;

    const img = new Image();
    img.crossOrigin = 'anonymous';
    img.onload = () => {
        //hideContentLoading();
        canvas.style.display = 'block';
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
    };
    img.onerror = (e) => {
        console.error('Image load failed:', imageUrl, e);
        //showContentLoading('Unable to load content');
    };
    img.src = imageUrl;
}

async function fetchSecureContent(url, deviceId) {
    const secret = getStoredDeviceSecret();
    if (!secret) return url;

    const expires = Math.floor(Date.now() / 1000) + 3600; // valid for 1 hour
    const separator = url.includes('?') ? '&' : '?';
    const fullUrl = `${url}${separator}device_id=${deviceId}&expires=${expires}`;

    const signature = await hmacSha256(fullUrl, secret);

    const response = await fetch(fullUrl, {
        headers: { 'X-Tizen-Client-Signature': signature },
    });

    if (!response.ok) throw new Error('Failed to fetch secure content');

    const blob = await response.blob();
    return URL.createObjectURL(blob);
}

let pairingCountdownInterval = null;

function startPairingCodeCountdown(expiresAtIso) {
    if (pairingCountdownInterval) clearInterval(pairingCountdownInterval);
    if (!expiresAtIso) return;

    const expiresAt = new Date(expiresAtIso).getTime();

    function tick() {
        const remainingMs = expiresAt - Date.now();

        if (remainingMs <= 0) {
            clearInterval(pairingCountdownInterval);
            document.getElementById('qr-code-timer').textContent = 'Refreshing code...';
            refreshPairingCode();
            return;
        }

        const minutes = Math.floor(remainingMs / 60000);
        const seconds = Math.floor((remainingMs % 60000) / 1000);
        document.getElementById('qr-code-timer').textContent =
            `Expires in ${minutes}:${seconds.toString().padStart(2, '0')}`;
    }

    tick();
    pairingCountdownInterval = setInterval(tick, 1000);
}

async function refreshPairingCode() {
    try {
        const hardwareInfo = await getPlatformHardwareInfo();
        const regData = await registerDevice(currentDeviceId, hardwareInfo);

        if (regData.status === 'paired') {
            // Device got paired while we were waiting — handled by device.paired WS event already,
            // but just in case, reload cleanly to sync full state.
            location.reload();
            return;
        }

        if (regData.pairing_code) {
            generateQRCode(currentDeviceId, {}, regData.pairing_code);
            qrDeviceId.innerHTML = `Enter Code: <span style="color:#00A651; font-weight:800; font-size:32px; letter-spacing:6px;">${regData.pairing_code}</span>`;
            startPairingCodeCountdown(regData.pairing_code_expires_at);
        }
    } catch (e) {
        console.error('Failed to refresh pairing code:', e);
        document.getElementById('qr-code-timer').textContent = 'Refresh failed — retrying...';
        setTimeout(refreshPairingCode, 5000); // retry in case of a transient network blip
    }
}

document.addEventListener('mousemove', showTopBar);
document.addEventListener('touchstart', showTopBar);
document.addEventListener('keydown', showTopBar);

// ==========================================
// 10. Remote Back Key (LG Magic Remote / Samsung Tizen remote)
// ==========================================
// Both branches are guarded by typeof checks so this is a no-op (never
// throws) in a plain browser where neither global exists.
document.addEventListener('keydown', (event) => {
    if (event.keyCode === 461) {
        // LG Magic Remote back key
        if (typeof webOS !== 'undefined') {
            webOS.platformBack();
        }
    } else if (event.keyCode === 10009) {
        // Samsung Tizen remote back key
        if (typeof tizen !== 'undefined') {
            tizen.application.getCurrentApplication().exit();
        }
    }
});