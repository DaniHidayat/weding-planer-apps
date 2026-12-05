@props([
    'id',
    'name',
    'autocomplete',
    'minlength' => null,
])

<div class="password-input">
    <input id="{{ $id }}" name="{{ $name }}" type="password" autocomplete="{{ $autocomplete }}" @if ($minlength) minlength="{{ $minlength }}" @endif required>
    <button class="password-toggle" type="button" aria-label="Tampilkan kata sandi" aria-controls="{{ $id }}" aria-pressed="false" data-password-toggle hidden>
        <svg viewBox="0 0 24 24" aria-hidden="true" data-password-show-icon>
            <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"></path>
            <circle cx="12" cy="12" r="3"></circle>
        </svg>
        <svg viewBox="0 0 24 24" aria-hidden="true" data-password-hide-icon hidden>
            <path d="M3 3l18 18"></path>
            <path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"></path>
            <path d="M9.9 5.2A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a14.7 14.7 0 0 1-3.1 3.8"></path>
            <path d="M6.6 6.6C3.9 8.3 2 12 2 12s3.6 7 10 7c1.1 0 2.1-.2 3-.5"></path>
        </svg>
    </button>
</div>

@once
    @push('scripts')
        <script id="password-visibility">
            (() => {
                document.querySelectorAll('[data-password-toggle]').forEach((button) => {
                    button.hidden = false;
                });

                document.addEventListener('click', (event) => {
                    const button = event.target instanceof Element ? event.target.closest('[data-password-toggle]') : null;
                    if (!button) {
                        return;
                    }

                    const input = document.getElementById(button.getAttribute('aria-controls'));
                    if (!(input instanceof HTMLInputElement)) {
                        return;
                    }

                    const showPassword = input.type === 'password';
                    input.type = showPassword ? 'text' : 'password';
                    button.setAttribute('aria-pressed', String(showPassword));
                    button.setAttribute('aria-label', showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
                    button.querySelector('[data-password-show-icon]').hidden = showPassword;
                    button.querySelector('[data-password-hide-icon]').hidden = !showPassword;
                });
            })();
        </script>
    @endpush
@endonce
