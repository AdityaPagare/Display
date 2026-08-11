<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title>Scan to Onboard</title>
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<style>
    * { margin: 0; padding: 0; box-sizing: border-box; -webkit-tap-highlight-color: transparent; }

    html, body {
        height: 100%;
        background: #fff;
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
    }

    /* Everything is built mobile-first. On larger screens we just center
       a phone-width column so it still "looks like" a phone experience,
       but the real target is a mobile browser viewport. */
    .app {
        max-width: 480px;
        margin: 0 auto;
        min-height: 100vh;
        background: #fff;
        color: #000;
        display: flex;
        flex-direction: column;
    }

    /* ---------- Status bar ---------- */
    .status-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 14px 20px 6px;
        font-size: 14px;
        font-weight: 600;
        color: #fff;
    }
    .status-bar .dots {
        letter-spacing: 2px;
        font-size: 16px;
    }

    /* ---------- Header / logo ---------- */
    .header {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 6px 20px 10px;
    }
    .header img {
        height: 22px;
        width: auto;
    }
    .header .app-name {
        font-size: 15px;
        font-weight: 600;
        color: #000;
    }

    /* ---------- Title / description ---------- */
    .title-block {
        padding: 8px 20px 16px;
    }
    .title-block h1 {
        font-size: 26px;
        font-weight: 700;
        margin-bottom: 8px;
    }
    .title-block p {
        font-size: 14px;
        line-height: 1.4;
        /* color: #b3b3b3; */
        max-width: 320px;
    }

    /* ---------- Scanner area ---------- */
    .scanner-wrap {
        flex: 1;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 10px 20px 20px;
    }

    .scanner-frame {
        position: relative;
        width: 100%;
        max-width: 320px;
        aspect-ratio: 1 / 1;
        background: #0a0a0a;
        border-radius: 20px;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    #qr-reader {
        width: 100%;
        height: 100%;
    }
    #qr-reader video {
        object-fit: cover;
        width: 100% !important;
        height: 100% !important;
    }
    /* hide the default html5-qrcode UI chrome we don't need */
    #qr-reader__dashboard,
    #qr-reader__header_message,
    #qr-reader__status_span {
        display: none !important;
    }
    #qr-reader__scan_region {
        border: none !important;
    }

    /* corner brackets overlay */
    .scan-corners {
        position: absolute;
        inset: 0;
        pointer-events: none;
        z-index: 5;
    }
    .corner {
        position: absolute;
        width: 34px;
        height: 34px;
        border: 3px solid #2ecc71;
    }
    .corner.tl { top: 24px; left: 24px; border-right: none; border-bottom: none; border-top-left-radius: 8px; }
    .corner.tr { top: 24px; right: 24px; border-left: none; border-bottom: none; border-top-right-radius: 8px; }
    .corner.bl { bottom: 24px; left: 24px; border-right: none; border-top: none; border-bottom-left-radius: 8px; }
    .corner.br { bottom: 24px; right: 24px; border-left: none; border-top: none; border-bottom-right-radius: 8px; }

    /* scanning laser line animation */
    .scan-line {
        position: absolute;
        left: 24px;
        right: 24px;
        top: 24px;
        height: 2px;
        background: linear-gradient(90deg, transparent, #2ecc71, transparent);
        box-shadow: 0 0 8px 1px #2ecc71;
        z-index: 6;
        animation: scanMove 2.2s ease-in-out infinite;
    }
    @keyframes scanMove {
        0%   { top: 24px; opacity: 0.9; }
        50%  { top: calc(100% - 26px); opacity: 0.9; }
        100% { top: 24px; opacity: 0.9; }
    }

    .placeholder-text {
        color: #666;
        font-size: 13px;
        text-align: center;
        padding: 0 30px;
    }

    /* ---------- Manual entry button ---------- */
    .actions {
        padding: 10px 20px 26px;
    }
    .btn-manual {
        display: block;
        width: 100%;
        background: #2ecc71;
        color: #06210f;
        border: none;
        border-radius: 30px;
        padding: 16px 20px;
        font-size: 16px;
        font-weight: 700;
        text-align: center;
        cursor: pointer;
    }
    .btn-manual:active {
        background: #29b765;
    }

    /* ---------- Add device modal ---------- */
    .device-modal-overlay {
        position: fixed;
        inset: 0;
        background: rgba(0,0,0,0.72);
        display: none;
        align-items: center;
        justify-content: center;
        padding: 18px;
        z-index: 60;
    }
    .device-modal-overlay.open { display: flex; }
    .device-modal-card {
        width: 100%;
        max-width: 440px;
        background: #fff;
        border-radius: 22px;
        padding: 22px 20px 24px;
        box-shadow: 0 20px 45px rgba(0,0,0,0.28);
        color: #111;
    }
    .device-modal-card h3 {
        font-size: 20px;
        margin-bottom: 6px;
    }
    .device-modal-card p {
        font-size: 14px;
        color: #5f6b7a;
        margin-bottom: 16px;
    }
    .device-modal-card .field-group {
        margin-bottom: 12px;
    }
    .device-modal-card label {
        display: block;
        font-size: 13px;
        font-weight: 700;
        margin-bottom: 6px;
        color: #374151;
    }
    .device-modal-card input {
        width: 100%;
        background: #f8fafc;
        border: 1px solid #dce2ea;
        color: #111;
        border-radius: 12px;
        padding: 12px 14px;
        font-size: 15px;
        margin-bottom: 0;
    }
    .device-modal-card .row { display: flex; gap: 10px; }
    .device-modal-card .row .field-group { flex: 1; }
    .device-modal-actions {
        display: flex;
        gap: 10px;
        margin-top: 16px;
    }
    .device-modal-actions button {
        flex: 1;
        border: none;
        border-radius: 999px;
        padding: 12px 14px;
        font-size: 15px;
        font-weight: 700;
        cursor: pointer;
    }
    .btn-cancel { background: #e5e7eb; color: #111; }
    .btn-submit { background: #2ecc71; color: #06210f; }
    .device-modal-close {
        border: none;
        background: transparent;
        color: #64748b;
        font-size: 24px;
        line-height: 1;
        float: right;
        cursor: pointer;
        margin-top: -4px;
    }
    .device-modal-feedback {
        margin-top: 12px;
        font-size: 13px;
        color: #0f766e;
        min-height: 18px;
    }

        .placeholder-text {
    position: absolute;
    inset: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    text-align: center;
    padding: 0 30px;
    color: #666;
    font-size: 13px;
    line-height: 1.5;
    z-index: 4;
}

    /* ---------- Bottom nav ---------- */
   .bottom-nav {
    display: flex;
    justify-content: space-evenly;
    align-items: center;
    padding: 12px 16px calc(12px + env(safe-area-inset-bottom));
    background: #fff;
    border-top: 1px solid #e9ecef;
}

    .nav-item {
        flex: 1;
        text-decoration: none;
        color: #7b7b7b;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 6px;
        padding: 10px 0;
        border-radius: 14px;
        transition: all .25s ease;
    }

    .nav-item .nav-icon {
        width: 42px;
        height: 42px;
        border-radius: 50%;
        background: #f4f5f7;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
    }

    .nav-item span {
        font-size: 13px;
        font-weight: 600;
    }

    .nav-item.active {
        color: #2ecc71;
    }

    .nav-item.active .nav-icon {
        background: #2ecc71;
        color: #fff;
        box-shadow: 0 4px 12px rgba(46,204,113,.35);
    }

    .nav-item:not(.active):hover {
        color: #2ecc71;
    }

    .nav-item:not(.active):hover .nav-icon {
        background: #eefbf3;
    }

    /* Slightly de-emphasize on wide (non-mobile) viewports so it's obvious
       this experience is meant for a phone, without breaking layout. */
    @media (min-width: 768px) {
        body {
            background: #111;
        }
        .app {
            margin-top: 24px;
            margin-bottom: 24px;
            min-height: calc(100vh - 48px);
            border-radius: 28px;
            box-shadow: 0 0 0 1px #222, 0 30px 60px rgba(0,0,0,0.5);
        }
    }
</style>
</head>
<body>

<div class="app">

    <div class="status-bar">
        {{-- <span>9:41</span>
        <span class="dots">•••</span> --}}
    </div>

    <div class="header">
        <img src="{{ asset('bio-rad-logo.svg') }}" alt="Bio-Rad">
        <span class="app-name">Display</span>
    </div>

    <div class="title-block">
        <h1>Scan to onboard</h1>
        <p>Point at the QR shown on a TV, or on the admin console.</p>
    </div>

    <div class="scanner-wrap">
        <div class="scanner-frame" id="scannerFrame">
            <div id="qr-reader"></div>
            <p class="placeholder-text" id="placeholderText">Starting camera…</p>
            <div class="scan-corners">
                <div class="corner tl"></div>
                <div class="corner tr"></div>
                <div class="corner bl"></div>
                <div class="corner br"></div>
            </div>
            <div class="scan-line" id="scanLine"></div>
        </div>
    </div>

    <div class="actions">
        <button class="btn-manual" id="openManual" type="button">Enter code manually</button>
    </div>

<div class="bottom-nav">
    <a href="{{ route('mobileview') }}" class="nav-item active">
        <div class="nav-icon">📷</div>
        <span>Scan</span>
    </a>

    <a href="{{ route('display') }}" class="nav-item">
        <div class="nav-icon">🖥️</div>
        <span>Displays</span>
    </a>
</div>

</div>

<!-- Add New Device modal -->
<div class="device-modal-overlay" id="deviceModalOverlay">
    <div class="device-modal-card">
        <button type="button" class="device-modal-close" id="closeDeviceModal" aria-label="Close">&times;</button>
        <h3>Add New Device</h3>
        <p>Complete the details for the display you just scanned.</p>
        <form id="devicePairForm">
            @csrf
            <div class="field-group">
                <label for="pairingCode">Pairing Code</label>
                <input type="text" name="pairing_code" id="pairingCode" placeholder="XXXXXX" maxlength="6" required autocomplete="off">
            </div>

            <div class="field-group">
                <label for="displayName">Display Name</label>
                <input type="text" name="name" id="displayName" placeholder="e.g. Lobby Display" required>
            </div>

            <div class="row">
                <div class="field-group">
                    <label for="location">Location</label>
                    <input type="text" name="location" id="location" placeholder="e.g. 3rd Floor">
                </div>
                <div class="field-group">
                    <label for="department">Department</label>
                    <input type="text" name="department" id="department" placeholder="e.g. R&D">
                </div>
            </div>

            <div class="field-group">
                <label for="site">Site</label>
                <input type="text" name="site" id="site" placeholder="e.g. Hercules, CA">
            </div>

            <div class="device-modal-actions">
                <button type="button" class="btn-cancel" id="cancelDeviceModal">Cancel</button>
                <button type="submit" class="btn-submit">Pair Device</button>
            </div>
            <div class="device-modal-feedback" id="deviceModalFeedback"></div>
        </form>
    </div>
</div>

<script>
    // ---- Add device modal ----
    const overlay = document.getElementById('deviceModalOverlay');
    const pairingCodeInput = document.getElementById('pairingCode');
    const deviceModalFeedback = document.getElementById('deviceModalFeedback');

    function openDeviceModal(prefilledCode = '') {
        overlay.classList.add('open');
        pairingCodeInput.value = prefilledCode.trim().toUpperCase();
        pairingCodeInput.focus();
        if (deviceModalFeedback) {
            deviceModalFeedback.textContent = '';
        }
    }

    function closeDeviceModal() {
        overlay.classList.remove('open');
        if (deviceModalFeedback) {
            deviceModalFeedback.textContent = '';
        }
    }

    document.getElementById('openManual').addEventListener('click', () => {
        openDeviceModal();
    });
    document.getElementById('closeDeviceModal').addEventListener('click', closeDeviceModal);
    document.getElementById('cancelDeviceModal').addEventListener('click', closeDeviceModal);
    overlay.addEventListener('click', (event) => {
        if (event.target === overlay) {
            closeDeviceModal();
        }
    });

    document.getElementById('devicePairForm').addEventListener('submit', async (event) => {
        event.preventDefault();
        const form = event.target;
        const submitButton = form.querySelector('button[type="submit"]');
        const originalText = submitButton.textContent;

        submitButton.disabled = true;
        submitButton.textContent = 'Pairing...';
        deviceModalFeedback.textContent = 'Pairing device...';

        try {
            const response = await fetch('{{ route('devices.pair') }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: new FormData(form)
            });
            const data = await response.json().catch(() => ({}));

            if (!response.ok) {
                throw new Error(data.message || 'Unable to pair device right now.');
            }

            deviceModalFeedback.textContent = data.message || 'Device paired successfully.';
            form.reset();
            setTimeout(closeDeviceModal, 900);
        } catch (error) {
            deviceModalFeedback.textContent = error.message || 'Unable to pair device right now.';
        } finally {
            submitButton.disabled = false;
            submitButton.textContent = originalText;
        }
    });

    // ---- QR Scanner using device camera ----
    const placeholderText = document.getElementById('placeholderText');
    const scanLine = document.getElementById('scanLine');

    function onScanSuccess(decodedText) {
        html5QrCode.stop().then(() => {
            scanLine.style.display = 'none';
            placeholderText.style.display = 'block';
            placeholderText.textContent = 'Code detected — complete the form below.';
            openDeviceModal(decodedText);
        }).catch(() => {});
    }

    let html5QrCode;

    window.addEventListener('DOMContentLoaded', () => {
        if (typeof Html5Qrcode === 'undefined') {
            placeholderText.textContent = 'Camera library failed to load.';
            return;
        }

        html5QrCode = new Html5Qrcode("qr-reader");

        Html5Qrcode.getCameras().then(cameras => {
            if (!cameras || !cameras.length) {
                placeholderText.textContent = 'No camera found on this device.';
                return;
            }

            // Prefer the back/environment camera on phones
            const cameraId = cameras.find(c => /back|rear|environment/i.test(c.label))?.id || cameras[cameras.length - 1].id;

            html5QrCode.start(
                cameraId,
                {
                    fps: 10,
                    qrbox: { width: 260, height: 260 },
                    disableFlip: false
                },
                onScanSuccess,
                () => { /* ignore per-frame scan failures */ }
            ).then(() => {
                placeholderText.style.display = 'none';
            }).catch(err => {
                placeholderText.textContent = 'Camera permission denied. Tap "Enter code manually" instead.';
            });
        }).catch(() => {
            placeholderText.textContent = 'Camera access is not available. Please allow camera permission.';
        });
    });
</script>

</body>
</html>