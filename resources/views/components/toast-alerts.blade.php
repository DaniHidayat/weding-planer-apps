@if (session('status') || $errors->any())
    <div class="toast-region" data-toast-region aria-live="polite" aria-relevant="additions text">
        @if (session('status'))
            <div class="toast toast-success" role="status" data-toast>
                <span class="toast-mark" aria-hidden="true">✓</span>
                <span class="toast-copy">{{ session('status') }}</span>
                <button class="toast-dismiss" type="button" aria-label="Tutup notifikasi" data-toast-dismiss>×</button>
            </div>
        @endif
        @if ($errors->any())
            <div class="toast toast-error" role="alert" data-toast>
                <span class="toast-mark" aria-hidden="true">!</span>
                <span class="toast-copy">{{ $errors->first() }}</span>
                <button class="toast-dismiss" type="button" aria-label="Tutup notifikasi" data-toast-dismiss>×</button>
            </div>
        @endif
    </div>
@endif
