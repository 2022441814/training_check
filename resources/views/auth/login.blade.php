<style>
    .tc-login {
        min-height: 100vh;
        background: #f4f6fb;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 38px 24px;
        overflow: hidden;
    }
    .tc-shell {
        width: 100%;
        max-width: 1120px;
        min-height: 650px;
        display: grid;
        grid-template-columns: 1fr 1fr;
        background: white;
        border-radius: 26px;
        overflow: hidden;
        box-shadow: 0 25px 80px rgba(25, 35, 75, .12);
        animation: tc-enter .65s ease both;
    }
    .tc-brand {
        position: relative;
        overflow: hidden;
        padding: 55px 52px;
        color: white;
        background: linear-gradient(145deg, #111b42 0%, #263b83 58%, #4f46e5 100%);
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }
    .tc-brand:before, .tc-brand:after {
        content: "";
        position: absolute;
        border-radius: 50%;
        pointer-events: none;
        background: rgba(255,255,255,.055);
    }
    .tc-brand:before { width: 420px; height: 420px; right: -180px; top: -130px; }
    .tc-brand:after { width: 320px; height: 320px; left: -180px; bottom: -120px; }
    .tc-brand-content, .tc-brand-footer, .tc-brand-top { position: relative; z-index: 1; }
    .tc-brand-top { display: flex; align-items: center; gap: 13px; }
    .tc-brand-top svg { width: 48px; height: 48px; }
    .tc-brand-title { font-size: 20px; font-weight: 800; letter-spacing: -.5px; }
    .tc-brand-subtitle { color: #c7d2fe; font-size: 11px; letter-spacing: 1.8px; text-transform: uppercase; }
    .tc-brand-content { margin: auto 0; padding: 65px 0; }
    .tc-eyebrow {
        display: inline-flex; align-items: center; gap: 8px;
        border: 1px solid rgba(255,255,255,.2);
        background: rgba(255,255,255,.09);
        border-radius: 30px; padding: 8px 13px;
        color: #e0e7ff; font-size: 12px; font-weight: 600;
    }
    .tc-brand-content h1 {
        margin-top: 25px; max-width: 430px;
        font-size: clamp(34px, 4vw, 47px);
        line-height: 1.13; letter-spacing: -1.8px; font-weight: 800;
    }
    .tc-brand-content h1 span { color: #a5b4fc; }
    .tc-brand-content p {
        margin-top: 20px; max-width: 390px;
        color: #dbe4ff; line-height: 1.8; font-size: 15px;
    }
    .tc-feature-list { margin-top: 34px; display: grid; gap: 16px; }
    .tc-feature { display: flex; align-items: center; gap: 12px; color: #edf1ff; font-size: 13px; }
    .tc-feature-icon {
        width: 27px; height: 27px; flex: 0 0 27px;
        border-radius: 9px; display: grid; place-items: center;
        background: rgba(165,180,252,.18); color: #c7d2fe;
    }
    .tc-brand-footer { color: #b9c5ed; font-size: 12px; }
    .tc-form-panel { padding: 65px clamp(28px, 5vw, 70px); display: flex; flex-direction: column; justify-content: center; }
    .tc-mobile-logo { display: none; }
    .tc-form-heading { margin-bottom: 34px; }
    .tc-form-heading .tc-welcome { color: #4f46e5; font-size: 12px; font-weight: 800; text-transform: uppercase; letter-spacing: 1.7px; }
    .tc-form-heading h2 { margin-top: 10px; color: #172044; font-size: 32px; font-weight: 800; letter-spacing: -1px; }
    .tc-form-heading p { margin-top: 9px; color: #78819a; font-size: 14px; }
    .tc-field { margin-bottom: 21px; }
    .tc-field label { display: block; margin-bottom: 9px; color: #303954; font-size: 13px; font-weight: 700; }
    .tc-input-wrap { position: relative; }
    .tc-input {
        width: 100%; height: 53px; border: 1px solid #e1e5ef;
        border-radius: 12px; padding: 0 15px 0 45px;
        background: #fafbfe; color: #172044; font-size: 14px;
        outline: none; transition: .2s ease;
    }
    .tc-input:focus { border-color: #6366f1; background: white; box-shadow: 0 0 0 4px rgba(99,102,241,.11); }
    .tc-input::placeholder { color: #a6adbf; }
    .tc-input-icon {
        position: absolute; left: 15px; top: 50%; transform: translateY(-50%);
        color: #929bb1; pointer-events: none;
    }
    .tc-password-toggle {
        position: absolute; right: 13px; top: 50%; transform: translateY(-50%);
        border: 0; background: transparent; color: #78819a;
        cursor: pointer; padding: 6px; font-size: 12px; font-weight: 700;
    }
    .tc-password-toggle:hover { color: #4f46e5; }
    .tc-options { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin: 3px 0 25px; }
    .tc-remember { display: flex; align-items: center; gap: 8px; color: #69738c; font-size: 13px; cursor: pointer; }
    .tc-remember input { width: 16px; height: 16px; accent-color: #4f46e5; }
    .tc-link { color: #4f46e5; font-size: 13px; font-weight: 700; text-decoration: none; }
    .tc-link:hover { color: #3730a3; text-decoration: underline; }
    .tc-submit {
        width: 100%; height: 53px; border: 0; border-radius: 12px;
        display: flex; align-items: center; justify-content: center; gap: 10px;
        background: linear-gradient(100deg, #4f46e5, #6366f1);
        color: white; font-size: 14px; font-weight: 700; cursor: pointer;
        box-shadow: 0 8px 20px rgba(79,70,229,.22); transition: .2s ease;
    }
    .tc-submit:hover { transform: translateY(-2px); box-shadow: 0 12px 25px rgba(79,70,229,.3); }
    .tc-submit:active { transform: translateY(0); }
    .tc-submit:disabled { opacity: .75; cursor: wait; }
    .tc-register { margin-top: 27px; text-align: center; color: #8991a5; font-size: 13px; }
    .tc-register a { color: #4f46e5; font-weight: 700; text-decoration: none; }
    .tc-register a:hover { text-decoration: underline; }
    .tc-security { display: flex; align-items: center; justify-content: center; gap: 7px; margin-top: 35px; color: #a0a7b8; font-size: 11px; }
    .tc-alert { margin-bottom: 20px; padding: 12px 14px; border-radius: 10px; font-size: 13px; }
    .tc-alert-success { color: #166534; background: #f0fdf4; border: 1px solid #bbf7d0; }
    .tc-errors { margin-bottom: 18px; padding: 12px 14px; border-radius: 10px; color: #b91c1c; background: #fef2f2; border: 1px solid #fecaca; font-size: 13px; }
    @keyframes tc-enter { from { opacity: 0; transform: translateY(15px); } to { opacity: 1; transform: translateY(0); } }
    @media (max-width: 760px) {
        .tc-login { padding: 18px 12px; align-items: flex-start; }
        .tc-shell { max-width: 490px; min-height: auto; grid-template-columns: 1fr; border-radius: 20px; }
        .tc-brand { display: none; }
        .tc-form-panel { padding: 38px 27px 32px; }
        .tc-mobile-logo { display: flex; align-items: center; gap: 11px; margin-bottom: 36px; }
        .tc-mobile-logo svg { width: 42px; height: 42px; }
        .tc-mobile-logo strong { display: block; color: #172044; font-size: 17px; }
        .tc-mobile-logo span { color: #929bb1; font-size: 10px; letter-spacing: 1px; }
        .tc-form-heading h2 { font-size: 29px; }
        .tc-security { margin-top: 27px; }
    }
    @media (prefers-reduced-motion: reduce) {
        .tc-shell { animation: none; }
        .tc-submit, .tc-input { transition: none; }
    }

    .tc-shell-centered {
        display: block;
        width: 100%;
        max-width: 500px;
        min-height: auto;
        border-radius: 24px;
    }
    .tc-shell-centered .tc-form-panel {
        padding: 48px clamp(28px, 7vw, 58px);
    }
    .tc-centered-logo {
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        margin-bottom: 38px;
    }
    .tc-centered-logo svg {
        width: 68px;
        height: 68px;
        margin-bottom: 15px;
    }
    .tc-centered-logo h1 {
        color: #172044;
        font-size: 27px;
        font-weight: 800;
        letter-spacing: -0.8px;
    }
    .tc-centered-logo p {
        margin-top: 5px;
        color: #929bb1;
        font-size: 13px;
    }
    .tc-shell-centered .tc-form-heading {
        text-align: center;
        margin-bottom: 28px;
    }
    @media (max-width: 760px) {
        .tc-shell-centered .tc-form-panel {
            padding: 38px 25px 32px;
        }
    }

</style>

<div class="tc-login">
    <div class="tc-shell tc-shell-centered">
        <section class="tc-form-panel">
            <div class="tc-centered-logo">
                <x-application-logo />
                <h1>Training Check</h1>
                <p>Training management platform</p>
            </div>

            <div class="tc-form-heading">
                <div class="tc-welcome">Welcome back</div>
                <h2>Sign in to your account</h2>
                <p>Enter your details below to access your workspace.</p>
            </div>

            <x-auth-session-status class="tc-alert tc-alert-success" :status="session('status')" />

            @if ($errors->any())
                <div class="tc-errors" role="alert">
                    <strong>Please check your details.</strong>
                    <ul class="mt-1 list-disc ps-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form id="tc-login-form" method="POST" action="{{ route('login') }}">
                @csrf

                <div class="tc-field">
                    <label for="email">Email address</label>
                    <div class="tc-input-wrap">
                        <span class="tc-input-icon" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                <rect x="3" y="5" width="18" height="14" rx="3"/>
                                <path d="m4 7 8 6 8-6"/>
                            </svg>
                        </span>
                        <input id="email" class="tc-input" type="email" name="email"
                            value="{{ old('email') }}" placeholder="you@company.com"
                            required autofocus autocomplete="username">
                    </div>
                    @error('email')
                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="tc-field">
                    <label for="password">Password</label>
                    <div class="tc-input-wrap">
                        <span class="tc-input-icon" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                <rect x="4" y="10" width="16" height="11" rx="2"/>
                                <path d="M8 10V7a4 4 0 0 1 8 0v3"/>
                            </svg>
                        </span>
                        <input id="password" class="tc-input" style="padding-right:75px" type="password"
                            name="password" placeholder="Enter your password"
                            required autocomplete="current-password">
                        <button class="tc-password-toggle" type="button" id="tc-toggle-password"
                            aria-label="Show password" aria-pressed="false">Show</button>
                    </div>
                    @error('password')
                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="tc-options">
                    <label class="tc-remember" for="remember_me">
                        <input id="remember_me" type="checkbox" name="remember" value="1">
                        Remember me
                    </label>

                    @if (Route::has('password.request'))
                        <a class="tc-link" href="{{ route('password.request') }}">Forgot password?</a>
                    @endif
                </div>

                <button class="tc-submit" id="tc-submit" type="submit">
                    <span id="tc-submit-text">Sign in</span>
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M5 12h14M13 6l6 6-6 6"/>
                    </svg>
                </button>
            </form>

            @if (Route::has('register'))
                <div class="tc-register">
                    Don't have an account?
                    <a href="{{ route('register') }}">Create an account</a>
                </div>
            @endif

            <div class="tc-security">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                    <rect x="4" y="10" width="16" height="11" rx="2"/>
                    <path d="M8 10V7a4 4 0 0 1 8 0v3"/>
                </svg>
                Secure sign-in · Your account is protected
            </div>
        </section>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const password = document.getElementById('password');
    const toggle = document.getElementById('tc-toggle-password');
    const form = document.getElementById('tc-login-form');
    const submit = document.getElementById('tc-submit');
    const submitText = document.getElementById('tc-submit-text');

    if (toggle && password) {
        toggle.addEventListener('click', function () {
            const showing = password.type === 'password';
            password.type = showing ? 'text' : 'password';
            toggle.textContent = showing ? 'Hide' : 'Show';
            toggle.setAttribute('aria-label', showing ? 'Hide password' : 'Show password');
            toggle.setAttribute('aria-pressed', showing ? 'true' : 'false');
            password.focus();
        });
    }

    if (form && submit) {
        form.addEventListener('submit', function () {
            if (!form.checkValidity()) return;
            submit.disabled = true;
            submitText.textContent = 'Signing in...';
        });
    }
});
</script>
@endpush
