@php
    $resourceLabels = [
        'admin-documents' => 'dokumen',
        'budget-items' => 'anggaran',
        'gift-items' => 'barang seserahan',
        'guests' => 'tamu',
        'playlist-songs' => 'lagu',
        'rundown-items' => 'susunan acara',
        'savings-entries' => 'tabungan',
        'timeline-tasks' => 'tugas',
        'vendors' => 'vendor',
    ];
    $formTitle = ($item ? 'Ubah ' : 'Tambah ').($resourceLabels[$resource] ?? 'data');
@endphp
<form method="POST" action="{{ $item ? route('planner.resources.update', array_merge(['resource' => $resource, 'id' => $item->id], request()->only(['tab', 'category', 'city_id']))) : route('planner.resources.store', array_merge(['resource' => $resource], request()->only(['tab', 'category', 'city_id']))) }}">
    @csrf
    @if ($item)
        @method('PATCH')
    @endif
    @if ($showHeading ?? true)
        <div class="form-popover-heading">
            <strong>{{ $formTitle }}</strong>
            <button class="icon-button dialog-close" type="button" data-cancel-details aria-label="Tutup form">×</button>
        </div>
    @endif
    <div class="form-grid">
        @foreach ($fields as $field)
            @php
                $fieldId = 'field-'.$field['name'].'-'.($item?->id ?? 'new');
                $value = old($field['name'], $item?->getAttribute($field['name']));
                if (($field['type'] ?? null) === 'date' && $value instanceof \Carbon\CarbonInterface) {
                    $value = $value->format('Y-m-d');
                }
                if (($field['type'] ?? null) === 'time' && $value) {
                    $value = substr((string) $value, 0, 5);
                }
                $options = $field['options'] ?? [];
                if ($field['vendor_options'] ?? false) {
                    $options += $vendors->pluck('name', 'id')->all();
                }
                if (! $item && $value === null && $options !== []) {
                    $value = array_key_first($options);
                }
                $required = $field['required'] ?? true;
                $isCurrency = $field['currency'] ?? false;
                if ($isCurrency && $value !== null && $value !== '') {
                    $value = number_format((int) preg_replace('/\D+/', '', (string) $value), 0, ',', '.');
                }
            @endphp
            @if (($field['type'] ?? null) === 'purchase-links')
                <div class="form-field full">
                    @include('components.purchase-links-editor', ['links' => $item?->purchaseLinks() ?? [], 'editorLabel' => $field['label']])
                    @error('purchase_urls')
                        <small class="error">{{ $message }}</small>
                    @enderror
                    @error('purchase_urls.*')
                        <small class="error">{{ $message }}</small>
                    @enderror
                </div>
            @else
            <div class="form-field {{ ($field['type'] ?? null) === 'textarea' ? 'full' : '' }}">
                <label for="{{ $fieldId }}">{{ $field['label'] }}</label>
                @if (($field['type'] ?? null) === 'select')
                    <select id="{{ $fieldId }}" name="{{ $field['name'] }}" @required($required)>
                        @foreach ($options as $optionValue => $optionLabel)
                            <option value="{{ $optionValue }}" @selected((string) $value === (string) $optionValue)>{{ $optionLabel }}</option>
                        @endforeach
                    </select>
                @elseif (($field['type'] ?? null) === 'textarea')
                    <textarea id="{{ $fieldId }}" name="{{ $field['name'] }}" @required($required)>{{ $value }}</textarea>
                @elseif ($isCurrency)
                    <span class="currency-input-wrap">
                        <span class="currency-input-prefix" aria-hidden="true">Rp</span>
                        <input id="{{ $fieldId }}" name="{{ $field['name'] }}" type="text" value="{{ $value }}" inputmode="numeric" autocomplete="off" data-currency-input data-currency-min="{{ $field['min'] ?? 0 }}" @required($required)>
                    </span>
                @else
                    <input id="{{ $fieldId }}" name="{{ $field['name'] }}" type="{{ $field['type'] ?? 'text' }}" value="{{ $value }}" @if (isset($field['min'])) min="{{ $field['min'] }}" @endif @required($required)>
                @endif
                @error($field['name'])
                    <small class="error">{{ $message }}</small>
                @enderror
            </div>
            @endif
        @endforeach
    </div>
    <div class="dialog-actions">
            <button class="button button-quiet" type="button" data-cancel-details>Batal</button>
        <button class="button button-primary" type="submit">{{ $item ? 'Simpan perubahan' : 'Simpan' }}</button>
    </div>
</form>
