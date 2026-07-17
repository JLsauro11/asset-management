<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Login | RS8 Asset Management</title>

    <link rel="preconnect" href="https://fonts.gstatic.com">
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/css/bootstrap.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/vendors/bootstrap-icons/bootstrap-icons.css') }}">
    <link rel="shortcut icon" href="{{ asset('assets/images/rs8-logo.png') }}" type="image/png">

    <style>
        :root { --rs8-red: #ed1c24; --rs8-dark: #101114; }
        * { box-sizing: border-box; }
        body {
            min-height: 100vh;
            margin: 0;
            font-family: 'Nunito', sans-serif;
            background:
                radial-gradient(circle at 15% 20%, rgba(237, 28, 36, .16), transparent 28%),
                radial-gradient(circle at 85% 80%, rgba(237, 28, 36, .10), transparent 30%),
                #f4f6f9;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }
        .login-shell {
            width: 100%;
            max-width: 980px;
            min-height: 560px;
            display: grid;
            grid-template-columns: 1.05fr .95fr;
            background: #fff;
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 24px 70px rgba(20, 24, 33, .14);
        }
        .brand-panel {
            position: relative;
            padding: 58px;
            background: linear-gradient(145deg, #090a0c 0%, #191b20 100%);
            color: #fff;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            overflow: hidden;
        }
        .brand-panel::after {
            content: '';
            position: absolute;
            width: 330px;
            height: 330px;
            border: 70px solid rgba(237, 28, 36, .14);
            border-radius: 50%;
            right: -160px;
            bottom: -140px;
        }
        .brand-logo { width: 145px; height: auto; position: relative; z-index: 1; }
        .brand-copy { position: relative; z-index: 1; }
        .brand-copy h1 { font-size: 38px; font-weight: 800; line-height: 1.12; margin-bottom: 18px; }
        .brand-copy h1 span { color: var(--rs8-red); }
        .brand-copy p { color: #c5c8cf; max-width: 420px; font-size: 16px; line-height: 1.7; }
        .brand-footer { color: #777c86; font-size: 13px; position: relative; z-index: 1; }
        .form-panel { padding: 58px 54px; display: flex; flex-direction: column; justify-content: center; }
        .form-panel h2 { font-weight: 800; color: #17191e; margin-bottom: 8px; }
        .form-panel .subtitle { color: #7b808a; margin-bottom: 32px; }
        .form-label { font-weight: 700; color: #343740; }
        .input-group-text { background: #f7f8fa; border-right: 0; color: #8a8f99; }
        .form-control { min-height: 50px; border-left: 0; background: #f7f8fa; }
        .form-control:focus { border-color: #dee2e6; box-shadow: none; background: #fff; }
        .input-group:focus-within .input-group-text,
        .input-group:focus-within .form-control { border-color: rgba(237, 28, 36, .55); }
        .btn-login {
            min-height: 50px;
            border: 0;
            border-radius: 10px;
            background: var(--rs8-red);
            color: #fff;
            font-weight: 800;
            letter-spacing: .2px;
            transition: .2s ease;
        }
        .btn-login:hover { background: #cf1119; color: #fff; transform: translateY(-1px); }
        .password-toggle { cursor: pointer; border-left: 0; background: #f7f8fa; }
        .alert { border: 0; border-radius: 10px; }
        @media (max-width: 800px) {
            .login-shell { grid-template-columns: 1fr; max-width: 500px; }
            .brand-panel { min-height: 230px; padding: 34px; }
            .brand-copy h1 { font-size: 28px; margin-top: 28px; }
            .brand-copy p, .brand-footer { display: none; }
            .form-panel { padding: 40px 30px; }
        }
    </style>
</head>
<body>
<div class="login-shell">
    <section class="brand-panel">
        <img src="{{ asset('assets/images/rs8-logo.png') }}" class="brand-logo" alt="RS8 Logo">
        <div class="brand-copy">
            <h1>RS8 Asset<br><span>Management System</span></h1>
            <p>Securely manage company assets, employees, branches, departments, positions, and inventory records in one place.</p>
        </div>
        <div class="brand-footer">RS8 Moto Corp. &copy; {{ date('Y') }}</div>
    </section>

    <section class="form-panel">
        <h2>Welcome back</h2>
        <p class="subtitle">Sign in to continue to your dashboard.</p>

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.submit') }}">
            @csrf

            <div class="mb-3">
                <label for="email" class="form-label">Email Address</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                    <input type="email" id="email" name="email"
                           class="form-control @error('email') is-invalid @enderror"
                           value="{{ old('email') }}" placeholder="Enter your email" required autofocus>
                </div>
            </div>

            <div class="mb-3">
                <label for="password" class="form-label">Password</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                    <input type="password" id="password" name="password" class="form-control"
                           placeholder="Enter your password" required>
                    <button type="button" class="input-group-text password-toggle" id="togglePassword" aria-label="Show password">
                        <i class="bi bi-eye" id="passwordIcon"></i>
                    </button>
                </div>
            </div>

            <div class="form-check mb-4">
                <input class="form-check-input" type="checkbox" name="remember" id="remember" value="1">
                <label class="form-check-label" for="remember">Remember me</label>
            </div>

            <button type="submit" class="btn btn-login w-100">
                <i class="bi bi-box-arrow-in-right me-2"></i>Sign In
            </button>
        </form>
    </section>
</div>

<script>
    document.getElementById('togglePassword').addEventListener('click', function () {
        const input = document.getElementById('password');
        const icon = document.getElementById('passwordIcon');
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        icon.className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
    });
</script>
</body>
</html>
