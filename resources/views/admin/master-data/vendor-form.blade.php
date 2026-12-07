@php
    $formId = $item?->id ?? 'new';
@endphp
<div class="admin-grid-form" data-vendor-form>
    <div class="admin-vendor-section-heading admin-full-width"><strong>Informasi umum</strong><small>Data ini ditampilkan pada rekomendasi vendor.</small></div>
    <label>Kota<select name="city_id" required><option value="">Pilih kota</option>@foreach ($cities as $city)<option value="{{ $city->id }}" @selected((string) old('city_id', $item?->city_id) === (string) $city->id)>{{ $city->name }}</option>@endforeach</select></label>
    <label>Kategori<select name="vendor_category_id" required data-vendor-category-select><option value="">Pilih kategori</option>@foreach ($categories as $category)<option value="{{ $category->id }}" @selected((string) old('vendor_category_id', $item?->vendor_category_id) === (string) $category->id)>{{ $category->name }}</option>@endforeach</select></label>
    <label>Nama vendor<input name="name" value="{{ old('name', $item?->name) }}" maxlength="255" required></label>
    <label>Tagline<input name="tagline" value="{{ old('tagline', $item?->tagline) }}" maxlength="120" placeholder="Ringkasan singkat vendor"></label>
    <label class="admin-full-width">Deskripsi<textarea name="description" rows="3" maxlength="10000">{{ old('description', $item?->description) }}</textarea></label>
    <label>Harga mulai<span class="currency-input-wrap"><span class="currency-input-prefix" aria-hidden="true">Rp</span><input name="price_min" type="number" min="0" step="1" value="{{ old('price_min', $item?->price_min) }}"></span></label>
    <label>Harga maksimum<span class="currency-input-wrap"><span class="currency-input-prefix" aria-hidden="true">Rp</span><input name="price_max" type="number" min="0" step="1" value="{{ old('price_max', $item?->price_max) }}"></span></label>
    <label>Satuan harga<select name="price_unit"><option value="">Pilih satuan</option>@foreach (['paket' => 'per paket', 'pax' => 'per pax', 'jam' => 'per jam', 'hari' => 'per hari', 'item' => 'per item'] as $value => $label)<option value="{{ $value }}" @selected(old('price_unit', $item?->price_unit) === $value)>{{ $label }}</option>@endforeach</select></label>
    <label>Alamat<input name="address" value="{{ old('address', $item?->address) }}" maxlength="255"></label>

    @include('admin.master-data.vendor-category-fields', ['formId' => $formId, 'item' => $item])

    <div class="admin-vendor-section-heading admin-full-width"><strong>Kontak & media</strong><small>Tambahkan cara customer menghubungi dan melihat portofolio vendor.</small></div>
    <label>Nomor telepon<input name="phone" type="tel" value="{{ old('phone', $item?->phone) }}" placeholder="08xx"></label>
    <label>WhatsApp<input name="whatsapp" type="tel" value="{{ old('whatsapp', $item?->whatsapp) }}" placeholder="628xxxxxxxxxx"><small>Gunakan kode negara 62.</small></label>
    <label>Nama PIC<input name="pic" value="{{ old('pic', $item?->pic) }}" maxlength="255"></label>
    <label>Email<input name="email" type="email" value="{{ old('email', $item?->email) }}" maxlength="255"></label>
    <label>Website / kontak<input name="website_url" type="url" value="{{ old('website_url', $item?->website_url) }}" maxlength="2048"></label>
    <label>Instagram<input name="instagram" value="{{ old('instagram', $item?->instagram) }}" maxlength="255" placeholder="username atau tautan"></label>
    <label class="admin-full-width">Video portofolio<input name="video_url" type="url" value="{{ old('video_url', $item?->video_url) }}" maxlength="2048" placeholder="Tautan YouTube atau Instagram"></label>
    <div class="admin-vendor-image-field admin-full-width" data-image-preview>
        <label for="vendor-image-{{ $formId }}">Foto utama vendor</label>
        <input id="vendor-image-{{ $formId }}" name="image" type="file" accept="image/jpeg,image/png,image/webp" data-image-preview-input>
        <small>JPG, PNG, atau WebP. Maksimal 5 MB.</small>
        <div class="admin-vendor-image-preview">
            <img data-image-preview-output @if ($item?->image_url) src="{{ $item->image_url }}" alt="Pratinjau gambar {{ $item->name }}" @else hidden alt="" @endif>
            <span data-image-preview-placeholder @if ($item?->image_url) hidden @endif>Pilih gambar untuk melihat pratinjau.</span>
        </div>
    </div>
    <label class="admin-full-width">Catatan tambahan<textarea name="note" rows="3" maxlength="10000">{{ old('note', $item?->note) }}</textarea></label>

    <div class="admin-vendor-section-heading admin-full-width"><strong>Publikasi & kurasi</strong><small>Vendor hanya muncul sebagai rekomendasi jika statusnya dipublikasikan.</small></div>
    <label>Status rekomendasi<select name="status" required><option value="draft" @selected(old('status', $item?->status ?? 'draft') === 'draft')>Draft</option><option value="published" @selected(old('status', $item?->status ?? 'draft') === 'published')>Dipublikasikan</option><option value="archived" @selected(old('status', $item?->status ?? 'draft') === 'archived')>Diarsipkan</option></select></label>
    <input type="hidden" name="is_verified" value="0">
    <label class="admin-checkbox"><input type="checkbox" name="is_verified" value="1" @checked((bool) old('is_verified', $item?->is_verified))> Terverifikasi</label>
    <input type="hidden" name="is_featured" value="0">
    <label class="admin-checkbox"><input type="checkbox" name="is_featured" value="1" @checked((bool) old('is_featured', $item?->is_featured))> Tampilkan sebagai unggulan</label>
</div>
