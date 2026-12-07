@php
    $purchaseLinks = old('purchase_urls', $links);
    $editorClass = ($admin ?? false) ? 'admin-full-width' : '';
@endphp
<div class="purchase-links-editor {{ $editorClass }}" data-purchase-link-editor data-max-links="10">
    <span class="purchase-links-label">{{ $editorLabel ?? 'Tautan pembelian' }}</span>
    <div class="purchase-link-rows" data-purchase-link-rows>
        @forelse ($purchaseLinks as $url)
            <div class="purchase-link-row" data-purchase-link-row>
                <label><span>URL toko</span><input name="purchase_urls[]" type="url" value="{{ $url }}" placeholder="https://..." autocomplete="url"></label>
                <button class="button button-quiet button-small" type="button" data-remove-purchase-link aria-label="Hapus tautan pembelian">Hapus</button>
            </div>
        @empty
            <div class="purchase-link-row" data-purchase-link-row>
                <label><span>URL toko</span><input name="purchase_urls[]" type="url" placeholder="https://..." autocomplete="url"></label>
                <button class="button button-quiet button-small" type="button" data-remove-purchase-link aria-label="Hapus tautan pembelian">Hapus</button>
            </div>
        @endforelse
    </div>
    <template data-purchase-link-template>
        <div class="purchase-link-row" data-purchase-link-row>
            <label><span>URL toko</span><input name="purchase_urls[]" type="url" placeholder="https://..." autocomplete="url"></label>
            <button class="button button-quiet button-small" type="button" data-remove-purchase-link aria-label="Hapus tautan pembelian">Hapus</button>
        </div>
    </template>
    <button class="button button-quiet button-small purchase-link-add" type="button" data-add-purchase-link>＋ Tambah tautan</button>
    <small>Tambahkan maksimal 10 tautan. Pembeli dapat memilih salah satunya.</small>
</div>
