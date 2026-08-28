{{-- resources/views/connectors/index.blade.php --}}
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Bio-Display · Connectors</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <style>
        @keyframes bdFade {
            from {
                opacity: 0;
                transform: translateY(4px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .conn-card:hover {
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.05);
        }

        .conn-select:focus {
            border-color: #00A651 !important;
            box-shadow: 0 0 0 3px rgba(0, 166, 81, 0.12);
        }

        .conn-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        @media (max-width: 768px) {

            x-sidebar,
            aside,
            .sidebar,
            x-header,
            header,
            .hide-on-mobile {
                display: none !important;
            }

            .main,
            main.main {
                margin-left: 0 !important;
                margin-right: 0 !important;
                padding: 12px !important;
                width: 100% !important;
                max-width: 100% !important;
                display: block !important;
            }

            .content {
                padding: 0 !important;
                margin: 0 !important;
            }
        }
    </style>
</head>

<body>
    <x-sidebar active="connectors" :total-devices="$totalDevices ?? count($devices ?? [])" />
    <main class="main">
        <x-header crumb="Manage · Connectors" title="Connectors" />

        <div class="content">
            <div class="position-fixed bottom-0 end-0 p-3" style="z-index: 1100">
                <div id="liveToast" class="toast align-items-center text-white border-0" role="alert" aria-live="assertive" aria-atomic="true">
                    <div class="d-flex">
                        <div class="toast-body" id="toastMessage"></div>
                        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                    </div>
                </div>
            </div>

            @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
            @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif

            {{-- Page intro row --}}
            <div style="display:flex;align-items:center;gap:12px;margin-bottom:18px;flex-wrap:wrap;animation:bdFade 0.3s ease;">
                <div style="font-size:13px;color:#797979;">
                    Manage external integrations for Bio-Display.
                </div>
            </div>

            {{-- ================================================= --}}
            {{-- Jira Connector Card --}}
            {{-- ================================================= --}}

            <div class="conn-card" style="
            width:100%;
            max-width:920px;
            background:#fff;
            border:1px solid #E4E4E4;
            border-radius:16px;
            overflow:hidden;
            box-shadow:0 1px 3px rgba(0,0,0,0.03);
            transition:box-shadow 0.15s ease;
            animation:bdFade 0.3s ease;
        ">

                {{-- Jira Header --}}
                <div style="
                padding:20px 24px;
                border-bottom:1px solid #E4E4E4;
                display:flex;
                align-items:center;
                justify-content:space-between;
                gap:20px;
            ">

                    <div style="display:flex;align-items:center;gap:14px;">

                        <div style="
                        width:44px;
                        height:44px;
                        border-radius:10px;
                        background:#F8F9F6;
                        border:1px solid #E4E4E4;
                        display:flex;
                        align-items:center;
                        justify-content:center;
                        font-size:19px;
                        color:#1868DB;
                        flex-shrink:0;
                    ">
                            <i class="fab fa-jira"></i>
                        </div>

                        <div>
                            <div style="font-size:16px;font-weight:700;color:#222;">
                                Jira
                            </div>
                            <div style="font-size:12.5px;color:#797979;margin-top:3px;">
                                Connect Jira to display dashboards on TV displays.
                            </div>
                        </div>

                    </div>

                    @if($jiraConnection)

                   <div style="display:flex;align-items:center;gap:14px;">
    <div style="
        display:inline-flex;
        align-items:center;
        gap:7px;
        font-size:11px;
        font-weight:700;
        color:#008943;
        text-transform:uppercase;
        letter-spacing:0.04em;
        white-space:nowrap;
    ">
        <span style="width:8px;height:8px;border-radius:999px;background:#00A651;"></span>
        Connected
    </div>

    <button type="button" id="jira-disconnect-btn" style="
        font-size:11px;
        font-weight:700;
        color:#c0392b;
        background:none;
        border:1px solid #c0392b;
        border-radius:6px;
        padding:4px 10px;
        cursor:pointer;
        text-transform:uppercase;
        letter-spacing:0.03em;
    ">
        Disconnect
    </button>
</div>
                    @else

                    <a
                        href="{{ url('/connectors/jira/connect') }}"
                        style="
                            display:inline-flex;
                            align-items:center;
                            justify-content:center;
                            gap:8px;
                            height:38px;
                            padding:0 20px;
                            background:#00A651;
                            color:#fff;
                            border-radius:999px;
                            text-decoration:none;
                            font-size:13px;
                            font-weight:700;
                            box-shadow:0 2px 5px rgba(0,166,81,0.25);
                            transition:all 0.15s ease;
                            white-space:nowrap;
                        "
                        onmouseover="this.style.background='#008943'"
                        onmouseout="this.style.background='#00A651'">
                        <i class="fas fa-plug"></i> Connect Jira
                    </a>

                    @endif

                </div>

                @if($jiraConnection)

                {{-- Connected Jira Site --}}
                <div style="padding:20px 24px;border-bottom:1px solid #E4E4E4;">

                    <div style="
                        font-size:11px;
                        font-weight:700;
                        color:#797979;
                        text-transform:uppercase;
                        letter-spacing:0.04em;
                        margin-bottom:10px;
                    ">
                        Connected Jira Site
                    </div>

                    <div style="display:flex;align-items:center;justify-content:space-between;gap:20px;flex-wrap:wrap;">

                        <div>
                            <div style="font-size:14px;font-weight:700;color:#222;">
                                {{ $jiraConnection->site_name }}
                            </div>
                            <div style="margin-top:3px;font-size:12.5px;color:#797979;">
                                {{ $jiraConnection->site_url }}
                            </div>
                        </div>

                        <div style="
                            display:inline-flex;
                            align-items:center;
                            gap:6px;
                            padding:6px 14px;
                            background:#F8F9F6;
                            border:1px solid #E4E4E4;
                            border-radius:999px;
                            font-size:11px;
                            font-weight:700;
                            color:#008943;
                        ">
                            <span style="width:6px;height:6px;border-radius:999px;background:#00A651;"></span>
                            Active
                        </div>

                    </div>

                </div>

                {{-- Dashboard Configuration --}}
                <div style="padding:24px;">

                    <div style="margin-bottom:18px;">
                        <div style="font-size:15px;font-weight:700;color:#222;margin-bottom:4px;">
                            Jira Dashboard
                        </div>
                        <div style="font-size:12.5px;color:#797979;">
                            Select which Jira dashboard you want to display on a TV.
                        </div>
                    </div>

                    <div style="max-width:500px;margin-bottom:18px;">
                        <label for="jira-dashboard" style="display:block;margin-bottom:7px;font-size:12px;font-weight:700;color:#333;">
                            Dashboard
                        </label>
                        <select id="jira-dashboard" class="conn-select" style="
                            width:100%;
                            height:42px;
                            padding:0 12px;
                            border:1px solid #DCDCDC;
                            border-radius:8px;
                            background:#fff;
                            font-size:12.5px;
                            color:#333;
                            outline:none;
                            transition:all 0.15s ease;
                        ">
                            <option value="">Loading dashboards...</option>
                        </select>
                    </div>

                    <div style="max-width:500px;margin-bottom:20px;">
                        <label for="jira-device" style="display:block;margin-bottom:7px;font-size:12px;font-weight:700;color:#333;">
                            TV Display
                        </label>
                        <select id="jira-device" class="conn-select" style="
                            width:100%;
                            height:42px;
                            padding:0 12px;
                            border:1px solid #DCDCDC;
                            border-radius:8px;
                            background:#fff;
                            font-size:12.5px;
                            color:#333;
                            outline:none;
                            transition:all 0.15s ease;
                        ">
                            <option value="">Select a TV display</option>
                            @foreach($devices as $device)
                            <option value="{{ $device->device_id }}">
                                {{ $device->name }}
                                @if($device->location)
                                — {{ $device->location }}
                                @endif
                            </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <button
                            id="save-jira-dashboard"
                            type="button"
                            disabled
                            class="conn-btn"
                            style="
                                display:inline-flex;
                                align-items:center;
                                gap:8px;
                                height:40px;
                                padding:0 20px;
                                border:none;
                                border-radius:999px;
                                background:#00A651;
                                color:#fff;
                                font-size:13px;
                                font-weight:700;
                                cursor:pointer;
                                box-shadow:0 2px 5px rgba(0,166,81,0.25);
                                transition:all 0.15s ease;
                            ">
                            <i class="fas fa-tv"></i> Display Dashboard
                        </button>
                    </div>

                    <div
                        id="jira-dashboard-message"
                        style="
                            display:none;
                            margin-top:14px;
                            padding:10px 14px;
                            border-radius:8px;
                            font-size:12px;
                            border:1px solid #E4E4E4;
                            background:#F8F9F6;
                        "></div>

                </div>

                @endif

            </div>

            

{{-- Power BI Connector Card --}}


<div class="conn-card" style="
    width:100%;
    max-width:920px;
    background:#fff;
    border:1px solid #E4E4E4;
    border-radius:16px;
    overflow:hidden;
    box-shadow:0 1px 3px rgba(0,0,0,0.03);
    transition:box-shadow 0.15s ease;
    animation:bdFade 0.3s ease;
    margin-top:24px;
">

    {{-- Power BI Header --}}
    <div style="
        padding:20px 24px;
        border-bottom:1px solid #E4E4E4;
        display:flex;
        align-items:center;
        justify-content:space-between;
        gap:20px;
    ">

        <div style="display:flex;align-items:center;gap:14px;">

            <div style="
                width:44px;
                height:44px;
                border-radius:10px;
                background:#F8F9F6;
                border:1px solid #E4E4E4;
                display:flex;
                align-items:center;
                justify-content:center;
                font-size:19px;
                color:#F2C811;
                flex-shrink:0;
            ">
                <i class="fas fa-chart-column"></i>
            </div>

            <div>
                <div style="font-size:16px;font-weight:700;color:#222;">
                    Power BI
                </div>
                <div style="font-size:12.5px;color:#797979;margin-top:3px;">
                    Connect Power BI to display reports on TV displays.
                </div>
            </div>

        </div>

        @if($powerBiConnection)

        <div style="display:flex;align-items:center;gap:14px;">
            <div style="
                display:inline-flex;align-items:center;gap:7px;
                font-size:11px;font-weight:700;color:#008943;
                text-transform:uppercase;letter-spacing:0.04em;white-space:nowrap;
            ">
                <span style="width:8px;height:8px;border-radius:999px;background:#00A651;"></span>
                Connected
            </div>

            <button type="button" id="powerbi-disconnect-btn" style="
                font-size:11px;font-weight:700;color:#c0392b;
                background:none;border:1px solid #c0392b;border-radius:6px;
                padding:4px 10px;cursor:pointer;text-transform:uppercase;
                letter-spacing:0.03em;
            ">
                Disconnect
            </button>
        </div>
        @else

        <a
            href="{{ url('/connectors/powerbi/connect') }}"
            style="
                display:inline-flex;align-items:center;justify-content:center;gap:8px;
                height:38px;padding:0 20px;background:#00A651;color:#fff;
                border-radius:999px;text-decoration:none;font-size:13px;font-weight:700;
                box-shadow:0 2px 5px rgba(0,166,81,0.25);transition:all 0.15s ease;
                white-space:nowrap;
            "
            onmouseover="this.style.background='#008943'"
            onmouseout="this.style.background='#00A651'">
            <i class="fas fa-plug"></i> Connect Power BI
        </a>

        @endif

    </div>

    @if($powerBiConnection)

    {{-- Connected Power BI Account --}}
    <div style="padding:20px 24px;border-bottom:1px solid #E4E4E4;">
        <div style="font-size:11px;font-weight:700;color:#797979;text-transform:uppercase;letter-spacing:0.04em;margin-bottom:6px;">
            Connected Account
        </div>
        <div style="font-size:14px;font-weight:600;color:#222;">
            {{ $powerBiConnection->account_name ?? 'Power BI Account' }}
        </div>
        <div style="font-size:12.5px;color:#797979;margin-top:2px;">
            {{ $powerBiConnection->account_email }}
        </div>
    </div>

    {{-- Report Configuration --}}
    <div style="padding:24px;">

        <div style="margin-bottom:18px;">
            <div style="font-size:15px;font-weight:700;color:#222;margin-bottom:4px;">
                Power BI Report
            </div>
            <div style="font-size:12.5px;color:#797979;">
                Select a workspace, then a report, then which TV should display it.
            </div>
        </div>

        <div style="max-width:500px;margin-bottom:18px;">
            <label for="powerbi-workspace" style="display:block;margin-bottom:7px;font-size:12px;font-weight:700;color:#333;">
                Workspace
            </label>
            <select id="powerbi-workspace" class="conn-select" style="
                width:100%;height:42px;padding:0 12px;border:1px solid #DCDCDC;
                border-radius:8px;background:#fff;font-size:12.5px;color:#333;
                outline:none;transition:all 0.15s ease;
            ">
                <option value="">Loading workspaces...</option>
            </select>
        </div>

        <div style="max-width:500px;margin-bottom:18px;">
            <label for="powerbi-report" style="display:block;margin-bottom:7px;font-size:12px;font-weight:700;color:#333;">
                Report
            </label>
            <select id="powerbi-report" class="conn-select" disabled style="
                width:100%;height:42px;padding:0 12px;border:1px solid #DCDCDC;
                border-radius:8px;background:#fff;font-size:12.5px;color:#333;
                outline:none;transition:all 0.15s ease;
            ">
                <option value="">Select a workspace first</option>
            </select>
        </div>

        <div style="max-width:500px;margin-bottom:20px;">
            <label for="powerbi-device" style="display:block;margin-bottom:7px;font-size:12px;font-weight:700;color:#333;">
                TV Display
            </label>
            <select id="powerbi-device" class="conn-select" style="
                width:100%;height:42px;padding:0 12px;border:1px solid #DCDCDC;
                border-radius:8px;background:#fff;font-size:12.5px;color:#333;
                outline:none;transition:all 0.15s ease;
            ">
                <option value="">Select a TV display</option>
                @foreach($devices as $device)
                <option value="{{ $device->device_id }}">
                    {{ $device->name }}
                    @if($device->location)
                    — {{ $device->location }}
                    @endif
                </option>
                @endforeach
            </select>
        </div>

        <div>
            <button
                id="save-powerbi-report"
                type="button"
                disabled
                class="conn-btn"
                style="
                    display:inline-flex;align-items:center;gap:8px;height:40px;
                    padding:0 20px;border:none;border-radius:999px;background:#00A651;
                    color:#fff;font-size:13px;font-weight:700;cursor:pointer;
                    box-shadow:0 2px 5px rgba(0,166,81,0.25);transition:all 0.15s ease;
                ">
                <i class="fas fa-tv"></i> Display Report
            </button>
        </div>

        <div
            id="powerbi-report-message"
            style="
                display:none;margin-top:14px;padding:10px 14px;border-radius:8px;
                font-size:12px;border:1px solid #E4E4E4;background:#F8F9F6;
            "></div>

    </div>

    @endif

</div>

{{-- Power BI Disconnect Modal --}}
<div id="powerbiDisconnectModal" style="
    display:none;position:fixed;inset:0;background:rgba(0,0,0,0.45);
    z-index:1200;align-items:center;justify-content:center;
">
    <div style="
        background:#fff;border-radius:16px;max-width:400px;width:90%;
        padding:28px;box-shadow:0 10px 40px rgba(0,0,0,0.2);animation:bdFade 0.2s ease;
    ">
        <div style="
            width:44px;height:44px;border-radius:999px;background:#FDEDEB;color:#c0392b;
            display:flex;align-items:center;justify-content:center;font-size:19px;margin-bottom:16px;
        ">
            <i class="fas fa-plug-circle-xmark"></i>
        </div>

        <div style="font-size:17px;font-weight:700;color:#222;margin-bottom:8px;">
            Disconnect Power BI?
        </div>
        <div style="font-size:13px;color:#797979;line-height:1.5;margin-bottom:24px;">
            TVs currently showing a Power BI report will stop updating until you reconnect.
        </div>

        <div style="display:flex;gap:10px;justify-content:flex-end;">
            <button type="button" id="powerbiDisconnectCancel" style="
                height:38px;padding:0 18px;border-radius:999px;border:1px solid #DCDCDC;
                background:#fff;color:#333;font-size:13px;font-weight:700;cursor:pointer;
            ">Cancel</button>

            <button type="button" id="powerbiDisconnectConfirm" style="
                height:38px;padding:0 18px;border-radius:999px;border:none;
                background:#c0392b;color:#fff;font-size:13px;font-weight:700;cursor:pointer;
            ">Disconnect</button>
        </div>
    </div>
</div>


            <div id="loadingOverlay" class="loading-overlay" style="display:none;">
                <div class="loading-content">
                    <div class="spinner"></div>
                    <p id="loadingStatusText">Working...</p>
                </div>
            </div>
            <div id="jiraDisconnectModal" style="
    display:none;
    position:fixed;
    inset:0;
    background:rgba(0,0,0,0.45);
    z-index:1200;
    align-items:center;
    justify-content:center;
">
    <div style="
        background:#fff;
        border-radius:16px;
        max-width:400px;
        width:90%;
        padding:28px;
        box-shadow:0 10px 40px rgba(0,0,0,0.2);
        animation:bdFade 0.2s ease;
    ">
        <div style="
            width:44px;height:44px;border-radius:999px;
            background:#FDEDEB;color:#c0392b;
            display:flex;align-items:center;justify-content:center;
            font-size:19px;margin-bottom:16px;
        ">
            <i class="fas fa-plug-circle-xmark"></i>
        </div>

        <div style="font-size:17px;font-weight:700;color:#222;margin-bottom:8px;">
            Disconnect Jira?
        </div>
        <div style="font-size:13px;color:#797979;line-height:1.5;margin-bottom:24px;">
            TVs currently showing a Jira dashboard will stop updating until you reconnect.
        </div>

        <div style="display:flex;gap:10px;justify-content:flex-end;">
            <button type="button" id="jiraDisconnectCancel" style="
                height:38px;padding:0 18px;border-radius:999px;
                border:1px solid #DCDCDC;background:#fff;color:#333;
                font-size:13px;font-weight:700;cursor:pointer;
            ">Cancel</button>

            <button type="button" id="jiraDisconnectConfirm" style="
                height:38px;padding:0 18px;border-radius:999px;
                border:none;background:#c0392b;color:#fff;
                font-size:13px;font-weight:700;cursor:pointer;
            ">Disconnect</button>
        </div>
    </div>
</div>

        </div>
    </main>

    @if(session('jira_connected'))
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            showNotification(@json(session('jira_message', 'Jira connected successfully.')));
        });
    </script>
    @endif

    @if(session('jira_disconnected'))
