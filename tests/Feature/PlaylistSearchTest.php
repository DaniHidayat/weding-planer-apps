<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Wedding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PlaylistSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_youtube_search_selection_populates_a_song_that_can_be_saved_with_a_moment(): void
    {
        $user = $this->authenticatePlanner('playlist-search@example.test');
        config(['services.youtube.api_key' => 'test-youtube-key']);

        Http::fake([
            'www.googleapis.com/youtube/v3/search*' => Http::response([
                'items' => [
                    [
                        'id' => ['videoId' => 'dQw4w9WgXcQ'],
                        'snippet' => ['title' => 'Perfect', 'channelTitle' => 'Ed Sheeran'],
                    ],
                    [
                        'id' => ['videoId' => 'invalid'],
                        'snippet' => ['title' => 'Hasil tidak valid', 'channelTitle' => 'Unknown'],
                    ],
                ],
            ]),
        ]);

        $this->get('/playlist')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Playlist/Index')
                ->where('itemsTotal', 0)
                ->has('items.data', 0))
            ->assertDontSee('test-youtube-key');

        $this->getJson('/planner/playlist/search?q=Perfect')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Perfect')
            ->assertJsonPath('data.0.artist', 'Ed Sheeran')
            ->assertJsonPath('data.0.url', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ')
            ->assertJsonPath('data.0.thumbnail', 'https://img.youtube.com/vi/dQw4w9WgXcQ/mqdefault.jpg');

        Http::assertSent(function (ClientRequest $request): bool {
            parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

            return ($query['key'] ?? null) === 'test-youtube-key'
                && ($query['q'] ?? null) === 'Perfect'
                && ($query['type'] ?? null) === 'video'
                && ($query['videoCategoryId'] ?? null) === '10';
        });

        $this->post('/planner/playlist-songs', [
            'title' => 'Perfect',
            'artist' => 'Ed Sheeran',
            'moment' => 'akad',
            'url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
        ])->assertRedirect(route('planner.playlist'));

        $this->assertDatabaseHas('playlist_songs', [
            'wedding_id' => $user->currentWedding()->id,
            'title' => 'Perfect',
            'artist' => 'Ed Sheeran',
            'moment' => 'akad',
            'url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
        ]);

        $this->get('/playlist')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Playlist/Index')
                ->where('items.data.0.thumbnail', 'https://img.youtube.com/vi/dQw4w9WgXcQ/mqdefault.jpg'));
    }

    public function test_youtube_search_reports_missing_api_key(): void
    {
        $this->authenticatePlanner('playlist-no-key@example.test');
        config(['services.youtube.api_key' => null]);

        $this->getJson('/planner/playlist/search?q=lagu')
            ->assertServiceUnavailable()
            ->assertJsonPath('message', 'Pencarian YouTube belum dikonfigurasi. Tambahkan YOUTUBE_API_KEY di file apps/.env.');

        Http::assertNothingSent();
    }

    private function authenticatePlanner(string $email): User
    {
        $user = User::create([
            'name' => 'Pengantin',
            'email' => $email,
            'password' => 'password-123',
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();
        $wedding = Wedding::create([
            'owner_id' => $user->id,
            'groom_name' => 'Naufal',
            'bride_name' => 'Naura',
            'wedding_date' => now()->addMonths(6)->toDateString(),
            'total_budget' => 75_000_000,
            'savings_target' => 50_000_000,
        ]);
        $user->weddings()->attach($wedding->id, ['role' => 'owner']);

        $this->actingAs($user)->withSession([
            'auth_absolute_expires_at' => now()->addDay()->timestamp,
        ]);

        return $user;
    }
}
