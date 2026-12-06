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
    <title>Log in - Owelet</title>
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

                <h1 class="auth-title">Welcome back</h1>
                <p class="auth-lead">Log in to keep track of who owes what.</p>

                @if (session('notice'))
                    <div class="alert alert-info">{{ session('notice') }}</div>
                @endif

                @if (session('login_error'))
                    <div class="alert alert-error">{{ session('login_error') }}</div>
                @endif

                @if ($googleReady)
                    <a href="{{ route('auth.google') }}" class="btn-google">
                        <svg viewBox="0 0 48 48" aria-hidden="true"><path fill="#EA4335" d="M24 9.5c3.5 0 6.6 1.2 9.1 3.6l6.8-6.8C35.8 2.4 30.3 0 24 0 14.6 0 6.5 5.4 2.6 13.2l7.9 6.1C12.4 13.6 17.7 9.5 24 9.5z"/><path fill="#4285F4" d="M46.5 24.5c0-1.6-.1-3.1-.4-4.5H24v9h12.7c-.6 3-2.3 5.5-4.8 7.2l7.6 5.9c4.4-4.1 7-10.1 7-17.6z"/><path fill="#FBBC05" d="M10.5 28.7a14.5 14.5 0 0 1 0-9.4l-7.9-6.1a24 24 0 0 0 0 21.6l7.9-6.1z"/><path fill="#34A853" d="M24 48c6.5 0 11.9-2.1 15.9-5.8l-7.6-5.9c-2.1 1.4-4.9 2.3-8.3 2.3-6.3 0-11.6-4.1-13.5-9.8l-7.9 6.1C6.5 42.6 14.6 48 24 48z"/></svg>
                        Continue with Google
                    </a>
                    @if ($passwordLogin)
                        <div class="auth-divider"><span>or use a username</span></div>
                    @endif
                @endif

                @if ($passwordLogin)
                <form method="post" action="{{ route('login') }}" class="auth-form">
                    @csrf

                    <div class="form-group">
                        <label for="username">Username</label>
                        <div class="input-icon">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-8 8-8s8 3.6 8 8"/></svg>
                            <input type="text" id="username" name="username"
                                   value="{{ old('username') }}"
                                   placeholder="Enter your username"
                                   autocomplete="username" autocapitalize="none" autocorrect="off" spellcheck="false"
                                   enterkeyhint="next" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="password">Password</label>
                        <div class="input-icon">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                            <input type="password" id="password" name="password"
                                   placeholder="Enter your password"
                                   autocomplete="current-password" enterkeyhint="go" required>
                            <button type="button" class="pw-toggle" id="pwToggle" aria-label="Show password" aria-pressed="false">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block auth-submit" data-loading-text="Logging in&hellip;">Log in</button>
                </form>
                <div class="auth-switch">
                    <span>New here?</span>
                    <a href="{{ route('register') }}" class="btn btn-secondary btn-block auth-switch-btn">Create an account</a>
                </div>
                @endif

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
