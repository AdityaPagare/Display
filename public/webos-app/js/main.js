// ==========================================
// DOM Elements
// ==========================================
// const deviceIdSpan = document.getElementById('device-id');
const statusBadge = document.getElementById("status-badge");
const qrScreen = document.getElementById("qr-screen");
const contentScreen = document.getElementById("content-screen");
const qrCodeContainer = document.getElementById("qr-code");
const qrDeviceId = document.getElementById("qr-device-id");
const canvas = document.getElementById("displayCanvas");
const video = document.getElementById("displayVideo");
const jiraDashboardEl = document.getElementById("jiraDashboard");
const jiraDashboardImageEl = document.getElementById("jiraDashboardImage");
const powerbiReportEl = document.getElementById("powerbiReport");
const sharepointFileEl = document.getElementById("sharepointFile");
const sharepointFileFrameEl = document.getElementById("sharepointFileFrame");
const messageDiv = document.getElementById("message");
const locationDisplay = document.getElementById("location-display");
const ctx = canvas.getContext("2d");

// Draws `img` into `canvas` preserving its aspect ratio ("contain" fit),
// centered with black letterbox bars — stretching to fill the canvas
// (canvas.width x canvas.height) distorted any image whose aspect ratio
// didn't exactly match the screen's.
function drawImageContain(context, img, canvasEl) {
    context.clearRect(0, 0, canvasEl.width, canvasEl.height);
    context.fillStyle = "#000";
    context.fillRect(0, 0, canvasEl.width, canvasEl.height);

    const scale = Math.min(canvasEl.width / img.width, canvasEl.height / img.height);
    const drawWidth = img.width * scale;
    const drawHeight = img.height * scale;
    const offsetX = (canvasEl.width - drawWidth) / 2;
    const offsetY = (canvasEl.height - drawHeight) / 2;

    context.drawImage(img, offsetX, offsetY, drawWidth, drawHeight);
}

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
            if (typeof tizen !== "undefined" && tizen.systeminfo) {
                tizen.systeminfo.getCapability(
                    "http://tizen.org/feature/device.duid",
                    function (duid) {
                        safeResolve(duid);
                    },
                    function () {
                        safeResolve(null);
                    },
                );
            } else {
                safeResolve(null);
            }
        } catch (e) {
            console.error("getTizenUUID threw:", e);
            safeResolve(null);
        }
    });
}

