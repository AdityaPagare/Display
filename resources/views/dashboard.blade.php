<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bio-Display · Workspace Dashboard</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <style>
        @keyframes bdFade { from { opacity: 0; transform: translateY(6px); } to { opacity: 1; transform: none; } }
        .dashboard-grid-4 { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 20px; }
        .dashboard-grid-1-4-1 { display: grid; grid-template-columns: 1.4fr 1fr; gap: 16px; margin-bottom: 20px; }
        .dashboard-grid-1-1 { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        @media (max-width: 1200px) {
            .dashboard-grid-4 { grid-template-columns: repeat(2, 1fr); }
            .dashboard-grid-1-4-1, .dashboard-grid-1-1 { grid-template-columns: 1fr; }
        }
        @media (max-width: 600px) {
            .dashboard-grid-4 { grid-template-columns: 1fr; }
        }
        .dash-card { background: #fff; border: 1px solid #E4E4E4; border-radius: 16px; padding: 20px 22px; box-shadow: 0 1px 3px rgba(34,34,34,0.04); }
        .dash-card-stat { background: #fff; border: 1px solid #E4E4E4; border-radius: 16px; padding: 18px 20px; box-shadow: 0 1px 3px rgba(34,34,34,0.04); transition: transform 0.15s ease, box-shadow 0.15s ease; }
        .dash-card-stat:hover { transform: translateY(-2px); box-shadow: 0 6px 16px rgba(34,34,34,0.08); }
        .activity-row, .live-row, .device-row { display: flex; align-items: center; gap: 12px; padding: 10px 0; border-bottom: 1px solid #F4F4F4; transition: background 0.15s ease; }
        .activity-row:last-child, .live-row:last-child, .device-row:last-child { border-bottom: none; padding-bottom: 0; }
        .device-row { cursor: pointer; padding: 10px 8px; border-radius: 8px; }
        .device-row:hover { background: #F8F9F6; }
    </style>
</head>
<body>

<x-sidebar active="dashboard" :total-devices="$totalDevices ?? count($devices ?? [])" />

<main class="main">
    <x-header crumb="Overview · Dashboard" title="Workspace Dashboard" />

    <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none" style="display: none;">
        @csrf
    </form>

    <div class="content" style="padding: 24px 26px; animation: bdFade 0.3s ease;">
        <!-- ===================== STATS CARDS ===================== -->
        <div class="dashboard-grid-4">
            @foreach($dashStats as $s)
                <div class="dash-card-stat">
                    <div style="font-size: 12px; font-weight: 600; color: #797979; margin-bottom: 8px;">{{ $s['label'] }}</div>
                    <div style="display: flex; align-items: baseline; gap: 3px;">
                        <span style="font-size: 32px; font-weight: 700; line-height: 1; color: {{ $s['color'] }};">{{ $s['value'] }}</span>
                        @if(!empty($s['unit']))
                            <span style="font-size: 16px; font-weight: 700; color: {{ $s['color'] }};">{{ $s['unit'] }}</span>
                        @endif
                    </div>
                    <div style="font-size: 11.5px; color: #5A5A5A; margin-top: 8px;">{{ $s['sub'] }}</div>
                </div>
            @endforeach
        </div>

        <!-- ===================== FLEET HEALTH & RECENT ACTIVITY ===================== -->
        <div class="dashboard-grid-1-4-1">
            <div class="dash-card">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 18px;">
                    <span style="font-size: 16px; font-weight: 700;">Fleet health by region</span>
                    <a href="{{ route('display') }}" style="font-size: 12.5px; color: #40AFFF; font-weight: 700; text-decoration: none;">Preview screens &rarr;</a>
                </div>
                @foreach($dashRegions as $r)
                    <div style="margin-bottom: 16px;">
                        <div style="display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 6px;">
                            <span style="font-size: 13.5px; font-weight: 700;">{{ $r['name'] }}</span>
                            <span style="font-size: 12px; color: #5A5A5A;">
                                {{ $r['online'] }} / {{ $r['total'] }} online &middot; <span style="color: #008943; font-weight: 700;">{{ $r['pct'] }}</span>
                            </span>
                        </div>
                        <div style="height: 9px; border-radius: 999px; background: #F0F2E6; overflow: hidden;">
                            <div style="height: 100%; width: {{ $r['pct'] }}; background: #00A651; border-radius: 999px;"></div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="dash-card">
                <div style="font-size: 16px; font-weight: 700; margin-bottom: 14px;">Recent activity</div>
                @foreach($dashActivity as $a)
                    <div class="activity-row">
                        <span style="width: 32px; height: 32px; flex: none; border-radius: 999px; background: #F0F2E6; color: #008943; font-size: 11.5px; font-weight: 700; display: flex; align-items: center; justify-content: center;">{{ $a['ini'] }}</span>
                        <div style="flex: 1; min-width: 0;">
                            <div style="font-size: 12.5px; line-height: 1.4; color: #222;">
                                <span style="font-weight: 700;">{{ $a['name'] }}</span> {{ $a['action'] }}
                            </div>
                            <div style="font-size: 11px; color: #797979; margin-top: 2px;">{{ $a['time'] }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- ===================== CONTENT GOING LIVE & DEVICE STATUS ===================== -->
        <div class="dashboard-grid-1-1">
            <div class="dash-card">
                <div style="font-size: 16px; font-weight: 700; margin-bottom: 14px;">Content going live</div>
                @foreach($dashLive as $c)
                    <div class="live-row">
                        <div style="flex: 1; min-width: 0;">
                            <div style="font-size: 13px; font-weight: 700; color: #222;">{{ $c['title'] }}</div>
                            <div style="font-size: 11.5px; color: #797979; margin-top: 2px;">{{ $c['target'] }}</div>
                        </div>
                        <span style="font-size: 12px; color: #5A5A5A; white-space: nowrap;">{{ $c['when'] }}</span>
                        <span style="font-size: 11px; font-weight: 700; border-radius: 999px; padding: 3px 10px; background: {{ $c['pillBg'] }}; color: {{ $c['pillColor'] }}; white-space: nowrap;">{{ $c['status'] }}</span>
                    </div>
                @endforeach
            </div>

            <div class="dash-card">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 14px;">
                    <span style="font-size: 16px; font-weight: 700;">Device status</span>
                    <a href="{{ route('display') }}" style="font-size: 11.5px; font-weight: 700; color: #008943; background: #CCEDDC; border-radius: 999px; padding: 4px 12px; text-decoration: none; transition: background 0.15s ease;" onmouseover="this.style.background='#bCE2CC'" onmouseout="this.style.background='#CCEDDC'">+ Onboard device</a>
                </div>
                @foreach($devices as $d)
                    <div class="device-row" onclick="window.location.href='{{ route('display') }}'">
                        <span style="width: 9px; height: 9px; flex: none; border-radius: 999px; background: {{ $d['dot'] }};"></span>
                        <div style="flex: 1; min-width: 0;">
                            <div style="font-size: 13px; font-weight: 700; color: #222;">{{ $d['n'] }}</div>
                            <div style="font-size: 11.5px; color: #797979;">{{ $d['site'] }} &middot; {{ $d['room'] }}</div>
                        </div>
                        <span style="font-size: 12px; font-weight: 700; color: {{ $d['statusColor'] }};">{{ $d['statusLabel'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</main>

</body>
</html>
