(function () {
    'use strict';

    var baseUrlMeta = document.querySelector('meta[name="berps-base-url"]');
    var baseUrl = baseUrlMeta ? baseUrlMeta.content : '';
    var notice;
    var message;

    function createNotice() {
        notice = document.createElement('div');
        notice.className = 'berps-pwa-notice';
        notice.setAttribute('role', 'status');
        notice.setAttribute('aria-live', 'polite');
        notice.hidden = true;

        message = document.createElement('span');
        message.className = 'berps-pwa-notice__message';
        notice.appendChild(message);

        document.body.appendChild(notice);
    }

    function showOfflineNotice() {
        if (!notice) {
            return;
        }
        notice.classList.add('is-offline');
        message.textContent = 'You are offline. Cached pages are read-only; changes cannot be saved.';
        notice.hidden = false;
    }

    function updateNetworkState() {
        if (!navigator.onLine) {
            showOfflineNotice();
        } else if (notice && notice.classList.contains('is-offline')) {
            notice.hidden = true;
            notice.classList.remove('is-offline');
        }
    }

    function suppressAutomaticInstallPrompt() {
        window.addEventListener('beforeinstallprompt', function (event) {
            event.preventDefault();
        });
    }

    function blockOfflineWrites() {
        document.addEventListener('submit', function (event) {
            if (!navigator.onLine) {
                event.preventDefault();
                showOfflineNotice();
            }
        }, true);
    }

    function registerServiceWorker() {
        if (!('serviceWorker' in navigator) || !baseUrl) {
            return;
        }

        var workerUrl = new URL('service-worker.js', baseUrl).toString();
        navigator.serviceWorker.register(workerUrl, { scope: baseUrl })
            .then(function () {
                return navigator.serviceWorker.ready;
            })
            .then(function (registration) {
                var userMeta = document.querySelector('meta[name="berps-offline-user"]');
                var userKey = userMeta ? userMeta.content.trim() : '';
                var worker = navigator.serviceWorker.controller || registration.active;
                if (userKey && worker) {
                    worker.postMessage({ type: 'BERPS_USER_ACTIVE', userKey: userKey });
                }
            })
            .catch(function (error) {
                console.error('BERPS service worker registration failed:', error);
            });
    }

    document.addEventListener('DOMContentLoaded', function () {
        createNotice();
        suppressAutomaticInstallPrompt();
        blockOfflineWrites();
        updateNetworkState();
        window.addEventListener('online', updateNetworkState);
        window.addEventListener('offline', updateNetworkState);
        registerServiceWorker();
    });
}());