<script>
    document.addEventListener('DOMContentLoaded', function() {
        showNotification(@json(session('jira_message', 'Jira has been disconnected.')), 'success');
    });
</script>
@endif


@if(session('powerbi_connected'))
<script>
    document.addEventListener('DOMContentLoaded', function() {
        showNotification(@json(session('powerbi_message', 'Power BI connected successfully.')));
    });
</script>
@endif

@if(session('powerbi_disconnected'))
<script>
    document.addEventListener('DOMContentLoaded', function() {
        showNotification(@json(session('powerbi_message', 'Power BI has been disconnected.')), 'success');
    });
</script>
@endif



    <script>
        function showNotification(message, type = 'success') {
            const toastEl = document.getElementById('liveToast');
            const toastBody = document.getElementById('toastMessage');
            toastBody.textContent = message;
            toastEl.className = `toast align-items-center text-white border-0 bg-${type === 'success' ? 'success' : 'danger'}`;
            const toast = bootstrap.Toast.getOrCreateInstance(toastEl, {
                delay: 4000
            });
            toast.show();
        }

        function showLoadingOverlay(message = 'Working...') {
            document.getElementById('loadingStatusText').textContent = message;
            document.getElementById('loadingOverlay').style.display = 'flex';
        }

        function hideLoadingOverlay() {
            document.getElementById('loadingOverlay').style.display = 'none';
        }
    </script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {

            const dashboardSelect = document.getElementById('jira-dashboard');
            const deviceSelect = document.getElementById('jira-device');
            const saveButton = document.getElementById('save-jira-dashboard');

            if (!dashboardSelect) {
                return;
            }

            console.log('Loading Jira dashboards...');

            fetch('/connectors/jira/dashboards', {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                .then(response => {

                    console.log('Dashboard API status:', response.status);

                    if (!response.ok) {
                        throw new Error('Failed to load Jira dashboards');
                    }

                    return response.json();
                })
                .then(data => {

                    console.log('Dashboard API response:', data);

                    dashboardSelect.innerHTML = '';

                    /*
                     * Your Jira dashboard API returns:
                     *
                     * {
                     *     dashboards: [...]
                     * }
                     */

                    const dashboards = Array.isArray(data.dashboards)
    ? data.dashboards
    : [];

                    if (dashboards.length === 0) {

                        dashboardSelect.innerHTML = `
                <option value="">No dashboards found</option>
            `;

                        return;
                    }

                    dashboardSelect.innerHTML = `
            <option value="">Select a Jira dashboard</option>
        `;

                    dashboards.forEach(dashboard => {

                        const option = document.createElement('option');

                       option.value = String(dashboard.id);
option.textContent = dashboard.name;

console.log('Jira dashboard option:', {
    id: dashboard.id,
    name: dashboard.name,
    optionValue: option.value
});

                        dashboardSelect.appendChild(option);
                    });

                    updateSaveButton();

                })
                .catch(error => {

                    console.error('Dashboard loading error:', error);

                    dashboardSelect.innerHTML = `
            <option value="">Failed to load dashboards</option>
        `;
                });


            function updateSaveButton() {

                if (!saveButton) {
                    return;
                }

                const dashboardSelected = dashboardSelect.value !== '';
                const deviceSelected = deviceSelect && deviceSelect.value !== '';

                if (dashboardSelected && deviceSelected) {

                    saveButton.disabled = false;
                    saveButton.style.opacity = '1';
                    saveButton.style.cursor = 'pointer';

                } else {

                    saveButton.disabled = true;
                    saveButton.style.opacity = '0.5';
                    saveButton.style.cursor = 'not-allowed';
                }
            }


            if (dashboardSelect) {
                dashboardSelect.addEventListener('change', updateSaveButton);
            }

            if (deviceSelect) {
                deviceSelect.addEventListener('change', updateSaveButton);
            }

            if (saveButton) {
                saveButton.addEventListener('click', function() {
                    const dashboardId = dashboardSelect.value;
                    const deviceId = deviceSelect.value;
                    if (!dashboardId || !deviceId) return;

                    showLoadingOverlay('Pushing dashboard to TV...');

                   fetch('{{ route('jira.assign-dashboard') }}', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                },
                                body: JSON.stringify({
                                    dashboard_id: dashboardId,
                                    device_id: deviceId
                                }),
                            })
                        .then(r => r.json().then(data => ({
                            ok: r.ok,
                            data
                        })))
                        .then(({
                            ok,
                            data
                        }) => {
                            hideLoadingOverlay();
                            showNotification(data.message, ok && data.success ? 'success' : 'error');
                        })
                        .catch(() => {
                            hideLoadingOverlay();
                            showNotification('Something went wrong pushing the dashboard.', 'error');
                        });
                });
            }

          const jiraDisconnectBtn = document.getElementById('jira-disconnect-btn');
        const jiraDisconnectModal = document.getElementById('jiraDisconnectModal');
        const jiraDisconnectCancel = document.getElementById('jiraDisconnectCancel');
        const jiraDisconnectConfirm = document.getElementById('jiraDisconnectConfirm');

if (jiraDisconnectBtn && jiraDisconnectModal) {
    jiraDisconnectBtn.addEventListener('click', function() {
        jiraDisconnectModal.style.display = 'flex';
    });

    jiraDisconnectCancel.addEventListener('click', function() {
        jiraDisconnectModal.style.display = 'none';
    });

    jiraDisconnectModal.addEventListener('click', function(e) {
        if (e.target === jiraDisconnectModal) {
            jiraDisconnectModal.style.display = 'none';
        }
    });

    jiraDisconnectConfirm.addEventListener('click', function() {
        jiraDisconnectModal.style.display = 'none';
        showLoadingOverlay('Disconnecting...');

        fetch('{{ route('jira.disconnect') }}', {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json',
                },
            })
            .then(() => {
                window.location.href = '{{ route('connectors.index') }}';
            })
            .catch(() => {
                hideLoadingOverlay();
                showNotification('Failed to disconnect Jira.', 'error');
            });
    });
}

        });
    </script>

    