function getBrowserFingerprint() {
    // Prefixed so this simulated device doesn't collide with the Tizen/Android
    // test apps when all three are opened from the same browser/origin —
    // localStorage is scoped per-origin, not per-app-path.
    let stored = localStorage.getItem("webos_device_uuid");
    if (!stored) {
        stored = crypto.randomUUID();
        localStorage.setItem("webos_device_uuid", stored);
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
    return typeof window.PalmSystem !== "undefined";
}

// ==========================================
// 1b. webOS LGUDID Consent Gate
// ==========================================
// LGUDID is personal/device-identifying data behind LG's official Device
// Unique ID API, so we never request it without an observed, explicit
// opt-in from whoever has the remote. The decision is persisted so we only
// ever ask once per browser/profile.
const WEBOS_CONSENT_KEY = "webos_lgudid_consent";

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
        console.error("Failed to persist webOS consent decision:", e);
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
        if (existing === "granted" || existing === "declined") {
            resolve();
            return;
        }

        const consentScreen = document.getElementById("consent-screen");
        if (!consentScreen) {
            // Screen missing for some reason — fail safe to declined rather than hang.
            setWebOSConsentDecision("declined");
            resolve();
            return;
        }

        consentScreen.style.display = "flex";

        let decided = false;
        let timeoutId = null;

        const finish = (decision) => {
            if (decided) return;
            decided = true;
            document.removeEventListener("keydown", onKeyDown);
            clearTimeout(timeoutId);
            setWebOSConsentDecision(decision);
            consentScreen.style.display = "none";
            console.log("[BioDisplay][webOS] Consent decision:", decision);
            resolve();
        };

        const onKeyDown = (event) => {
            if (event.keyCode === 13) {
                finish("granted");
            } else if (event.keyCode === 461) {
                finish("declined");
            }
        };

        document.addEventListener("keydown", onKeyDown);
        timeoutId = setTimeout(() => finish("declined"), 15000);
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

        if (typeof webOSDev === "undefined" || !webOSDev.LGUDID) {
            safeResolve(null);
            return;
        }

        try {
            webOSDev.LGUDID({
                onSuccess: (res) => {
                    console.log("[BioDisplay][webOS] LGUDID obtained:", res);
                    if (res && res.id) {
                        alert("LGUDID: " + res.id);
                    } else {
                        alert(
                            "LGUDID onSuccess fired but no id in response: " +
                                JSON.stringify(res),
                        );
                    }
                    safeResolve(res && res.id ? res.id : null);
                },
                onFailure: (err) => {
                    console.warn(
                        "[BioDisplay][webOS] LGUDID request failed:",
                        err,
                    );
                    safeResolve(null);
                },
            });
        } catch (e) {
            console.error("getWebOSLGUDID threw:", e);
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
    if (getWebOSConsentDecision() !== "granted") return null;
    return await getWebOSLGUDID();
}

function getTizenHardwareInfo() {
    return new Promise((resolve) => {
        const info = {
            duid: "Not Available",
            mac: "Not Available",
            model: "Not Available",
            manufacturer: "Not Available",
            serial: "Not Available",
            firmware: "Not Available",
            resolution: "Not Available",
            platform: "Browser",
        };

        if (typeof tizen === "undefined" || !tizen.systeminfo) {
            resolve(info);
            return;
        }

        info.platform = "Tizen";

        function safeCapability(feature, key) {
            return new Promise((res) => {
                let done = false;
                const finish = (val) => {
                    if (!done) {
                        done = true;
                        res(val);
                    }
                };
                setTimeout(() => finish(), 1000);
                try {
                    tizen.systeminfo.getCapability(
                        feature,
                        (val) => {
                            info[key] = val;
                            finish();
                        },
                        () => finish(),
                    );
                } catch (e) {
                    finish();
                }
            });
        }

        function safePropertyValue(prop, callback) {
            return new Promise((res) => {
                let done = false;
                const finish = () => {
                    if (!done) {
                        done = true;
                        res();
                    }
                };
                setTimeout(finish, 1000);
                try {
                    tizen.systeminfo.getPropertyValue(
                        prop,
                        (val) => {
                            callback(val);
                            finish();
                        },
                        finish,
                    );
                } catch (e) {
                    finish();
                }
            });
        }

        const promises = [
            safeCapability("http://tizen.org/feature/device.duid", "duid"),
            safeCapability("http://tizen.org/feature/device.model", "model"),
            safeCapability(
                "http://tizen.org/feature/device.manufacturer",
                "manufacturer",
            ),
            safeCapability("http://tizen.org/feature/device.serial", "serial"),
            safeCapability(
                "http://tizen.org/feature/platform.version",
                "firmware",
            ),
            safePropertyValue("WIFI_NETWORK", (wifi) => {
                if (wifi && wifi.macAddress) info.mac = wifi.macAddress;
            }),
            safePropertyValue("DISPLAY", (display) => {
                if (display)
                    info.resolution =
                        display.resolutionWidth +
                        "x" +
                        display.resolutionHeight;
            }),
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
        duid: "Not Available",
        mac: "Not Available",
        model: "Not Available",
        manufacturer: "Not Available",
        serial: "Not Available",
        firmware: "Not Available",
        resolution: "Not Available",
        platform: "webOS",
    };

    if (window.screen && window.screen.width && window.screen.height) {
        info.resolution = window.screen.width + "x" + window.screen.height;
    }

    if (!isRealWebOSTV() || typeof webOS === "undefined") {
        return info;
    }

    console.log("[BioDisplay][webOS] Platform detected");
    info.manufacturer = "LG";

    if (getWebOSConsentDecision() === "granted") {
        try {
            const lgudid = await getWebOSLGUDID();
            if (lgudid) info.duid = lgudid;
        } catch (e) {
            console.error("getWebOSHardwareInfo LGUDID lookup threw:", e);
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
            webOS.service.request(
                "luna://com.webos.service.tv.systemproperty",
                {
                    method: "getSystemInfo",
                    parameters: {
                        keys: [
                            "modelName",
                            "firmwareVersion",
                            "boardType",
                            "sdkVersion",
                            "UHD",
                            "_3d",
                        ],
                    },
                    onSuccess: (res) => {
                        if (res) {
                            if (res.modelName) info.model = res.modelName;
                            if (res.firmwareVersion)
                                info.firmware = res.firmwareVersion;
                            console.log(
                                "[BioDisplay][webOS] Hardware information obtained",
                                {
                                    boardType: res.boardType,
                                    sdkVersion: res.sdkVersion,
                                    uhd: res.UHD,
                                    support3d: res._3d,
                                },
                            );
                        }
                        safeResolve();
                    },
                    onFailure: (err) => {
                        console.warn(
                            "[BioDisplay][webOS] getSystemInfo failed:",
                            err,
                        );
                        safeResolve();
                    },
                },
            );
        } catch (e) {
            console.error("getWebOSHardwareInfo getSystemInfo threw:", e);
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
                        info.resolution =
                            deviceInfo.screenWidth +
                            "x" +
                            deviceInfo.screenHeight;
                    }
                    if (info.model === "Not Available" && deviceInfo.modelName)
                        info.model = deviceInfo.modelName;
                    if (info.firmware === "Not Available" && deviceInfo.version)
                        info.firmware = deviceInfo.version;
                    console.log(
                        "[BioDisplay][webOS] Device information obtained",
                    );
                }
                safeResolve();
            });
        } catch (e) {
            console.error("getWebOSHardwareInfo threw:", e);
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
    if (typeof tizen !== "undefined") {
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
    qrCodeContainer.innerHTML = "";

    try {
        new QRCode(qrCodeContainer, {
            text: pairingCode,
            width: 230,
            height: 230,
            colorDark: "#000000",
            colorLight: "#ffffff",
            correctLevel: QRCode.CorrectLevel.L,
        });
        console.log("QR Code Generated Successfully!");
    } catch (error) {
        console.error("QR Code Generation Failed:", error);
        qrCodeContainer.innerHTML =
            '<div style="background:white;padding:20px;border-radius:8px;color:#000;font-size:14px;font-family:monospace;word-break:break-all;max-width:230px;text-align:center;">' +
            deviceId +
            "</div>";
    }
}

// ==========================================
// 3. Main App Flow
// ==========================================
async function initApp() {
    await ensureWebOSConsent();

    updateBootStatus("Detecting device...");
    const deviceId = await getDeviceUUID();

    await ensureFreshToken(deviceId);

    const hardwareInfo = await getPlatformHardwareInfo();

    const regData = await registerDevice(deviceId, hardwareInfo);

    console.log("[Jira] FULL registration response:", regData);
    console.log("[Jira] Jira data:", regData.jira);
    console.log("[Jira] Dashboard ID:", regData.jira?.dashboard_id);
    console.log("[Jira] Site URL:", regData.jira?.site_url);

    // ==========================================
    // Jira Dashboard — load this device's assigned dashboard, if any
    // ==========================================
    const jiraDashboardId = regData.jira?.dashboard_id;

    if (jiraDashboardId) {
        console.log("[Jira] Assigned dashboard:", jiraDashboardId);
    }

    if (typeof webOS !== "undefined") {
        console.log("[BioDisplay][webOS] Device registration completed");
    }

    defaultContentUrl = regData.default_content;

    // Now connect, using the signed auth URL returned by registration
    connectWebSocket(deviceId, regData.device_auth_url);

    const registered = regData.status === "paired";

    hideBootScreen();

    if (!registered) {
        statusBadge.textContent = "● Unregistered";
        statusBadge.className = "status-unregistered";

        if (regData.pairing_code) {
            generateQRCode(deviceId, hardwareInfo, regData.pairing_code);
            qrDeviceId.innerHTML = `Enter Code: <span style="color:#00A651; font-weight:800; font-size:32px; letter-spacing:6px;">${regData.pairing_code}</span>`;

            startPairingCodeCountdown(regData.pairing_code_expires_at);
        } else {
            qrDeviceId.textContent = "Waiting for code...";
        }

        qrScreen.style.display = "flex";
        contentScreen.style.display = "none";
        locationDisplay.textContent = "Location: Not Assigned";
    } else {
        startHeartbeat(deviceId);

        statusBadge.textContent = "● Registered";
        statusBadge.className = "status-registered";

        qrScreen.style.display = "none";
        contentScreen.style.display = "flex";

        locationDisplay.textContent = "Location: Assigned";

        // ==========================================
        // SHOW JIRA DASHBOARD
        // ==========================================
        if (regData.jira?.dashboard_id) {
            console.log(
                "[Jira] Opening live Jira dashboard:",
                regData.jira?.dashboard_id,
            );

            showJiraDashboard(String(regData.jira.dashboard_id));
            return;
        } else if (regData.powerbi?.report_id) {
            console.log(
                "[PowerBI] Opening live Power BI report:",
                regData.powerbi.report_id,
            );

            showPowerBiReport(deviceId);
            return;
        } else if (regData.sharepoint?.item_id) {
            console.log(
                "[SharePoint] Opening assigned file:",
                regData.sharepoint.item_id,
            );

            showSharePointFile(deviceId);
            return;
        } else {
            console.warn(
                "[Jira] Dashboard unavailable - showing normal content",
            );

            // ==========================================
            // NORMAL CONTENT
            // ==========================================

            if (regData.last_content_type === "slideshow") {
                renderSlideshow(
                    regData.last_content_url,
                    regData.slide_duration_seconds,
                );
            } else {
                if (regData.last_content_url) {
                    if (regData.last_content_type === "video") {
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
document.addEventListener("DOMContentLoaded", () => {
    Promise.race([
        initApp(),
        new Promise((_, reject) =>
            setTimeout(() => reject(new Error("Boot timeout")), 20000),
        ),
    ]).catch((e) => {
        console.error("App initialization issue:", e);
        updateBootStatus("Taking longer than expected...");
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
    const isSecure = window.location.protocol === "https:";
    const wsProtocol = isSecure ? "wss://" : "ws://";
    const wsHost =
        CONFIG.REVERB_HOST && CONFIG.REVERB_HOST !== "undefined"
            ? CONFIG.REVERB_HOST
            : window.location.hostname;
    const connectionUri = `${wsProtocol}${wsHost}:${CONFIG.REVERB_PORT}/app/${CONFIG.REVERB_KEY}`;

    console.log("Attempting WS connection to URI:", connectionUri);
    ws = new WebSocket(connectionUri);

    ws.onopen = () => {
        console.log("WebSocket connection opened, waiting for socket_id...");
    };

    ws.onmessage = async (msg) => {
        try {
            const data = JSON.parse(msg.data);
            console.log("WS message:", data);

            // ==========================================
            // Pusher connection established
            // ==========================================
            if (data.event === "pusher:connection_established") {
                const connData = JSON.parse(data.data);
                const socketId = connData.socket_id;
                const channelName = `private-device.${deviceId}`;

                const authResp = await fetch(deviceAuthUrl, {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/x-www-form-urlencoded",
                    },
                    body: new URLSearchParams({
                        socket_id: socketId,
                        channel_name: channelName,
                    }),
                });

                if (!authResp.ok) {
                    console.error("Channel auth failed:", authResp.status);
                    return;
                }

                const authData = await authResp.json();

                console.log("Subscribing to private channel:", channelName);

                ws.send(
                    JSON.stringify({
                        event: "pusher:subscribe",
                        data: {
                            channel: channelName,
                            auth: authData.auth,
                        },
                    }),
                );

                return;
            }

            // ==========================================
            // Content update
            // ==========================================
            if (data.event === "content.image") {
                const payload = JSON.parse(data.data);

                console.log("[Content] Received payload:", payload);

                // ==========================================
                // JIRA DASHBOARD
                // ==========================================
                if (payload.type === "jira_dashboard") {
                    stopSlideshow();

                    const dashboardId = payload.image_url;

                    console.log(
                        "[Jira] Dashboard assignment received:",
                        dashboardId,
                    );

                    if (!dashboardId) {
                        console.warn("[Jira] No dashboard ID received");
                        return;
                    }

                    showJiraDashboard(String(dashboardId));

                    return;
                }
                // ==========================================
                // POWER BI REPORT
                // ==========================================
                if (payload.type === "powerbi_report") {
                    stopSlideshow();
                    console.log(
                        "[PowerBI] Report assignment received:",
                        payload.image_url,
                    );
                    showPowerBiReport(deviceId);
                    return;
                }

                if (payload.type === "sharepoint_file") {
                    stopSlideshow();

                    console.log(
                        "[SharePoint] File assignment received:",
                        payload.image_url,
                    );

                    showSharePointFile(deviceId);

                    return;
                }

                // ==========================================
                // DEFAULT CONTENT
                // ==========================================
                if (payload.type === "default") {
                    stopSlideshow();

                    renderImageOnCanvas(defaultContentUrl);

                    return;
                }

                // ==========================================
                // SLIDESHOW
                // ==========================================
                if (
                    payload.type === "slideshow" &&
                    payload.slides &&
                    payload.slides.length
                ) {
                    renderSlideshow(
                        payload.slides,
                        payload.slide_duration_seconds,
                    );

                    return;
                }

                // ==========================================
                // VIDEO / IMAGE
                // ==========================================
                stopSlideshow();

                if (payload.type === "video") {
                    renderVideo(payload.image_url);
                } else {
                    renderImageOnCanvas(payload.image_url);
                }

                return;
            }

            // ==========================================
            // DEVICE PAIRED
            // ==========================================
            if (data.event === "device.paired") {
                console.log("Device just paired! Switching screens.");

                startHeartbeat(deviceId);

                const payload = JSON.parse(data.data);

                if (payload.device_secret) {
                    saveDeviceSecret(
                        payload.device_secret,
                        payload.device_token,
                    );

                    console.log("Device secret received and stored.");
                }

                statusBadge.textContent = "● Registered";
                statusBadge.className = "status-registered";

                qrScreen.style.display = "none";
                contentScreen.style.display = "flex";

                locationDisplay.textContent = "Location: Assigned";

                messageDiv.style.display = "block";
                messageDiv.textContent = "Paired! Waiting for content...";

                return;
            }

            // ==========================================
            // SCREEN SHARE
            // ==========================================
            if (data.event === "screenshare.signal") {
                const payload = JSON.parse(data.data);

                handleScreenShareSignal(
                    currentDeviceId,
                    payload.type,
                    payload.payload,
                    payload.sender,
                );

                return;
            }
        } catch (e) {
            console.error("WS message parse error:", e);
        }
    };

    ws.onerror = (err) => console.error("WebSocket error encounters:", err);
    ws.onclose = () => {
        console.warn("WebSocket closed. Reconnecting in 3s...");
        setTimeout(
            () => connectWebSocket(currentDeviceId, deviceAuthUrl),
            3000,
        );
    };
}

// Shows the *real* Jira dashboard page — not a recreation of it — by
// polling a server-side screenshot of it. Jira's CSP blocks embedding the
// page in an iframe from our domain, and a full top-level navigation there
// would tear down this script and the WebSocket connection with it, so the
// display could never receive a later dashboard-switch push. Polling an
// image keeps this page (and the socket) alive, so showJiraDashboard() can
// just be called again with a new id when a push arrives.
let jiraRefreshTimer = null;
let currentJiraDashboardId = null;
const JIRA_REFRESH_INTERVAL_MS = 10 * 1000;

function showJiraDashboard(dashboardId) {
    if (!dashboardId) {
        console.error("[Jira] Missing dashboard id");
        return;
    }

    if (peerConnection) {
        peerConnection.close();
        peerConnection = null;
        video.srcObject = null;
    }
    stopSlideshow();
    closePowerBiReport();
    closeSharePointFile();

    currentJiraDashboardId = dashboardId;
    clearInterval(jiraRefreshTimer);

    qrScreen.style.display = "none";
    contentScreen.style.display = "flex";
    messageDiv.style.display = "none";
    canvas.style.display = "none";
    video.pause();
    video.style.display = "none";
    jiraDashboardEl.style.display = "flex";

    refreshJiraScreenshot(dashboardId);

    jiraRefreshTimer = setInterval(() => {
        if (currentJiraDashboardId === dashboardId) {
            refreshJiraScreenshot(dashboardId);
        }
    }, JIRA_REFRESH_INTERVAL_MS);
}

function refreshJiraScreenshot(dashboardId) {
    // Cache-bust so the TV always requests a fresh capture rather than reusing a stale browser-cached image.
    jiraDashboardImageEl.src = `${CONFIG.BACKEND_HOST}/connectors/jira/dashboard-image/${encodeURIComponent(dashboardId)}?t=${Date.now()}`;
}

// Hides the Jira dashboard and stops its refresh timer whenever a non-Jira
// content type takes over the screen.
function closeJiraDashboard() {
    clearInterval(jiraRefreshTimer);
    jiraRefreshTimer = null;
    currentJiraDashboardId = null;
    jiraDashboardEl.style.display = "none";
    jiraDashboardImageEl.removeAttribute("src");
}

let powerbiReportInstance = null;
let powerbiRefreshTimer = null;
const POWERBI_REFRESH_INTERVAL_MS = 45 * 60 * 1000;

async function showPowerBiReport(deviceId) {
    try {
        const res = await fetch(
            `${CONFIG.BACKEND_HOST}/connectors/powerbi/device/${encodeURIComponent(deviceId)}`,
        );
        if (!res.ok) {
            console.warn(
                "[PowerBI] Failed to fetch embed config, status:",
                res.status,
            );
            return;
        }

        const data = await res.json();
        if (!data.success) {
            console.warn(
                "[PowerBI] No report assigned or not connected:",
                data.message,
            );
            return;
        }

        if (peerConnection) {
            peerConnection.close();
            peerConnection = null;
            video.srcObject = null;
        }
               stopSlideshow();
        closeJiraDashboard();
        closeSharePointFile();

        qrScreen.style.display = "none";
        contentScreen.style.display = "flex";
        messageDiv.style.display = "none";
        canvas.style.display = "none";
        video.pause();
        video.style.display = "none";
        powerbiReportEl.style.display = "block";

        const embedConfig = {
            type: "report",
            id: data.report_id,
            embedUrl: data.embed_url,
            accessToken: data.access_token,
            tokenType:
                window["powerbi-client"].models.TokenType[data.token_type],
            settings: {
                panes: {
                    filters: { visible: false },
                    pageNavigation: { visible: false },
                },
                background:
                    window["powerbi-client"].models.BackgroundType.Transparent,
            },
        };

        if (powerbiReportInstance) {
            powerbiReportInstance.setAccessToken(data.access_token);
        } else {
            powerbiReportInstance = window.powerbi.embed(
                powerbiReportEl,
                embedConfig,
            );
        }

        clearInterval(powerbiRefreshTimer);
        powerbiRefreshTimer = setInterval(
            () => showPowerBiReport(deviceId),
            POWERBI_REFRESH_INTERVAL_MS,
        );

        console.log("[PowerBI] Report embedded:", data.report_id);
    } catch (err) {
        console.error("[PowerBI] Failed to embed report:", err);
    }
}

function closePowerBiReport() {
    clearInterval(powerbiRefreshTimer);
    powerbiRefreshTimer = null;
    if (powerbiReportInstance && window.powerbi) {
        try {
            window.powerbi.reset(powerbiReportEl);
        } catch (e) {}
    }
    powerbiReportInstance = null;
    powerbiReportEl.style.display = "none";
}

let sharepointRefreshTimer = null;
const SHAREPOINT_REFRESH_INTERVAL_MS = 30 * 60 * 1000;

async function showSharePointFile(deviceId) {
    try {
        const res = await fetch(
            `${CONFIG.BACKEND_HOST}/connectors/sharepoint/device/${encodeURIComponent(deviceId)}`,
        );

        if (!res.ok) {
            console.warn(
                "[SharePoint] Failed to fetch embed config, status:",
                res.status,
            );
            return;
        }

               const data = await res.json();

        if (!data.success || !data.embed_url) {
            console.warn(
                "[SharePoint] No file assigned or not connected:",
                data.message,
            );
            return;
        }

        if (peerConnection) {
            peerConnection.close();
            peerConnection = null;
            video.srcObject = null;
        }
        stopSlideshow();
        closeJiraDashboard();
        closePowerBiReport();

        qrScreen.style.display = "none";
        contentScreen.style.display = "flex";
        messageDiv.style.display = "none";
        canvas.style.display = "none";
        video.pause();
        video.style.display = "none";
        sharepointFileEl.style.display = "block";
        sharepointFileFrameEl.src = data.embed_url;

        clearInterval(sharepointRefreshTimer);
        sharepointRefreshTimer = setInterval(() => {
            showSharePointFile(deviceId);
        }, SHAREPOINT_REFRESH_INTERVAL_MS);

        console.log("[SharePoint] File embedded:", data.file_name);
    } catch (err) {
        console.error("[SharePoint] Failed to embed file:", err);
    }
}

function closeSharePointFile() {
    clearInterval(sharepointRefreshTimer);
    sharepointRefreshTimer = null;

    sharepointFileFrameEl.src = "about:blank";
    sharepointFileEl.style.display = "none";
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

        const res = await signedFetch(
            `${CONFIG.BACKEND_HOST}/api/devices/register`,
            body,
        );

        if (res.status === 403) {
            console.error(
                "Device registration rejected: invalid or missing device signature",
            );
        }

        return await res.json();
    } catch (e) {
        console.error("Device registration failed:", e);
        return { status: "pending" };
    }
}

async function renderImageOnCanvas(imageUrl, quiet = false, fit = null) {
    // added async
    closeJiraDashboard();
    closePowerBiReport();
    closeSharePointFile();
    if (peerConnection) {
        peerConnection.close();
        peerConnection = null;
        video.srcObject = null;
    }
    qrScreen.style.display = "none";
    contentScreen.style.display = "flex";
    video.pause();
    video.style.display = "none";

    if (!quiet) {
        canvas.style.display = "none";
        showContentLoading("Loading image...");
    }

    canvas.width = canvas.parentElement.clientWidth;
    canvas.height = canvas.parentElement.clientHeight;

    try {
        const blobUrl = await fetchSecureContent(imageUrl, currentDeviceId);
        const img = new Image();
        img.crossOrigin = "anonymous";
        img.onload = () => {
            if (!quiet) hideContentLoading();
            canvas.style.display = "block";
            // Only SharePoint-sourced slideshow images carry fit === "contain"
            // (see showSlide()) — regular uploaded content keeps the original
            // fill-the-screen behavior it always had.
            if (fit === "contain") {
                drawImageContain(ctx, img, canvas);
            } else {
                ctx.clearRect(0, 0, canvas.width, canvas.height);
                ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
            }
            URL.revokeObjectURL(blobUrl); // fine here — image is already decoded/drawn by this point
        };
        img.onerror = (e) => {
            console.error("Image load failed:", imageUrl, e);
            if (!quiet) showContentLoading("Unable to load content");
        };
        img.src = blobUrl;
    } catch (e) {
        console.error("Secure fetch failed:", e);
        if (!quiet) showContentLoading("Unable to load content");
    }
}

async function renderVideo(videoUrl, onEndedCallback = null) {
    closeJiraDashboard();
    closePowerBiReport();
    closeSharePointFile();
    if (peerConnection) {
        peerConnection.close();
        peerConnection = null;
        video.srcObject = null;
    }
    console.log("Rendering video:", videoUrl);
    qrScreen.style.display = "none";
    contentScreen.style.display = "flex";
    canvas.style.display = "none";
    video.style.display = "none";

    showContentLoading("Loading video...");

    try {
        const blobUrl = await fetchSecureContent(videoUrl, currentDeviceId);
        video.src = blobUrl;
        video.load();

        video.oncanplay = () => {
            hideContentLoading();
            video.style.display = "block";
        };

        video.onerror = (e) => {
            console.error("Video load failed:", videoUrl, e);
            showContentLoading("Unable to load content");
            if (onEndedCallback) onEndedCallback(); // don't get stuck on a broken slide
        };

        video.onended = onEndedCallback || null;

        video.play().catch((e) => console.error("Video play failed:", e));
    } catch (e) {
        console.error("Secure fetch failed:", e);
        showContentLoading("Unable to load content");
        if (onEndedCallback) onEndedCallback();
    }
}

// ==========================================
// 8. Screen Share (WebRTC receiver)
// ==========================================
let peerConnection = null;

function setupScreenShareReceiver(deviceId) {
    const config = {
        iceServers: [{ urls: "stun:stun.l.google.com:19302" }],
    };

    peerConnection = new RTCPeerConnection(config);

        peerConnection.ontrack = (event) => {
        console.log("Received remote stream");
        closeJiraDashboard();
        closePowerBiReport();
        closeSharePointFile();
        qrScreen.style.display = "none";
        contentScreen.style.display = "flex";
        messageDiv.style.display = "none";
        canvas.style.display = "none";
        video.style.display = "block";
        video.srcObject = event.streams[0];
        video.play().catch((e) => console.error("Play failed:", e));
    };

    peerConnection.onicecandidate = (event) => {
        if (event.candidate) {
            sendSignal(deviceId, "ice", event.candidate.toJSON(), "tv");
        }
    };
}

async function handleScreenShareSignal(deviceId, type, payload, sender) {
    if (sender === "tv") return;

    if (type === "offer") {
        if (!peerConnection) setupScreenShareReceiver(deviceId);
        await peerConnection.setRemoteDescription(
            new RTCSessionDescription(payload),
        );
        const answer = await peerConnection.createAnswer();
        await peerConnection.setLocalDescription(answer);
        sendSignal(
            deviceId,
            "answer",
            { type: answer.type, sdp: answer.sdp },
            "tv",
        );
    }

    if (type === "ice" && peerConnection) {
        try {
            await peerConnection.addIceCandidate(new RTCIceCandidate(payload));
        } catch (e) {
            console.error("Failed to add ICE candidate:", e);
        }
    }
}

async function sendSignal(deviceId, type, payload, sender) {
    try {
        await fetch(`${CONFIG.BACKEND_HOST}/api/screenshare/signal`, {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({
                device_id: deviceId,
                type,
                payload,
                sender,
            }),
        });
    } catch (e) {
        console.error("Signal send failed:", e);
    }
}

// ==========================================
// 9. Auto-hide Top Bar
// ==========================================
const topBar = document.getElementById("top-bar");
let hideBarTimeout = null;

function showTopBar() {
    topBar.classList.add("visible");
    clearTimeout(hideBarTimeout);
    hideBarTimeout = setTimeout(() => {
        topBar.classList.remove("visible");
    }, 3000);
}

function saveDeviceSecret(secret, token) {
    try {
        localStorage.setItem("webos_device_secret", secret);
        localStorage.setItem("webos_device_token", token);
    } catch (e) {
        console.error("Failed to save device secret and token:", e);
    }
}

function getStoredDeviceSecret() {
    return localStorage.getItem("webos_device_secret"); // synchronous, no need to await
}

function getStoredDeviceToken() {
    return localStorage.getItem("webos_device_token");
}

async function hmacSha256(message, secret) {
    try {
        const encoder = new TextEncoder();
        const keyData = encoder.encode(secret);
        const msgData = encoder.encode(message);

        const cryptoKey = await crypto.subtle.importKey(
            "raw",
            keyData,
            { name: "HMAC", hash: "SHA-256" },
            false,
            ["sign"],
        );

        const signatureBuffer = await crypto.subtle.sign(
            "HMAC",
            cryptoKey,
            msgData,
        );

        // Convert to HEX instead of base64 — matches PHP's hash_hmac() default output
        const bytes = new Uint8Array(signatureBuffer);
        const hex = Array.from(bytes)
            .map((b) => b.toString(16).padStart(2, "0"))
            .join("");
        return hex;
    } catch (e) {
        console.error("HMAC signing failed:", e);
        throw e;
    }
}

async function signedFetch(url, bodyObj) {
    const body = JSON.stringify(bodyObj);
    const secret = getStoredDeviceSecret();
    const token = getStoredDeviceToken();

    if (!secret) {
        console.warn(
            "No device secret available — sending unsigned request (pre-pairing).",
        );
        const headers = { "Content-Type": "application/json" };
        if (token) headers["Authorization"] = `Bearer ${token}`;
        return fetch(url, {
            method: "POST",
            headers,
            body,
        });
    }

    const signature = await hmacSha256(body, secret);
    const headers = {
        "Content-Type": "application/json",
        "X-Tizen-Client-Signature": signature,
    };
    if (token) headers["Authorization"] = `Bearer ${token}`;

    return fetch(url, {
        method: "POST",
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
            const res = await signedFetch(
                `${CONFIG.BACKEND_HOST}/api/devices/${deviceId}/heartbeat`,
                {},
            );
            if (!res.ok) {
                console.warn("Heartbeat failed:", res.status);
            }
        } catch (e) {
            console.warn("Heartbeat request failed:", e);
        }
    }, 30000);
}

function updateBootStatus(message) {
    const el = document.getElementById("boot-status-text");
    if (el) el.textContent = message;
}

function hideBootScreen() {
    const bootScreen = document.getElementById("boot-screen");
    const topBar = document.getElementById("top-bar");
    const bottomBar = document.getElementById("bottom-bar");

    if (bootScreen) {
        bootScreen.classList.add("fade-out");
        setTimeout(() => {
            bootScreen.style.display = "none";
        }, 400); // match CSS fadeOut duration
    }
    if (topBar) topBar.style.display = "flex";
    if (bottomBar) bottomBar.style.display = "flex";
}

function showContentLoading(text = "Loading...") {
    if (!messageDiv) return;
    const textSpan = messageDiv.querySelector("span");
    if (textSpan) {
        textSpan.textContent = text;
    } else {
        messageDiv.textContent = text; // fallback if there's no inner span
    }
    messageDiv.style.display = "flex";
}

function hideContentLoading() {
    if (messageDiv) messageDiv.style.display = "none";
}

function isTokenExpiringSoon(token, bufferMinutes = 60) {
    try {
        const payload = JSON.parse(atob(token.split(".")[1]));
        const expiresAt = payload.exp * 1000;
        return Date.now() > expiresAt - bufferMinutes * 60 * 1000;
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
            const res = await signedFetch(
                `${CONFIG.BACKEND_HOST}/api/devices/${deviceId}/refresh-token`,
                {},
            );
            if (res.ok) {
                const data = await res.json();
                saveDeviceSecret(secret, data.device_token);
                console.log("Device token refreshed.");
            } else {
                console.warn("Token refresh failed:", res.status);
            }
        } catch (e) {
            console.warn("Token refresh request failed:", e);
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

    if (item.type === "video") {
        renderSlideVideo(item.url);
    } else {
        renderImageOnCanvas(item.url, !isFirst, item.fit);
        slideshowTimer = setTimeout(advanceSlide, slideshowDuration * 1000);
    }
}

function advanceSlide() {
    clearSlideTimer();
    slideshowIndex = (slideshowIndex + 1) % slideshowItems.length;
    showSlide(false);
}

function clearSlideTimer() {
    if (slideshowTimer) {
        clearTimeout(slideshowTimer);
        slideshowTimer = null;
    }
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
    closeJiraDashboard();
    closePowerBiReport();
    closeSharePointFile();
    if (peerConnection) {
        peerConnection.close();
        peerConnection = null;
        video.srcObject = null;
    }
    console.log("Rendering image:", imageUrl);

    qrScreen.style.display = "none";
    contentScreen.style.display = "flex";
    messageDiv.style.display = "none";

    video.pause();
    video.style.display = "none";
    canvas.style.display = "none";

    //showContentLoading('Loading image...');

    canvas.width = canvas.parentElement.clientWidth;
    canvas.height = canvas.parentElement.clientHeight;

    const img = new Image();
    img.crossOrigin = "anonymous";
    img.onload = () => {
        //hideContentLoading();
        canvas.style.display = "block";
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
    };
    img.onerror = (e) => {
        console.error("Image load failed:", imageUrl, e);
        //showContentLoading('Unable to load content');
    };
    img.src = imageUrl;
}

async function fetchSecureContent(url, deviceId) {
    const secret = getStoredDeviceSecret();
    if (!secret) return url;

    const expires = Math.floor(Date.now() / 1000) + 3600; // valid for 1 hour
    const separator = url.includes("?") ? "&" : "?";
    const fullUrl = `${url}${separator}device_id=${deviceId}&expires=${expires}`;

    const signature = await hmacSha256(fullUrl, secret);

    const response = await fetch(fullUrl, {
        headers: { "X-Tizen-Client-Signature": signature },
    });

    if (!response.ok) throw new Error("Failed to fetch secure content");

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
            document.getElementById("qr-code-timer").textContent =
                "Refreshing code...";
            refreshPairingCode();
            return;
        }

        const minutes = Math.floor(remainingMs / 60000);
        const seconds = Math.floor((remainingMs % 60000) / 1000);
        document.getElementById("qr-code-timer").textContent =
            `Expires in ${minutes}:${seconds.toString().padStart(2, "0")}`;
    }

    tick();
    pairingCountdownInterval = setInterval(tick, 1000);
}

async function refreshPairingCode() {
    try {
        const hardwareInfo = await getPlatformHardwareInfo();
        const regData = await registerDevice(currentDeviceId, hardwareInfo);

        if (regData.status === "paired") {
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
        console.error("Failed to refresh pairing code:", e);
        document.getElementById("qr-code-timer").textContent =
            "Refresh failed — retrying...";
        setTimeout(refreshPairingCode, 5000); // retry in case of a transient network blip
    }
}

document.addEventListener("mousemove", showTopBar);
document.addEventListener("touchstart", showTopBar);
document.addEventListener("keydown", showTopBar);

// ==========================================
// 10. Remote Back Key (LG Magic Remote / Samsung Tizen remote)
// ==========================================
// Both branches are guarded by typeof checks so this is a no-op (never
// throws) in a plain browser where neither global exists.
document.addEventListener("keydown", (event) => {
    if (event.keyCode === 461) {
        // LG Magic Remote back key
        if (typeof webOS !== "undefined") {
            webOS.platformBack();
        }
    } else if (event.keyCode === 10009) {
        // Samsung Tizen remote back key
        if (typeof tizen !== "undefined") {
            tizen.application.getCurrentApplication().exit();
        }
    }
});
