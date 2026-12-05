@extends('layouts.planner')

@section('content')
    <x-page-heading title="Playlist pernikahan" subtitle="Pilih lagu untuk menemani setiap momen istimewa.">
        <x-slot:action>
            <details class="inline-form">
                <summary class="button button-primary">＋ Tambah lagu</summary>
                <div class="form-popover">
                    <form method="POST" action="{{ route('planner.resources.store', ['resource' => 'playlist-songs']) }}" data-playlist-search-form>
                        @csrf
                        <div class="form-field playlist-search-field">
                            <label for="playlist-song-query">Cari judul lagu di YouTube</label>
                            <div class="playlist-search-control">
                                <input id="playlist-song-query" type="search" maxlength="100" placeholder="Contoh: A Thousand Years" autocomplete="off" data-youtube-query>
                                <button class="button button-quiet" type="button" data-youtube-search data-search-url="{{ route('planner.playlist.search') }}">Cari</button>
                            </div>
                            <small class="form-hint playlist-search-status" role="status" aria-live="polite" data-youtube-search-status></small>
                        </div>
                        <div class="playlist-search-results" aria-live="polite" data-youtube-search-results></div>
                        <div class="playlist-song-preview" data-youtube-selected-preview hidden>
                            <img src="" alt="" loading="lazy" data-youtube-selected-thumbnail>
                            <div>
                                <small>Lagu dipilih</small>
                                <strong data-youtube-selected-title></strong>
                                <span data-youtube-selected-artist></span>
                            </div>
                        </div>
                        <input name="title" type="hidden" data-youtube-song-title>
                        <input name="artist" type="hidden" data-youtube-song-artist>
                        <div class="form-grid">
                            <div class="form-field">
                                <label for="playlist-song-moment">Momen</label>
                                <select id="playlist-song-moment" name="moment" required>
                                    <option value="">Pilih momen</option>
                                    <option value="akad">Akad</option>
                                    <option value="masuk">Masuk</option>
                                    <option value="makan">Resepsi</option>
                                    <option value="penutup">Penutup</option>
                                </select>
                            </div>
                            <div class="form-field">
                                <label for="playlist-song-url">Link YouTube</label>
                                <input id="playlist-song-url" name="url" type="url" placeholder="Terisi otomatis" readonly data-youtube-song-url>
                            </div>
                        </div>
                        <div class="dialog-actions">
                            <button class="button button-quiet" type="button" data-cancel-details>Batal</button>
                            <button class="button button-primary" type="submit" disabled data-youtube-song-submit>Simpan lagu</button>
                        </div>
                    </form>
                </div>
            </details>
        </x-slot:action>
    </x-page-heading>
    <div class="summary-strip">
        <div class="card summary-item"><small>Total lagu</small><strong>{{ $items->count() }}</strong></div>
        <div class="card summary-item"><small>Momen terisi</small><strong>{{ $items->pluck('moment')->unique()->count() }}</strong></div>
        <div class="card summary-item"><small>Akad</small><strong>{{ $items->where('moment', 'akad')->count() }}</strong></div>
        <div class="card summary-item"><small>Resepsi</small><strong>{{ $items->where('moment', 'makan')->count() }}</strong></div>
    </div>
    @foreach (['akad' => 'Akad', 'masuk' => 'Masuk', 'makan' => 'Resepsi', 'penutup' => 'Penutup'] as $moment => $label)
        @php($songs = $items->where('moment', $moment))
        @if ($songs->isNotEmpty())
            <section style="margin-bottom:17px">
                <div class="section-head"><h2 class="section-title">{{ $label }}</h2><span class="small muted">{{ $songs->count() }} lagu</span></div>
                <div class="card">
                    @foreach ($songs as $index => $song)
                        <div class="song-row">
                            @php($thumbnailUrl = $song->youtubeThumbnailUrl())
                            <div class="playlist-song-thumbnail">
                                @if ($thumbnailUrl)
                                    <img src="{{ $thumbnailUrl }}" alt="" loading="lazy">
                                @else
                                    <span aria-hidden="true">♫</span>
                                @endif
                            </div>
                            <div class="song-copy"><strong>{{ $song->title }}</strong><small>{{ $song->artist }}</small></div>
                            @if ($song->url)<a class="button button-quiet button-small" href="{{ $song->url }}" target="_blank" rel="noopener noreferrer">Buka lagu</a>@endif
                            <div class="table-actions">
                                <details class="inline-form"><summary class="button button-quiet button-small">Ubah</summary><div class="form-popover">@include('planner.partials.resource-form', ['resource' => 'playlist-songs', 'fields' => $forms['playlist-songs'], 'item' => $song])</div></details>
                                <form class="inline-delete" method="POST" action="{{ route('planner.resources.destroy', ['resource' => 'playlist-songs', 'id' => $song->id]) }}">@csrf @method('DELETE')<button class="button button-danger button-small" type="submit">Hapus</button></form>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
    @endforeach
    @if ($items->isEmpty())
        <div class="card empty-state"><div class="empty-icon">♫</div><strong>Playlist masih kosong</strong><p>Tambahkan lagu favorit untuk momen akad, masuk, atau resepsi.</p></div>
    @endif
@endsection
