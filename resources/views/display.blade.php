{{-- resources/views/dashboard.blade.php --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Bio-Display · Displays & Monitoring</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <style>
        @keyframes bdFade { from { opacity: 0; transform: translateY(4px); } to { opacity: 1; transform: translateY(0); } }
        .dev-chip:hover { transform: translateY(-1px); box-shadow: 0 2px 4px rgba(0,0,0,0.06); }
        .dev-row:hover { background: #F8F9F6 !important; }
        .bd-sc::-webkit-scrollbar { width: 6px; }
        .bd-sc::-webkit-scrollbar-track { background: #f1f1f1; border-radius: 6px; }
        .bd-sc::-webkit-scrollbar-thumb { background: #c1c1c1; border-radius: 6px; }
        .bd-sc::-webkit-scrollbar-thumb:hover { background: #a8a8a8; }
        #displaySearchInput::placeholder { color: #8e8e86; }
        @media (max-width: 768px) {
        /* 1. Target the component tags directly by their HTML tag names */
        x-sidebar,
        aside,
        .sidebar,
        x-header,
        header,
        .hide-on-mobile {
            display: none !important;
        }

        /* 2. Strip the desktop spacing off the main content wrapper */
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

        /* 3. Force the table container to fill the screen and scroll horizontally */
        .responsive-table-container {
            width: 100% !important;
            overflow-x: auto !important;
            -webkit-overflow-scrolling: touch;
            border: 1px solid #E4E4E4;
            border-radius: 8px;
            background: #fff;
        }

        .responsive-table-container table {
            min-width: 800px; /* Keeps the table readable on small screens */
        }
    }
    </style>

    
</head>
<body>
{{-- <div class="hide-on-mobile"> --}}
<x-sidebar active="displays" :total-devices="$totalDevices ?? count($devices ?? [])" />
{{-- </div> --}}
<main class="main">
    <x-header crumb="Manage · Displays" title="Displays & Monitoring" />

    <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none" style="display: none;">
        @csrf
    </form>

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

        <!-- DISPLAYS SEARCH & FILTER BAR (Matched exactly to Screenshot 1) -->
        <div style="display:flex;align-items:center;gap:12px;margin-bottom:18px;flex-wrap:wrap;animation:bdFade 0.3s ease;">
            {{-- <div style="display:flex;align-items:center;gap:10px;height:38px;padding:0 16px;background:#fff;border:1px solid #E4E4E4;border-radius:999px;min-width:280px;flex:1 1 300px;max-width:380px;box-shadow:0 1px 2px rgba(0,0,0,0.02);">
                <span style="color:#797979;font-size:14px;">⌕</span>
                <input type="text" id="displaySearchInput" placeholder="Search displays, sites, rooms, content…" style="border:none;background:transparent;font-size:13px;width:100%;color:#222;outline:none;" oninput="filterDisplayTable(this.value)">
            </div> --}}
            <div id="statusFilterChips" style="display:flex;gap:8px;flex-wrap:wrap;">
                <span class="dev-chip active" data-filter="all" onclick="setDisplayFilter('all', this)" style="display:inline-flex;align-items:center;gap:6px;font-size:13px;font-weight:700;color:#222;background:#fff;border:1.5px solid #222;border-radius:999px;padding:6px 16px;cursor:pointer;box-shadow:0 1px 2px rgba(0,0,0,0.04);transition:all 0.15s ease;">
                    All {{ $totalDevices ?? count($devices ?? []) }}
                </span>
                <span class="dev-chip" data-filter="online" onclick="setDisplayFilter('online', this)" style="display:inline-flex;align-items:center;gap:6px;font-size:13px;font-weight:700;color:#008943;background:#fff;border:1px solid #E4E4E4;border-radius:999px;padding:6px 14px;cursor:pointer;transition:all 0.15s ease;">
                    <span style="width:7px;height:7px;border-radius:999px;background:#00A651;display:inline-block;"></span> Online {{ $onlineCount ?? 0 }}
                </span>
                <span class="dev-chip" data-filter="offline" onclick="setDisplayFilter('offline', this)" style="display:inline-flex;align-items:center;gap:6px;font-size:13px;font-weight:700;color:#5A5A5A;background:#fff;border:1px solid #E4E4E4;border-radius:999px;padding:6px 14px;cursor:pointer;transition:all 0.15s ease;">
                    Offline {{ $offlineCount ?? 0 }}
                </span>
                <span class="dev-chip" data-filter="warning" onclick="setDisplayFilter('warning', this)" style="display:inline-flex;align-items:center;gap:6px;font-size:13px;font-weight:700;color:#C8920A;background:#fff;border:1px solid #E4E4E4;border-radius:999px;padding:6px 14px;cursor:pointer;transition:all 0.15s ease;">
                    Warning {{ $warningCount ?? 0 }}
                </span>
            </div>
            <button type="button" class="btn-onboard" data-bs-toggle="modal" data-bs-target="#onboardModal" style="margin-left:auto;display:inline-flex;align-items:center;gap:8px;height:38px;padding:0 20px;background:#00A651;color:#fff;text-decoration:none;border:none;border-radius:999px;font-size:13.5px;font-weight:700;cursor:pointer;box-shadow:0 2px 5px rgba(0,166,81,0.25);transition:all 0.15s ease;"><i class="fas fa-plus"></i> Onboard device</button>
        </div>

        <div style="background:#fff;border:1px solid #E4E4E4;border-radius:16px;overflow:hidden;box-shadow:0 1px 3px rgba(0,0,0,0.03);">
            <!-- Hidden by default until checkboxes are toggled via drawer or script -->
            <div class="table-toolbar" id="tableToolbar" style="padding:12px 24px;background:#F8F9F6;border-bottom:1px solid #E4E4E4;justify-content:space-between;align-items:center;">
                <span class="selected-info" id="selectedCount" style="font-size:13px;font-weight:700;color:#222;">0 selected</span>
                <div class="toolbar-actions" style="display:flex;gap:8px;">
                    <button type="button" class="btn-soft" onclick="bulkAction()" style="display:inline-flex;align-items:center;gap:6px;padding:6px 14px;border-radius:999px;background:#00A651;color:#fff;border:none;font-size:12.5px;font-weight:700;cursor:pointer;"><i class="fas fa-arrow-up"></i> Push to selected</button>
                    {{-- <button type="button" class="btn-soft" onclick="resetTableSelection()" style="display:inline-flex;align-items:center;gap:6px;padding:6px 14px;border-radius:999px;background:#fff;color:#5A5A5A;border:1px solid #E4E4E4;font-size:12.5px;font-weight:700;cursor:pointer;"><i class="fas fa-sync-alt"></i> Clear Selection</button> --}}
                </div>
            </div>
            <div class="responsive-table-container">
            <form id="bulkForm">
                <table style="width:100%;border-collapse:collapse;text-align:left;">
                    <thead style="background:#F8F9F6;border-bottom:1px solid #E4E4E4;font-size:11px;font-weight:700;letter-spacing:0.04em;text-transform:uppercase;color:#797979;">
                        <tr>
                            <th class="checkbox-col" style="padding:14px 20px;width:40px;"><input type="checkbox" id="selectAll" onchange="toggleAllCheckboxes()"></th>
                            <th style="padding:14px 24px;">Display</th>
                            <th style="padding:14px 20px;">Location</th>
                            <th style="padding:14px 20px;text-align:center;">Model</th>
                            <th style="padding:14px 20px;text-align:center;">Now playing</th>
                            <th style="padding:14px 20px;text-align:center;">Status</th>
                            <th style="padding:14px 24px;text-align:center;width:120px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="deviceTableBody">
                        @forelse($devices ?? [] as $device)
                            @php
                                $statusStr = $device->is_online ? 'online' : (($device->status ?? 'paired') === 'pending' ? 'warning' : 'offline');
                                $dotColor = $device->is_online ? '#00A651' : (($device->status ?? 'paired') === 'pending' ? '#C8920A' : '#C9C9C9');
                                $statusColor = $device->is_online ? '#008943' : (($device->status ?? 'paired') === 'pending' ? '#C8920A' : '#797979');
                                $statusLabel = $device->is_online ? 'Online' : (($device->status ?? 'paired') === 'pending' ? 'Warning' : 'Offline');
                                $nowPlaying = ($device->status === 'paired') ? ($device->last_content_type ? ucfirst($device->last_content_type) : 'Welcome Screen') : 'Not Paired';
                            @endphp
                            <tr id="row-{{ $device->device_id }}" class="dev-row {{ ($device->status ?? 'paired') === 'pending' ? 'row-pending' : '' }}" 
                                data-status="{{ $statusStr }}" 
                                data-search="{{ strtolower($device->name . ' ' . ($device->site ?? '') . ' ' . ($device->location ?? '') . ' ' . ($device->model ?? 'Samsung QMB') . ' ' . $nowPlaying) }}"
                                onclick="openDeviceDetailDrawer('{{ addslashes(json_encode([
                                    'id' => $device->device_id,
                                    'name' => $device->name,
                                    'site' => $device->site,
                                    'room' => $device->location,
                                    'model' => $device->model,
                                    'playing' => $nowPlaying,
                                    'statusLabel' => $statusLabel,
                                    'statusColor' => $statusColor,
                                    'dot' => $dotColor,
                                    'up' => $device->is_online,
                                    'res' => $device->resoluton,
                                    'lastSeen' => $device->last_seen_at
                                ])) }}')"
                                style="border-bottom:1px solid #F4F4F4;cursor:pointer;transition:background 0.15s ease;"
                                onmouseover="this.style.background='#F8F9F6'" 
                                onmouseout="this.style.background='transparent'">
                                <td class="checkbox-col" style="padding:16px 20px;" onclick="event.stopPropagation()">
                                    @if(($device->status ?? 'pending') === 'pending')
                                        <input type="checkbox" class="row-checkbox" disabled title="Device must be paired before pushing content">
                                    @else
                                        <input type="checkbox" class="row-checkbox" name="device_ids[]" value="{{ $device->device_id }}" onchange="updateSelectedCount()">
                                    @endif
                                </td>
                                <td style="padding:16px 24px;">
                                    <div style="display:flex;align-items:center;gap:10px;min-width:0;">
                                        <span style="width:8px;height:8px;flex:none;border-radius:999px;background:{{ $dotColor }};"></span>
                                        <div style="min-width:0;">
                                            <div style="font-size:13.5px;font-weight:700;color:#222;">{{ $device->name ?? 'Not Paired' }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td style="padding:16px 20px;font-size:13px;color:#5A5A5A;min-width:0;">
                                    <div style="font-weight:700;color:#222;">{{ $device->site}}</div>
                                    <div style="font-size:12px;color:#5A5A5A;margin-top:2px;">{{ $device->location }}</div>
                                </td>
                                <td style="padding:16px 20px;text-align:center;font-size:13px;color:#5A5A5A;">
                                    {{ $device->model }}
                                </td>
                                <td style="padding:16px 20px;text-align:center;font-size:13px;color:#222;min-width:0;">
                                    {{ $nowPlaying }}
                                </td>
                                <td style="padding:16px 20px;text-align:center;font-size:13px;font-weight:700;color:{{ $statusColor }};">
                                    {{ $statusLabel }}
                                </td>
                                <td style="align-items:center;padding:16px 24px;text-align:center;white-space:nowrap;" onclick="event.stopPropagation()">
                                    <div style="display:inline-flex;align-items:center;justify-content:flex-end;gap:8px;">
                                        <span onclick="openDeviceDetailDrawer('{{ addslashes(json_encode([
                                            'id' => $device->device_id,
                                            'name' => $device->name,
                                            'site' => $device->site,
                                            'room' => $device->location,
                                            'model' => $device->model,
                                            'playing' => $nowPlaying,
                                            'statusLabel' => $statusLabel,
                                            'statusColor' => $statusColor,
                                            'dot' => $dotColor,
                                            'up' => $device->is_online,
                                            'res' => $device->resolution,
                                            'lastSeen' => $device->last_seen_at
                                        ])) }}')" style="display:none;align-items:center;height:28px;padding:0 14px;font-size:12px;font-weight:700;color:#008943;border:1px solid #E4E4E4;border-radius:999px;cursor:pointer;background:#fff;transition:all 0.15s ease;" onmouseover="this.style.background='#CCEDDC';this.style.borderColor='#00A651'" onmouseout="this.style.background='#fff';this.style.borderColor='#E4E4E4'">Edit</span>
                                        
                                        <button type="button" 
                                                style="display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;padding:0;border:none;background:transparent;border-radius:999px;color:#dc3545;font-size:13px;opacity:0.65;cursor:pointer;transition:all 0.15s ease;"
                                                onmouseover="this.style.opacity='1';this.style.background='#F8D7DA'" onmouseout="this.style.opacity='0.65';this.style.background='transparent'"
                                                onclick="prepareDeleteDevice('{{ $device->device_id }}', '{{ addslashes($device->device_id) }}')"
                                                title="Delete Device">
                                            <i class="far fa-trash-alt"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr id="emptyRow"><td colspan="6" style="text-align:center;padding:72px 20px;color:#797979;background:#fff;">
                                <div style="width:56px;height:56px;border-radius:999px;background:#F0F2E6;color:#008943;display:inline-flex;align-items:center;justify-content:center;font-size:22px;margin-bottom:14px;box-shadow:0 2px 8px rgba(0,137,67,0.1);">
                                    <i class="fas fa-tv"></i>
                                </div>
                                <div style="font-size:15px;font-weight:700;color:#222;margin-bottom:6px;">No displays registered yet</div>
                                <div style="font-size:13px;color:#797979;max-width:380px;margin:0 auto 18px;line-height:1.5;">Pair your first display screen to start pushing live content and monitoring fleet health across all regions.</div>
                            </td></tr>
                        @endforelse
                    </tbody>
                </table>
                <div style="padding:14px 24px;background:#F8F9F6;border-top:1px solid #E4E4E4;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:16px;">
                    <div style="font-size:12px;color:#5A5A5A;">
                        @if($devices instanceof \Illuminate\Pagination\LengthAwarePaginator && $devices->total() > 0)
                            Showing <span style="font-weight:700;color:#222;">{{ $devices->firstItem() }}</span> to <span style="font-weight:700;color:#222;">{{ $devices->lastItem() }}</span> of <span style="font-weight:700;color:#222;">{{ number_format($devices->total()) }}</span> displays
                        @else
                            Showing <span style="font-weight:700;color:#222;">{{ count($devices ?? []) }}</span> of <span style="font-weight:700;color:#222;">{{ $totalDevices ?? count($devices ?? []) }}</span> displays
                        @endif
                    </div>
                    @if($devices instanceof \Illuminate\Pagination\LengthAwarePaginator && $devices->hasPages())
                        <div style="display:flex;align-items:center;gap:6px;">
                            @if($devices->onFirstPage())
                                <span style="display:inline-flex;align-items:center;height:32px;padding:0 14px;border:1px solid #E4E4E4;border-radius:999px;background:#F4F4F4;color:#C9C9C9;font-size:12px;font-weight:600;cursor:not-allowed;">&laquo; Previous</span>
                            @else
                                <a href="{{ $devices->previousPageUrl() }}" style="display:inline-flex;align-items:center;height:32px;padding:0 14px;border:1px solid #E4E4E4;border-radius:999px;background:#fff;color:#222;font-size:12px;font-weight:700;text-decoration:none;transition:all 0.15s ease;" onmouseover="this.style.background='#F8F9F6';this.style.borderColor='#00A651'" onmouseout="this.style.background='#fff';this.style.borderColor='#E4E4E4'">&laquo; Previous</a>
                            @endif

                            @foreach($devices->getUrlRange(1, $devices->lastPage()) as $page => $url)
                                @if($page == $devices->currentPage())
                                    <span style="display:inline-flex;align-items:center;justify-content:center;min-width:32px;height:32px;padding:0 10px;border-radius:999px;background:#00A651;color:#fff;font-size:12.5px;font-weight:700;box-shadow:0 2px 4px rgba(0,166,81,0.2);">{{ $page }}</span>
                                @else
                                    <a href="{{ $url }}" style="display:inline-flex;align-items:center;justify-content:center;min-width:32px;height:32px;padding:0 10px;border:1px solid #E4E4E4;border-radius:999px;background:#fff;color:#5A5A5A;font-size:12.5px;font-weight:600;text-decoration:none;transition:all 0.15s ease;" onmouseover="this.style.background='#CCEDDC';this.style.color='#008943';this.style.borderColor='#00A651'" onmouseout="this.style.background='#fff';this.style.color='#5A5A5A';this.style.borderColor='#E4E4E4'">{{ $page }}</a>
                                @endif
                            @endforeach

                            @if($devices->hasMorePages())
                                <a href="{{ $devices->nextPageUrl() }}" style="display:inline-flex;align-items:center;height:32px;padding:0 14px;border:1px solid #E4E4E4;border-radius:999px;background:#fff;color:#222;font-size:12px;font-weight:700;text-decoration:none;transition:all 0.15s ease;" onmouseover="this.style.background='#F8F9F6';this.style.borderColor='#00A651'" onmouseout="this.style.background='#fff';this.style.borderColor='#E4E4E4'">Next &raquo;</a>
                            @else
                                <span style="display:inline-flex;align-items:center;height:32px;padding:0 14px;border:1px solid #E4E4E4;border-radius:999px;background:#F4F4F4;color:#C9C9C9;font-size:12px;font-weight:600;cursor:not-allowed;">Next &raquo;</span>
                            @endif
                        </div>
                    @endif
                </div>
            </form>
            </div>
        </div>

        <!-- Onboard/Pairing Modal -->
        <div class="modal fade" id="onboardModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content biorad-modal">
                    <div class="biorad-modal-header">
                        <div class="biorad-accent-bar"></div>
                        <h4 class="biorad-modal-title">Add New Device</h4>
                        <p class="biorad-modal-subtitle">Pair a new display device to this dashboard</p>
                        <button type="button" class="biorad-close-btn" data-bs-dismiss="modal" aria-label="Close">&times;</button>
                    </div>

                    <div class="biorad-modal-body">
                        <form action="{{ route('devices.pair') }}" id="onboardForm">
                            @csrf
                            <div class="biorad-field-group">
                                <label class="biorad-label">Pairing Code</label>
                                <input type="text" name="pairing_code" class="biorad-input biorad-input-code" placeholder="XXXXXX" maxlength="6" required autocomplete="off">
                                <span class="biorad-hint">Shown on the display's screen during setup</span>
                            </div>

                            <div class="biorad-field-group">
                                <label class="biorad-label">Display Name</label>
                                <input type="text" name="name" class="biorad-input" required>
                            </div>

                            <div class="biorad-field-row">
                                <div class="biorad-field-group">
                                    <label class="biorad-label">Location</label>
                                    <input type="text" name="location" class="biorad-input">
                                </div>
                                <div class="biorad-field-group">
                                    <label class="biorad-label">Department</label>
                                    <input type="text" name="department" class="biorad-input">
                                </div>
                            </div>

                            <div class="biorad-field-group">
                                <label class="biorad-label">Site</label>
                                <input type="text" name="site" class="biorad-input">
                            </div>

                            <button type="submit" class="biorad-submit-btn">
                                <span class="btn-text">Pair Device</span>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal fade" id="pushContentModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content biorad-modal">
                    <div class="biorad-modal-header">
                        <div class="biorad-accent-bar"></div>
                        <h4 class="biorad-modal-title">Push Content</h4>
                        <p class="biorad-modal-subtitle" id="selectedDeviceCount">0 displays selected</p>
                        <button type="button" class="biorad-close-btn" data-bs-dismiss="modal" aria-label="Close">&times;</button>
                    </div>

                    <div class="biorad-modal-body">
                        <div style="display:flex;gap:8px;margin-bottom:20px;border-bottom:1px solid #EDEDED;padding-bottom:14px;">
                            <button type="button" id="tabBtnContent" onclick="switchPushTab('content')" style="flex:1;padding:9px 0;border-radius:999px;border:none;background:#00A651;color:#fff;font-size:12.5px;font-weight:700;cursor:pointer;">
                                <i class="fas fa-cloud-upload-alt"></i> Push Content
                            </button>
                            <button type="button" id="tabBtnConnectors" onclick="switchPushTab('connectors')" style="flex:1;padding:9px 0;border-radius:999px;border:1px solid #DCDCDC;background:#fff;color:#555;font-size:12.5px;font-weight:700;cursor:pointer;">
                                <i class="fas fa-plug"></i> Connectors
                            </button>
                        </div>

                        <div id="contentPanel">
                        <div class="biorad-field-group">
                            <label class="biorad-label">Select Image / Video</label>
                            <label class="biorad-file-drop" for="bulkFile">
                                <i class="fas fa-cloud-upload-alt biorad-file-icon"></i>
                                <span class="biorad-file-text" id="bulkFileLabel">Click to choose files, or drag them here</span>
                                <span class="biorad-file-hint">JPG, PNG, GIF, MP4, MOV, WEBM — up to 50MB each · Select multiple for a rotation</span>
                            </label>
                            <input type="file" id="bulkFile" class="biorad-file-input" accept="image/*,video/*" multiple>
                        </div>

                        <div id="bulkFilePreviewList" class="biorad-file-list" style="display:none;"></div>

                        <div id="sequenceOptions" class="biorad-field-group" style="display:none;">
                            <label class="biorad-label">Rotation speed</label>
                            <div class="biorad-duration-row">
                                <input type="range" id="slideDuration" min="3" max="60" value="8" class="biorad-slider">
                                <span id="slideDurationValue" class="biorad-duration-badge">8s</span>
                            </div>
                            <span class="biorad-hint">Time each image stays on screen before advancing</span>
                        </div>
                        <div style="display:none;" class="biorad-schedule-toggle-row">
                            <label class="biorad-toggle-switch">
                                <input type="checkbox" id="is_scheduled">
                                <span class="biorad-toggle-slider"></span>
                            </label>
                            <div class="biorad-toggle-label-group">
                                <span class="biorad-toggle-title">Schedule for later</span>
                                <span class="biorad-toggle-subtitle">Set a time window and repeat pattern instead of pushing instantly</span>
                            </div>
                            <i class="far fa-clock biorad-toggle-icon"></i>
                        </div>

                        <div id="schedulingOptionsBox" class="biorad-schedule-panel" style="display:none;">
                            <div class="biorad-schedule-section">
                                <span class="biorad-schedule-section-label">ACTIVE WINDOW</span>
                                <div class="biorad-field-row">
                                    <div class="biorad-field-group">
                                        <label class="biorad-label">Start Date</label>
                                        <input type="date" id="schedStartDate" class="biorad-input">
                                    </div>
                                    <div class="biorad-field-group">
                                        <label class="biorad-label">End Date</label>
                                        <input type="date" id="schedEndDate" class="biorad-input">
                                    </div>
                                </div>
                                <div class="biorad-field-row">
                                    <div class="biorad-field-group">
                                        <label class="biorad-label">Start Time</label>
                                        <input type="time" id="schedStartTime" class="biorad-input">
                                    </div>
                                    <div class="biorad-field-group">
                                        <label class="biorad-label">End Time</label>
                                        <input type="time" id="schedEndTime" class="biorad-input">
                                    </div>
                                </div>
                            </div>

                            <div class="biorad-schedule-section">
                                <span class="biorad-schedule-section-label">REPEAT ON</span>
                                <div class="biorad-days-row">
                                    <label class="biorad-day-pill">
                                        <input type="checkbox" name="schedDays" value="1">
                                        <span>Mon</span>
                                    </label>
                                    <label class="biorad-day-pill">
                                        <input type="checkbox" name="schedDays" value="2">
                                        <span>Tue</span>
                                    </label>
                                    <label class="biorad-day-pill">
                                        <input type="checkbox" name="schedDays" value="3">
                                        <span>Wed</span>
                                    </label>
                                    <label class="biorad-day-pill">
                                        <input type="checkbox" name="schedDays" value="4">
                                        <span>Thu</span>
                                    </label>
                                    <label class="biorad-day-pill">
                                        <input type="checkbox" name="schedDays" value="5">
                                        <span>Fri</span>
                                    </label>
                                    <label class="biorad-day-pill">
                                        <input type="checkbox" name="schedDays" value="6">
                                        <span>Sat</span>
                                    </label>
                                    <label class="biorad-day-pill">
                                        <input type="checkbox" name="schedDays" value="0">
                                        <span>Sun</span>
                                    </label>
                                </div>
                                <span class="biorad-hint">Content plays automatically within this window, on the days selected above.</span>
                            </div>

                            <div class="biorad-schedule-summary" id="scheduleSummary" style="display:none;">
                                <i class="fas fa-calendar-check biorad-summary-icon"></i>
                                <span id="scheduleSummaryText"></span>
                            <</div>
                        </div>
                        </div><!-- /contentPanel -->

                        <div id="connectorsPanel" style="display:none;">

                            <!-- Connector type chooser -->
                            <div id="connectorChooser" style="display:flex;gap:10px;">
                                <div onclick="selectConnectorType('jira')" class="connector-choice-block" style="flex:1;border:1.5px solid #E4E4E4;border-radius:12px;padding:18px 10px;text-align:center;cursor:pointer;transition:all 0.15s ease;" onmouseover="this.style.borderColor='#00A651';this.style.background='#F6FAF8'" onmouseout="this.style.borderColor='#E4E4E4';this.style.background='#fff'">
                                    <i class="fab fa-jira" style="font-size:24px;color:#1868DB;"></i>
                                    <div style="margin-top:8px;font-size:12.5px;font-weight:700;color:#222;">Jira</div>
                                </div>
                                <div onclick="selectConnectorType('powerbi')" class="connector-choice-block" style="flex:1;border:1.5px solid #E4E4E4;border-radius:12px;padding:18px 10px;text-align:center;cursor:pointer;transition:all 0.15s ease;" onmouseover="this.style.borderColor='#00A651';this.style.background='#F6FAF8'" onmouseout="this.style.borderColor='#E4E4E4';this.style.background='#fff'">
                                    <i class="fas fa-chart-bar" style="font-size:24px;color:#F2C811;"></i>
                                    <div style="margin-top:8px;font-size:12.5px;font-weight:700;color:#222;">Power BI</div>
                                </div>
                                <div onclick="selectConnectorType('sharepoint')" class="connector-choice-block" style="flex:1;border:1.5px solid #E4E4E4;border-radius:12px;padding:18px 10px;text-align:center;cursor:pointer;transition:all 0.15s ease;" onmouseover="this.style.borderColor='#00A651';this.style.background='#F6FAF8'" onmouseout="this.style.borderColor='#E4E4E4';this.style.background='#fff'">
                                    <i class="fas fa-cloud" style="font-size:24px;color:#038387;"></i>
                                    <div style="margin-top:8px;font-size:12.5px;font-weight:700;color:#222;">SharePoint</div>
                                </div>
                            </div>

                            <!-- Jira sub-panel -->
                            <div id="jiraConnectorPanel" style="display:none;">
                                <span onclick="showConnectorChooser()" style="display:inline-flex;align-items:center;gap:6px;font-size:12px;font-weight:700;color:#797979;cursor:pointer;margin-bottom:14px;"><i class="fas fa-arrow-left"></i> Back</span>
                                <div class="biorad-field-group">
                                    <label class="biorad-label">Jira Dashboard</label>
                                    <div style="position:relative;">
                                        <input type="text" id="dashboardSearchInput" class="biorad-input" placeholder="Search dashboards..." autocomplete="off" oninput="filterJiraDashboards(this.value)" onfocus="filterJiraDashboards(this.value)">
                                        <input type="hidden" id="selectedDashboardId">
                                        <div id="dashboardSearchResults" style="display:none;position:absolute;top:100%;left:0;right:0;background:#fff;border:1px solid #DCDCDC;border-radius:8px;margin-top:4px;max-height:220px;overflow-y:auto;z-index:20;box-shadow:0 6px 20px rgba(0,0,0,0.08);"></div>
                                    </div>
                                    <span class="biorad-hint" id="dashboardLoadingHint">Loading dashboards...</span>
                                </div>
                            </div>

                            <!-- Power BI sub-panel -->
                            <div id="powerbiConnectorPanel" style="display:none;">
                                <span onclick="showConnectorChooser()" style="display:inline-flex;align-items:center;gap:6px;font-size:12px;font-weight:700;color:#797979;cursor:pointer;margin-bottom:14px;"><i class="fas fa-arrow-left"></i> Back</span>
                                <div class="biorad-field-group">
                                    <label class="biorad-label">Power BI Workspace</label>
                                    <div style="position:relative;">
                                        <input type="text" id="powerbiWorkspaceSearchInput" class="biorad-input" placeholder="Search workspaces..." autocomplete="off" oninput="filterPowerBiWorkspaces(this.value)" onfocus="filterPowerBiWorkspaces(this.value)">
                                        <input type="hidden" id="selectedPowerBiWorkspaceId">
                                        <div id="powerbiWorkspaceSearchResults" style="display:none;position:absolute;top:100%;left:0;right:0;background:#fff;border:1px solid #DCDCDC;border-radius:8px;margin-top:4px;max-height:220px;overflow-y:auto;z-index:20;box-shadow:0 6px 20px rgba(0,0,0,0.08);"></div>
                                    </div>
                                    <span class="biorad-hint" id="powerbiWorkspaceLoadingHint">Loading workspaces...</span>
                                </div>
                                <div class="biorad-field-group">
                                    <label class="biorad-label">Power BI Report</label>
                                    <div style="position:relative;">
                                        <input type="text" id="powerbiReportSearchInput" class="biorad-input" placeholder="Select a workspace first..." autocomplete="off" disabled oninput="filterPowerBiReports(this.value)" onfocus="filterPowerBiReports(this.value)">
                                        <input type="hidden" id="selectedPowerBiReportId">
                                        <input type="hidden" id="selectedPowerBiReportName">
                                        <input type="hidden" id="selectedPowerBiEmbedUrl">
                                        <div id="powerbiReportSearchResults" style="display:none;position:absolute;top:100%;left:0;right:0;background:#fff;border:1px solid #DCDCDC;border-radius:8px;margin-top:4px;max-height:220px;overflow-y:auto;z-index:20;box-shadow:0 6px 20px rgba(0,0,0,0.08);"></div>
                                    </div>
                                    <span class="biorad-hint" id="powerbiReportLoadingHint"></span>
                                </div>
                            </div>

                            <!-- SharePoint sub-panel -->
                            <div id="sharepointConnectorPanel" style="display:none;">
                                <span onclick="showConnectorChooser()" style="display:inline-flex;align-items:center;gap:6px;font-size:12px;font-weight:700;color:#797979;cursor:pointer;margin-bottom:14px;"><i class="fas fa-arrow-left"></i> Back</span>
                                <div class="biorad-field-group">
                                    <label class="biorad-label">SharePoint Site</label>
                                    <div style="position:relative;">
                                        <input type="text" id="sharepointSiteSearchInput" class="biorad-input" placeholder="Search sites..." autocomplete="off" oninput="filterSharePointSites(this.value)" onfocus="filterSharePointSites(this.value)">
                                        <input type="hidden" id="selectedSharePointSiteId">
                                        <div id="sharepointSiteSearchResults" style="display:none;position:absolute;top:100%;left:0;right:0;background:#fff;border:1px solid #DCDCDC;border-radius:8px;margin-top:4px;max-height:220px;overflow-y:auto;z-index:20;box-shadow:0 6px 20px rgba(0,0,0,0.08);"></div>
                                    </div>
                                    <span class="biorad-hint" id="sharepointSiteLoadingHint">Loading sites...</span>
                                </div>
                                <div class="biorad-field-group">
                                    <label class="biorad-label">File</label>
                                    <div style="position:relative;">
                                        <input type="text" id="sharepointFileSearchInput" class="biorad-input" placeholder="Select a site first..." autocomplete="off" disabled oninput="filterSharePointFiles(this.value)" onfocus="filterSharePointFiles(this.value)">
                                        <input type="hidden" id="selectedSharePointItemId">
                                        <input type="hidden" id="selectedSharePointDriveId">
                                        <input type="hidden" id="selectedSharePointFileName">
                                        <div id="sharepointFileSearchResults" style="display:none;position:absolute;top:100%;left:0;right:0;background:#fff;border:1px solid #DCDCDC;border-radius:8px;margin-top:4px;max-height:280px;overflow-y:auto;z-index:20;box-shadow:0 6px 20px rgba(0,0,0,0.08);"></div>
                                    </div>
                                    <div id="sharepointSelectedImagesChips" style="display:none;flex-wrap:wrap;gap:6px;margin-top:10px;"></div>
                                    <span class="biorad-hint" id="sharepointFileLoadingHint">Click a folder to browse into it, a document to select it, or check off images to build a slideshow.</span>
                                </div>
                                <div class="biorad-field-group" id="sharepointDurationGroup" style="display:none;">
                                    <label class="biorad-label">Slideshow Duration (seconds per image)</label>
                                    <input type="number" id="sharepointSlideDuration" class="biorad-input" value="8" min="2" max="300" style="max-width:160px;">
                                    <span class="biorad-hint" id="sharepointImageCountHint"></span>
                                </div>
                            </div>

                        </div>
                    </div>

                    <div class="biorad-modal-footer">
                        <button class="biorad-cancel-btn" data-bs-dismiss="modal">Cancel</button>
                        <button type="button" class="biorad-submit-btn biorad-submit-btn-inline" id="btnPushContent" onclick="pushBulkContent()">
                            <span class="btn-text">Push Content</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <div class="modal fade" id="deleteConfirmModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content biorad-modal">
                    <div class="biorad-modal-header">
                        <div class="biorad-accent-bar"></div>
                        <h4 class="biorad-modal-title">Remove Device</h4>
                        <p class="biorad-modal-subtitle">This action cannot be undone</p>
                        <button type="button" class="biorad-close-btn" data-bs-dismiss="modal" aria-label="Close">&times;</button>
                    </div>

                    <div class="biorad-modal-body text-center py-4">
                        <div class="mb-3">
                            <i class="far fa-trash-alt fa-3x"></i>
                        </div>
                        <p class="fs-6 text-dark" style="font-weight: 500;">
                            Are you sure you want to permanently delete display screen <span id="deleteTargetName" class="fw-bold"></span>?
                        </p>
                        <p class="text-muted small">
                            This will immediately sever connection to this screen and halt any running schedules.
                        </p>
                    </div>

                    <div class="biorad-modal-footer">
                        <button type="button" class="biorad-cancel-btn" data-bs-dismiss="modal">Cancel</button>
                        
                        <button type="button" id="btnConfirmDelete" class="biorad-submit-btn biorad-submit-btn-inline" style="font-weight: 700; border-radius: 8px;" onclick="executeDeviceDelete()">
                            <span class="btn-text">Delete Device</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <div id="loadingOverlay" class="loading-overlay" style="display:none;">
            <div class="loading-content">
                <div class="spinner"></div>
                <p id="loadingStatusText">Uploading...</p>
            </div>
        </div>

        <!-- RIGHT-SIDE DETAIL & LIVE PREVIEW DRAWER -->
        <div id="deviceDrawerBackdrop" onclick="closeDeviceDetailDrawer()" style="position:fixed;inset:0;background:rgba(34,34,34,0.35);z-index:1150;display:none;opacity:0;transition:opacity 0.24s ease;"></div>
        <div id="deviceDetailDrawer" style="position:fixed;top:0;right:-460px;width:420px;max-width:92vw;height:100vh;background:#fff;z-index:1160;box-shadow:-12px 0 28px rgba(34,34,34,0.14);display:flex;flex-direction:column;transition:right 0.28s cubic-bezier(0.16,1,0.3,1);">
            <div style="padding:22px 24px;border-bottom:1px solid #E4E4E4;">
              <div style="display:flex;justify-content:space-between;align-items:flex-start;">
                <div>
                  <div id="drawerStatusBadge" style="font-size:11px;font-weight:700;letter-spacing:0.04em;text-transform:uppercase;color:#008943;margin-bottom:6px;">● ONLINE</div>
                  <div id="drawerDeviceName" style="font-size:20px;font-weight:700;color:#222;">Display Name</div>
                  <div id="drawerDeviceLocation" style="font-size:12.5px;color:#797979;margin-top:3px;"></div>
                </div>
                <span onclick="closeDeviceDetailDrawer()" style="font-size:24px;color:#797979;cursor:pointer;line-height:1;padding:4px;" title="Close">&times;</span>
              </div>
            </div>
            <div class="bd-sc" style="flex:1;overflow-y:auto;padding:22px 24px;">
              <div style="border:1px solid #E4E4E4;border-radius:12px;height:190px;background:#222;position:relative;overflow:hidden;margin-bottom:18px;display:flex;align-items:center;justify-content:center;display:none;">
                <img src="{{ asset('assets/renders/droplets-cells.png') }}" onerror="this.style.display='none'" style="position:absolute;right:-30px;bottom:-30px;width:180px;opacity:0.8;">
                <div style="position:relative;color:#fff;text-align:center;">
                  <div style="font-size:11px;letter-spacing:0.05em;opacity:0.7;text-transform:uppercase;">Now playing</div>
                  <div id="drawerNowPlaying" style="font-size:16px;font-weight:700;margin-top:6px;"></div>
                </div>
                {{-- <div style="position:absolute;top:12px;left:14px;font-size:10px;font-weight:700;color:#fff;background:rgba(0,166,81,0.9);border-radius:999px;padding:3px 9px;">LIVE PREVIEW</div> --}}
              </div>
              <div style="display:none;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:18px;">
                <div style="background:#F8F9F6;border-radius:12px;padding:14px;">
                  <div style="font-size:11px;color:#797979;"></div>
                  <div id="drawerUptime" style="font-size:22px;font-weight:700;color:#00A651;margin-top:4px;"></div>
                </div>
                <div style="background:#F8F9F6;border-radius:12px;padding:14px;">
                  <div style="font-size:11px;color:#797979;">Resolution</div>
                  <div id="drawerResolution" style="font-size:18px;font-weight:700;margin-top:6px;color:#222;"></div>
                </div>
              </div>
              <div style="font-size:12px;font-weight:700;color:#797979;text-transform:uppercase;letter-spacing:0.03em;margin-bottom:10px;">Device details</div>
              <div style="display:flex;justify-content:space-between;padding:10px 0;border-bottom:1px solid #F4F4F4;font-size:13px;">
                <span style="color:#797979;">Device ID</span><span id="drawerDeviceId" style="font-weight:700;color:#222;">—</span>
              </div>
              <div style="display:flex;justify-content:space-between;padding:10px 0;border-bottom:1px solid #F4F4F4;font-size:13px;">
                <span style="color:#797979;">Model</span><span id="drawerDeviceModel" style="font-weight:700;color:#222;"></span>
              </div>
              <div style="display:flex;justify-content:space-between;padding:10px 0;border-bottom:1px solid #F4F4F4;font-size:13px;">
                <span style="color:#797979;">Room</span><span id="drawerDeviceRoom" style="font-weight:700;color:#222;"></span>
              </div>
              <div style="display:flex;justify-content:space-between;padding:10px 0;border-bottom:1px solid #F4F4F4;font-size:13px;">
                <span style="color:#797979;">Site</span><span id="drawerDeviceSite" style="font-weight:700;color:#222;"></span>
              </div>
              <div style="display:flex;gap:10px;margin-top:22px;">
                <button type="button" onclick="pushContentFromDrawer()" style="flex:1;height:42px;background:#00A651;color:#fff;border:none;border-radius:999px;font-size:13.5px;font-weight:700;cursor:pointer;transition:background 0.15s ease;" onmouseover="this.style.background='#008943'" onmouseout="this.style.background='#00A651'">Change content</button>
                <button type="button" onclick="showNotification('↻ Restart command sent to device.', 'success'); closeDeviceDetailDrawer();" style="display:none;flex:none;height:42px;padding:0 18px;background:#fff;color:#5A5A5A;border:1.5px solid #E4E4E4;border-radius:999px;font-size:13.5px;font-weight:700;cursor:pointer;transition:background 0.15s ease;" onmouseover="this.style.background='#F8F9F6'" onmouseout="this.style.background='#fff'">Restart</button>
              </div>
            </div>
        </div>
    </div>
