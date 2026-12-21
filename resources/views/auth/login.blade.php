<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <title>PMP APP — PPM &amp; Contract Manager | Elite Tech Precision Ltd</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/twitter-bootstrap/5.3.3/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-icons/1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@500;600;700&family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <style>
        :root {
            --navy:#0B2545;
            --steel:#13315C;
            --steel-light:#2E4C7A;
            --orange:#FF6B35;
            --orange-dim:#FFE4D6;
            --paper:#F3F5F8;
            --card:#FFFFFF;
            --line:#E2E7EF;
            --ink:#0B2545;
            --ink-soft:#5B6B85;
            --danger:#C0392B;
            --danger-bg:#FCE7E4;
            --success:#1E8E5A;
            --mono:'JetBrains Mono', monospace;
            --disp:'Barlow Condensed', sans-serif;
            --body:'Inter', sans-serif;
        }
        * { box-sizing: border-box; }
        body {
            margin:0;
            font-family:var(--body);
            background: url('/images/background.jpg') no-repeat center center fixed;
            background-size: cover;
            position: relative;
            color:var(--ink);
            min-height:100vh;
            display:flex;
            align-items:center;
            justify-content:center;
            padding:20px;
        }
        body::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(11, 37, 69, 0.9), rgba(255, 107, 53, 0.25));
            z-index: -1;
        }
        .login-card {
            width:min(430px,100%);
            background:#fff;
            border-radius:18px;
            padding:34px;
            box-shadow:0 24px 70px rgba(0,0,0,.25);
        }
        .login-logo {
            display:flex;
            align-items:center;
            gap:12px;
            margin-bottom:24px;
        }
        .brand-mark {
            width:44px;
            height:44px;
            background:var(--orange);
            border-radius:6px;
            display:flex;
            align-items:center;
            justify-content:center;
            font-family:var(--disp);
            font-weight:700;
            color:var(--navy);
            font-size:21px;
        }
        .login-title {
            font-family:var(--disp);
            font-size:29px;
            font-weight:700;
            color:var(--navy);
        }
        .login-sub {
            font-size:12px;
            color:var(--ink-soft);
            margin-top:-4px;
        }
        .form-label {
            font-size:12px;
            font-weight:600;
            color:var(--ink-soft);
        }
        .form-control {
            padding:11px 12px;
            border-radius:9px;
            border:1px solid var(--line);
        }
        .form-control:focus {
            border-color: rgba(255, 107, 53, 0.7);
            box-shadow: 0 0 0 0.2rem rgba(255, 107, 53, 0.15);
        }
        .password-wrapper {
            position: relative;
        }
        .password-toggle {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--ink-soft);
            cursor: pointer;
            padding: 0;
            font-size: 16px;
        }
        .password-toggle:hover {
            color: var(--ink);
        }
        .btn-ef-primary {
            background:var(--orange);
            border:none;
            color:#1a1300;
            font-weight:600;
            font-size:13px;
            padding:8px 16px;
            border-radius:8px;
            width:100%;
            padding:0.9rem 1rem;
        }
        .btn-ef-primary:hover {
            background:#ff5b1f;
            color:#1a1300;
        }
        .login-error {
            display:none;
            font-size:12px;
            color:var(--danger);
            background:var(--danger-bg);
            padding:9px 11px;
            border-radius:8px;
            margin-bottom:12px;
        }
        .demo-note {
            font-size:11px;
            color:var(--ink-soft);
            text-align:center;
            margin-top:14px;
        }
        .field-wrap { margin-bottom: 1rem; }
        .remember-row {
            display:flex;
            justify-content:space-between;
            align-items:center;
            margin: 16px 0 22px;
            gap:12px;
            font-size:12px;
        }
        .form-check-label {
            color:var(--ink-soft);
        }
        .muted-link {
            color:var(--steel);
            text-decoration:none;
        }
        .muted-link:hover { text-decoration:underline; }
    </style>
