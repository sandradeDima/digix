/**
 * We'll load the axios HTTP library which allows us to easily issue requests
 * to our Laravel back-end. This library automatically handles sending the
 * CSRF token as a header based on the value of the "XSRF" token cookie.
 */

import axios from 'axios';
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';
import { useLoading } from "@/composables/useLoading";
window.axios = axios;


const { show, hide } = useLoading();
let pendingLoadingRequests = 0;

const shouldUseGlobalLoading = (config = {}) => {
    const skipByMeta = Boolean(config?.meta?.skipLoading);
    const skipByHeader = String(config?.headers?.['X-Skip-Loading'] ?? '').toLowerCase() === 'true';
    return !skipByMeta && !skipByHeader;
};

axios.interceptors.request.use(config => {
    const useGlobalLoading = shouldUseGlobalLoading(config);
    config.__useGlobalLoading = useGlobalLoading;
    if (useGlobalLoading) {
        pendingLoadingRequests += 1;
        show();
    }
    return config;
});

axios.interceptors.response.use(
    response => {
        if (response?.config?.__useGlobalLoading) {
            pendingLoadingRequests = Math.max(0, pendingLoadingRequests - 1);
            if (pendingLoadingRequests === 0) {
                hide();
            }
        }
        return response;
    },
    error => {
        if (error?.config?.__useGlobalLoading) {
            pendingLoadingRequests = Math.max(0, pendingLoadingRequests - 1);
            if (pendingLoadingRequests === 0) {
                hide();
            }
        }
        return Promise.reject(error);
    }
);



window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
window.Pusher = Pusher;

window.Echo = new Echo({
    broadcaster: 'pusher',
    key: import.meta.env.VITE_PUSHER_APP_KEY,
    cluster: import.meta.env.VITE_PUSHER_APP_CLUSTER ?? 'mt1',
    wsHost: import.meta.env.VITE_PUSHER_HOST
        ? import.meta.env.VITE_PUSHER_HOST
        : `ws-${import.meta.env.VITE_PUSHER_APP_CLUSTER}.pusher.com`,
    wsPort: import.meta.env.VITE_PUSHER_PORT ?? 80,
    wssPort: import.meta.env.VITE_PUSHER_PORT ?? 443,
    forceTLS: (import.meta.env.VITE_PUSHER_SCHEME ?? 'https') === 'https',
    enabledTransports: ['ws', 'wss'],
});
/**
 * Echo exposes an expressive API for subscribing to channels and listening
 * for events that are broadcast by Laravel. Echo and event broadcasting
 * allows your team to easily build robust real-time web applications.
 */

// import Echo from 'laravel-echo';

// import Pusher from 'pusher-js';
// window.Pusher = Pusher;

// window.Echo = new Echo({
//     broadcaster: 'pusher',
//     key: import.meta.env.VITE_PUSHER_APP_KEY,
//     cluster: import.meta.env.VITE_PUSHER_APP_CLUSTER ?? 'mt1',
//     wsHost: import.meta.env.VITE_PUSHER_HOST ? import.meta.env.VITE_PUSHER_HOST : `ws-${import.meta.env.VITE_PUSHER_APP_CLUSTER}.pusher.com`,
//     wsPort: import.meta.env.VITE_PUSHER_PORT ?? 80,
//     wssPort: import.meta.env.VITE_PUSHER_PORT ?? 443,
//     forceTLS: (import.meta.env.VITE_PUSHER_SCHEME ?? 'https') === 'https',
//     enabledTransports: ['ws', 'wss'],
// });
