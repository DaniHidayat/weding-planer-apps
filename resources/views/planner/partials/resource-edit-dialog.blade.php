@php
    $resourceLabels = [
        'admin-documents' => 'dokumen',
        'budget-items' => 'anggaran',
        'gift-items' => 'barang seserahan',
        'guests' => 'tamu',
        'playlist-songs' => 'lagu',
        'rundown-items' => 'susunan acara',
        'savings-entries' => 'setoran tabungan',
        'timeline-tasks' => 'tugas timeline',
        'vendors' => 'vendor',
    ];
    $dialogId = 'edit-resource-'.$resource.'-'.$item->id;
    $dialogTitleId = $dialogId.'-title';
    $resourceLabel = $resourceLabels[$resource] ?? 'data';
@endphp
<button class="button button-quiet button-small" type="button" data-open-dialog="{{ $dialogId }}" aria-haspopup="dialog" aria-controls="{{ $dialogId }}">Ubah</button>
<dialog id="{{ $dialogId }}" class="app-dialog resource-edit-dialog" aria-labelledby="{{ $dialogTitleId }}">
    <form method="dialog" class="dialog-close-form" data-native-navigation>
        <button class="icon-button dialog-close" type="submit" aria-label="Tutup form ubah {{ $resourceLabel }}">×</button>
    </form>
    <div class="dialog-body resource-edit-dialog-body">
        <p class="dialog-eyebrow">UBAH DATA</p>
        <h2 id="{{ $dialogTitleId }}" class="dialog-title">Ubah {{ $resourceLabel }}</h2>
        @include('planner.partials.resource-form', ['resource' => $resource, 'fields' => $fields, 'item' => $item, 'showHeading' => false])
    </div>
</dialog>
