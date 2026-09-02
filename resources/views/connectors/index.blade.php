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
                    Manage external integrations for Bio-Display. Connect an account here, then push dashboards/reports/files to a TV from the Displays page.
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
                                @if($jiraConnection)
                                <span style="display:block;margin-top:2px;">{{ $jiraConnection->site_name }} — {{ $jiraConnection->site_url }}</span>
                                @endif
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
                    @if($powerBiConnection)
                    <span style="display:block;margin-top:2px;">{{ $powerBiConnection->account_name ?? 'Power BI Account' }} — {{ $powerBiConnection->account_email }}</span>
                    @endif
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


{{-- ================================================= --}}
{{-- SharePoint Connector Card --}}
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
    margin-top:24px;
">

    {{-- SharePoint Header --}}
    <div style="
        padding:20px 24px;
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
                color:#03787C;
                flex-shrink:0;
            ">
                <i class="fas fa-share-nodes"></i>
            </div>

            <div>
                <div style="font-size:16px;font-weight:700;color:#222;">
                    SharePoint
                </div>
                <div style="font-size:12.5px;color:#797979;margin-top:3px;">
                    Connect SharePoint to display a document on TV displays.
                    @if($sharePointConnection)
                    <span style="display:block;margin-top:2px;">{{ $sharePointConnection->account_name ?? 'SharePoint Account' }} — {{ $sharePointConnection->account_email }}</span>
                    @endif
                </div>
            </div>

        </div>

        @if($sharePointConnection)

        <div style="display:flex;align-items:center;gap:14px;">
            <div style="
                display:inline-flex;align-items:center;gap:7px;
                font-size:11px;font-weight:700;color:#008943;
                text-transform:uppercase;letter-spacing:0.04em;white-space:nowrap;
            ">
                <span style="width:8px;height:8px;border-radius:999px;background:#00A651;"></span>
                Connected
            </div>

            <button type="button" id="sharepoint-disconnect-btn" style="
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
            href="{{ url('/connectors/sharepoint/connect') }}"
            style="
                display:inline-flex;align-items:center;justify-content:center;gap:8px;
                height:38px;padding:0 20px;background:#00A651;color:#fff;
                border-radius:999px;text-decoration:none;font-size:13px;font-weight:700;
                box-shadow:0 2px 5px rgba(0,166,81,0.25);transition:all 0.15s ease;
                white-space:nowrap;
            "
            onmouseover="this.style.background='#008943'"
            onmouseout="this.style.background='#00A651'">
            <i class="fas fa-plug"></i> Connect SharePoint
        </a>

        @endif

    </div>

</div>

{{-- SharePoint Disconnect Modal --}}
<div id="sharepointDisconnectModal" style="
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
            Disconnect SharePoint?
        </div>
        <div style="font-size:13px;color:#797979;line-height:1.5;margin-bottom:24px;">
            TVs currently showing a SharePoint file will stop updating until you reconnect.
        </div>

        <div style="display:flex;gap:10px;justify-content:flex-end;">
            <button type="button" id="sharepointDisconnectCancel" style="
                height:38px;padding:0 18px;border-radius:999px;border:1px solid #DCDCDC;
                background:#fff;color:#333;font-size:13px;font-weight:700;cursor:pointer;
            ">Cancel</button>

            <button type="button" id="sharepointDisconnectConfirm" style="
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

@if(session('sharepoint_connected'))
<script>
    document.addEventListener('DOMContentLoaded', function() {
        showNotification(@json(session('sharepoint_message', 'SharePoint connected successfully.')));
    });
</script>
@endif

@if(session('sharepoint_disconnected'))
<script>
    document.addEventListener('DOMContentLoaded', function() {
        showNotification(@json(session('sharepoint_message', 'SharePoint has been disconnected.')), 'success');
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

    {{-- Jira: connect/disconnect only. Dashboard assignment now lives on the
         Displays page's Push Content modal. --}}
    <script>
        document.addEventListener('DOMContentLoaded', function() {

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

    {{-- Power BI: connect/disconnect only. Report assignment now lives on the
         Displays page's Push Content modal. --}}
    <script>
        document.addEventListener('DOMContentLoaded', function() {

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

    {{-- SharePoint: connect/disconnect only. File assignment now lives on the
         Displays page's Push Content modal. --}}
    <script>
        document.addEventListener('DOMContentLoaded', function() {

            const sharepointDisconnectBtn = document.getElementById('sharepoint-disconnect-btn');
            const sharepointDisconnectModal = document.getElementById('sharepointDisconnectModal');
            const sharepointDisconnectCancel = document.getElementById('sharepointDisconnectCancel');
            const sharepointDisconnectConfirm = document.getElementById('sharepointDisconnectConfirm');

            if (sharepointDisconnectBtn && sharepointDisconnectModal) {
                sharepointDisconnectBtn.addEventListener('click', function() {
                    sharepointDisconnectModal.style.display = 'flex';
                });

                sharepointDisconnectCancel.addEventListener('click', function() {
                    sharepointDisconnectModal.style.display = 'none';
                });

                sharepointDisconnectModal.addEventListener('click', function(e) {
                    if (e.target === sharepointDisconnectModal) {
                        sharepointDisconnectModal.style.display = 'none';
                    }
                });

                sharepointDisconnectConfirm.addEventListener('click', function() {
                    sharepointDisconnectModal.style.display = 'none';
                    showLoadingOverlay('Disconnecting SharePoint...');

                    fetch('{{ route('sharepoint.disconnect') }}', {
                            method: 'DELETE',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            },
                        })
                        .then(() => window.location.reload())
                        .catch(() => {
                            hideLoadingOverlay();
                            showNotification('Failed to disconnect SharePoint.', 'error');
                        });
                });
            }
        });
    </script>

</body>

</html>
