import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

const isSecure = window.location.protocol === 'https:';
const key = document.querySelector('meta[name="reverb-app-key"]')?.content
    || import.meta.env.VITE_REVERB_APP_KEY;
const port = Number(
    import.meta.env.VITE_REVERB_PORT
    || (isSecure ? (window.location.port || 443) : 8080),
);
const scheme = import.meta.env.VITE_REVERB_SCHEME || (isSecure ? 'https' : 'http');

if (key) {
    window.Pusher = Pusher;
    window.Echo = new Echo({
        broadcaster: 'reverb',
        key,
        wsHost: import.meta.env.VITE_REVERB_HOST || window.location.hostname,
        wsPort: port,
        wssPort: port,
        forceTLS: scheme === 'https',
        enabledTransports: ['ws', 'wss'],
    });
}
