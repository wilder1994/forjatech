@auth
    <meta name="session-login-url" content="{{ url('/ingresar') }}">
    <meta name="session-ping-url" content="{{ url('/session/ping') }}">
    <script src="{{ asset('js/session-watch.js') }}"></script>
@endauth
