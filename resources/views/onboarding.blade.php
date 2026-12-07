@extends('layouts.auth', ['title' => 'Buat rencana pernikahan — Bismillah Nikah'])

@section('content')
    <style>
        .onboarding-progress{display:flex;gap:8px;margin:0 0 22px}.onboarding-progress span{height:4px;flex:1;border-radius:4px;background:#e8ece5}.onboarding-progress span.is-active{background:#718b78}.onboarding-step[hidden],.onboarding-step .field[hidden],.budget-scenario-preview[hidden]{display:none}.onboarding-step-title{margin-bottom:5px;font:600 21px Georgia,serif}.onboarding-step-copy{margin:0 0 18px;font-size:12px}.onboarding-actions{display:flex;gap:9px;margin-top:18px}.onboarding-actions .button{margin-top:0}.onboarding-actions .button.secondary{flex:0 0 35%}.onboarding-actions .button:not(.secondary){flex:1}.budget-choice-list{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:9px;margin:14px 0}.budget-choice{position:relative;display:grid;gap:6px;padding:12px;border:1px solid #e4e9e2;border-radius:10px;background:#fff;cursor:pointer}.budget-choice:has(input:checked){border-color:#718b78;background:#f2f6f1;box-shadow:0 0 0 2px rgba(113,139,120,.12)}.budget-choice input{position:absolute;top:12px;right:12px;width:16px;height:16px}.budget-choice strong{padding-right:20px;color:#25352e;font-size:13px}.budget-choice small{color:#829087;font-size:10px;line-height:1.45}.budget-scenario-preview{margin:12px 0;padding:13px;border:1px solid #e8ece5;border-radius:10px;background:#fafbf9}.budget-scenario-preview h3{margin:0 0 8px;font-size:12px}.budget-scenario-preview p{margin:0 0 9px;color:#829087;font-size:10px}.budget-scenario-preview ul{display:grid;gap:6px;margin:0;padding:0;list-style:none}.budget-scenario-preview li{display:flex;justify-content:space-between;gap:12px;color:#68766d;font-size:10px}.budget-scenario-preview li strong{color:#25352e;white-space:nowrap}.onboarding-step .error{display:block}.onboarding-submit{gap:9px}.onboarding-spinner{width:15px;height:15px;flex:0 0 15px;border:2px solid rgba(255,255,255,.4);border-top-color:#fff;border-radius:50%;animation:onboarding-spin .7s linear infinite}.onboarding-spinner[hidden]{display:none}@keyframes onboarding-spin{to{transform:rotate(360deg)}}
        @media(max-width:480px){.budget-choice-list{grid-template-columns:1fr}.onboarding-actions .button.secondary{flex-basis:30%}}
    </style>
    <div class="eyebrow">LANGKAH 1 DARI 2</div>
    <h1>Rencana kalian dimulai di sini</h1>
    <p>Isi informasi pernikahan, lalu pilih cara menyusun anggaran. Skenario bisa diubah nanti.</p>
    <div class="onboarding-progress" aria-label="Progres pembuatan rencana">
        <span class="is-active" data-onboarding-progress></span>
        <span data-onboarding-progress></span>
    </div>
    <form method="POST" action="{{ route('onboarding.store') }}" data-onboarding-wizard>
        @csrf
        <section class="onboarding-step" data-onboarding-step="1">
            <h2 class="onboarding-step-title">Informasi pernikahan</h2>
            <p class="onboarding-step-copy">Informasi ini membantu kami menyiapkan timeline dan checklist yang sesuai.</p>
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
                @error('venue_city_id')<small class="error">{{ $message }}</small>@enderror
            </div>
            <div class="onboarding-actions">
                <button class="button" type="button" data-onboarding-next>Lanjut pilih anggaran</button>
            </div>
        </section>

        <section class="onboarding-step" data-onboarding-step="2" hidden>
            <h2 class="onboarding-step-title">Pilih rencana anggaran</h2>
            <p class="onboarding-step-copy">Belum yakin? Pilih skenario sebagai panduan, atau atur sendiri. Semua bisa disesuaikan nanti.</p>
            <div class="budget-choice-list" role="radiogroup" aria-label="Cara menyusun anggaran">
                @foreach ($scenarios as $scenario)
                    <label class="budget-choice">
                        <input
                            type="radio"
                            name="budget_mode"
                            value="scenario"
                            data-onboarding-budget-mode
                            data-scenario-id="{{ $scenario->id }}"
                            data-scenario-name="{{ $scenario->name }}"
                            data-scenario-amount="{{ $scenario->amount }}"
                            data-scenario-items="{{ $scenario->items->map(fn ($item) => ['label' => $item->label, 'amount' => (int) $item->amount])->toJson() }}"
                            @checked(old('budget_scenario_id') === $scenario->id)
                            @if ($loop->first) required @endif
                        >
                        <strong>{{ $scenario->name }}</strong>
                        <small>Contoh {{ $scenario->items->count() }} alokasi. Nominal dan kategori bisa kamu sesuaikan nanti.</small>
                    </label>
                @endforeach
                <label class="budget-choice">
                    <input type="radio" name="budget_mode" value="custom" data-onboarding-budget-mode @checked(old('budget_mode') === 'custom')>
                    <strong>Atur sendiri</strong>
                    <small>Tentukan total anggaran tanpa membuat rincian otomatis.</small>
                </label>
            </div>
            <input type="hidden" name="budget_scenario_id" value="{{ old('budget_scenario_id') }}" data-onboarding-scenario-id>
            @error('budget_scenario_id')<small class="error">{{ $message }}</small>@enderror
            <div class="budget-scenario-preview" data-onboarding-scenario-preview hidden>
                <h3 data-onboarding-scenario-heading></h3>
                <p>Ini hanya contoh pembagian anggaran. Setiap item bisa kamu ubah setelah rencana dibuat.</p>
                <ul data-onboarding-scenario-items></ul>
            </div>
            <div class="field" data-onboarding-custom-budget>
                <label for="total_budget">Total anggaran yang direncanakan</label>
                <span class="currency-input-wrap"><span class="currency-input-prefix" aria-hidden="true">Rp</span><input id="total_budget" name="total_budget" type="text" inputmode="numeric" autocomplete="off" data-currency-input data-currency-min="0" value="{{ old('total_budget') }}" placeholder="Contoh: 50.000.000"></span>
                @error('total_budget')<small class="error">{{ $message }}</small>@enderror
            </div>
            <div class="field">
                <label for="savings_target">Target tabungan</label>
                <span class="currency-input-wrap"><span class="currency-input-prefix" aria-hidden="true">Rp</span><input id="savings_target" name="savings_target" type="text" inputmode="numeric" autocomplete="off" data-currency-input data-currency-min="0" value="{{ number_format((int) old('savings_target', 0), 0, ',', '.') }}" required></span>
                <small class="form-hint">Boleh isi 0 jika belum menentukan target tabungan.</small>
            </div>
            <div class="onboarding-actions">
                <button class="button secondary" type="button" data-onboarding-back>Kembali</button>
                <button class="button onboarding-submit" type="submit" data-onboarding-submit>
                    <span data-onboarding-submit-label>Buat rencana</span>
                    <span class="onboarding-spinner" aria-hidden="true" hidden></span>
                </button>
            </div>
        </section>
    </form>
@endsection

@push('scripts')
    <script src="{{ asset('js/rupiah-input.js') }}?v={{ filemtime(public_path('js/rupiah-input.js')) }}"></script>
    <script src="{{ asset('js/city-combobox.js') }}?v={{ filemtime(public_path('js/city-combobox.js')) }}"></script>
    <script src="{{ asset('js/onboarding-wizard.js') }}?v={{ filemtime(public_path('js/onboarding-wizard.js')) }}"></script>
@endpush
