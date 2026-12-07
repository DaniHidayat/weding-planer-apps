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
        <div class="field"><label for="venue_city_id">Kota venue</label><select id="venue_city_id" name="venue_city_id" required><option value="">Pilih kota venue</option>@foreach ($cities as $city)<option value="{{ $city->id }}" @selected((string) old('venue_city_id') === (string) $city->id)>{{ $city->name }}</option>@endforeach</select></div>
        <div class="field"><label for="total_budget">Total anggaran</label><span class="currency-input-wrap"><span class="currency-input-prefix" aria-hidden="true">Rp</span><input id="total_budget" name="total_budget" type="text" inputmode="numeric" autocomplete="off" data-currency-input data-currency-min="0" value="{{ number_format((int) old('total_budget', 0), 0, ',', '.') }}" required></span></div>
        <div class="field"><label for="savings_target">Target tabungan</label><span class="currency-input-wrap"><span class="currency-input-prefix" aria-hidden="true">Rp</span><input id="savings_target" name="savings_target" type="text" inputmode="numeric" autocomplete="off" data-currency-input data-currency-min="0" value="{{ number_format((int) old('savings_target', 0), 0, ',', '.') }}" required></span></div>
        <button class="button" type="submit">Buat rencana</button>
    </form>
@endsection

@push('scripts')
    <script src="{{ asset('js/rupiah-input.js') }}?v={{ filemtime(public_path('js/rupiah-input.js')) }}"></script>
@endpush
