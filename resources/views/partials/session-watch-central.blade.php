@auth('platform')
    <meta name="session-login-url" content="{{ url('/') }}">
    <meta name="session-ping-url" content="{{ url('/session/ping') }}">
    <script src="{{ asset('js/session-watch.js') }}"></script>
@endauth
