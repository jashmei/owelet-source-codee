<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0d0f12">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}" crossorigin="use-credentials">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="Owelet">
    <title>Create account - Owelet</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('img/favicon-32.png') }}">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('img/icon-192.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('img/apple-touch-icon.png') }}">
    <script src="{{ asset_v('js/theme.js') }}"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="{{ asset_v('css/style.css') }}">
    <link rel="stylesheet" href="{{ asset_v('css/splash.css') }}">
</head>
<body class="auth-body auth-body--split">
    @include('partials.theme-toggle', ['themeToggleClass' => 'theme-switch-floating'])
    <main class="auth-split">
        <section class="auth-pane auth-pane-form">
            <div class="auth-form-wrap">
                <div class="auth-logo">
                    <span class="brand-mark"><img class="logo-light" src="{{ asset('img/logo.png') }}" alt="Owelet logo"><img class="logo-dark" src="{{ asset('img/logo-dark.png') }}" alt="" aria-hidden="true"></span>
                    <span class="auth-logo-name">Owelet</span>
                </div>

                <h1 class="auth-title">Create your account</h1>
                <p class="auth-lead">Sign up to start tracking who owes what.</p>

                @foreach ($errors->all() as $error)
                    <div class="alert alert-error">{{ $error }}</div>
                @endforeach

                @if ($googleReady)
                    <a href="{{ route('auth.google') }}" class="btn-google">
                        <svg viewBox="0 0 48 48" aria-hidden="true"><path fill="#EA4335" d="M24 9.5c3.5 0 6.6 1.2 9.1 3.6l6.8-6.8C35.8 2.4 30.3 0 24 0 14.6 0 6.5 5.4 2.6 13.2l7.9 6.1C12.4 13.6 17.7 9.5 24 9.5z"/><path fill="#4285F4" d="M46.5 24.5c0-1.6-.1-3.1-.4-4.5H24v9h12.7c-.6 3-2.3 5.5-4.8 7.2l7.6 5.9c4.4-4.1 7-10.1 7-17.6z"/><path fill="#FBBC05" d="M10.5 28.7a14.5 14.5 0 0 1 0-9.4l-7.9-6.1a24 24 0 0 0 0 21.6l7.9-6.1z"/><path fill="#34A853" d="M24 48c6.5 0 11.9-2.1 15.9-5.8l-7.6-5.9c-2.1 1.4-4.9 2.3-8.3 2.3-6.3 0-11.6-4.1-13.5-9.8l-7.9 6.1C6.5 42.6 14.6 48 24 48z"/></svg>
                        Sign up with Google
                    </a>
                    <div class="auth-divider"><span>or create a username</span></div>
                @endif

                <form method="post" action="{{ route('register') }}" class="auth-form">
                    @csrf

                    <div class="form-group">
                        <label for="name">Full name</label>
                        <input type="text" id="name" name="name" value="{{ old('name') }}" maxlength="100"
                               placeholder="Your full name" autocomplete="name" autocapitalize="words" enterkeyhint="next" required>
                    </div>

                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" value="{{ old('email') }}" maxlength="255"
                               placeholder="you@example.com" autocomplete="email" inputmode="email" autocapitalize="none" autocorrect="off" spellcheck="false" enterkeyhint="next" required>
                    </div>

                    <div class="form-group">
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username" value="{{ old('username') }}"
                               minlength="3" maxlength="50" pattern="[A-Za-z0-9_.\-]+"
                               placeholder="Choose a username" autocomplete="username" autocapitalize="none" autocorrect="off" spellcheck="false" enterkeyhint="next" required>
                    </div>

                    <div class="form-group">
                        <label for="password">Password</label>
                        <div class="input-icon">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                            <input type="password" id="password" name="password" minlength="8" maxlength="72"
                                   placeholder="At least 8 characters" autocomplete="new-password" enterkeyhint="next" required>
                            <button type="button" class="pw-toggle" id="pwToggle" aria-label="Show password" aria-pressed="false">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                            </button>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="password_confirmation">Confirm password</label>
                        <input type="password" id="password_confirmation" name="password_confirmation"
                               minlength="8" maxlength="72" placeholder="Type the password again" autocomplete="new-password" enterkeyhint="go" required>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block auth-submit" data-loading-text="Creating account&hellip;">Create account</button>
                </form>

                <div class="auth-switch">
                    <span>Already have an account?</span>
                    <a href="{{ route('login') }}" class="btn btn-secondary btn-block auth-switch-btn">Log in</a>
                </div>

                <p class="auth-foot">Private ledger &middot; authorized users only</p>
            </div>
        </section>

        <aside class="auth-pane auth-pane-art auth-pane-video" aria-label="Owelet preview">
            <div class="art-stage" id="artStage">
                <div class="art-head">
                    <span class="art-pill"><i aria-hidden="true"></i>Preview</span>
                </div>
                {{-- Desktop only: the video file is not downloaded on phones (login.js sets the source). --}}
                <div class="art-player" id="artPlayer">
                    <video class="art-video" id="artVideo" muted loop playsinline disablepictureinpicture disableremoteplayback controlslist="nodownload noplaybackrate nofullscreen" preload="none"
                           poster="{{ asset('media/owelet-promo-poster.jpg') }}"
                           data-src="{{ asset('media/owelet-promo.mp4') }}"
                           aria-label="Owelet preview: take control of your store's utang"></video>
                    <button type="button" class="art-sound" id="artSound" aria-label="Turn sound on" aria-pressed="false">
                        <svg class="i-muted" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 9v6h4l5 4V5L8 9z"/><path d="M17 9l5 6M22 9l-5 6"/></svg>
                        <svg class="i-sound" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 9v6h4l5 4V5L8 9z"/><path d="M16.5 8.5a5 5 0 0 1 0 7M19 6a8.5 8.5 0 0 1 0 12"/></svg>
                    </button>
                    <div class="art-busy" aria-hidden="true"><span class="art-spin"></span></div>
                    <div class="art-fail" role="alert">
                        <p>The video could not load.</p>
                        <button type="button" class="art-retry" id="artRetry">Try again</button>
                    </div>
                </div>
            </div>
        </aside>
    </main>
    <script src="{{ asset_v('js/login.js') }}"></script>
    <script src="{{ asset_v('js/splash.js') }}"></script>
</body>
</html>
