// ==========================================
// DOM Elements
// ==========================================
const deviceIdSpan = document.getElementById('device-id');
const statusBadge = document.getElementById('status-badge');
const qrScreen = document.getElementById('qr-screen');
const contentScreen = document.getElementById('content-screen');
const qrCodeContainer = document.getElementById('qr-code');
const qrDeviceId = document.getElementById('qr-device-id');
const canvas = document.getElementById('displayCanvas');
const video = document.getElementById('displayVideo');
const messageDiv = document.getElementById('message');
const timeDisplay = document.getElementById('time-display');
const locationDisplay = document.getElementById('location-display');
const ctx = canvas.getContext('2d');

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

// function getTizenBuildUUID() {
//   return new Promise((resolve, reject) => {
//     if (!window.tizen || !tizen.systeminfo) {
//       return reject(new Error("tizen.systeminfo not available"));
//     }

//     setStatus("Reading Tizen BUILD info...");

//     tizen.systeminfo.getPropertyValue(
//       "BUILD",
//       (build) => {
//         if (!build || !build.buildVersion) {
//           return reject(new Error("BUILD info empty"));
//         }

//         // Combine model + manufacturer + buildVersion for a unique hardware fingerprint
//         const raw = `${build.model}-${build.manufacturer}-${build.buildVersion}`;

//         sha256(raw).then((hashed) => {
//           const uuid = formatUUID(hashed);
//           resolve({
//             uuid,
//             source: "Tizen SystemInfo BUILD",
//             details: {
//               model:        build.model,
//               manufacturer: build.manufacturer,
//               buildVersion: build.buildVersion,
//               platform:     `Tizen (BUILD API)`,
//             },
//           });
//         });
//       },
//       (err) => reject(new Error(`BUILD error: ${err.message}`))
//     );
//   });
// }

