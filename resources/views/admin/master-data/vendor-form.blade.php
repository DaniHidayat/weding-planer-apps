<div class="admin-grid-form">
    <label>Kota<select name="city_id" required><option value="">Pilih kota</option>@foreach ($cities as $city)<option value="{{ $city->id }}" @selected((string) old('city_id', $item?->city_id) === (string) $city->id)>{{ $city->name }}</option>@endforeach</select></label>
    <label>Kategori<select name="vendor_category_id" required><option value="">Pilih kategori</option>@foreach ($categories as $category)<option value="{{ $category->id }}" @selected((string) old('vendor_category_id', $item?->vendor_category_id) === (string) $category->id)>{{ $category->name }}</option>@endforeach</select></label>
    <label>Nama vendor<input name="name" value="{{ old('name', $item?->name) }}" required></label>
    <label>Nomor telepon<input name="phone" type="tel" value="{{ old('phone', $item?->phone) }}"></label>
    <label>Nama PIC<input name="pic" value="{{ old('pic', $item?->pic) }}"></label>
    <div class="admin-vendor-image-field admin-full-width" data-image-preview>
        <label for="vendor-image-{{ $item?->id ?? 'new' }}">Gambar vendor</label>
        <input id="vendor-image-{{ $item?->id ?? 'new' }}" name="image" type="file" accept="image/jpeg,image/png,image/webp" data-image-preview-input>
        <small>JPG, PNG, atau WebP. Maksimal 5 MB.</small>
        <div class="admin-vendor-image-preview">
            <img data-image-preview-output @if ($item?->image_url) src="{{ $item->image_url }}" alt="Pratinjau gambar {{ $item->name }}" @else hidden alt="" @endif>
            <span data-image-preview-placeholder @if ($item?->image_url) hidden @endif>Pilih gambar untuk melihat pratinjau.</span>
        </div>
    </div>
    <label>Tautan website / kontak<input name="website_url" type="url" value="{{ old('website_url', $item?->website_url) }}"></label>
    <label class="admin-full-width">Catatan<textarea name="note" rows="3">{{ old('note', $item?->note) }}</textarea></label>
    @if ($item)
        <input type="hidden" name="is_active" value="0">
        <label class="admin-checkbox"><input type="checkbox" name="is_active" value="1" @checked((bool) old('is_active', $item->is_active))> Aktif dan direkomendasikan</label>
    @else
        <input type="hidden" name="is_active" value="1">
    @endif
</div>
