(() => {
    const dismissToast = (toast) => {
        if (!toast.isConnected) {
            return;
        }

        toast.dataset.dismissed = 'true';
        window.setTimeout(() => toast.remove(), 180);
    };

    const initializeToastAlerts = (root = document) => {
        root.querySelectorAll('[data-toast]').forEach((toast) => {
            if (toast.dataset.toastInitialized === 'true') {
                return;
            }

            toast.dataset.toastInitialized = 'true';
            const timeout = window.setTimeout(() => dismissToast(toast), 5000);
            const dismissButton = toast.querySelector('[data-toast-dismiss]');

            dismissButton.addEventListener('click', () => {
                window.clearTimeout(timeout);
                dismissToast(toast);
            });
        });
    };

    window.initializeToastAlerts = initializeToastAlerts;
    initializeToastAlerts();
})();
