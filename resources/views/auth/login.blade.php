<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#071426">
    <title>{{ __('Sign In') }} - {{ config('app.name', 'MINJU ISP BILLING') }}</title>
    <style>
        :root{color-scheme:dark;font-family:Inter,"Segoe UI",Arial,sans-serif;font-synthesis:none;text-rendering:optimizeLegibility;-webkit-font-smoothing:antialiased;--muted:#9aabc1;--line:rgba(174,199,230,.15);--cyan:#48d8ef;--blue:#5688ff}
        *{box-sizing:border-box}body{margin:0;min-height:100vh;color:#f5f8ff;background:radial-gradient(ellipse at 15% 15%,rgba(22,113,177,.2),transparent 38%),radial-gradient(ellipse at 85% 85%,rgba(69,75,181,.2),transparent 40%),#071426}
        body:before{position:fixed;inset:0;z-index:-1;background-image:linear-gradient(rgba(148,184,219,.035) 1px,transparent 1px),linear-gradient(90deg,rgba(148,184,219,.035) 1px,transparent 1px);background-size:48px 48px;content:"";mask-image:linear-gradient(to bottom,black,transparent 90%)}
        button,input{font:inherit}.page{display:grid;min-height:100vh;grid-template-columns:minmax(0,1fr) minmax(390px,.82fr);max-width:1440px;margin:auto;padding:34px clamp(22px,6vw,90px);align-items:center;gap:clamp(44px,8vw,130px)}
        .intro{max-width:590px}.brand{display:flex;align-items:center;gap:13px;margin-bottom:clamp(55px,12vh,130px)}.brand-mark{display:grid;width:48px;height:48px;place-items:center;border:1px solid rgba(72,216,239,.35);border-radius:15px;background:linear-gradient(145deg,rgba(72,216,239,.18),rgba(86,136,255,.1));color:var(--cyan);box-shadow:0 8px 32px rgba(17,154,190,.12)}.brand-mark svg{width:25px;height:25px}.brand-name{font-size:14px;font-weight:750;letter-spacing:.12em}.brand-caption{margin-top:4px;color:var(--muted);font-size:11px;letter-spacing:.08em;text-transform:uppercase}
        .eyebrow{display:flex;align-items:center;gap:9px;color:#70d8e7;font-size:11px;font-weight:700;letter-spacing:.16em;text-transform:uppercase}.eyebrow:before{width:23px;height:1px;background:currentColor;content:""}.intro h1{max-width:560px;margin:20px 0 18px;font-size:clamp(38px,5.4vw,68px);line-height:1.06;letter-spacing:-.055em}.intro h1 span{color:var(--cyan)}.intro-copy{max-width:440px;margin:0;color:#a3b3c8;font-size:16px;line-height:1.8}.feature{display:flex;align-items:center;gap:11px;margin-top:36px;color:#c4d3e5;font-size:13px}.feature-dot{display:grid;width:27px;height:27px;place-items:center;border:1px solid rgba(72,216,239,.25);border-radius:50%;color:var(--cyan)}.feature svg{width:14px;height:14px}
        .login-card{position:relative;width:100%;max-width:450px;justify-self:end;padding:clamp(27px,4vw,42px);overflow:hidden;border:1px solid var(--line);border-radius:25px;background:linear-gradient(150deg,rgba(19,38,62,.96),rgba(12,27,47,.96));box-shadow:0 28px 90px rgba(0,0,0,.35),inset 0 1px rgba(255,255,255,.04);animation:appear .48s ease-out both}.login-card:before{position:absolute;top:0;left:12%;right:12%;height:1px;background:linear-gradient(90deg,transparent,var(--cyan),#8292ff,transparent);content:""}.card-heading{margin-bottom:30px}.card-heading h2{margin:0;font-size:25px;letter-spacing:-.035em}.card-heading p{margin:8px 0 0;color:var(--muted);font-size:13px;line-height:1.6}.field{margin-top:20px}.field-label{display:block;margin-bottom:9px;color:#dbe5f3;font-size:12px;font-weight:650}.input-wrap{position:relative}.input-icon{position:absolute;top:50%;left:15px;width:18px;height:18px;transform:translateY(-50%);color:#8194ad;pointer-events:none}.input-icon svg{width:100%;height:100%}.input{width:100%;height:51px;padding:0 45px;border:1px solid rgba(166,191,222,.17);border-radius:12px;outline:0;background:rgba(4,15,29,.62);color:#f5f8ff;font-size:13px;transition:border-color .16s,box-shadow .16s,background .16s}.input::placeholder{color:#71829a}.input:hover{border-color:rgba(166,191,222,.32)}.input:focus{border-color:#4dc9e3;background:#08182b;box-shadow:0 0 0 3px rgba(49,188,218,.12)}.password-toggle{position:absolute;top:0;right:4px;display:grid;width:43px;height:51px;place-items:center;border:0;background:transparent;color:#899bb2;cursor:pointer}.password-toggle:hover{color:#e7f8ff}.password-toggle svg{width:18px;height:18px}.remember{display:flex;align-items:center;gap:10px;margin:20px 0 23px;color:#b9c8db;font-size:12px;cursor:pointer}.remember input{width:16px;height:16px;margin:0;accent-color:#38cbe2}.submit{display:flex;width:100%;height:51px;align-items:center;justify-content:center;gap:10px;border:1px solid rgba(116,231,246,.3);border-radius:12px;background:linear-gradient(105deg,#13a8c9,#2874df 72%,#526ce4);color:white;font-size:13px;font-weight:700;box-shadow:0 10px 25px rgba(26,132,201,.2);cursor:pointer;transition:filter .16s,transform .16s}.submit:hover{filter:brightness(1.1);transform:translateY(-1px)}.submit:focus-visible,.password-toggle:focus-visible,.portal:focus-visible{outline:3px solid rgba(89,218,240,.65);outline-offset:3px}.submit:disabled{opacity:.72;cursor:wait;transform:none}.submit svg{width:17px;height:17px}.spinner{display:none;width:17px;height:17px;border:2px solid rgba(255,255,255,.4);border-top-color:white;border-radius:50%;animation:spin .7s linear infinite}.submit[aria-busy=true] .spinner{display:block}.submit[aria-busy=true] .arrow{display:none}.portal{display:flex;justify-content:center;margin-top:19px;color:#b4c8df;font-size:12px;text-decoration:none}.portal:hover{color:var(--cyan)}.card-foot{display:flex;align-items:center;justify-content:center;gap:7px;margin-top:28px;padding-top:19px;border-top:1px solid rgba(166,191,222,.1);color:#8294ac;font-size:10px}.card-foot svg{width:13px;height:13px;color:#6bc9da}.copyright{margin-top:23px;color:#7689a3;text-align:center;font-size:10px}
        .toast-stack{position:fixed;top:20px;right:20px;z-index:20;display:grid;width:min(390px,calc(100vw - 32px));gap:10px}.toast{display:grid;grid-template-columns:21px 1fr 25px;align-items:start;gap:11px;padding:14px 14px;border:1px solid rgba(255,255,255,.12);border-radius:13px;background:#102138;box-shadow:0 15px 40px rgba(0,0,0,.32);animation:toast-in .22s ease-out both}.toast.success{border-color:rgba(52,211,153,.28)}.toast.error{border-color:rgba(251,113,133,.32)}.toast.warning{border-color:rgba(251,191,36,.3)}.toast-icon{width:19px;height:19px}.success .toast-icon{color:#42d9a0}.error .toast-icon{color:#ff8193}.warning .toast-icon{color:#ffd166}.toast-message{padding-top:1px;color:#e9f0fa;font-size:12px;line-height:1.55;overflow-wrap:anywhere}.toast-close{display:grid;width:25px;height:25px;place-items:center;border:0;border-radius:7px;background:transparent;color:#96a8bd;cursor:pointer}.toast-close:hover{background:rgba(255,255,255,.08);color:white}.toast-close svg{width:15px;height:15px}.toast.leaving{animation:toast-out .18s ease-in both}
        @keyframes spin{to{transform:rotate(360deg)}}@keyframes appear{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:translateY(0)}}@keyframes toast-in{from{opacity:0;transform:translate(12px,-5px)}to{opacity:1;transform:translate(0,0)}}@keyframes toast-out{to{opacity:0;transform:translate(10px,-4px)}}
        @media(max-width:850px){.page{grid-template-columns:1fr;max-width:540px;gap:30px;padding-top:35px;padding-bottom:30px}.intro{display:none}.login-card{justify-self:center}.copyright{margin-top:18px}}@media(max-width:480px){.page{padding:18px 15px}.login-card{padding:27px 22px;border-radius:21px}.toast-stack{top:12px;right:12px;width:calc(100vw - 24px)}}@media(prefers-reduced-motion:reduce){*,*:before,*:after{scroll-behavior:auto!important;animation-duration:.01ms!important;animation-iteration-count:1!important;transition-duration:.01ms!important}}
    </style>
</head>
<body>
    <div class="toast-stack" id="toastStack" aria-live="polite" aria-atomic="false">
        @if(session('success'))<div class="toast success" role="status"><svg class="toast-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m5 12 4 4L19 6"/><circle cx="12" cy="12" r="9"/></svg><div class="toast-message">{{ session('success') }}</div><button class="toast-close" type="button" aria-label="Dismiss"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m18 6-12 12M6 6l12 12"/></svg></button></div>@endif
        @if(session('error'))<div class="toast error" role="alert"><svg class="toast-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M12 8v5m0 3h.01"/></svg><div class="toast-message">{{ session('error') }}</div><button class="toast-close" type="button" aria-label="Dismiss"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m18 6-12 12M6 6l12 12"/></svg></button></div>@endif
        @if($errors->any())<div class="toast error" role="alert"><svg class="toast-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 3 2.8 19h18.4L12 3Z"/><path d="M12 9v4m0 3h.01"/></svg><div class="toast-message">{{ $errors->first() }}</div><button class="toast-close" type="button" aria-label="Dismiss"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m18 6-12 12M6 6l12 12"/></svg></button></div>@endif
    </div>
    <main class="page">
        <section class="intro" aria-label="{{ config('app.name', 'MINJU ISP BILLING') }}">
            <div class="brand"><div class="brand-mark" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 9a10 10 0 0 1 14 0M8 12a6 6 0 0 1 8 0m-5 4a2 2 0 0 1 2 0m-1 4h.01"/></svg></div><div><div class="brand-name">{{ config('app.name', 'MINJU ISP BILLING') }}</div><div class="brand-caption">Network operations</div></div></div>
            <div class="eyebrow">Admin workspace</div>
            <h1>Your network,<br><span>in good hands.</span></h1>
            <p class="intro-copy">Manage your ISP operations with a clearer view of the work that keeps every connection running.</p>
            <div class="feature"><span class="feature-dot" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m5 12 4 4L19 6"/></svg></span>Secure access to your billing dashboard</div>
        </section>
        <section>
            <div class="login-card">
                <div class="card-heading"><h2>{{ __('Welcome back') }}</h2><p>{{ __('Sign in to your admin panel') }}</p></div>
                <form method="POST" action="{{ route('login.attempt') }}" id="loginForm">
                    @csrf
                    <div class="field"><label class="field-label" for="email">{{ __('Email Address') }}</label><div class="input-wrap"><span class="input-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg></span><input class="input" type="email" name="email" id="email" value="{{ old('email') }}" required autofocus autocomplete="email" placeholder="admin@example.com"></div></div>
                    <div class="field"><label class="field-label" for="password">{{ __('Password') }}</label><div class="input-wrap"><span class="input-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg></span><input class="input" type="password" name="password" id="password" required autocomplete="current-password" placeholder="Enter your password"><button class="password-toggle" type="button" id="togglePassword" aria-label="Show password"><svg data-eye viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg><svg data-eye-off viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" hidden><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="M9.9 5.2A10.8 10.8 0 0 1 12 5c6.5 0 10 7 10 7a15 15 0 0 1-3 3.8M6.2 6.2C3.5 8 2 12 2 12s3.5 7 10 7a10 10 0 0 0 4-.8"/></svg></button></div></div>
                    <label class="remember"><input type="checkbox" name="remember" value="1">{{ __('Remember me') }}</label>
                    <button class="submit" type="submit" id="submitBtn"><span id="btnLabel">{{ __('Sign In') }}</span><svg class="arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14m-7-7 7 7-7 7"/></svg><span class="spinner" aria-hidden="true"></span></button>
                </form>
                <a class="portal" href="{{ route('portal.show') }}">Customer Portal</a>
                <div class="card-foot"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>{{ __('Protected session') }} · v1.0.0</div>
            </div>
            <p class="copyright">&copy; {{ date('Y') }} {{ config('app.name', 'MINJU ISP BILLING') }}. {{ __('All rights reserved') }}.</p>
        </section>
    </main>
    <script>
        (function () {
            var password = document.getElementById('password');
            var toggle = document.getElementById('togglePassword');
            toggle.addEventListener('click', function () {
                var visible = password.type === 'password';
                password.type = visible ? 'text' : 'password';
                toggle.setAttribute('aria-label', visible ? 'Hide password' : 'Show password');
                toggle.querySelector('[data-eye]').hidden = visible;
                toggle.querySelector('[data-eye-off]').hidden = !visible;
            });
            document.getElementById('loginForm').addEventListener('submit', function () {
                var button = document.getElementById('submitBtn');
                button.disabled = true;
                button.setAttribute('aria-busy', 'true');
                document.getElementById('btnLabel').textContent = @json(__('Signing in')) + '…';
            });
            document.querySelectorAll('.toast').forEach(function (toast) {
                var remove = function () { toast.classList.add('leaving'); window.setTimeout(function () { toast.remove(); }, 190); };
                toast.querySelector('.toast-close').addEventListener('click', remove);
                window.setTimeout(remove, 5500);
            });
        }());
    </script>
</body>
</html>
