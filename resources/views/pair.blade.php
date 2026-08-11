{{-- resources/views/pair.blade.php --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bio-Display · Device Onboarding</title>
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
        
        .onb-btn {
            height: 44px;
            padding: 0 24px;
            background: #00A651;
            color: #fff;
            border: none;
            border-radius: 999px;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.15s ease;
            display: inline-flex;
            align-items: center;
            box-shadow: 0 4px 12px rgba(0, 166, 81, 0.25);
        }
        .onb-btn:hover { background: #008943; transform: translateY(-1px); }
        
        .onb-btn-outline {
            height: 44px;
            padding: 0 22px;
            background: #fff;
            color: #5A5A5A;
            border: 1.5px solid #E4E4E4;
            border-radius: 999px;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.15s ease;
            display: inline-flex;
            align-items: center;
        }
        .onb-btn-outline:hover { border-color: #222; color: #222; }
        
        .content-option {
            border: 1px solid #E4E4E4;
            border-radius: 10px;
            padding: 12px 14px;
            font-size: 13px;
            cursor: pointer;
            transition: all 0.15s ease;
            background: #fff;
        }
        .content-option.active {
            border: 1.5px solid #00A651;
            font-weight: 700;
            background: #F8F9F6;
        }
        
        .onb-input {
            width: 100%;
            border: 1px solid #E4E4E4;
            border-radius: 10px;
            padding: 11px 14px;
            font-size: 13.5px;
            font-weight: 600;
            color: #222;
            transition: border-color 0.15s ease;
        }
        .onb-input:focus {
            border-color: #00A651;
            outline: none;
            background: #F8F9F6;
        }
    </style>
</head>
<body>

<!-- Temporarily set active="displays" during 2-step direct flow -->
<x-sidebar active="displays" :total-devices="$totalDevices ?? count($devices ?? [])" />

<main class="main">
    <x-header crumb="Govern · Devices" title="Device Onboarding" />

    <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none" style="display: none;">
        @csrf
    </form>

    <div class="content" style="padding: 24px 26px; animation: bdFade 0.3s ease;">
        <div class="position-fixed bottom-0 end-0 p-3" style="z-index: 1100">
            <div id="liveToast" class="toast align-items-center text-white border-0" role="alert" aria-live="assertive" aria-atomic="true">
                <div class="d-flex">
                    <div class="toast-body" id="toastMessage"></div>
                    <button type="button" class="btn-close me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
            </div>
        </div>

        <div style="max-width:920px;margin:0 auto;">
            <!-- STEP INDICATOR HEADER -->
            <div style="display:flex;gap:0;margin-bottom:24px;">
                <!-- Step 1 -->
                <div id="stepTab1" style="flex:1;display:flex;align-items:center;gap:10px;">
                    <span id="stepNum1" style="width:28px;height:28px;flex:none;border-radius:999px;background:#00A651;color:#fff;font-size:12px;font-weight:700;display:flex;align-items:center;justify-content:center;">1</span>
                    <span id="stepTitle1" style="font-size:12.5px;font-weight:700;color:#222;">Scan & pair</span>
                    <span style="flex:1;height:2px;background:#E4E4E4;margin:0 4px;"></span>
                </div>
                <!-- Step 2 -->
                <div id="stepTab2" style="flex:1;display:flex;align-items:center;gap:10px;">
                    <span id="stepNum2" style="width:28px;height:28px;flex:none;border-radius:999px;background:#E4E4E4;color:#797979;font-size:12px;font-weight:700;display:flex;align-items:center;justify-content:center;">2</span>
                    <span id="stepTitle2" style="font-size:12.5px;font-weight:700;color:#797979;">Assign workspace</span>
                    <span style="flex:1;height:2px;background:#E4E4E4;margin:0 4px;"></span>
                </div>
                <!-- Step 3 (Temporarily hidden) -->
                <div id="stepTab3" style="flex:1;display:none;align-items:center;gap:10px;">
                    <span id="stepNum3" style="width:28px;height:28px;flex:none;border-radius:999px;background:#E4E4E4;color:#797979;font-size:12px;font-weight:700;display:flex;align-items:center;justify-content:center;">3</span>
                    <span id="stepTitle3" style="font-size:12.5px;font-weight:700;color:#797979;">Choose content</span>
                    <span style="flex:1;height:2px;background:#E4E4E4;margin:0 4px;"></span>
                </div>
                <!-- Step 4 (Temporarily hidden) -->
                <div id="stepTab4" style="display:none;align-items:center;gap:10px;">
                    <span id="stepNum4" style="width:28px;height:28px;flex:none;border-radius:999px;background:#E4E4E4;color:#797979;font-size:12px;font-weight:700;display:flex;align-items:center;justify-content:center;">4</span>
                    <span id="stepTitle4" style="font-size:12.5px;font-weight:700;color:#797979;">Live</span>
                </div>
            </div>

            <!-- MAIN ONBOARDING CONTAINER -->
            <div style="background:#fff;border:1px solid #E4E4E4;border-radius:24px;padding:44px 52px;display:grid;grid-template-columns:1fr 340px;gap:40px;align-items:center;min-height:440px;box-shadow:0 2px 12px rgba(0,0,0,0.02);">
                
                <!-- LEFT COLUMN: STEPS CONTENT -->
                <div>
                    <!-- STEP 1: Scan & Pair -->
                    <div id="onbStep1" style="animation: bdFade 0.25s ease;">
                        <div style="font-size:12px;font-weight:700;letter-spacing:0.04em;text-transform:uppercase;color:#00A651;margin-bottom:10px;">Step 1 of 2</div>
                        <h2 style="font-size:26px;font-weight:700;color:#222;margin:0 0 12px;line-height:1.2;">Pair a new display</h2>
                        <p style="font-size:14px;color:#5A5A5A;line-height:1.55;margin:0 0 24px;">To register new display, open your companion mobile app or enter the 4-digit pairing code shown on display screen.</p>
                        
                        <div style="display:flex;gap:32px;margin-bottom:28px;align-items:center;">
                            <div>
                                <div style="font-size:11px;color:#797979;font-weight:700;text-transform:uppercase;margin-bottom:4px;">Pairing code</div>
                                <div style="position:relative;">
                                    <input
                                        type="text"
                                        id="pairing_code_input"
                                       
                                        placeholder="Enter code..."
                                       
                                        oninput="document.getElementById('pairing_code_error').style.display='none'; this.style.borderColor='#E4E4E4';"
                                        autocomplete="off">
                                    <div id="pairing_code_error" style="color:#dc3545;font-size:12px;font-weight:600;margin-top:6px;display:none;">Please enter pairing code.</div>
                                </div>
                            </div>
                            <div>
                                <div style="font-size:11px;color:#797979;font-weight:700;text-transform:uppercase;margin-bottom:4px;">Expires in</div>
                                <div id="countdownTimer" style="font-size:22px;font-weight:700;color:#222;">04:58</div>
                            </div>
                        </div>

                        <button type="button" onclick="goToStep(2)" class="onb-btn">Simulate device scan →</button>
                    </div>

                    <!-- STEP 2: Assign Workspace -->
                    <div id="onbStep2" style="display:none;animation: bdFade 0.25s ease;">
                        <div style="font-size:12px;font-weight:700;letter-spacing:0.04em;text-transform:uppercase;color:#00A651;margin-bottom:10px;">Step 2 of 2</div>
                        <h2 style="font-size:26px;font-weight:700;color:#222;margin:0 0 12px;line-height:1.2;">Assign to workspace</h2>
                        <p style="font-size:14px;color:#5A5A5A;line-height:1.55;margin:0 0 20px;"></p>
                        
                        <div style="display:flex;flex-direction:column;gap:14px;margin-bottom:24px;">
                            <div>
                                <label style="display:block;font-size:11px;color:#797979;font-weight:700;text-transform:uppercase;margin-bottom:4px;">Display Name</label>
                                <input type="text" id="onb_name"  class="onb-input" oninput="document.getElementById('err_onb_name').style.display='none'; this.style.borderColor='#E4E4E4';">
                                <div id="err_onb_name" style="color:#dc3545;font-size:12px;font-weight:600;margin-top:4px;display:none;">Please enter a display name.</div>
                            </div>
                            <div>
                                <label style="display:block;font-size:11px;color:#797979;font-weight:700;text-transform:uppercase;margin-bottom:4px;">Site</label>
                                <input type="text" id="onb_site"  class="onb-input" oninput="document.getElementById('err_onb_site').style.display='none'; this.style.borderColor='#E4E4E4';">
                                <div id="err_onb_site" style="color:#dc3545;font-size:12px;font-weight:600;margin-top:4px;display:none;">Please enter the site location.</div>
                            </div>
                            <div>
                                <label style="display:block;font-size:11px;color:#797979;font-weight:700;text-transform:uppercase;margin-bottom:4px;">Department</label>
                                <input type="text" id="onb_dept" class="onb-input" oninput="document.getElementById('err_onb_dept').style.display='none'; this.style.borderColor='#E4E4E4';">
                                <div id="err_onb_dept" style="color:#dc3545;font-size:12px;font-weight:600;margin-top:4px;display:none;">Please enter the department.</div>
                            </div>
                            <div>
                                <label style="display:block;font-size:11px;color:#797979;font-weight:700;text-transform:uppercase;margin-bottom:4px;">Room / Location</label>
                                <input type="text" id="onb_loc"  class="onb-input" style="border:1.5px solid #00A651;background:#F8F9F6;" oninput="document.getElementById('err_onb_loc').style.display='none'; this.style.borderColor='#00A651';">
                                <div id="err_onb_loc" style="color:#dc3545;font-size:12px;font-weight:600;margin-top:4px;display:none;">Please enter the room/location.</div>
                            </div>
                        </div>

                        <button type="button" id="btnFinishOnb" onclick="handlePairingForm(event)" class="onb-btn">Finish onboarding →</button>
                    </div>

                    <!-- STEP 3: Choose Content -->
                    <div id="onbStep3" style="display:none;animation: bdFade 0.25s ease;">
                        <div style="font-size:12px;font-weight:700;letter-spacing:0.04em;text-transform:uppercase;color:#00A651;margin-bottom:10px;">Step 3 of 4</div>
                        <h2 style="font-size:26px;font-weight:700;color:#222;margin:0 0 12px;line-height:1.2;">Choose content</h2>
                        <p style="font-size:14px;color:#5A5A5A;line-height:1.55;margin:0 0 20px;">Pick a schedule or a single layout to play the moment the screen comes online.</p>
                        
                        <div style="display:flex;flex-direction:column;gap:10px;margin-bottom:28px;">
                            <div class="content-option active" onclick="selectContentOption(this, '')">
                                <span style="font-weight:700;color:#222;"></span> <span style="font-weight:400;color:#797979;">— recommended</span>
                            </div>
                            <div class="content-option" onclick="selectContentOption(this, 'Hercules Welcome Loop')">
                                <span style="font-weight:600;color:#222;"></span>
                            </div>
                            <div class="content-option" onclick="selectContentOption(this, 'Q3 Safety Metrics')">
                                <span style="font-weight:600;color:#222;">Q3 Safety Metrics (Power BI)</span>
                            </div>
                        </div>

                        <div style="display:flex;gap:12px;">
                            <button type="button" onclick="goToStep(2)" class="onb-btn-outline">← Back</button>
                            <button type="button" id="btnFinishOnb" onclick="submitRealOnboarding()" class="onb-btn">Finish onboarding →</button>
                        </div>
                    </div>

                    <!-- STEP 4: Display is Live -->
                    <div id="onbStep4" style="display:none;animation: bdFade 0.25s ease;">
                        <div style="font-size:12px;font-weight:700;letter-spacing:0.04em;text-transform:uppercase;color:#00A651;margin-bottom:10px;">Done</div>
                        <h2 style="font-size:26px;font-weight:700;color:#222;margin:0 0 12px;line-height:1.2;">Display is live</h2>
                        <p id="liveSuccessDesc" style="font-size:14px;color:#5A5A5A;line-height:1.6;margin:0 0 26px;">“Lobby Video Wall” is now online in Building A · Lobby, playing the Hercules Lobby Loop. It appears in Displays and inherits Room-level RBAC.</p>
                        
                        <div style="display:flex;gap:12px;">
                            <a href="{{ route('tv') }}" class="onb-btn" style="text-decoration:none;">View on TV client</a>
                            <button type="button" onclick="resetOnboarding()" class="onb-btn-outline">Onboard another</button>
                        </div>
                    </div>
                </div>

                <!-- RIGHT COLUMN: DYNAMIC GRAPHIC FOR EACH STEP -->
                <div style="display:flex;align-items:center;justify-content:center;">
                    <!-- Step 1 Graphic: Stylized QR Box -->
                    <div id="graphicStep1" style="width:260px;height:260px;background:#fff;border:1px solid #E4E4E4;border-radius:20px;padding:22px;position:relative;box-shadow:0 8px 24px rgba(34,34,34,0.06);align-items:center;justify-content:center;">
                        <div style="position:absolute;inset:22px;background-image:radial-gradient(#222 38%,transparent 40%);background-size:13px 13px;border-radius:6px;opacity:0.88;"></div>
                        <div style="position:absolute;top:22px;left:22px;width:52px;height:52px;border:8px solid #222;border-radius:8px;background:#fff;"></div>
                        <div style="position:absolute;top:22px;right:22px;width:52px;height:52px;border:8px solid #222;border-radius:8px;background:#fff;"></div>
                        <div style="position:absolute;bottom:22px;left:22px;width:52px;height:52px;border:8px solid #222;border-radius:8px;background:#fff;"></div>
                        <div style="position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);width:46px;height:46px;border-radius:10px;background:#00A651;display:flex;align-items:center;justify-content:center;color:#fff;font-size:20px;font-weight:700;box-shadow:0 2px 8px rgba(0,166,81,0.3);">B</div>
                    </div>

                    <!-- Step 2, 3, 4 Graphic: Soft Green Checkmark Badge -->
                    <div id="graphicCheck" style="display:none;width:210px;height:210px;border-radius:999px;background:#CCEDDC;align-items:center;justify-content:center;animation: bdFade 0.3s ease;">
                        <span style="width:126px;height:126px;border-radius:999px;background:#00A651;display:flex;align-items:center;justify-content:center;box-shadow:0 8px 20px rgba(0,166,81,0.25);">
                            <i class="fas fa-check" style="font-size:52px;color:#fff;"></i>
                        </span>
                    </div>
                </div>

            </div>
        </div>
    </div>
</main>

<script>
    let timerSecs = 298; // 04:58
    setInterval(() => {
        if (timerSecs > 0) {
            timerSecs--;
            const mins = String(Math.floor(timerSecs / 60)).padStart(2, '0');
            const secs = String(timerSecs % 60).padStart(2, '0');
            document.getElementById('countdownTimer').textContent = `${mins}:${secs}`;
        }
    }, 1000);

    function selectContentOption(el, title) {
        document.querySelectorAll('.content-option').forEach(opt => opt.classList.remove('active'));
        el.classList.add('active');
    }

    function goToStep(step) {
        if (step === 2) {
            const codeInput = document.getElementById('pairing_code_input');
            const codeVal = codeInput ? codeInput.value.trim() : '';
            if (!codeVal) {
                if (codeInput) {
                    codeInput.style.borderColor = '#dc3545';
                    codeInput.focus();
                }
                const errEl = document.getElementById('pairing_code_error');
                if (errEl) errEl.style.display = 'block';
                return;
            } else {
                if (codeInput) codeInput.style.borderColor = '#E4E4E4';
                const errEl = document.getElementById('pairing_code_error');
                if (errEl) errEl.style.display = 'none';
            }
        }

        for (let i = 1; i <= 4; i++) {
            const stepEl = document.getElementById('onbStep' + i);
            if (stepEl) stepEl.style.display = (i === step) ? 'block' : 'none';

            const numEl = document.getElementById('stepNum' + i);
            const titleEl = document.getElementById('stepTitle' + i);
            if (i < step) {
                numEl.style.background = '#00A651';
                numEl.style.color = '#fff';
                numEl.innerHTML = '<i class="fas fa-check" style="font-size:11px;"></i>';
                titleEl.style.color = '#008943';
            } else if (i === step) {
                numEl.style.background = '#00A651';
                numEl.style.color = '#fff';
                numEl.textContent = i;
                titleEl.style.color = '#222';
            } else {
                numEl.style.background = '#E4E4E4';
                numEl.style.color = '#797979';
                numEl.textContent = i;
                titleEl.style.color = '#797979';
            }
        }

        const g1 = document.getElementById('graphicStep1');
        const gCheck = document.getElementById('graphicCheck');
        if (g1) g1.style.display = 'none'; // currently hide scanner as requested
        if (step === 1) {
            if (gCheck) gCheck.style.display = 'none';
        } else {
            if (gCheck) gCheck.style.display = 'flex';
        }
    }

    async function handlePairingForm(event) {
        if (event && typeof event.preventDefault === 'function') {
            event.preventDefault();
        }
        const btn = document.getElementById('btnFinishOnb');
        const originalText = btn.textContent;
        btn.disabled = true;
        btn.textContent = 'Pairing...';

        const code = document.getElementById('pairing_code_input') ? document.getElementById('pairing_code_input').value.trim() : '';
        if (!code) {
            goToStep(1);
            if (document.getElementById('pairing_code_input')) {
                document.getElementById('pairing_code_input').style.borderColor = '#dc3545';
                document.getElementById('pairing_code_input').focus();
            }
            const errEl = document.getElementById('pairing_code_error');
            if (errEl) errEl.style.display = 'block';
            btn.disabled = false;
            btn.textContent = originalText;
            return;
        }
        const nameEl = document.getElementById('onb_name');
        const siteEl = document.getElementById('onb_site');
        const deptEl = document.getElementById('onb_dept');
        const locEl = document.getElementById('onb_loc');

        const name = nameEl ? nameEl.value.trim() : '';
        const site = siteEl ? siteEl.value.trim() : '';
        const dept = deptEl ? deptEl.value.trim() : '';
        const loc = locEl ? locEl.value.trim() : '';

        let hasErr = false;
        if (!name && nameEl) {
            nameEl.style.borderColor = '#dc3545';
            document.getElementById('err_onb_name').style.display = 'block';
            if (!hasErr) nameEl.focus();
            hasErr = true;
        }
        if (!site && siteEl) {
            siteEl.style.borderColor = '#dc3545';
            document.getElementById('err_onb_site').style.display = 'block';
            if (!hasErr) siteEl.focus();
            hasErr = true;
        }
        if (!dept && deptEl) {
            deptEl.style.borderColor = '#dc3545';
            document.getElementById('err_onb_dept').style.display = 'block';
            if (!hasErr) deptEl.focus();
            hasErr = true;
        }
        if (!loc && locEl) {
            locEl.style.borderColor = '#dc3545';
            document.getElementById('err_onb_loc').style.display = 'block';
            if (!hasErr) locEl.focus();
            hasErr = true;
        }
        if (hasErr) {
            btn.disabled = false;
            btn.textContent = originalText;
            return;
        }

        const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
        const formData = new FormData();
        formData.append('pairing_code', code);
        formData.append('name', name);
        formData.append('site', site);
        formData.append('department', dept);
        formData.append('location', loc);

        try {
            const response = await fetch("{{ route('devices.pair') }}", {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrfToken },
                body: formData
            });
            const data = await response.json();

            if (response.ok) {
                showToast('✅ Display paired successfully!', 'success');
                setTimeout(() => {
                    window.location.href = "{{ route('display') }}";
                }, 800);
            } else {
                showToast('❌ ' + (data.message || 'Failed to register pairing details.'), 'danger');
                if (document.getElementById('pairing_code_input')) {
                    document.getElementById('pairing_code_input').style.borderColor = '#dc3545';
                    const errEl = document.getElementById('pairing_code_error');
                    if (errEl) {
                        errEl.textContent = data.message || 'Invalid pairing code.';
                        errEl.style.display = 'block';
                    }
                }
                btn.disabled = false;
                btn.textContent = originalText;
            }
        } catch (error) {
            showToast('❌ Connection exception encountered.', 'danger');
            btn.disabled = false;
            btn.textContent = originalText;
        }
    }

    function submitRealOnboarding(event) {
        return handlePairingForm(event);
    }

    function resetOnboarding() {
        if (document.getElementById('onb_name')) {
            document.getElementById('onb_name').value = 'Conference Room ' + Math.floor(Math.random() * 90 + 10);
        }
        if (document.getElementById('onb_loc')) {
            document.getElementById('onb_loc').value = 'Building B · Level 2';
        }
        if (document.getElementById('pairing_code_input')) {
            document.getElementById('pairing_code_input').value = '';
        }
        goToStep(1);
    }

    function showToast(message, type = 'success') {
        const toastEl = document.getElementById('liveToast');
        const toastBody = document.getElementById('toastMessage');
        toastBody.textContent = message;
        toastEl.className = `toast align-items-center text-white border-0 bg-${type === 'success' ? 'success' : 'danger'}`;
        const toast = new bootstrap.Toast(toastEl, { delay: 4000 });
        toast.show();
    }
</script>
</body>
</html>