function getBrowserFingerprint() {
    let stored = localStorage.getItem('device_uuid');
    if (!stored) {
        stored = crypto.randomUUID();//getTizenBuildUUID(); //crypto.randomUUID();
        //stored = //'DEV-' + Math.random().toString(36).substring(2, 10).toUpperCase() 
                 //+ '-' + Date.now().toString(36).toUpperCase();
        localStorage.setItem('device_uuid', stored);
    }
    return stored;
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
                setTimeout(() => finish(), 1000); // 1s timeout per call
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

async function getDeviceUUID() {
    const tizenUUID = await getTizenUUID();
    if (tizenUUID) return tizenUUID;
    return getBrowserFingerprint();
}

// ==========================================
// 2. QR Code Generate 
// ==========================================
function generateQRCode(deviceId, hardwareInfo) {
    console.log('generateQRCode called with:', deviceId);
    qrCodeContainer.innerHTML = '';

    // QR Code Data (Device ID + Hardware Details)
    const qrData = {
        device_id: deviceId,
        timestamp: new Date().toISOString()
    };

    if (hardwareInfo) {
        qrData.hardware = {
            duid: hardwareInfo.duid || 'N/A',
            mac: hardwareInfo.mac || 'N/A',
            model: hardwareInfo.model || 'N/A',
            manufacturer: hardwareInfo.manufacturer || 'N/A',
            serial: hardwareInfo.serial || 'N/A',
            firmware: hardwareInfo.firmware || 'N/A',
            resolution: hardwareInfo.resolution || 'N/A',
            platform: hardwareInfo.platform || 'Unknown'
        };
    }

    const qrString = JSON.stringify(qrData);
    console.log('QR Data:', qrString);

    if (typeof QRCode === 'undefined') {
        console.error('QRCode Library not loaded!');
        qrCodeContainer.innerHTML = '<div style="background:white;padding:20px;border-radius:8px;color:#000;font-size:14px;font-family:monospace;word-break:break-all;max-width:230px;text-align:center;">' + deviceId + '</div>';
        if (qrDeviceId) qrDeviceId.textContent = 'ID: ' + deviceId;
        return;
    }

    try {
        new QRCode(qrCodeContainer, {
            text: qrString,
            width: 230,
            height: 230,
            colorDark: '#000000',
            colorLight: '#ffffff',
            correctLevel: QRCode.CorrectLevel.L
        });

        // if (qrDeviceId) qrDeviceId.textContent = 'ID: ' + deviceId;
        console.log('QR Code Generated Successfully!');
    } catch (error) {
        console.error('QR Code Generation Failed:', error);
        qrCodeContainer.innerHTML = '<div style="background:white;padding:20px;border-radius:8px;color:#000;font-size:14px;font-family:monospace;word-break:break-all;max-width:230px;text-align:center;">' + deviceId + '</div>';
        // if (qrDeviceId) qrDeviceId.textContent = 'ID: ' + deviceId;
    }
}

// ==========================================
// 3. Main App Flow (POC - Hardcoded)
// ==========================================
async function initApp() {
    const deviceId = await getDeviceUUID();
    deviceIdSpan.textContent = `Device: ${deviceId}`;

    connectWebSocket(deviceId); 

    const hardwareInfo = await getTizenHardwareInfo();

    const regData = await registerDevice(deviceId, hardwareInfo); // ← full object now
    const registered = regData.status === 'paired';

    console.log('=== HARDWARE DETAILS ===');
    console.log('Platform:', hardwareInfo.platform);
    console.log('DUID:', hardwareInfo.duid);
    console.log('MAC:', hardwareInfo.mac);
    console.log('Model:', hardwareInfo.model);
    console.log('Manufacturer:', hardwareInfo.manufacturer);
    console.log('Serial:', hardwareInfo.serial);
    console.log('Firmware:', hardwareInfo.firmware);
    console.log('Resolution:', hardwareInfo.resolution);
    console.log('Pairing Code:', regData.pairing_code);
    console.log('=========================');

    if (!registered) {
        statusBadge.textContent = '● Unregistered';
        statusBadge.className = 'status-unregistered';
        generateQRCode(deviceId, hardwareInfo);

        if (regData.pairing_code) {
            qrDeviceId.innerHTML = `Enter Code: <span style="color:#00A651; font-weight:800; font-size:32px; letter-spacing:6px;">${regData.pairing_code}</span>`;
        } else {
            qrDeviceId.textContent = 'Waiting for code...';
        }

        qrScreen.style.display = 'flex';
        contentScreen.style.display = 'none';
        locationDisplay.textContent = 'Location: Not Assigned';
    } else {
        statusBadge.textContent = '● Registered';
        statusBadge.className = 'status-registered';
        qrScreen.style.display = 'none';
        contentScreen.style.display = 'flex';
        locationDisplay.textContent = 'Location: Assigned';

        if (regData.last_content_url) {
            if (regData.last_content_type === 'video') {
                renderVideo(regData.last_content_url, regData.content_started_at);
            } else {
                renderImageOnCanvas(regData.last_content_url);
            }
        } else {
            messageDiv.style.display = 'block';
            messageDiv.textContent = 'Content will appear here';
        }
    }
}

// ==========================================
// 4. Clock Update
// ==========================================
function updateClock() {
    timeDisplay.textContent = new Date().toLocaleTimeString();
}
setInterval(updateClock, 1000);

// ==========================================
// 5. Start App
// ==========================================
document.addEventListener('DOMContentLoaded', initApp);

// ==========================================
// 6. WebSocket Connection (Reverb - Pusher protocol)
// ==========================================
let currentDeviceId = null;
let ws = null;

function connectWebSocket(deviceId) {
    currentDeviceId = deviceId;

    // Replace with your laptop's LAN IP and Reverb app key
    const REVERB_HOST = '192.168.3.50';
    const REVERB_PORT = 8080;
    const REVERB_KEY = 's9ppat3iihrv2ymu0nx0'; // from .env REVERB_APP_KEY

    ws = new WebSocket(`ws://${REVERB_HOST}:${REVERB_PORT}/app/${REVERB_KEY}`);

    ws.onopen = () => {
        console.log('WebSocket connected. Subscribing to channel for:', deviceId);
        ws.send(JSON.stringify({
            event: 'pusher:subscribe',
            data: { channel: `device.${deviceId}` }
        }));
    };

    ws.onmessage = (msg) => {
    try {
            const data = JSON.parse(msg.data);
            console.log('WS message:', data);

            // if (data.event === 'content.image') {
            //     const payload = JSON.parse(data.data);
            //     renderImageOnCanvas(payload.image_url);
            // }

            if (data.event === 'content.image') {
                const payload = JSON.parse(data.data);
                if (payload.type === 'video') {
                    renderVideo(payload.image_url);
                } else {
                    renderImageOnCanvas(payload.image_url);
                }
            }

            if (data.event === 'device.paired') {
                console.log('Device just paired! Switching screens.');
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

    ws.onerror = (err) => console.error('WebSocket error:', err);

    ws.onclose = () => {
        console.warn('WebSocket closed. Reconnecting in 3s...');
        setTimeout(() => connectWebSocket(currentDeviceId), 3000);
    };
}

// ==========================================
// 7. Render Image on Canvas
// ==========================================
// function renderImageOnCanvas(imageUrl) {
//     console.log('Rendering image:', imageUrl);

//     // Switch from QR screen to content screen
//     qrScreen.style.display = 'none';
//     contentScreen.style.display = 'flex';
//     messageDiv.style.display = 'none';

//     canvas.width = canvas.parentElement.clientWidth;
//     canvas.height = canvas.parentElement.clientHeight;

//     const img = new Image();
//     img.crossOrigin = 'anonymous';
//     img.onload = () => {
//         ctx.clearRect(0, 0, canvas.width, canvas.height);
//         ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
//     };
//     img.onerror = (e) => console.error('Image load failed:', imageUrl, e);
//     img.src = imageUrl;
// }

function renderImageOnCanvas(imageUrl) {
    if (peerConnection) {
        peerConnection.close();
        peerConnection = null;
        video.srcObject = null;
    }
    console.log('Rendering image:', imageUrl);

    qrScreen.style.display = 'none';
    contentScreen.style.display = 'flex';
    messageDiv.style.display = 'none';

    // Stop any playing video, show canvas
    video.pause();
    video.style.display = 'none';
    canvas.style.display = 'block';

    canvas.width = canvas.parentElement.clientWidth;
    canvas.height = canvas.parentElement.clientHeight;

    const img = new Image();
    img.crossOrigin = 'anonymous';
    img.onload = () => {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
    };
    img.onerror = (e) => console.error('Image load failed:', imageUrl, e);
    img.src = imageUrl;
}

async function registerDevice(deviceId, hardwareInfo) {
    try {
        const res = await fetch('http://192.168.3.50:8000/api/devices/register', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                device_id: deviceId,
                hardware: hardwareInfo
            })
        });
        const data = await res.json();
        console.log('Device registered:', data);
        return data; // return everything, not just status
    } catch (e) {
        console.error('Device registration failed:', e);
        return { status: 'pending' };
    }
}

function renderVideo(videoUrl) {
    if (peerConnection) {
        peerConnection.close();
        peerConnection = null;
        video.srcObject = null;
    }
    console.log('Rendering video:', videoUrl);

    qrScreen.style.display = 'none';
    contentScreen.style.display = 'flex';
    messageDiv.style.display = 'none';

    // Hide canvas, show video
    canvas.style.display = 'none';
    video.style.display = 'block';

    video.src = videoUrl;
    video.load();
    video.play().catch(e => console.error('Video play failed:', e));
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
    if (sender === 'tv') return; // ignore our own messages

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
        await fetch(`http://192.168.3.50:8000/api/screenshare/signal`, {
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
    }, 3000); // hides again after 3 seconds of no activity
}

// Trigger on mouse movement (simulator/testing) and touch (real remote/touch input)
document.addEventListener('mousemove', showTopBar);
document.addEventListener('touchstart', showTopBar);
document.addEventListener('keydown', showTopBar); // covers TV remote key presses (arrow keys, etc.)