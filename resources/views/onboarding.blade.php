@extends('layouts.auth', ['title' => 'Buat rencana pernikahan — Bismillah Nikah'])

@section('content')
    <div class="eyebrow">LANGKAH 1 DARI 3</div>
    <h1>Rencana kalian dimulai di sini</h1>
    <p>Isi detail dasar. Timeline dan checklist administrasi akan dibuat otomatis.</p>
    <form method="POST" action="{{ route('onboarding.store') }}">
        @csrf
        <div class="field"><label for="bride_name">Nama calon pengantin wanita</label><input id="bride_name" name="bride_name" value="{{ old('bride_name') }}" required></div>
        <div class="field"><label for="groom_name">Nama calon pengantin pria</label><input id="groom_name" name="groom_name" value="{{ old('groom_name') }}" required></div>
        <div class="field"><label for="wedding_date">Tanggal pernikahan</label><input id="wedding_date" name="wedding_date" type="date" min="{{ now()->toDateString() }}" value="{{ old('wedding_date', session('registration_wedding_date')) }}" required></div>
        <div class="field">
            <label for="venue-city-search">Kota venue</label>
            <div class="city-combobox" data-city-combobox>
                @php($selectedCity = $cities->firstWhere('id', (string) old('venue_city_id')))
                <input
                    id="venue-city-search"
                    type="search"
                    value="{{ $selectedCity?->name }}"
                    placeholder="Cari nama kota..."
                    autocomplete="off"
                    role="combobox"
                    aria-autocomplete="list"
                    aria-haspopup="listbox"
                    aria-expanded="false"
                    aria-controls="venue-city-options"
                    data-city-combobox-input
                    required
                >
                <input type="hidden" name="venue_city_id" value="{{ old('venue_city_id') }}" data-city-combobox-value>
                <div id="venue-city-options" class="city-combobox-options" role="listbox" aria-label="Hasil pencarian kota" data-city-combobox-options hidden>
                    <p class="city-combobox-message" data-city-combobox-prompt hidden>Ketik minimal 1 karakter untuk mencari kota.</p>
                    @foreach ($cities as $city)
                        <button
                            class="city-combobox-option"
                            type="button"
                            role="option"
                            aria-selected="{{ (string) old('venue_city_id') === (string) $city->id ? 'true' : 'false' }}"
                            data-city-combobox-option
                            data-value="{{ $city->id }}"
                            data-label="{{ $city->name }}"
                        >{{ $city->name }}</button>
                    @endforeach
                    <p class="city-combobox-message" data-city-combobox-empty hidden>Tidak ada kota yang cocok.</p>
                </div>
            </div>
        </div>
        <div class="field"><label for="total_budget">Total anggaran</label><span class="currency-input-wrap"><span class="currency-input-prefix" aria-hidden="true">Rp</span><input id="total_budget" name="total_budget" type="text" inputmode="numeric" autocomplete="off" data-currency-input data-currency-min="0" value="{{ number_format((int) old('total_budget', 0), 0, ',', '.') }}" required></span></div>
        <div class="field"><label for="savings_target">Target tabungan</label><span class="currency-input-wrap"><span class="currency-input-prefix" aria-hidden="true">Rp</span><input id="savings_target" name="savings_target" type="text" inputmode="numeric" autocomplete="off" data-currency-input data-currency-min="0" value="{{ number_format((int) old('savings_target', 0), 0, ',', '.') }}" required></span></div>
        <button class="button" type="submit">Buat rencana</button>
    </form>
@endsection

@push('scripts')
    <script src="{{ asset('js/rupiah-input.js') }}?v={{ filemtime(public_path('js/rupiah-input.js')) }}"></script>
    <script src="{{ asset('js/city-combobox.js') }}?v={{ filemtime(public_path('js/city-combobox.js')) }}"></script>
@endpush
