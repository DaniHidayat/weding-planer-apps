(function () {
    const countdown = document.querySelector('[data-resend-countdown]');
    const button = document.querySelector('[data-resend-otp-button]');
    if (!countdown || !button) {
        return;
    }

    const availableAt = Number(countdown.dataset.availableAt) * 1000;
    const formatTime = (seconds) => {
        const minutes = Math.floor(seconds / 60);
        const remainingSeconds = seconds % 60;

        return String(minutes).padStart(2, '0') + ':' + String(remainingSeconds).padStart(2, '0');
    };

    const updateCountdown = () => {
        const secondsRemaining = Math.max(0, Math.ceil((availableAt - Date.now()) / 1000));
        if (secondsRemaining > 0) {
            button.disabled = true;
            countdown.textContent = 'Kirim ulang tersedia dalam ' + formatTime(secondsRemaining);
            return true;
        }

        button.disabled = false;
        countdown.textContent = 'Kamu bisa meminta kode OTP baru sekarang.';
        countdown.setAttribute('aria-live', 'polite');
        return false;
    };

    if (updateCountdown()) {
        const timer = window.setInterval(() => {
            if (!updateCountdown()) {
                window.clearInterval(timer);
            }
        }, 1000);
    }
})();
