{{-- resources/views/tv.blade.php --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bio-Display · TV Client Preview</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <style>
        @keyframes bdFade { from { opacity: 0; transform: translateY(4px); } to { opacity: 1; transform: translateY(0); } }
        .bd-sc::-webkit-scrollbar { width: 6px; }
        .bd-sc::-webkit-scrollbar-track { background: #f1f1f1; border-radius: 6px; }
        .bd-sc::-webkit-scrollbar-thumb { background: #c1c1c1; border-radius: 6px; }
        .bd-sc::-webkit-scrollbar-thumb:hover { background: #a8a8a8; }
        
        @keyframes tvTicker {
            0% { transform: translateX(0%); }
            100% { transform: translateX(-50%); }
        }
    </style>
</head>
<body>

<x-sidebar active="tv" :total-devices="$totalDevices ?? count($devices ?? [])" />

<main class="main">
    <x-header crumb="Preview · Surfaces" title="TV Client" />

    <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none" style="display: none;">
        @csrf
    </form>

    <div class="content" style="padding: 24px 26px; animation: bdFade 0.3s ease;">
        <div style="font-size: 13.5px; color: #5A5A5A; margin-bottom: 18px; font-weight: 500;">
            End-client running on the display — Building A · Lobby Video Wall. This is what viewers see.
        </div>
        
        <div style="max-width: 1040px;">
            <!-- Large Black TV Card Frame -->
            <div style="background: #111; border-radius: 16px; padding: 18px; box-shadow: 0 20px 45px rgba(34, 34, 34, 0.25);">
                
                <!-- Inner Screen Display Area -->
                <div style="aspect-ratio: 16 / 9; border-radius: 10px; overflow: hidden; position: relative; background: #0b3b24; display: flex; flex-direction: column; justify-content: space-between;">
                    
                    <!-- Background Image: Droplets Cells -->
                    <img src="{{ asset('images/droplets-cells.png') }}" alt="Droplets Cells Background" style="position: absolute; right: -40px; bottom: -40px; width: 46%; opacity: 0.88; pointer-events: none; z-index: 1;">
                    
                    <!-- Top Bar inside TV Screen -->
                    <div style="position: relative; z-index: 2; display: flex; justify-content: space-between; align-items: flex-start; padding: 34px 44px 0;">
                        <!-- Left: White Logo and Location -->
                        <div style="display: flex; align-items: center; gap: 14px;">
                            <img src="{{ asset('bio-rad-logo.svg') }}" alt="Bio-Rad" style="height: 28px; filter: brightness(0) invert(1);">
                            <span style="width: 1px; height: 22px; background: rgba(255, 255, 255, 0.35);"></span>
                            <span style="color: #fff; font-size: 18px; font-weight: 700; letter-spacing: -0.01em;"></span>
                        </div>
                        
                        <!-- Center: Live Pill Badge -->
                        <div style="position: absolute; top: 22px; left: 50%; transform: translateX(-50%); font-size: 11px; font-weight: 700; color: #fff; background: rgba(0, 0, 0, 0.4); border-radius: 999px; padding: 5px 16px; display: flex; align-items: center; gap: 6px; box-shadow: 0 2px 10px rgba(0,0,0,0.2);">
                            <span style="color: #2ecc71;">●</span> LIVE · Hercules Lobby Loop · slide 1 of 3
                        </div>

                        <!-- Right: Clock & Date -->
                        <div style="color: #fff; text-align: right;">
                            <div id="tvClock" style="font-size: 36px; font-weight: 700; line-height: 1; letter-spacing: -0.02em;">10:42</div>
                            <div id="tvDate" style="font-size: 13px; opacity: 0.8; margin-top: 5px; font-weight: 500;">Tuesday · July 1</div>
                        </div>
                    </div>

                    <!-- Middle Content inside TV Screen -->
                    <div style="position: relative; z-index: 2; padding: 0 44px; max-width: 60%; margin-top: auto; margin-bottom: auto;">
                        <div style="font-size: 14px; font-weight: 700; letter-spacing: 0.06em; text-transform: uppercase; color: #CCEDDC; margin-bottom: 10px;">
                            Welcome to Bio-Rad
                        </div>
                        <div style="font-size: 46px; font-weight: 700; line-height: 1.1; color: #fff; margin-bottom: 30px;">
                            Advancing the discovery of tomorrow
                        </div>
                        
                        <div style="display: flex; gap: 44px;">
                            <div>
                                <div style="font-size: 36px; font-weight: 700; color: #fff; line-height: 1;">214</div>
                                <div style="font-size: 13px; color: rgba(255, 255, 255, 0.85); margin-top: 4px; font-weight: 500;">days incident-free</div>
                            </div>
                            <div>
                                <div style="font-size: 36px; font-weight: 700; color: #fff; line-height: 1;">98.6%</div>
                                <div style="font-size: 13px; color: rgba(255, 255, 255, 0.85); margin-top: 4px; font-weight: 500;">assay reproducibility</div>
                            </div>
                        </div>
                    </div>

                    <!-- Bottom Ticker inside TV Screen -->
                    <div style="position: relative; z-index: 2; height: 52px; background: #00A651; display: flex; align-items: center; padding: 0 44px; color: #fff; font-size: 15.5px; font-weight: 700; letter-spacing: 0.01em; overflow: hidden; white-space: nowrap; box-shadow: 0 -4px 12px rgba(0,0,0,0.1);">
                        <span style="display: inline-block; white-space: nowrap;">
                            Safety first · All-hands Friday 3:00 PM in the Atrium · Cafeteria: chef's special today · New QX600 ddPCR demo in Building C lab
                        </span>
                    </div>

                </div>
            </div>

            <!-- Bottom Metadata Cards below TV Frame -->
            <div style="display: flex; gap: 14px; margin-top: 16px;">
                <div style="flex: 1; background: #fff; border: 1px solid #E4E4E4; border-radius: 14px; padding: 16px 18px; box-shadow: 0 1px 3px rgba(0,0,0,0.02);">
                    <div style="font-size: 11px; font-weight: 700; color: #797979; text-transform: uppercase;">Player status</div>
                    <div style="font-size: 14px; font-weight: 700; color: #00A651; margin-top: 6px; display: flex; align-items: center; gap: 6px;">
                        <span>●</span> Online · synced 20s ago
                    </div>
                </div>
                <div style="flex: 1; background: #fff; border: 1px solid #E4E4E4; border-radius: 14px; padding: 16px 18px; box-shadow: 0 1px 3px rgba(0,0,0,0.02);">
                    <div style="font-size: 11px; font-weight: 700; color: #797979; text-transform: uppercase;">Playlist</div>
                    <div style="font-size: 14px; font-weight: 700; color: #222; margin-top: 6px;">
                        Hercules Lobby Loop · 3 items
                    </div>
                </div>
                <div style="flex: 1; background: #fff; border: 1px solid #E4E4E4; border-radius: 14px; padding: 16px 18px; box-shadow: 0 1px 3px rgba(0,0,0,0.02);">
                    <div style="font-size: 11px; font-weight: 700; color: #797979; text-transform: uppercase;">Resolution</div>
                    <div style="font-size: 14px; font-weight: 700; color: #222; margin-top: 6px;">
                        4K · 2×2 video wall
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
    function updateTVClock() {
        const now = new Date();
        const hours = String(now.getHours()).padStart(2, '0');
        const mins = String(now.getMinutes()).padStart(2, '0');
        const clockEl = document.getElementById('tvClock');
        if (clockEl) clockEl.textContent = `${hours}:${mins}`;

        const options = { weekday: 'long', month: 'long', day: 'numeric' };
        const dateStr = now.toLocaleDateString('en-US', options).replace(',', ' ·');
        const dateEl = document.getElementById('tvDate');
        if (dateEl) dateEl.textContent = dateStr;
    }
    updateTVClock();
    setInterval(updateTVClock, 10000);
</script>
</body>
</html>
