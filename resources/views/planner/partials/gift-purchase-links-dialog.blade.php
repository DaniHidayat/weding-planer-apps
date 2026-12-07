@if ($links !== [])
    @php($dialogId = 'gift-purchase-links-'.$item->id)
    <button class="gift-purchase-link" type="button" data-open-dialog="{{ $dialogId }}" aria-label="Lihat {{ count($links) }} tautan pembelian {{ $item->name }}">
        Link pembelian ({{ count($links) }}) ↗
    </button>
    <dialog id="{{ $dialogId }}" class="app-dialog gift-purchase-dialog" aria-labelledby="{{ $dialogId }}-title">
        <div class="dialog-body">
            <p class="dialog-eyebrow">REKOMENDASI PEMBELIAN</p>
            <h2 id="{{ $dialogId }}-title" class="dialog-title">{{ $item->name }}</h2>
            <p class="dialog-desc">Pilih salah satu tautan toko berikut untuk membeli barang ini.</p>
            <div class="gift-purchase-options">
                @foreach ($links as $url)
                    @php($host = parse_url($url, PHP_URL_HOST))
                    <a class="gift-purchase-option" href="{{ $url }}" target="_blank" rel="noopener noreferrer">
                        <span>Pilihan {{ $loop->iteration }}</span>
                        <strong>{{ is_string($host) ? preg_replace('/^www\./i', '', $host) : 'Toko online' }}</strong>
                        <small>Buka tautan ↗</small>
                    </a>
                @endforeach
            </div>
            <div class="dialog-actions">
                <button class="button button-quiet" type="button" data-cancel-details>Tutup</button>
            </div>
        </div>
    </dialog>
@else
    —
@endif
