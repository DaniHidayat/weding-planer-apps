@foreach ($categories as $category)
    @php
        $fields = $category->field_schema ?? [];
    @endphp
    @if ($fields !== [])
        <fieldset class="admin-vendor-category-fields admin-full-width" data-vendor-category-fields data-category-id="{{ $category->id }}" hidden>
            <legend>Detail {{ $category->name }}</legend>
            @foreach (collect($fields)->groupBy('group') as $group => $groupFields)
                <div class="admin-vendor-field-group">
                    <h3>{{ $group ?: 'Detail kategori' }}</h3>
                    <div class="admin-vendor-field-grid">
                        @foreach ($groupFields as $field)
                            @php
                                $key = $field['key'];
                                $inputId = 'vendor-'.$formId.'-'.$key;
                                $attributeValues = $item?->categoryAttributes() ?? [];
                                $value = old('attributes.'.$key, $attributeValues[$key] ?? null);
                                $condition = $field['visible_if'] ?? null;
                            @endphp
                            <div class="admin-vendor-field" data-vendor-field data-vendor-required="{{ ($field['required'] ?? false) ? 'true' : 'false' }}" @if ($condition) data-vendor-visible-if="{{ json_encode($condition) }}" @endif>
                                @if ($field['type'] === 'boolean')
                                    <input type="hidden" name="attributes[{{ $key }}]" value="0">
                                    <label class="admin-checkbox" for="{{ $inputId }}"><input id="{{ $inputId }}" type="checkbox" name="attributes[{{ $key }}]" value="1" @checked((bool) $value)> {{ $field['label'] }}</label>
                                @else
                                    <label for="{{ $inputId }}">
                                        {{ $field['label'] }}@if (($field['required'] ?? false) && ! $condition)<span aria-hidden="true"> *</span>@endif
                                        @if (! empty($field['unit']))<small>Satuan: {{ $field['unit'] }}</small>@endif
                                    </label>
                                    @switch($field['type'])
                                        @case('textarea')
                                            <textarea id="{{ $inputId }}" name="attributes[{{ $key }}]" rows="3" @required(($field['required'] ?? false) && ! $condition)>{{ $value }}</textarea>
                                            @break
                                        @case('number')
                                        @case('currency')
                                            @if ($field['type'] === 'currency')
                                                <span class="currency-input-wrap"><span class="currency-input-prefix" aria-hidden="true">Rp</span><input id="{{ $inputId }}" type="number" min="0" step="1" name="attributes[{{ $key }}]" value="{{ $value }}" @required(($field['required'] ?? false) && ! $condition)></span>
                                            @else
                                                <input id="{{ $inputId }}" type="number" min="0" step="any" name="attributes[{{ $key }}]" value="{{ $value }}" @required(($field['required'] ?? false) && ! $condition)>
                                            @endif
                                            @break
                                        @case('select')
                                            <select id="{{ $inputId }}" name="attributes[{{ $key }}]" @required(($field['required'] ?? false) && ! $condition)>
                                                <option value="">Pilih {{ strtolower($field['label']) }}</option>
                                                @foreach ($field['options'] ?? [] as $option)<option value="{{ $option }}" @selected((string) $value === (string) $option)>{{ $option }}</option>@endforeach
                                            </select>
                                            @break
                                        @case('multiselect')
                                            @php
                                                $selectedValues = (array) $value;
                                            @endphp
                                            <select id="{{ $inputId }}" name="attributes[{{ $key }}][]" multiple @required(($field['required'] ?? false) && ! $condition)>
                                                @foreach ($field['options'] ?? [] as $option)<option value="{{ $option }}" @selected(in_array($option, $selectedValues, true))>{{ $option }}</option>@endforeach
                                            </select>
                                            @if (! empty($field['options']))<small>Pilih satu atau beberapa pilihan.</small>@endif
                                            @break
                                        @case('range')
                                            <div class="admin-vendor-range">
                                                <input aria-label="{{ $field['label'] }} minimum" type="number" min="0" step="any" name="attributes[{{ $key }}][min]" value="{{ $value['min'] ?? '' }}" placeholder="Minimum">
                                                <span>sampai</span>
                                                <input aria-label="{{ $field['label'] }} maksimum" type="number" min="0" step="any" name="attributes[{{ $key }}][max]" value="{{ $value['max'] ?? '' }}" placeholder="Maksimum">
                                            </div>
                                            @break
                                        @case('list')
                                            @php
                                                $listValue = old('attributes_list.'.$key, implode("\n", (array) $value));
                                            @endphp
                                            <textarea id="{{ $inputId }}" name="attributes_list[{{ $key }}]" rows="3" placeholder="Satu nilai per baris" @required(($field['required'] ?? false) && ! $condition)>{{ $listValue }}</textarea>
                                            @break
                                        @case('url')
                                            <input id="{{ $inputId }}" type="url" name="attributes[{{ $key }}]" value="{{ $value }}" @required(($field['required'] ?? false) && ! $condition)>
                                            @break
                                        @default
                                            <input id="{{ $inputId }}" type="text" name="attributes[{{ $key }}]" value="{{ $value }}" @required(($field['required'] ?? false) && ! $condition)>
                                    @endswitch
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </fieldset>
    @endif
@endforeach
