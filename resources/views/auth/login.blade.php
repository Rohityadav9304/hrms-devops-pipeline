<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — HR Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #0f172a 0%, #1e1b4b 50%, #0f172a 100%);
            min-height: 100vh;
            display: flex; align-items: center; justify-content: center;
            padding: 20px;
        }

        .login-card {
            background: #fff;
            border-radius: 24px;
            padding: 48px 40px;
            width: 100%; max-width: 420px;
            box-shadow: 0 24px 64px rgba(0,0,0,0.4);
        }

        .login-logo {
            width: 56px; height: 56px;
            background: #6366f1;
            border-radius: 16px;
            display: flex; align-items: center; justify-content: center;
            font-size: 26px; color: #fff;
            margin: 0 auto 20px;
        }

        .login-title {
            font-size: 22px; font-weight: 700;
            color: #1e293b; text-align: center; margin-bottom: 4px;
        }
        .login-subtitle {
            font-size: 14px; color: #94a3b8;
            text-align: center; margin-bottom: 32px;
        }

        .form-label { font-size: 13px; font-weight: 500; color: #374151; margin-bottom: 6px; }

        .input-wrap { position: relative; }
        .input-wrap i {
            position: absolute; left: 14px; top: 50%;
            transform: translateY(-50%);
            color: #94a3b8; font-size: 16px; pointer-events: none;
        }
        .input-wrap .form-control {
            padding-left: 42px;
            border: 1.5px solid #e2e8f0; border-radius: 12px;
            padding-top: 12px; padding-bottom: 12px;
            font-size: 14px; color: #1e293b;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        .input-wrap .form-control:focus {
            border-color: #6366f1;
            box-shadow: 0 0 0 3px rgba(99,102,241,0.12);
            outline: none;
        }
        .input-wrap .form-control.is-invalid { border-color: #f43f5e; }
        .invalid-feedback { font-size: 12px; color: #f43f5e; margin-top: 4px; }

        .btn-login {
            width: 100%;
            background: #6366f1; color: #fff; border: none;
            padding: 13px; border-radius: 12px;
            font-size: 15px; font-weight: 600;
            cursor: pointer;
            transition: background 0.2s, transform 0.15s, box-shadow 0.2s;
            box-shadow: 0 4px 14px rgba(99,102,241,0.35);
            margin-top: 8px;
        }
        .btn-login:hover {
            background: #4f46e5;
            transform: translateY(-1px);
            box-shadow: 0 6px 20px rgba(99,102,241,0.45);
        }

        .remember-row {
            display: flex; align-items: center; justify-content: space-between;
            margin-bottom: 20px;
        }
        .remember-row label { font-size: 13px; color: #64748b; cursor: pointer; }
        .form-check-input:checked { background-color: #6366f1; border-color: #6366f1; }

        .alert-error {
            background: #fff1f2; color: #9f1239;
            border-radius: 12px; padding: 12px 16px;
            font-size: 13px; margin-bottom: 20px;
            display: flex; align-items: center; gap: 8px;
        }
        .alert-success {
            background: #ecfdf5; color: #065f46;
            border-radius: 12px; padding: 12px 16px;
            font-size: 13px; margin-bottom: 20px;
            display: flex; align-items: center; gap: 8px;
        }

        .demo-hint {
            margin-top: 24px; padding: 14px 16px;
            background: #f8fafc; border-radius: 12px;
            font-size: 12px; color: #64748b;
        }
        .demo-hint strong { color: #1e293b; }
    </style>
</head>
<body>
    <div class="login-card">
        <div class="login-logo"><i class="bi bi-people-fill"></i></div>
        <div class="login-title">HR Dashboard</div>
        <div class="login-subtitle">Sign in to your account</div>

        {{-- Flash messages --}}
        @if(session('success'))
            <div class="alert-success">
                <i class="bi bi-check-circle-fill"></i> {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div class="alert-error">
                <i class="bi bi-exclamation-circle-fill"></i> {{ session('error') }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.post') }}">
            @csrf

            {{-- Email --}}
            <div class="mb-3">
                <label for="email" class="form-label">Email Address</label>
                <div class="input-wrap">
                    <i class="bi bi-envelope"></i>
                    <input type="email" id="email" name="email"
                           class="form-control @error('email') is-invalid @enderror"
                           value="{{ old('email') }}"
                           placeholder="you@company.com"
                           autocomplete="email" autofocus>
                </div>
                @error('email')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
            </div>

            {{-- Password --}}
            <div class="mb-3">
                <label for="password" class="form-label">Password</label>
                <div class="input-wrap">
                    <i class="bi bi-lock"></i>
                    <input type="password" id="password" name="password"
                           class="form-control @error('password') is-invalid @enderror"
                           placeholder="••••••••"
                           autocomplete="current-password">
                </div>
                @error('password')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror
            </div>

            {{-- Remember Me --}}
            <div class="remember-row">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="remember" name="remember"
                           {{ old('remember') ? 'checked' : '' }}>
                    <label class="form-check-label" for="remember">Remember me</label>
                </div>
            </div>

            <button type="submit" class="btn-login">
                <i class="bi bi-box-arrow-in-right me-2"></i>Sign In
            </button>
        </form>

        {{-- Demo credentials hint --}}
        <div class="demo-hint">
            <strong>Demo credentials:</strong><br>
            Admin — <strong>admin@hr.com</strong> / <strong>password</strong>
        </div>
    </div>
</body>
</html>