</main>
<div class="bottom-nav">
    <a href="{{ route('mobileview') }}" class="bottom-nav-item">
        <div class="bottom-nav-icon">📷</div>
        <span>Scan</span>
    </a>
 
    <a href="{{ route('pair') }}" class="bottom-nav-item active">
        <div class="bottom-nav-icon">🖥️</div>
        <span>Displays</span>
    </a>
</div>
<script>
    let selectedDeviceIds = [];

    function filterDisplayTable(query) {
        const q = (query || '').toLowerCase().trim();
        const activeChip = document.querySelector('.dev-chip.active');
        const filter = activeChip ? activeChip.getAttribute('data-filter') : 'all';
        applyDisplayFilters(q, filter);
    }

    function setDisplayFilter(filter, chipEl) {
        document.querySelectorAll('.dev-chip').forEach(c => {
            c.classList.remove('active');
            c.style.background = '#fff';
            c.style.color = (c.getAttribute('data-filter') === 'offline') ? '#5A5A5A' : ((c.getAttribute('data-filter') === 'warning') ? '#C8920A' : ((c.getAttribute('data-filter') === 'online') ? '#008943' : '#222'));
            c.style.border = (c.getAttribute('data-filter') === 'all') ? '1.5px solid #222' : '1px solid #E4E4E4';
        });
        chipEl.classList.add('active');
        if (filter === 'all') {
            chipEl.style.background = '#fff';
            chipEl.style.color = '#222';
            chipEl.style.border = '1.5px solid #222';
        } else {
            chipEl.style.background = '#00A651';
            chipEl.style.color = '#fff';
            chipEl.style.border = '1px solid #00A651';
        }

        const q = (document.getElementById('displaySearchInput')?.value || '').toLowerCase().trim();
        applyDisplayFilters(q, filter);
    }

    function applyDisplayFilters(query, filter) {
        let visibleCount = 0;
        document.querySelectorAll('.dev-row').forEach(row => {
            const status = row.getAttribute('data-status');
            const searchHaystack = row.getAttribute('data-search') || '';
            const matchesFilter = (filter === 'all' || status === filter);
            const matchesSearch = (!query || searchHaystack.includes(query));

            if (matchesFilter && matchesSearch) {
                row.style.display = '';
                visibleCount++;
            } else {
                row.style.display = 'none';
            }
        });
        const emptyRow = document.getElementById('emptyRow');
        if (visibleCount === 0 && document.querySelectorAll('.dev-row').length > 0) {
            if (!document.getElementById('noMatchRow')) {
                const tr = document.createElement('tr');
                tr.id = 'noMatchRow';
                tr.innerHTML = '<td colspan="6" style="text-align:center;padding:44px 20px;color:#797979;font-size:13.5px;">No displays match your search or filter.</td>';
                document.getElementById('deviceTableBody').appendChild(tr);
            } else {
                document.getElementById('noMatchRow').style.display = '';
            }
        } else if (document.getElementById('noMatchRow')) {
            document.getElementById('noMatchRow').style.display = 'none';
        }
    }

    let currentDrawerDeviceId = null;
    function openDeviceDetailDrawer(dataStr) {
        try {
            const data = JSON.parse(dataStr);
            currentDrawerDeviceId = data.id;
            document.getElementById('drawerStatusBadge').textContent = '● ' + (data.statusLabel || 'ONLINE');
            document.getElementById('drawerStatusBadge').style.color = data.statusColor || '#008943';
            document.getElementById('drawerDeviceName').textContent = data.name;
            document.getElementById('drawerDeviceLocation').textContent = (data.site);
            document.getElementById('drawerNowPlaying').textContent = data.last_content_type || 'Welcome Screen';
            document.getElementById('drawerUptime').textContent = data.up;
            document.getElementById('drawerResolution').textContent = data.res;
            document.getElementById('drawerDeviceId').textContent = data.id;
            document.getElementById('drawerDeviceModel').textContent = data.model;
            document.getElementById('drawerDeviceRoom').textContent = data.room;
            document.getElementById('drawerDeviceSite').textContent = data.site;

            const backdrop = document.getElementById('deviceDrawerBackdrop');
            const drawer = document.getElementById('deviceDetailDrawer');
            backdrop.style.display = 'block';
            setTimeout(() => { backdrop.style.opacity = '1'; }, 10);
            drawer.style.right = '0px';
        } catch(e) { console.error(e); }
    }

    function closeDeviceDetailDrawer() {
        const backdrop = document.getElementById('deviceDrawerBackdrop');
        const drawer = document.getElementById('deviceDetailDrawer');
        drawer.style.right = '-460px';
        backdrop.style.opacity = '0';
        setTimeout(() => { backdrop.style.display = 'none'; }, 250);
    }

    function pushContentFromDrawer() {
        if (currentDrawerDeviceId) {
            const cb = document.querySelector(`.row-checkbox[value="${currentDrawerDeviceId}"]`);
            if (cb && !cb.disabled) {
                document.querySelectorAll('.row-checkbox').forEach(c => c.checked = false);
                cb.checked = true;
                updateSelectedCount();
                closeDeviceDetailDrawer();
                bulkAction();
            } else {
                closeDeviceDetailDrawer();
                showNotification('⚠️ Device must be paired and online before pushing content.', 'error');
            }
        }
    }

    function showNotification(message, type = 'success') {
        const toastEl = document.getElementById('liveToast');
        const toastBody = document.getElementById('toastMessage');
        toastBody.textContent = message;
        
        // Switch alert color schemes cleanly
        toastEl.className = `toast align-items-center text-white border-0 bg-${type === 'success' ? 'success' : 'danger'}`;
        
        const toast = bootstrap.Toast.getOrCreateInstance(toastEl, { delay: 4000 });
        toast.show();
    }

    function updateSelectedCount() {
        const checked = document.querySelectorAll('.row-checkbox:checked');
        selectedDeviceIds = Array.from(checked).map(cb => cb.value);

        // Update the toolbar counter, if one exists on the page (outside the modal)
        const toolbarCounter = document.getElementById('selectedCount');
        if (toolbarCounter) {
            toolbarCounter.textContent = selectedDeviceIds.length + ' selected';
        }

        // Update the modal's subtitle, if the modal is currently in the DOM
        const modalSubtitle = document.getElementById('selectedDeviceCount');
        if (modalSubtitle) {
            modalSubtitle.textContent = `${selectedDeviceIds.length} display${selectedDeviceIds.length === 1 ? '' : 's'} selected`;
        }
    }

    function toggleAllCheckboxes() {
        const selectAll = document.getElementById('selectAll');
        document.querySelectorAll('.row-checkbox:not([disabled])').forEach(cb => {
            cb.checked = selectAll.checked;
        });
        updateSelectedCount();
    }

    function toggleOnboardForm() { 
        document.getElementById('onboardForm').classList.toggle('open'); 
    }

    // ─── AJAX HANDLER: PAIR/ONBOARD DEVICE ───────────────────────────────────
    document.getElementById('onboardForm').addEventListener('submit', handlePairingForm);

    async function handlePairingForm(event) {
        event.preventDefault();
        const form = event.target;
        const submitBtn = form.querySelector('.biorad-submit-btn');
        submitBtn.disabled = true;
        submitBtn.querySelector('.btn-text').textContent = 'Pairing...';
        const formData = new FormData(form);
        const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
        showLoadingOverlay('Pairing device...');

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrfToken },
                body: formData,
            });
            const data = await response.json();

            if (response.ok) {
                showNotification('✅ Device paired successfully!');
                form.reset();
                bootstrap.Modal.getInstance(document.getElementById('onboardModal')).hide();
                hideLoadingOverlay();
                window.location.reload(); // ✅ only reload on success
            } else {
                hideLoadingOverlay(); // you were also missing this on the error path — loading overlay would stay stuck
                showNotification('❌ ' + (data.message || 'Failed to register pairing details.'), 'error');
                submitBtn.disabled = false;
                submitBtn.querySelector('.btn-text').textContent = 'Pair Display';
            }
        } catch (error) {
            hideLoadingOverlay(); // same fix needed here
            showNotification('❌ Connection exception encountered.', 'error');
            submitBtn.disabled = false;
            submitBtn.querySelector('.btn-text').textContent = 'Pair Display';
        }
    }

    // function bulkAction() {
    //     selectedDeviceIds = Array.from(document.querySelectorAll('.row-checkbox:checked')).map(cb => cb.value);
    //     if (!selectedDeviceIds.length) { 
    //         showNotification('⚠️ Please select at least one paired device.', 'error'); 
    //         return; 
    //     }
    //     document.getElementById('selectedDeviceCount').textContent = selectedDeviceIds.length + ' device(s) selected ';
    //     new bootstrap.Modal(document.getElementById('pushContentModal')).show();
    // }

    function bulkAction() {
        selectedDeviceIds = Array.from(document.querySelectorAll('.row-checkbox:checked')).map(cb => cb.value);
        if (!selectedDeviceIds.length) { 
            showNotification('⚠️ Please select at least one paired device.', 'error'); 
            return; 
        }
        document.getElementById('selectedDeviceCount').textContent = selectedDeviceIds.length + ' device(s) selected ';
        new bootstrap.Modal(document.getElementById('pushContentModal')).show();
    }

    let activeModalTab = 'content';
    let activeConnectorType = null; // 'jira' | 'powerbi' | 'sharepoint' | null (chooser)
    let jiraDashboardsList = [];
    let jiraDashboardsLoaded = false;
    let powerbiWorkspacesList = [];
    let powerbiWorkspacesLoaded = false;
    let powerbiReportsList = [];
    let powerbiReportsLoadedForWorkspace = null;
    let sharepointSitesList = [];
    let sharepointSitesLoaded = false;
    let sharepointItemsList = [];
    let sharepointFolderStack = []; // [{ folderId, label }] — empty = at site root
    let sharepointSelectedImages = []; // [{ item_id, name }] — building a slideshow
    let sharepointCurrentDriveId = null; // drive_id of the site's default document library, from the last files() response

    function switchPushTab(tab) {
        activeModalTab = tab;

        document.getElementById('tabBtnContent').style.background = tab === 'content' ? '#00A651' : '#fff';
        document.getElementById('tabBtnContent').style.color = tab === 'content' ? '#fff' : '#555';
        document.getElementById('tabBtnContent').style.border = tab === 'content' ? 'none' : '1px solid #DCDCDC';

        document.getElementById('tabBtnConnectors').style.background = tab === 'connectors' ? '#00A651' : '#fff';
        document.getElementById('tabBtnConnectors').style.color = tab === 'connectors' ? '#fff' : '#555';
        document.getElementById('tabBtnConnectors').style.border = tab === 'connectors' ? 'none' : '1px solid #DCDCDC';

        document.getElementById('contentPanel').style.display = tab === 'content' ? 'block' : 'none';
        document.getElementById('connectorsPanel').style.display = tab === 'connectors' ? 'block' : 'none';

        if (tab === 'connectors') {
            showConnectorChooser();
        } else {
            const submitBtn = document.getElementById('btnPushContent');
            submitBtn.querySelector('.btn-text').textContent = 'Push Content';
            submitBtn.onclick = pushBulkContent;
            submitBtn.disabled = false;
        }
    }

    // Shows the Jira / Power BI / SharePoint chooser and hides whichever
    // connector-specific panel was open.
    function showConnectorChooser() {
        activeConnectorType = null;
        document.getElementById('connectorChooser').style.display = 'flex';
        document.getElementById('jiraConnectorPanel').style.display = 'none';
        document.getElementById('powerbiConnectorPanel').style.display = 'none';
        document.getElementById('sharepointConnectorPanel').style.display = 'none';

        const submitBtn = document.getElementById('btnPushContent');
        submitBtn.querySelector('.btn-text').textContent = 'Push Dashboard';
        submitBtn.onclick = null;
        submitBtn.disabled = true;
    }

    function selectConnectorType(type) {
        activeConnectorType = type;
        document.getElementById('connectorChooser').style.display = 'none';

        const submitBtn = document.getElementById('btnPushContent');
        submitBtn.disabled = false;

        if (type === 'jira') {
            document.getElementById('jiraConnectorPanel').style.display = 'block';
            submitBtn.querySelector('.btn-text').textContent = 'Push Dashboard';
            submitBtn.onclick = pushBulkDashboard;
            if (!jiraDashboardsLoaded) loadJiraDashboardsForModal();
        } else if (type === 'powerbi') {
            document.getElementById('powerbiConnectorPanel').style.display = 'block';
            submitBtn.querySelector('.btn-text').textContent = 'Push Report';
            submitBtn.onclick = pushBulkPowerBiReport;
            if (!powerbiWorkspacesLoaded) loadPowerBiWorkspacesForModal();
        } else if (type === 'sharepoint') {
            document.getElementById('sharepointConnectorPanel').style.display = 'block';
            submitBtn.onclick = pushBulkSharePointContent;
            updateSharePointDurationUI(); // sets the correct Push File/Push Slideshow label
            if (!sharepointSitesLoaded) loadSharePointSitesForModal();
        }
    }

    async function loadJiraDashboardsForModal() {
        const hint = document.getElementById('dashboardLoadingHint');
        try {
            const res = await fetch('{{ route('jira.dashboards') }}', { headers: { 'Accept': 'application/json' } });
            const data = await res.json();

            if (!res.ok || !data.success) {
                hint.textContent = data.message || 'Jira is not connected. Connect it from the Connectors page first.';
                return;
            }

            jiraDashboardsList = data.dashboards?.dashboards || [];
            jiraDashboardsLoaded = true;
            hint.textContent = `${jiraDashboardsList.length} dashboard(s) available — start typing to search.`;
        } catch (e) {
            hint.textContent = 'Failed to load dashboards.';
        }
    }

    function filterJiraDashboards(query) {
        const resultsBox = document.getElementById('dashboardSearchResults');
        const q = query.trim().toLowerCase();

        const matches = q
            ? jiraDashboardsList.filter(d => d.name.toLowerCase().includes(q))
            : jiraDashboardsList;

        if (!matches.length) {
            resultsBox.innerHTML = '<div style="padding:10px 14px;color:#999;font-size:12.5px;">No dashboards found</div>';
        } else {
            resultsBox.innerHTML = matches.map(d => `
                <div onclick="selectJiraDashboard('${d.id}', '${d.name.replace(/'/g, "\\'")}')"
                     style="padding:10px 14px;font-size:13px;cursor:pointer;border-bottom:1px solid #F2F2F2;"
                     onmouseover="this.style.background='#F6FAF8'" onmouseout="this.style.background='#fff'">
                    ${d.name}
                </div>
            `).join('');
        }
        resultsBox.style.display = 'block';
    }

    function selectJiraDashboard(id, name) {
        document.getElementById('selectedDashboardId').value = id;
        document.getElementById('dashboardSearchInput').value = name;
        document.getElementById('dashboardSearchResults').style.display = 'none';
    }

    document.addEventListener('click', function (e) {
        const wrap = document.getElementById('dashboardSearchInput');
        const results = document.getElementById('dashboardSearchResults');
        if (wrap && results && !wrap.contains(e.target) && !results.contains(e.target)) {
            results.style.display = 'none';
        }
    });

    async function pushBulkDashboard() {
        const dashboardId = document.getElementById('selectedDashboardId').value;
        const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
        const submitBtn = document.getElementById('btnPushContent');

        if (!selectedDeviceIds.length) { showNotification('⚠️ No target screens flagged.', 'error'); return; }
        if (!dashboardId) { showNotification('⚠️ Please select a Jira dashboard.', 'error'); return; }

        submitBtn.disabled = true;
        submitBtn.querySelector('.btn-text').textContent = 'Pushing...';
        showLoadingOverlay('Pushing dashboard to selected devices...');

        try {
            const res = await fetch('{{ route('jira.assign-dashboard') }}', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                body: JSON.stringify({ dashboard_id: dashboardId, device_ids: selectedDeviceIds }),
            });
            const data = await res.json();
            hideLoadingOverlay();

            if (res.ok && data.success) {
                showNotification('🚀 ' + data.message);
                bootstrap.Modal.getInstance(document.getElementById('pushContentModal')).hide();
                document.querySelectorAll('.row-checkbox').forEach(cb => cb.checked = false);
                updateSelectedCount();
                window.location.reload();
            } else {
                showNotification('❌ ' + (data.message || 'Push failed.'), 'error');
            }
        } catch (e) {
            hideLoadingOverlay();
            showNotification('❌ Communication drop during background data request.', 'error');
        } finally {
            submitBtn.disabled = false;
            submitBtn.querySelector('.btn-text').textContent = activeModalTab === 'connectors' ? 'Push Dashboard' : 'Push Content';
        }
    }

    // ─── POWER BI: workspace + report search (mirrors the Jira flow above) ──
    async function loadPowerBiWorkspacesForModal() {
        const hint = document.getElementById('powerbiWorkspaceLoadingHint');
        try {
            const res = await fetch('{{ route('powerbi.workspaces') }}', { headers: { 'Accept': 'application/json' } });
            const data = await res.json();

            if (!res.ok || !data.success) {
                hint.textContent = data.message || 'Power BI is not connected. Connect it from the Connectors page first.';
                return;
            }

            powerbiWorkspacesList = data.workspaces || [];
            powerbiWorkspacesLoaded = true;
            hint.textContent = `${powerbiWorkspacesList.length} workspace(s) available — start typing to search.`;
        } catch (e) {
            hint.textContent = 'Failed to load workspaces.';
        }
    }

    function filterPowerBiWorkspaces(query) {
        const resultsBox = document.getElementById('powerbiWorkspaceSearchResults');
        const q = query.trim().toLowerCase();

        const matches = q
            ? powerbiWorkspacesList.filter(w => w.name.toLowerCase().includes(q))
            : powerbiWorkspacesList;

        if (!matches.length) {
            resultsBox.innerHTML = '<div style="padding:10px 14px;color:#999;font-size:12.5px;">No workspaces found</div>';
        } else {
            resultsBox.innerHTML = matches.map(w => `
                <div onclick="selectPowerBiWorkspace('${w.id}', '${w.name.replace(/'/g, "\\'")}')"
                     style="padding:10px 14px;font-size:13px;cursor:pointer;border-bottom:1px solid #F2F2F2;"
                     onmouseover="this.style.background='#F6FAF8'" onmouseout="this.style.background='#fff'">
                    ${w.name}
                </div>
            `).join('');
        }
        resultsBox.style.display = 'block';
    }

    function selectPowerBiWorkspace(id, name) {
        document.getElementById('selectedPowerBiWorkspaceId').value = id;
        document.getElementById('powerbiWorkspaceSearchInput').value = name;
        document.getElementById('powerbiWorkspaceSearchResults').style.display = 'none';

        // Changing workspace invalidates whatever report was picked before.
        document.getElementById('selectedPowerBiReportId').value = '';
        document.getElementById('selectedPowerBiReportName').value = '';
        document.getElementById('selectedPowerBiEmbedUrl').value = '';
        const reportInput = document.getElementById('powerbiReportSearchInput');
        reportInput.value = '';
        reportInput.disabled = false;
        reportInput.placeholder = 'Search reports...';

        powerbiReportsLoadedForWorkspace = null;
        loadPowerBiReportsForModal(id);
    }

    async function loadPowerBiReportsForModal(workspaceId) {
        const hint = document.getElementById('powerbiReportLoadingHint');
        hint.textContent = 'Loading reports...';
        try {
            const res = await fetch('{{ url('/connectors/powerbi/workspaces') }}/' + encodeURIComponent(workspaceId) + '/reports', { headers: { 'Accept': 'application/json' } });
            const data = await res.json();

            if (!res.ok || !data.success) {
                hint.textContent = data.message || 'Failed to load reports for this workspace.';
                return;
            }

            powerbiReportsList = data.reports || [];
            powerbiReportsLoadedForWorkspace = workspaceId;
            hint.textContent = `${powerbiReportsList.length} report(s) available — start typing to search.`;
        } catch (e) {
            hint.textContent = 'Failed to load reports.';
        }
    }

    function filterPowerBiReports(query) {
        if (!powerbiReportsLoadedForWorkspace) return;

        const resultsBox = document.getElementById('powerbiReportSearchResults');
        const q = query.trim().toLowerCase();

        const matches = q
            ? powerbiReportsList.filter(r => r.name.toLowerCase().includes(q))
            : powerbiReportsList;

        if (!matches.length) {
            resultsBox.innerHTML = '<div style="padding:10px 14px;color:#999;font-size:12.5px;">No reports found</div>';
        } else {
            resultsBox.innerHTML = matches.map(r => `
                <div onclick="selectPowerBiReport('${r.id}', '${r.name.replace(/'/g, "\\'")}', '${(r.embedUrl || '').replace(/'/g, "\\'")}')"
                     style="padding:10px 14px;font-size:13px;cursor:pointer;border-bottom:1px solid #F2F2F2;"
                     onmouseover="this.style.background='#F6FAF8'" onmouseout="this.style.background='#fff'">
                    ${r.name}
                </div>
            `).join('');
        }
        resultsBox.style.display = 'block';
    }

    function selectPowerBiReport(id, name, embedUrl) {
        document.getElementById('selectedPowerBiReportId').value = id;
        document.getElementById('selectedPowerBiReportName').value = name;
        document.getElementById('selectedPowerBiEmbedUrl').value = embedUrl;
        document.getElementById('powerbiReportSearchInput').value = name;
        document.getElementById('powerbiReportSearchResults').style.display = 'none';
    }

    document.addEventListener('click', function (e) {
        const wrap = document.getElementById('powerbiWorkspaceSearchInput');
        const results = document.getElementById('powerbiWorkspaceSearchResults');
        if (wrap && results && !wrap.contains(e.target) && !results.contains(e.target)) {
            results.style.display = 'none';
        }

        const reportWrap = document.getElementById('powerbiReportSearchInput');
        const reportResults = document.getElementById('powerbiReportSearchResults');
        if (reportWrap && reportResults && !reportWrap.contains(e.target) && !reportResults.contains(e.target)) {
            reportResults.style.display = 'none';
        }

        const siteWrap = document.getElementById('sharepointSiteSearchInput');
        const siteResults = document.getElementById('sharepointSiteSearchResults');
        if (siteWrap && siteResults && !siteWrap.contains(e.target) && !siteResults.contains(e.target)) {
            siteResults.style.display = 'none';
        }

        const fileWrap = document.getElementById('sharepointFileSearchInput');
        const fileResults = document.getElementById('sharepointFileSearchResults');
        if (fileWrap && fileResults && !fileWrap.contains(e.target) && !fileResults.contains(e.target)) {
            fileResults.style.display = 'none';
        }
    });

    async function pushBulkPowerBiReport() {
        const reportId = document.getElementById('selectedPowerBiReportId').value;
        const workspaceId = document.getElementById('selectedPowerBiWorkspaceId').value;
        const reportName = document.getElementById('selectedPowerBiReportName').value;
        const embedUrl = document.getElementById('selectedPowerBiEmbedUrl').value;
        const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
        const submitBtn = document.getElementById('btnPushContent');

        if (!selectedDeviceIds.length) { showNotification('⚠️ No target screens flagged.', 'error'); return; }
        if (!reportId || !workspaceId || !embedUrl) { showNotification('⚠️ Please select a Power BI report.', 'error'); return; }

        submitBtn.disabled = true;
        submitBtn.querySelector('.btn-text').textContent = 'Pushing...';
        showLoadingOverlay('Pushing report to selected devices...');

        try {
            const res = await fetch('{{ route('powerbi.assign-report') }}', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                body: JSON.stringify({
                    report_id: reportId,
                    workspace_id: workspaceId,
                    report_name: reportName,
                    embed_url: embedUrl,
                    device_ids: selectedDeviceIds,
                }),
            });
            const data = await res.json();
            hideLoadingOverlay();

            if (res.ok && data.success) {
                showNotification('🚀 ' + data.message);
                bootstrap.Modal.getInstance(document.getElementById('pushContentModal')).hide();
                document.querySelectorAll('.row-checkbox').forEach(cb => cb.checked = false);
                updateSelectedCount();
                window.location.reload();
            } else {
                showNotification('❌ ' + (data.message || 'Push failed.'), 'error');
            }
        } catch (e) {
            hideLoadingOverlay();
            showNotification('❌ Communication drop during background data request.', 'error');
        } finally {
            submitBtn.disabled = false;
            submitBtn.querySelector('.btn-text').textContent = 'Push Report';
        }
    }

    // ─── SHAREPOINT: site + file search (mirrors the Jira/Power BI flows) ───
    async function loadSharePointSitesForModal() {
        const hint = document.getElementById('sharepointSiteLoadingHint');
        try {
            const res = await fetch('{{ route('sharepoint.sites') }}', { headers: { 'Accept': 'application/json' } });
            const data = await res.json();

            if (!res.ok || !data.success) {
                hint.textContent = data.message || 'SharePoint is not connected. Connect it from the Connectors page first.';
                return;
            }

            sharepointSitesList = data.sites || [];
            sharepointSitesLoaded = true;
            hint.textContent = `${sharepointSitesList.length} site(s) available — start typing to search.`;
        } catch (e) {
            hint.textContent = 'Failed to load sites.';
        }
    }

    function filterSharePointSites(query) {
        const resultsBox = document.getElementById('sharepointSiteSearchResults');
        const q = query.trim().toLowerCase();

        const matches = q
            ? sharepointSitesList.filter(s => (s.displayName || s.name || '').toLowerCase().includes(q))
            : sharepointSitesList;

        if (!matches.length) {
            resultsBox.innerHTML = '<div style="padding:10px 14px;color:#999;font-size:12.5px;">No sites found</div>';
        } else {
            resultsBox.innerHTML = matches.map(s => `
                <div onclick="selectSharePointSite('${s.id}', '${(s.displayName || s.name || '').replace(/'/g, "\\'")}')"
                     style="padding:10px 14px;font-size:13px;cursor:pointer;border-bottom:1px solid #F2F2F2;"
                     onmouseover="this.style.background='#F6FAF8'" onmouseout="this.style.background='#fff'">
                    ${s.displayName || s.name}
                </div>
            `).join('');
        }
        resultsBox.style.display = 'block';
    }

    function selectSharePointSite(id, name) {
        document.getElementById('selectedSharePointSiteId').value = id;
        document.getElementById('sharepointSiteSearchInput').value = name;
        document.getElementById('sharepointSiteSearchResults').style.display = 'none';

        // Changing site invalidates whatever file/folder position was picked before.
        document.getElementById('selectedSharePointItemId').value = '';
        document.getElementById('selectedSharePointDriveId').value = '';
        document.getElementById('selectedSharePointFileName').value = '';
        const fileInput = document.getElementById('sharepointFileSearchInput');
        fileInput.value = '';
        fileInput.disabled = false;
        fileInput.placeholder = 'Search files...';

        sharepointFolderStack = [];
        sharepointSelectedImages = [];
        sharepointCurrentDriveId = null;
        updateSharePointDurationUI();
        loadSharePointFilesForModal(id, null);
    }

    // Shows/hides the slideshow-duration field and flips the Push button
    // between "Push File" (single document selected) and "Push Slideshow"
    // (one or more images checked off).
    function updateSharePointDurationUI() {
        const group = document.getElementById('sharepointDurationGroup');
        const countHint = document.getElementById('sharepointImageCountHint');
        const submitBtn = document.getElementById('btnPushContent');
        const chipsBox = document.getElementById('sharepointSelectedImagesChips');

        if (sharepointSelectedImages.length > 0) {
            group.style.display = 'block';
            countHint.textContent = `${sharepointSelectedImages.length} image(s) selected for the slideshow.`;
            if (submitBtn) submitBtn.querySelector('.btn-text').textContent = 'Push Slideshow';

            chipsBox.style.display = 'flex';
            chipsBox.innerHTML = sharepointSelectedImages.map(img => `
                <span style="display:inline-flex;align-items:center;gap:6px;padding:5px 10px;background:#F6FAF8;border:1px solid #DCEEE3;border-radius:999px;font-size:12px;color:#222;">
                    🖼️ ${img.name}
                    <i class="fas fa-times" style="cursor:pointer;color:#999;" onclick="removeSharePointImage('${img.item_id}')"></i>
                </span>
            `).join('');
        } else {
            group.style.display = 'none';
            if (submitBtn) submitBtn.querySelector('.btn-text').textContent = 'Push File';

            chipsBox.style.display = 'none';
            chipsBox.innerHTML = '';
        }
    }

    // Removes one image from the slideshow selection via its chip's × button.
    function removeSharePointImage(itemId) {
        sharepointSelectedImages = sharepointSelectedImages.filter(img => img.item_id !== itemId);
        updateSharePointDurationUI();

        const fileInput = document.getElementById('sharepointFileSearchInput');
        if (fileInput.value) filterSharePointFiles(fileInput.value);
    }

    async function loadSharePointFilesForModal(siteId, folderId) {
        const hint = document.getElementById('sharepointFileLoadingHint');
        hint.textContent = 'Loading files...';
        try {
            const url = folderId
                ? `{{ url('/connectors/sharepoint/sites') }}/${encodeURIComponent(siteId)}/files?folder_id=${encodeURIComponent(folderId)}`
                : `{{ url('/connectors/sharepoint/sites') }}/${encodeURIComponent(siteId)}/files`;

            const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
            const data = await res.json();

            if (!res.ok || !data.success) {
                hint.textContent = data.message || 'Failed to load files for this site.';
                return;
            }

            sharepointItemsList = data.items || [];
            sharepointCurrentDriveId = sharepointItemsList.find(i => i.drive_id)?.drive_id || sharepointCurrentDriveId;
            hint.textContent = sharepointFolderStack.length
                ? `Inside "${sharepointFolderStack[sharepointFolderStack.length - 1].label}" — click a folder to browse, or a file to select it.`
                : 'Clicking a folder browses into it. Clicking a file selects it.';
        } catch (e) {
            hint.textContent = 'Failed to load files.';
        }
    }

    function filterSharePointFiles(query) {
        const resultsBox = document.getElementById('sharepointFileSearchResults');
        const q = query.trim().toLowerCase();

        const matches = q
            ? sharepointItemsList.filter(i => i.name.toLowerCase().includes(q))
            : sharepointItemsList;

        let html = '';

        if (sharepointFolderStack.length) {
            html += `
                <div onclick="goBackSharePointFolder()"
                     style="padding:10px 14px;font-size:13px;cursor:pointer;border-bottom:1px solid #F2F2F2;color:#555;"
                     onmouseover="this.style.background='#F6FAF8'" onmouseout="this.style.background='#fff'">
                    ⬅ Back
                </div>
            `;
        }

        if (!matches.length) {
            html += '<div style="padding:10px 14px;color:#999;font-size:12.5px;">No files or folders found</div>';
        } else {
            html += matches.map(i => {
                const isImage = !i.is_folder && i.mime_type && i.mime_type.startsWith('image/');
                const nameEsc = i.name.replace(/'/g, "\\'");

                if (isImage) {
                    const checked = sharepointSelectedImages.some(img => img.item_id === i.id);
                    return `
                        <div onclick="toggleSharePointImage('${i.id}', '${nameEsc}')"
                             style="padding:10px 14px;font-size:13px;cursor:pointer;border-bottom:1px solid #F2F2F2;display:flex;align-items:center;gap:8px;${checked ? 'background:#F6FAF8;' : ''}"
                             onmouseover="this.style.background='#F6FAF8'" onmouseout="this.style.background='${checked ? '#F6FAF8' : '#fff'}'">
                            <input type="checkbox" ${checked ? 'checked' : ''} style="pointer-events:none;margin:0;">
                            🖼️ ${i.name}
                        </div>
                    `;
                }

                return `
                    <div onclick="selectSharePointItem('${i.id}', '${nameEsc}', ${i.is_folder ? 'true' : 'false'}, '${(i.drive_id || '').replace(/'/g, "\\'")}')"
                         style="padding:10px 14px;font-size:13px;cursor:pointer;border-bottom:1px solid #F2F2F2;"
                         onmouseover="this.style.background='#F6FAF8'" onmouseout="this.style.background='#fff'">
                        ${i.is_folder ? '📁' : '📄'} ${i.name}
                    </div>
                `;
            }).join('');
        }

        resultsBox.innerHTML = html;
        resultsBox.style.display = 'block';
    }

    // Checking an image off adds it to the in-progress slideshow selection
    // (and clears any single-document selection, since the two push modes
    // are mutually exclusive). Unlike picking a document, this keeps the
    // results list open so more images can be checked off.
    function toggleSharePointImage(id, name) {
        document.getElementById('selectedSharePointItemId').value = '';
        document.getElementById('selectedSharePointDriveId').value = '';
        document.getElementById('selectedSharePointFileName').value = '';

        const existingIndex = sharepointSelectedImages.findIndex(img => img.item_id === id);
        if (existingIndex >= 0) {
            sharepointSelectedImages.splice(existingIndex, 1);
        } else {
            sharepointSelectedImages.push({ item_id: id, name });
        }

        updateSharePointDurationUI();

        const fileInput = document.getElementById('sharepointFileSearchInput');
        filterSharePointFiles(fileInput.value);
    }

    function goBackSharePointFolder() {
        const siteId = document.getElementById('selectedSharePointSiteId').value;
        sharepointFolderStack.pop();
        const parent = sharepointFolderStack[sharepointFolderStack.length - 1];
        const fileInput = document.getElementById('sharepointFileSearchInput');
        fileInput.value = '';
        loadSharePointFilesForModal(siteId, parent ? parent.folderId : null)
            .then(() => filterSharePointFiles(''));
    }

    function selectSharePointItem(id, name, isFolder, driveId) {
        const siteId = document.getElementById('selectedSharePointSiteId').value;
        const fileInput = document.getElementById('sharepointFileSearchInput');

        if (isFolder) {
            sharepointFolderStack.push({ folderId: id, label: name });
            fileInput.value = '';
            loadSharePointFilesForModal(siteId, id).then(() => filterSharePointFiles(''));
            return;
        }

        // Picking a single document is mutually exclusive with building a
        // multi-image slideshow.
        sharepointSelectedImages = [];
        updateSharePointDurationUI();

        document.getElementById('selectedSharePointItemId').value = id;
        document.getElementById('selectedSharePointDriveId').value = driveId;
        document.getElementById('selectedSharePointFileName').value = name;
        fileInput.value = name;
        document.getElementById('sharepointFileSearchResults').style.display = 'none';
    }

    // Dispatches to the slideshow push or the single-file push depending on
    // what's currently selected.
    async function pushBulkSharePointContent() {
        if (sharepointSelectedImages.length > 0) {
            return pushBulkSharePointSlideshow();
        }
        return pushBulkSharePointFile();
    }

    async function pushBulkSharePointFile() {
        const siteId = document.getElementById('selectedSharePointSiteId').value;
        const itemId = document.getElementById('selectedSharePointItemId').value;
        const driveId = document.getElementById('selectedSharePointDriveId').value;
        const fileName = document.getElementById('selectedSharePointFileName').value;
        const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
        const submitBtn = document.getElementById('btnPushContent');

        if (!selectedDeviceIds.length) { showNotification('⚠️ No target screens flagged.', 'error'); return; }
        if (!siteId || !itemId || !driveId) { showNotification('⚠️ Please select a SharePoint file.', 'error'); return; }

        submitBtn.disabled = true;
        submitBtn.querySelector('.btn-text').textContent = 'Pushing...';
        showLoadingOverlay('Pushing file to selected devices...');

        try {
            const res = await fetch('{{ route('sharepoint.assign-file') }}', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                body: JSON.stringify({
                    site_id: siteId,
                    drive_id: driveId,
                    item_id: itemId,
                    file_name: fileName,
                    device_ids: selectedDeviceIds,
                }),
            });
            const data = await res.json();
            hideLoadingOverlay();

            if (res.ok && data.success) {
                showNotification('🚀 ' + data.message);
                bootstrap.Modal.getInstance(document.getElementById('pushContentModal')).hide();
                document.querySelectorAll('.row-checkbox').forEach(cb => cb.checked = false);
                updateSelectedCount();
                window.location.reload();
            } else {
                showNotification('❌ ' + (data.message || 'Push failed.'), 'error');
            }
        } catch (e) {
            hideLoadingOverlay();
            showNotification('❌ Communication drop during background data request.', 'error');
        } finally {
            submitBtn.disabled = false;
            submitBtn.querySelector('.btn-text').textContent = 'Push File';
        }
    }

    async function pushBulkSharePointSlideshow() {
        const siteId = document.getElementById('selectedSharePointSiteId').value;
        const driveId = document.getElementById('selectedSharePointDriveId').value || sharepointCurrentDriveId;
        const durationSeconds = parseInt(document.getElementById('sharepointSlideDuration').value, 10) || 8;
        const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
        const submitBtn = document.getElementById('btnPushContent');

        if (!selectedDeviceIds.length) { showNotification('⚠️ No target screens flagged.', 'error'); return; }
        if (!siteId || !sharepointSelectedImages.length) { showNotification('⚠️ Please check off at least one image.', 'error'); return; }
        if (!driveId) { showNotification('⚠️ Could not determine the SharePoint drive for these images.', 'error'); return; }

        submitBtn.disabled = true;
        submitBtn.querySelector('.btn-text').textContent = 'Pushing...';
        showLoadingOverlay(`Downloading ${sharepointSelectedImages.length} image(s) and pushing slideshow...`);

        try {
            const res = await fetch('{{ route('sharepoint.assign-slideshow') }}', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                body: JSON.stringify({
                    site_id: siteId,
                    drive_id: driveId,
                    items: sharepointSelectedImages,
                    duration_seconds: durationSeconds,
                    device_ids: selectedDeviceIds,
                }),
            });
            const data = await res.json();
            hideLoadingOverlay();

            if (res.ok && data.success) {
                showNotification('🚀 ' + data.message);
                bootstrap.Modal.getInstance(document.getElementById('pushContentModal')).hide();
                document.querySelectorAll('.row-checkbox').forEach(cb => cb.checked = false);
                updateSelectedCount();
                window.location.reload();
            } else {
                showNotification('❌ ' + (data.message || 'Push failed.'), 'error');
            }
        } catch (e) {
            hideLoadingOverlay();
            showNotification('❌ Communication drop during background data request.', 'error');
        } finally {
            submitBtn.disabled = false;
            submitBtn.querySelector('.btn-text').textContent = 'Push Slideshow';
        }
    }

    // ─── AJAX HANDLER: BULK FILE UPLOAD & PUSH CONTENT ───────────────────────
    // Show selected file name/size once chosen
    document.getElementById('bulkFile').addEventListener('change', function () {
        const files = Array.from(this.files);
        const previewList = document.getElementById('bulkFilePreviewList');
        const dropLabel = document.getElementById('bulkFileLabel');
        const sequenceOptions = document.getElementById('sequenceOptions');

        if (!files.length) {
            previewList.style.display = 'none';
            sequenceOptions.style.display = 'none';
            dropLabel.textContent = 'Click to choose files, or drag them here';
            return;
        }

        dropLabel.textContent = files.length === 1 ? 'Change file' : `${files.length} files selected — change selection`;
        sequenceOptions.style.display = files.length > 1 ? 'block' : 'none';

        previewList.innerHTML = '';
        previewList.style.display = 'flex';

        files.forEach((file, index) => {
            const sizeMB = (file.size / (1024 * 1024)).toFixed(1);
            const item = document.createElement('div');
            item.className = 'biorad-file-list-item';

            const isImage = file.type.startsWith('image/');
            const thumbHtml = isImage
                ? `<img src="${URL.createObjectURL(file)}" alt="">`
                : `<i class="fas fa-file-video" style="font-size:20px; color:#00A651; width:36px; text-align:center;"></i>`;

            item.innerHTML = `
                ${files.length > 1 ? `<span class="file-order">${index + 1}</span>` : ''}
                ${thumbHtml}
                <div class="file-info">
                    <div class="file-name">${file.name}</div>
                    <div class="file-size">${sizeMB} MB</div>
                </div>
            `;
            previewList.appendChild(item);
        });
    });

    // Live duration label update
    document.getElementById('slideDuration').addEventListener('input', function () {
        document.getElementById('slideDurationValue').textContent = `${this.value}s`;
    });

    // Update the "X displays selected" subtitle whenever the modal opens
    function openPushContentModal() {
        document.getElementById('selectedDeviceCount').textContent =
            `${selectedDeviceIds.length} display${selectedDeviceIds.length === 1 ? '' : 's'} selected`;
        const modal = new bootstrap.Modal(document.getElementById('pushContentModal'));
        modal.show();
    }

    async function pushBulkContent() {
        const fileInput = document.getElementById('bulkFile');
        const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
        const submitBtn = document.getElementById('btnPushContent');
        const isScheduled = document.getElementById('is_scheduled').checked;

        if (!selectedDeviceIds.length) { showNotification('⚠️ No target screens flagged.', 'error'); return; }

        if (isScheduled) {
            const startDate = document.getElementById('schedStartDate').value;
            const endDate = document.getElementById('schedEndDate').value;
            const startTime = document.getElementById('schedStartTime').value;
            const endTime = document.getElementById('schedEndTime').value;

            if (!startDate || !endDate || !startTime || !endTime) {
                showNotification('⚠️ Please complete all Date and Time rules to assign the schedule.', 'error');
                return;
            }
        }
        submitBtn.disabled = true;
        submitBtn.querySelector('.btn-text').textContent = 'Pushing...';

        try {
            let pushBody = { device_ids: selectedDeviceIds,is_scheduled: isScheduled };

            if (isScheduled) {
                pushBody.is_scheduled = true;
                pushBody.start_date = document.getElementById('schedStartDate').value;
                pushBody.end_date = document.getElementById('schedEndDate').value;
                pushBody.start_time = document.getElementById('schedStartTime').value;
                pushBody.end_time = document.getElementById('schedEndTime').value;
                
                // Pluck active day checkbox indices integers
                pushBody.days_of_week = Array.from(document.querySelectorAll('input[name="schedDays"]:checked'))
                    .map(cb => parseInt(cb.value));
            }
            
            if (fileInput.files.length > 0) {
                // Upload path
                const formData = new FormData();
                for (const file of fileInput.files) formData.append('files[]', file);

                const duration = document.getElementById('slideDuration').value;
                formData.append('slide_duration_seconds', duration);
                
                showLoadingOverlay('Uploading file(s)... 0%');

                const uploadData = await new Promise((resolve, reject) => {
                    const xhr = new XMLHttpRequest();
                    xhr.open('POST', '/devices/upload-content');
                    xhr.setRequestHeader('X-CSRF-TOKEN', csrfToken);
                    xhr.upload.onprogress = (e) => {
                        if (e.lengthComputable) showLoadingOverlay(`Uploading... ${Math.round((e.loaded / e.total) * 100)}%`);
                    };
                    xhr.onload = () => {
                        try {
                            const data = JSON.parse(xhr.responseText);
                            xhr.status >= 200 && xhr.status < 300 ? resolve(data) : reject({ message: data.message });
                        } catch (e) { reject({ message: 'Invalid server response' }); }
                    };
                    xhr.onerror = () => reject({ message: 'Network error during upload' });
                    xhr.send(formData);
                });

                pushBody = uploadData.is_sequence
                    ? { ...pushBody, sequence_id: uploadData.sequence_id, slide_duration_seconds: parseInt(duration) }
                    : { ...pushBody, image_url: uploadData.url, type: uploadData.type };
            } else {
                // Reuse saved sequence path
                const sequenceId = document.getElementById('savedSequenceSelect').value;
                if (!sequenceId) { showNotification('⚠️ Please select a file or a saved sequence.', 'error'); hideLoadingOverlay(); return; }
                pushBody.sequence_id = sequenceId;
            }

            showLoadingOverlay('Pushing content to selected devices...');

            const pushRes = await fetch('/devices/push-content', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json','Accept': 'application/json','X-CSRF-TOKEN': csrfToken },
                body: JSON.stringify(pushBody),
            });
            const pushData = await pushRes.json();

            if (pushRes.ok) {
                showLoadingOverlay('✅ Content deployed successfully!');
                setTimeout(() => {
                    hideLoadingOverlay();
                    showNotification('🚀 Content pipeline deployed smoothly.');
                    bootstrap.Modal.getInstance(document.getElementById('pushContentModal')).hide();
                    fileInput.value = '';
                    document.querySelectorAll('.row-checkbox').forEach(cb => cb.checked = false);
                    updateSelectedCount();
                    window.location.reload();
                }, 600);
            } else {
                hideLoadingOverlay();
                showNotification('❌ ' + (pushData.message || 'Push failed.'), 'error');
            }
        } catch (e) {
            hideLoadingOverlay();
            showNotification('❌ ' + (e.message || 'Communication drop during background data request.'), 'error');
        } finally {
            submitBtn.disabled = false;
            submitBtn.querySelector('.btn-text').textContent = 'Push Content';
        }
    }

    // Populate saved sequences dropdown when modal opens
    async function loadSavedSequences() {
        const res = await fetch('/content-sequences');
        const sequences = await res.json();
        const select = document.getElementById('savedSequenceSelect');
        select.innerHTML = '<option value="">-- Select a sequence --</option>';
        sequences.forEach(seq => {
            select.innerHTML += `<option value="${seq.id}">${seq.name} (${seq.items_count} images)</option>`;
        });
        document.getElementById('savedSequenceGroup').style.display = sequences.length ? 'block' : 'none';
    }

    function showLoadingOverlay(message = 'Uploading...') {
        document.getElementById('loadingStatusText').textContent = message;
        document.getElementById('loadingOverlay').style.display = 'flex';
    }

    function hideLoadingOverlay() {
        document.getElementById('loadingOverlay').style.display = 'none';
    }

    function applyDeviceFilter(filter) {
        const rows = document.querySelectorAll('#deviceTableBody tr[data-status]');
        rows.forEach(row => {
            row.style.display = (filter === 'all' || row.dataset.status === filter) ? '' : 'none';
        });
    }

    function bindPillListeners() {
        document.querySelectorAll('.pill-filter').forEach(pill => {
            pill.addEventListener('click', () => {
                document.querySelectorAll('.pill-filter').forEach(p => p.classList.remove('active'));
                pill.classList.add('active');
                applyDeviceFilter(pill.dataset.filter);
            });
        });
    }

    // Toggle Visibility of the Scheduling Panel Drawer
    // document.getElementById('is_scheduled').addEventListener('change', function () {
    //     const drawer = document.getElementById('schedulingOptionsBox');
    //     const submitBtnText = document.querySelector('#btnPushContent .btn-text');
        
    //     if (this.checked) {
    //         drawer.style.display = 'block';
    //         if (submitBtnText) submitBtnText.textContent = 'Save Schedule';
    //     } else {
    //         drawer.style.display = 'none';
    //         if (submitBtnText) submitBtnText.textContent = 'Push Content';
    //     }
    // });
    document.getElementById('is_scheduled').addEventListener('change', function () {
        document.getElementById('schedulingOptionsBox').style.display = this.checked ? 'block' : 'none';
    });
    function updateScheduleSummary() {
        const startDate = document.getElementById('schedStartDate').value;
        const endDate = document.getElementById('schedEndDate').value;
        const startTime = document.getElementById('schedStartTime').value;
        const endTime = document.getElementById('schedEndTime').value;
        const checkedDays = Array.from(document.querySelectorAll('input[name="schedDays"]:checked'))
            .map(cb => cb.closest('.biorad-day-pill').querySelector('span').textContent);

        const summary = document.getElementById('scheduleSummary');
        const summaryText = document.getElementById('scheduleSummaryText');

        if (startDate && endDate && startTime && endTime && checkedDays.length) {
            summaryText.textContent = `Plays ${startTime}–${endTime}, ${checkedDays.join('/')}, from ${startDate} to ${endDate}`;
            summary.style.display = 'flex';
        } else {
            summary.style.display = 'none';
        }
    }

    ['schedStartDate', 'schedEndDate', 'schedStartTime', 'schedEndTime'].forEach(id => {
        document.getElementById(id).addEventListener('change', updateScheduleSummary);
    });
    document.querySelectorAll('input[name="schedDays"]').forEach(cb => {
        cb.addEventListener('change', updateScheduleSummary);
    });

    // Clear input state resets whenever modal drops from screen
   document.getElementById('pushContentModal').addEventListener('hidden.bs.modal', function () {
        document.getElementById('is_scheduled').checked = false;
        document.getElementById('schedulingOptionsBox').style.display = 'none';
        document.getElementById('schedStartDate').value = '';
        document.getElementById('schedEndDate').value = '';
        document.getElementById('schedStartTime').value = '';
        document.getElementById('schedEndTime').value = '';
        document.querySelectorAll('input[name="schedDays"]').forEach(cb => cb.checked = false);
        const submitBtnText = document.querySelector('#btnPushContent .btn-text');
        if (submitBtnText) submitBtnText.textContent = 'Push Content';
        switchPushTab('content');
        document.getElementById('dashboardSearchInput').value = '';
        document.getElementById('selectedDashboardId').value = '';
    });

    let activeDeleteId = null;
    let activeDeleteName = null

    function prepareDeleteDevice(deviceId, deviceName) {
        activeDeleteId = deviceId;
        activeDeleteName = deviceName;

        // Inject target device name into warning message
        document.getElementById('deleteTargetName').textContent = `"${deviceName}"`;

        // Initialize and trigger Bootstrap modal display
        const deleteModal = new bootstrap.Modal(document.getElementById('deleteConfirmModal'));
        deleteModal.show();
    }

    /**
     * Stage 2: Executes the silent deletion request after user confirmation
     */
    async function executeDeviceDelete() {
        if (!activeDeleteId) return;

        const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
        const confirmBtn = document.getElementById('btnConfirmDelete');
        const modalElement = document.getElementById('deleteConfirmModal');
        const bootstrapModalInstance = bootstrap.Modal.getInstance(modalElement);

        // Disable button and show spinner inside confirmation modal
        confirmBtn.disabled = true;
        confirmBtn.querySelector('.btn-text').innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Removing...';

        // Dismiss confirmation modal smoothly before loading screen overlay triggers
        if (bootstrapModalInstance) {
            bootstrapModalInstance.hide();
        }

        showLoadingOverlay('Deleting device...');

        try {
            const response = await fetch(`/devices/${activeDeleteId}`, {
                method: 'DELETE',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                }
            });

            const data = await response.json();

            if (response.ok && data.success) {
                showLoadingOverlay('✅ Device un-registered successfully!');
                setTimeout(() => {
                    hideLoadingOverlay();
                    showNotification('🚀 Device was successfully removed.');

                    // Remove the row dynamically
                    const row = document.getElementById(`row-${activeDeleteId}`);
                    if (row) {
                        row.remove();
                        updateSelectedCount();

                        // Check if table is empty to present default placeholder
                        const tableBody = document.getElementById('deviceTableBody');
                        if (tableBody && tableBody.querySelectorAll('tr:not(#emptyRow)').length === 0) {
                            tableBody.innerHTML = `
                                <tr id="emptyRow">
                                    <td colspan="7" style="text-align:center; padding:48px 0; color:#8e8e86;">
                                        <i class="fas fa-tv" style="font-size:2rem; display:block; margin-bottom:8px;"></i>
                                        No devices registered yet.
                                    </td>
                                </tr>
                            `;
                        }
                    }
                }, 600);
            } else {
                hideLoadingOverlay();
                showNotification('❌ ' + (data.message || 'Failed to delete device.'), 'error');
            }
        } catch (e) {
            hideLoadingOverlay();
            showNotification('❌ ' + (e.message || 'Communication drop during background data request.'), 'error');
        } finally {
            // Reset confirmation button state
            confirmBtn.disabled = false;
            confirmBtn.querySelector('.btn-text').textContent = 'Delete Device';
            
            // Clear references
            activeDeleteId = null;
            activeDeleteName = null;
        }
    }
    setInterval(() => {
        const currentlyChecked = Array.from(document.querySelectorAll('.row-checkbox:checked'))
        .map(cb => cb.value);

        const activeFilter = document.querySelector('.pill-filter.active')?.dataset.filter || 'all';

        fetch(window.location.href)
            .then(res => res.text())
            .then(html => {
                const parser = new DOMParser();
                const doc = parser.parseFromString(html, 'text/html');
                const newBody = doc.getElementById('deviceTableBody');
                const currentBody = document.getElementById('deviceTableBody');
                if (newBody && currentBody) {
                    currentBody.innerHTML = newBody.innerHTML;

                    currentlyChecked.forEach(id => {
                        const checkbox = currentBody.querySelector(`input.row-checkbox[value="${id}"]`);
                        if (checkbox) checkbox.checked = true;
                    });

                    updateSelectedCount();

                    applyDeviceFilter(activeFilter);
                }

                const newPills = doc.getElementById('statusPills');
                const currentPills = document.getElementById('statusPills');
                if (newPills && currentPills) {
                    currentPills.innerHTML = newPills.innerHTML;

                    // Re-mark the correct pill as active and re-bind its click listener
                    const refreshedActivePill = currentPills.querySelector(`[data-filter="${activeFilter}"]`);
                    if (refreshedActivePill) refreshedActivePill.classList.add('active');

                    bindPillListeners(); // re-attach click handlers since innerHTML replaced the elements
                }
            })
            .catch(e => console.warn('Auto-refresh failed:', e));
    }, 15000);


    bindPillListeners();
</script>
</body>
</html>