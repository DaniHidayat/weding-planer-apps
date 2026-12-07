@if ($cities->isNotEmpty())
    <section class="vendor-discovery">
        <div class="vendor-discovery-hero">
            <div class="vendor-discovery-hero-copy">
                <span class="vendor-discovery-eyebrow">PERSIAPAN HARI ISTIMEWA</span>
                <h2>
                    @if ($recommendationCity)
                        Temukan vendor pernikahan di {{ $recommendationCity->name }}
                    @else
                        Temukan vendor yang cocok untuk kalian
                    @endif
                </h2>
                <p>Pilihan vendor terkurasi untuk membantu setiap momen pernikahan terasa lebih istimewa.</p>
            </div>
            <div class="vendor-discovery-hero-art" aria-hidden="true">
                <span class="vendor-hero-orbit vendor-hero-orbit-one"></span>
                <span class="vendor-hero-orbit vendor-hero-orbit-two"></span>
                <svg viewBox="0 0 120 120" fill="none">
                    <path d="M60 105s-34-22-34-53a34 34 0 1 1 68 0c0 31-34 53-34 53Z" />
                    <path d="M60 65a13 13 0 1 0 0-26 13 13 0 0 0 0 26Z" />
                    <path d="M43 85c7-8 12-17 17-28 5 11 10 20 17 28M48 72l-12-4m36 4 12-4" />
                </svg>
                <span>Direncanakan dengan hati</span>
            </div>
        </div>

        <div class="vendor-discovery-search">
            <div class="vendor-city-picker">
                <label for="vendor-city-list-search">
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M19 10c0 5-7 11-7 11S5 15 5 10a7 7 0 1 1 14 0Z" /><circle cx="12" cy="10" r="2.3" /></svg>
                    Cari kota rekomendasi
                </label>
                <input id="vendor-city-list-search" type="search" placeholder="Ketik nama kota..." autocomplete="off" aria-controls="vendor-city-options" aria-expanded="false" data-city-list-search>
                <div id="vendor-city-options" class="vendor-city-options" role="listbox" aria-label="Pilih kota rekomendasi" hidden>
                    @if ($wedding->venue_city_id)
                        <a class="vendor-city-option {{ (string) $recommendationCityId === (string) $wedding->venue_city_id ? 'active' : '' }}" role="option" aria-selected="{{ (string) $recommendationCityId === (string) $wedding->venue_city_id ? 'true' : 'false' }}" href="{{ route('planner.vendors', ['tab' => 'recommendations']) }}" data-city-option>
                            <span>{{ $wedding->venueCity?->name }}</span><small>Kota venue</small>
                        </a>
                    @endif
                    @foreach ($cities as $city)
                        @if ($city->id !== $wedding->venue_city_id)
                            <a class="vendor-city-option {{ (string) $recommendationCityId === (string) $city->id ? 'active' : '' }}" role="option" aria-selected="{{ (string) $recommendationCityId === (string) $city->id ? 'true' : 'false' }}" href="{{ route('planner.vendors', ['tab' => 'recommendations', 'city_id' => $city->id]) }}" data-city-option>
                                <span>{{ $city->name }}</span>
                            </a>
                        @endif
                    @endforeach
                    <p class="vendor-city-empty" data-city-list-empty hidden>Tidak ada kota yang cocok.</p>
                </div>
            </div>

            @if ($recommendationCity)
                <div class="vendor-search-current">
                    <span>KOTA TERPILIH</span>
                    <strong>{{ $recommendationCity->name }}</strong>
                </div>
                <form method="GET" action="{{ route('planner.vendors') }}" class="vendor-category-filter">
                    <input type="hidden" name="tab" value="recommendations">
                    <input type="hidden" name="city_id" value="{{ $recommendationCity->id }}">
                    <label for="vendor-category-filter">Kategori vendor</label>
                    <select id="vendor-category-filter" name="category" onchange="this.form.requestSubmit()">
                        <option value="">Semua kategori</option>
                        @foreach ($vendorCategories as $category)
                            <option value="{{ $category->id }}" @selected((string) request('category') === (string) $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </form>
            @endif
        </div>

        @if ($recommendationCity)
            @php
                $featuredVendors = $recommendedVendors->where('is_featured', true)->take(4);
            @endphp

            @if ($featuredVendors->isNotEmpty())
                <section class="vendor-featured" aria-labelledby="vendor-featured-title" data-featured-carousel>
                    <div class="vendor-featured-intro">
                        <span class="vendor-section-eyebrow">PILIHAN ADMIN</span>
                        <h2 id="vendor-featured-title">Vendor unggulan</h2>
                        <p>Pilihan istimewa untuk hari pernikahanmu.</p>
                    </div>
                    <div class="vendor-featured-carousel">
                        <div class="vendor-featured-track" data-featured-carousel-track tabindex="0" aria-label="Daftar vendor unggulan">
                            @foreach ($featuredVendors as $featuredVendor)
                                <a class="vendor-featured-card" href="#vendor-{{ $featuredVendor->id }}" aria-label="Lihat detail {{ $featuredVendor->name }}">
                                @if ($featuredVendor->image_url)
                                    <img src="{{ $featuredVendor->image_url }}" alt="" loading="lazy">
                                @else
                                    <span class="vendor-featured-placeholder" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" fill="none"><path d="M12 20s-7-4.2-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.8-7 10-7 10Z" /></svg>
                                    </span>
                                @endif
                                <span class="vendor-featured-copy">
                                    <small>{{ $featuredVendor->category->name }}</small>
                                    <strong>{{ $featuredVendor->name }}</strong>
                                    @if ($featuredVendor->price_min !== null)
                                        <span>Mulai Rp{{ number_format($featuredVendor->price_min, 0, ',', '.') }}</span>
                                    @else
                                        <span>Lihat detail vendor</span>
                                    @endif
                                </span>
                                <span class="vendor-featured-mark" aria-hidden="true">✦</span>
                                </a>
                            @endforeach
                        </div>
                        <div class="vendor-featured-controls" aria-label="Kontrol vendor unggulan">
                            <div class="vendor-featured-arrows">
                                <button class="vendor-featured-arrow" type="button" aria-label="Vendor sebelumnya" data-featured-carousel-control="-1" disabled>←</button>
                                <button class="vendor-featured-arrow" type="button" aria-label="Vendor berikutnya" data-featured-carousel-control="1">→</button>
                            </div>
                            <div class="vendor-featured-progress" aria-hidden="true"><span data-featured-carousel-progress></span></div>
                            <span class="vendor-featured-count" aria-live="polite"><span data-featured-carousel-current>1</span>/<span>{{ $featuredVendors->count() }}</span></span>
                        </div>
                    </div>
                </section>
            @endif

            <section class="vendor-results" aria-labelledby="vendor-results-title">
                <div class="vendor-section-heading vendor-results-heading">
                    <div>
                        <span class="vendor-section-eyebrow">REKOMENDASI MASTER VENDOR</span>
                        <h2 id="vendor-results-title">Vendor untuk {{ $recommendationCity->name }}</h2>
                        <p>Bandingkan layanan dan hubungi vendor yang paling sesuai.</p>
                    </div>
                    <span class="vendor-results-count">{{ $recommendedVendors->count() }} <small>vendor</small></span>
                </div>

                @if ($recommendedVendors->isEmpty())
                    <div class="card empty-state vendor-empty-state">
                        @if (request('category'))
                            <strong>Tidak ada rekomendasi untuk kategori ini</strong>
                            <p>Coba kategori lain atau lihat semua vendor di {{ $recommendationCity->name }}.</p>
                            <a class="button button-quiet" href="{{ route('planner.vendors', ['tab' => 'recommendations', 'city_id' => $recommendationCity->id]) }}">Lihat semua kategori</a>
                        @else
                            <strong>Belum ada rekomendasi di kota ini</strong>
                            <p>Vendor pilihan akan muncul di sini setelah tersedia untuk {{ $recommendationCity->name }}.</p>
                        @endif
                    </div>
                @else
                    <div class="vendor-results-list">
                        @foreach ($recommendedVendors as $recommendation)
                            <article id="vendor-{{ $recommendation->id }}" class="card vendor-result-card">
                                <div class="vendor-result-media">
                                    @if ($recommendation->image_url)
                                        <img src="{{ $recommendation->image_url }}" alt="Gambar {{ $recommendation->name }}" loading="lazy">
                                    @else
                                        <div class="vendor-result-placeholder" aria-hidden="true">
                                            <svg viewBox="0 0 24 24" fill="none"><path d="M12 20s-7-4.2-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.8-7 10-7 10Z" /><path d="m9 12 2 2 4-4" /></svg>
                                            <span>{{ $recommendation->category->name }}</span>
                                        </div>
                                    @endif
                                </div>

                                <div class="vendor-result-copy">
                                    <div class="vendor-result-badges">
                                        <span class="recommendation-category">{{ $recommendation->category->name }}</span>
                                        @if ($recommendation->is_verified)<span class="recommendation-badge verified">Terverifikasi</span>@endif
                                        @if ($recommendation->is_featured)<span class="recommendation-badge featured">Unggulan</span>@endif
                                    </div>
                                    <h3>{{ $recommendation->name }}</h3>
                                    <p class="vendor-result-location">
                                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M19 10c0 5-7 11-7 11S5 15 5 10a7 7 0 1 1 14 0Z" /><circle cx="12" cy="10" r="2.3" /></svg>
                                        {{ $recommendation->city->name }}@if ($recommendation->address) · {{ $recommendation->address }}@endif
                                    </p>
                                    @if ($recommendation->tagline)
                                        <p class="vendor-result-tagline">{{ $recommendation->tagline }}</p>
                                    @elseif ($recommendation->description)
                                        <p class="vendor-result-description">{{ \Illuminate\Support\Str::limit($recommendation->description, 220) }}</p>
                                    @endif
                                    @php
                                        $cardDetails = $recommendation->cardDetails();
                                    @endphp
                                    @if ($cardDetails !== [] || $recommendation->pic || $recommendation->note)
                                        <details class="vendor-result-detail-disclosure">
                                            <summary>Lihat detail</summary>
                                            @if ($cardDetails !== [])
                                                <ul class="recommendation-details vendor-result-details">
                                                    @foreach ($cardDetails as $detail)
                                                        <li><span>{{ $detail['label'] }}</span><strong>{{ $detail['value'] }}</strong></li>
                                                    @endforeach
                                                </ul>
                                            @endif
                                            @if ($recommendation->pic)<p class="vendor-result-pic">PIC: {{ $recommendation->pic }}</p>@endif
                                            @if ($recommendation->note)<p class="recommendation-note">{{ $recommendation->note }}</p>@endif
                                        </details>
                                    @endif
                                </div>

                                <aside class="vendor-result-aside">
                                    <div class="vendor-result-price">
                                        @if ($recommendation->price_min !== null)
                                            @php
                                                $hasPriceRange = $recommendation->price_max !== null
                                                    && $recommendation->price_max !== $recommendation->price_min;
                                            @endphp
                                            <span class="vendor-result-price-label">{{ $hasPriceRange ? 'Kisaran harga' : 'Harga mulai' }}</span>
                                            <div class="vendor-result-price-range">
                                                <strong>Rp{{ number_format($recommendation->price_min, 0, ',', '.') }}
                                                @if ($hasPriceRange)
                                                    <span>– Rp{{ number_format($recommendation->price_max, 0, ',', '.') }}</span>
                                                @endif
                                                </strong>
                                            </div>
                                            @if ($recommendation->price_unit)
                                                <span class="vendor-result-price-unit">Harga per {{ ['paket' => 'paket', 'pax' => 'orang', 'jam' => 'jam', 'hari' => 'hari', 'item' => 'item'][$recommendation->price_unit] ?? $recommendation->price_unit }}</span>
                                            @endif
                                        @else
                                            <span class="vendor-result-price-label">Informasi harga</span>
                                            <strong class="vendor-price-contact">Hubungi vendor</strong>
                                            <span class="vendor-result-price-unit">untuk penawaran</span>
                                        @endif
                                    </div>
                                    @php
                                        $contactNumber = preg_replace('/\D+/', '', (string) $recommendation->whatsapp);
                                        if (str_starts_with($contactNumber, '0')) {
                                            $contactNumber = '62'.substr($contactNumber, 1);
                                        }
                                    @endphp
                                    <div class="vendor-result-actions">
                                        <form method="POST" action="{{ route('planner.vendor-recommendations.store', $recommendation->id) }}">@csrf<button class="button button-primary button-small" type="submit">＋ Pilih vendor</button></form>
                                        @if ($contactNumber)
                                            <a class="button button-quiet button-small vendor-result-whatsapp-link" href="https://wa.me/{{ $contactNumber }}" target="_blank" rel="noopener noreferrer">WhatsApp ↗</a>
                                        @endif
                                    </div>
                                </aside>
                            </article>
                        @endforeach
                    </div>
                @endif
            </section>
        @else
            <div class="card empty-state vendor-empty-state">
                <strong>Pilih kota untuk melihat rekomendasi</strong>
                <p>Pilihan kota ini hanya untuk pencarian dan tidak mengubah kota venue wedding.</p>
            </div>
        @endif
    </section>
@else
    <div class="card empty-state vendor-empty-state">
        <strong>Belum ada pilihan kota</strong>
        <p>Minta admin menambahkan kota di data master terlebih dahulu.</p>
    </div>
@endif