<script>
    document.addEventListener('DOMContentLoaded', function() {

        const workspaceSelect = document.getElementById('powerbi-workspace');
        const reportSelect = document.getElementById('powerbi-report');
        const deviceSelect = document.getElementById('powerbi-device');
        const saveButton = document.getElementById('save-powerbi-report');

        if (!workspaceSelect) {
            return;
        }

        let reportsByWorkspace = {};

        function updateSaveButton() {
            if (!saveButton) return;

            const workspaceSelected = workspaceSelect.value !== '';
            const reportSelected = reportSelect.value !== '';
            const deviceSelected = deviceSelect && deviceSelect.value !== '';

            if (workspaceSelected && reportSelected && deviceSelected) {
                saveButton.disabled = false;
                saveButton.style.opacity = '1';
                saveButton.style.cursor = 'pointer';
            } else {
                saveButton.disabled = true;
                saveButton.style.opacity = '0.5';
                saveButton.style.cursor = 'not-allowed';
            }
        }

        console.log('Loading Power BI workspaces...');

        fetch('/connectors/powerbi/workspaces', {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Failed to load Power BI workspaces');
                }
                return response.json();
            })
            .then(data => {
                const workspaces = Array.isArray(data.workspaces) ? data.workspaces : [];

                if (workspaces.length === 0) {
                    workspaceSelect.innerHTML = `<option value="">No workspaces found</option>`;
                    return;
                }

                workspaceSelect.innerHTML = `<option value="">Select a workspace</option>`;

                workspaces.forEach(workspace => {
                    const option = document.createElement('option');
                    option.value = String(workspace.id);
                    option.textContent = workspace.name;
                    workspaceSelect.appendChild(option);
                });
            })
            .catch(error => {
                console.error('Workspace loading error:', error);
                workspaceSelect.innerHTML = `<option value="">Failed to load workspaces</option>`;
            });

        workspaceSelect.addEventListener('change', function() {
            const workspaceId = workspaceSelect.value;

            reportSelect.innerHTML = `<option value="">Loading reports...</option>`;
            reportSelect.disabled = true;
            updateSaveButton();

            if (!workspaceId) {
                reportSelect.innerHTML = `<option value="">Select a workspace first</option>`;
                return;
            }

            fetch(`/connectors/powerbi/workspaces/${workspaceId}/reports`, {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Failed to load Power BI reports');
                    }
                    return response.json();
                })
                .then(data => {
                    const reports = Array.isArray(data.reports) ? data.reports : [];

                    reportsByWorkspace[workspaceId] = reports;

                    if (reports.length === 0) {
                        reportSelect.innerHTML = `<option value="">No reports found in this workspace</option>`;
                        reportSelect.disabled = true;
                        return;
                    }

                    reportSelect.innerHTML = `<option value="">Select a report</option>`;

                    reports.forEach(report => {
                        const option = document.createElement('option');
                        option.value = String(report.id);
                        option.textContent = report.name;
                        option.dataset.embedUrl = report.embedUrl;
                        reportSelect.appendChild(option);
                    });

                    reportSelect.disabled = false;
                    updateSaveButton();
                })
                .catch(error => {
                    console.error('Report loading error:', error);
                    reportSelect.innerHTML = `<option value="">Failed to load reports</option>`;
                });
        });

        if (reportSelect) {
            reportSelect.addEventListener('change', updateSaveButton);
        }

        if (deviceSelect) {
            deviceSelect.addEventListener('change', updateSaveButton);
        }

        if (saveButton) {
            saveButton.addEventListener('click', function() {
                const workspaceId = workspaceSelect.value;
                const reportId = reportSelect.value;
                const deviceId = deviceSelect.value;
                if (!workspaceId || !reportId || !deviceId) return;

                const selectedOption = reportSelect.options[reportSelect.selectedIndex];
                const embedUrl = selectedOption.dataset.embedUrl;
                const reportName = selectedOption.textContent;

                showLoadingOverlay('Pushing report to TV...');

                fetch('{{ route('powerbi.assign-report') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        },
                        body: JSON.stringify({
                            report_id: reportId,
                            workspace_id: workspaceId,
                            report_name: reportName,
                            embed_url: embedUrl,
                            device_id: deviceId
                        }),
                    })
                    .then(r => r.json().then(data => ({
                        ok: r.ok,
                        data
                    })))
                    .then(({
                        ok,
                        data
                    }) => {
                        hideLoadingOverlay();
                        showNotification(data.message, ok && data.success ? 'success' : 'error');
                    })
                    .catch(() => {
                        hideLoadingOverlay();
                        showNotification('Something went wrong pushing the report.', 'error');
                    });
            });
        }

        const powerbiDisconnectBtn = document.getElementById('powerbi-disconnect-btn');
        const powerbiDisconnectModal = document.getElementById('powerbiDisconnectModal');
        const powerbiDisconnectCancel = document.getElementById('powerbiDisconnectCancel');
        const powerbiDisconnectConfirm = document.getElementById('powerbiDisconnectConfirm');

        if (powerbiDisconnectBtn && powerbiDisconnectModal) {
            powerbiDisconnectBtn.addEventListener('click', function() {
                powerbiDisconnectModal.style.display = 'flex';
            });

            powerbiDisconnectCancel.addEventListener('click', function() {
                powerbiDisconnectModal.style.display = 'none';
            });

            powerbiDisconnectModal.addEventListener('click', function(e) {
                if (e.target === powerbiDisconnectModal) {
                    powerbiDisconnectModal.style.display = 'none';
                }
            });

            powerbiDisconnectConfirm.addEventListener('click', function() {
                powerbiDisconnectModal.style.display = 'none';
                showLoadingOverlay('Disconnecting Power BI...');

                fetch('{{ route('powerbi.disconnect') }}', {
                        method: 'DELETE',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        },
                    })
                    .then(() => window.location.reload())
                    .catch(() => {
                        hideLoadingOverlay();
                        showNotification('Failed to disconnect Power BI.', 'error');
                    });
            });
        }
    });
</script>

</body>

</html>