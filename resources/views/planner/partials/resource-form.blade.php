<form method="POST" action="{{ $item ? route('planner.resources.update', array_merge(['resource' => $resource, 'id' => $item->id], request()->only(['tab', 'category', 'city_id']))) : route('planner.resources.store', array_merge(['resource' => $resource], request()->only(['tab', 'category', 'city_id']))) }}">
    @csrf
    @if ($item)
        @method('PATCH')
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
                @else
                    <input id="{{ $fieldId }}" name="{{ $field['name'] }}" type="{{ $isCurrency ? 'text' : ($field['type'] ?? 'text') }}" value="{{ $value }}" @if ($isCurrency) inputmode="numeric" autocomplete="off" data-currency-input data-currency-min="{{ $field['min'] ?? 0 }}" @elseif (isset($field['min'])) min="{{ $field['min'] }}" @endif @required($required)>
                @endif
                @error($field['name'])
                    <small class="error">{{ $message }}</small>
                @enderror
            </div>
        @endforeach
    </div>
    <div class="dialog-actions">
            <button class="button button-quiet" type="button" data-cancel-details>Batal</button>
        <button class="button button-primary" type="submit">{{ $item ? 'Simpan perubahan' : 'Simpan' }}</button>
    </div>
</form>