</head>
<body>
    <div class="login-card">
        <div class="login-logo">
            <img src="{{ asset('images/elite-logo.png') }}" alt="Elite Tech Precision Limited" style="max-height:54px;width:auto;">
        </div>

        @if ($errors->any())
            <div class="login-error" style="display:block;">
                @foreach ($errors->all() as $error)
                    {{ $error }}
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('login') }}">
            @csrf
            <div class="field-wrap">
                <label class="form-label" for="email">Email address</label>
                <input class="form-control" id="email" type="email" name="email" value="Info@elitedoors.ie" required autocomplete="username" autofocus>
            </div>

            <div class="field-wrap">
                <label class="form-label" for="password">Password</label>
                <div class="password-wrapper">
                    <input class="form-control" id="password" type="password" name="password" value="awais@8080" required autocomplete="current-password">
                    <button class="password-toggle" type="button" id="togglePassword">
                        <i class="bi bi-eye" id="toggleIcon"></i>
                    </button>
                </div>
            </div>

            <div class="remember-row">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="remember_me" name="remember">
                    <label class="form-check-label" for="remember_me">Remember me</label>
                </div>
                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}" class="muted-link">Forgot password?</a>
                @endif
            </div>

            <div class="field-wrap" style="background:#f8fafc;border:1px solid var(--line);border-radius:10px;padding:12px;">
                <label class="form-label mb-1 d-flex justify-content-between align-items-center" for="captchaInput">
                    <span><i class="bi bi-shield-lock-fill text-primary me-1"></i>Quick Security Check</span>
                    <button type="button" id="refreshCaptcha" class="btn btn-link btn-sm p-0 text-decoration-none" title="New question">
                        <i class="bi bi-arrow-clockwise"></i> New
                    </button>
                </label>
                <div class="d-flex align-items-center gap-2">
                    <span id="captchaQuestion" class="fw-bold mono px-3 py-2 rounded" style="background:#0B2545;color:#fff;font-size:15px;letter-spacing:1px;"></span>
                    <span class="fw-bold">=</span>
                    <input type="number" id="captchaInput" class="form-control" style="max-width:95px;" placeholder="?" required>
                </div>
                <div id="captchaError" class="text-danger small mt-1 d-none">Incorrect answer, please try again.</div>
            </div>

            <button class="btn btn-ef-primary" type="submit"><i class="bi bi-box-arrow-in-right me-1"></i> Sign in</button>
        </form>

        <!-- <div class="demo-note">Info@elitedoors.ie / awais@8080</div> -->
    </div>

    <script>
        let captchaAnswer = 0;
        function generateCaptcha() {
            const a = Math.floor(Math.random() * 9) + 1;
            const b = Math.floor(Math.random() * 9) + 1;
            captchaAnswer = a + b;
            document.getElementById('captchaQuestion').textContent = `${a} + ${b}`;
            document.getElementById('captchaInput').value = '';
            document.getElementById('captchaError').classList.add('d-none');
        }
        generateCaptcha();
        document.getElementById('refreshCaptcha').addEventListener('click', generateCaptcha);
        document.querySelector('form[action="{{ route('login') }}"]').addEventListener('submit', function(e) {
            const val = parseInt(document.getElementById('captchaInput').value, 10);
            if (val !== captchaAnswer) {
                e.preventDefault();
                document.getElementById('captchaError').classList.remove('d-none');
                generateCaptcha();
            }
        });

        document.getElementById('togglePassword').addEventListener('click', function() {
            const passwordInput = document.getElementById('password');
            const toggleIcon = document.getElementById('toggleIcon');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleIcon.classList.remove('bi-eye');
                toggleIcon.classList.add('bi-eye-slash');
            } else {
                passwordInput.type = 'password';
                toggleIcon.classList.remove('bi-eye-slash');
                toggleIcon.classList.add('bi-eye');
            }
        });
    </script>
</body>
</html>
