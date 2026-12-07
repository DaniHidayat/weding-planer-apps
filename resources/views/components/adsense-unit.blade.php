@php($slotId = $adSense[$placement.'_slot_id'] ?? '')
@if ($adSense['enabled'] && $adSense['publisher_id'] && $slotId)
    <aside class="adsense-placement" data-adsense-container aria-label="Iklan" hidden>
        <ins
            class="adsbygoogle"
            style="display:block;min-height:250px"
            data-ad-client="{{ $adSense['publisher_id'] }}"
            data-ad-slot="{{ $slotId }}"
            data-ad-format="auto"
            data-full-width-responsive="true"
            data-adsense-slot
        ></ins>
    </aside>
@endif
