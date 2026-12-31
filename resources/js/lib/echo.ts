// Laravel Echo client for Reverb (WebSockets).
//
// Echo subscribes to channels and listens for broadcast events. The
// connection settings come from the VITE_REVERB_* variables in .env, which
// Vite exposes to the browser. If no Reverb key is configured (or during
// server-side rendering where there is no `window`), `echo` is null and
// pages simply work without live updates instead of crashing.
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

declare global {
    interface Window {
        Pusher: typeof Pusher;
    }
}

const isBrowser = typeof window !== 'undefined';
const key = import.meta.env.VITE_REVERB_APP_KEY;

if (isBrowser) {
    window.Pusher = Pusher;
}

export const echo =
    isBrowser && key
        ? new Echo({
              broadcaster: 'reverb',
              key,
              wsHost: import.meta.env.VITE_REVERB_HOST,
              wsPort: Number(import.meta.env.VITE_REVERB_PORT ?? 8080),
              wssPort: Number(import.meta.env.VITE_REVERB_PORT ?? 8080),
              forceTLS:
                  (import.meta.env.VITE_REVERB_SCHEME ?? 'http') === 'https',
              enabledTransports: ['ws', 'wss'],
          })
        : null;
