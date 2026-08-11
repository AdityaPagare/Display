{{-- resources/views/password-rotated.blade.php --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Password Rotated — Bio Display</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="biorad-rotate-body">
    <div class="biorad-rotate-wrapper">
        <div class="biorad-rotate-card">
            <div class="biorad-rotate-icon-badge">
                <i class="fas fa-shield-halved"></i>
            </div>

            <div class="biorad-accent-bar"></div>

            <h1 class="biorad-rotate-title">Your password has been secured</h1>
            <p class="biorad-rotate-subtitle">
                The temporary password used to set up your account has been permanently replaced.
                Save the new password below — <strong>it will not be shown again.</strong>
            </p>

            <div class="biorad-rotate-password-box">
                <span class="biorad-rotate-password-label">NEW PASSWORD</span>
                <div class="biorad-rotate-password-row">
                    <code id="newPasswordText" class="biorad-rotate-password-text">{{ $newPassword }}</code>
                    <button type="button" class="biorad-rotate-copy-btn" onclick="copyPassword()">
                        <i class="far fa-copy"></i>
                        <span id="copyBtnLabel">Copy</span>
                    </button>
                </div>
            </div>

            <div class="biorad-rotate-warning">
                <i class="fas fa-triangle-exclamation"></i>
                <span>Store this somewhere safe — a password manager, not a sticky note.</span>
            </div>

            <button class="biorad-submit-btn biorad-rotate-continue-btn" onclick="window.location.href='{{ route('display') }}'">
                I've saved my password — Continue to Displays
            </button>

            <div class="biorad-rotate-countdown">
                <div class="biorad-rotate-progress-track">
                    <div class="biorad-rotate-progress-fill" id="progressFill"></div>
                </div>
                <span id="countdownText">Redirecting automatically in 120s</span>
            </div>
        </div>
    </div>

    <script>
        function copyPassword() {
            const text = document.getElementById('newPasswordText').textContent;
            navigator.clipboard.writeText(text).then(() => {
                const label = document.getElementById('copyBtnLabel');
                label.textContent = 'Copied!';
                setTimeout(() => { label.textContent = 'Copy'; }, 2000);
            });
        }

        let seconds = 120;
        const totalSeconds = 120;
        const countdownText = document.getElementById('countdownText');
        const progressFill = document.getElementById('progressFill');

        const interval = setInterval(() => {
            seconds--;
            countdownText.textContent = `Redirecting automatically in ${seconds}s`;
            progressFill.style.width = `${(seconds / totalSeconds) * 100}%`;
            if (seconds <= 0) {
                clearInterval(interval);
                window.location.href = "{{ route('pair') }}";
            }
        }, 1000);
    </script>
</body>
</html>