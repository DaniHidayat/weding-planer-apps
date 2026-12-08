<?php

namespace Tests\Feature;

use App\Models\BudgetItem;
use App\Models\City;
use App\Models\GiftItem;
use App\Models\PlaylistSong;
use App\Models\TimelineTask;
use App\Models\User;
use App\Models\Wedding;
use App\Services\TimelineGenerator;
use Database\Seeders\BudgetScenarioSeeder;
use Database\Seeders\GiftItemTemplateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class WeddingApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_cannot_list_or_read_another_weddings_records(): void
    {
        [$firstUser, $firstWedding] = $this->makeWedding('one@example.test');
        [, $secondWedding] = $this->makeWedding('two@example.test');
        $visible = BudgetItem::withoutGlobalScopes()->forceCreate([
            'wedding_id' => $firstWedding->id,
            'event' => 'resepsi',
            'category' => 'Catering',
            'name' => 'Catering milik sendiri',
            'amount_due' => 5_000_000,
        ]);
        $private = BudgetItem::withoutGlobalScopes()->forceCreate([
            'wedding_id' => $secondWedding->id,
            'event' => 'resepsi',
            'category' => 'Catering',
            'name' => 'Catering privat',
            'amount_due' => 9_000_000,
        ]);

        $response = $this->actingAs($firstUser)
            ->withSession(['auth_absolute_expires_at' => now()->addDay()->timestamp])
            ->getJson('/api/v1/budget-items');

        $response->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonFragment(['name' => 'Catering milik sendiri'])
            ->assertJsonMissing(['name' => 'Catering privat']);

        $this->getJson("/api/v1/budget-items/{$private->id}")->assertNotFound();
        $this->getJson("/api/v1/budget-items/{$visible->id}")->assertOk();
    }

    public function test_playlist_songs_can_be_reordered_and_the_order_is_persisted(): void
    {
        [$user, $wedding] = $this->makeWedding('playlist-reorder@example.test');
        $firstSong = PlaylistSong::withoutGlobalScopes()->forceCreate([
            'wedding_id' => $wedding->id,
            'title' => 'Lagu pertama',
            'artist' => 'Penyanyi',
            'moment' => 'akad',
            'sort_order' => 0,
        ]);
        $secondSong = PlaylistSong::withoutGlobalScopes()->forceCreate([
            'wedding_id' => $wedding->id,
            'title' => 'Lagu kedua',
            'artist' => 'Penyanyi',
            'moment' => 'akad',
            'sort_order' => 1,
        ]);

        $this->actingAs($user)
            ->withSession(['auth_absolute_expires_at' => now()->addDay()->timestamp])
            ->postJson('/api/v1/playlist-songs/reorder', [
                'items' => [
                    ['id' => $secondSong->id, 'sort_order' => 0, 'moment' => 'akad'],
                    ['id' => $firstSong->id, 'sort_order' => 1, 'moment' => 'akad'],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('message', 'Urutan berhasil diperbarui.');

        $this->assertDatabaseHas('playlist_songs', ['id' => $secondSong->id, 'sort_order' => 0]);
        $this->assertDatabaseHas('playlist_songs', ['id' => $firstSong->id, 'sort_order' => 1]);
    }

    public function test_playlist_songs_can_be_moved_to_another_moment(): void
    {
        [$user, $wedding] = $this->makeWedding('playlist-move@example.test');
        $song = PlaylistSong::withoutGlobalScopes()->forceCreate([
            'wedding_id' => $wedding->id,
            'title' => 'Lagu pindah momen',
            'artist' => 'Penyanyi',
            'moment' => 'akad',
            'sort_order' => 0,
        ]);

        $this->actingAs($user)
            ->withSession(['auth_absolute_expires_at' => now()->addDay()->timestamp])
            ->postJson('/api/v1/playlist-songs/reorder', [
                'items' => [
                    ['id' => $song->id, 'sort_order' => 0, 'moment' => 'penutup'],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('message', 'Urutan berhasil diperbarui.');

        $this->assertDatabaseHas('playlist_songs', [
            'id' => $song->id,
            'moment' => 'penutup',
            'sort_order' => 0,
        ]);
    }

    public function test_new_playlist_songs_are_appended_within_their_moment(): void
    {
        [$user, $wedding] = $this->makeWedding('playlist-create@example.test');
        PlaylistSong::withoutGlobalScopes()->forceCreate([
            'wedding_id' => $wedding->id,
            'title' => 'Lagu yang sudah ada',
            'artist' => 'Penyanyi',
            'moment' => 'akad',
            'sort_order' => 4,
        ]);

        $this->actingAs($user)
            ->withSession(['auth_absolute_expires_at' => now()->addDay()->timestamp])
            ->post('/planner/playlist-songs', [
                'title' => 'Lagu tambahan',
                'artist' => 'Penyanyi',
                'moment' => 'akad',
                'url' => 'https://www.youtube.com/watch?v=RO75uUZiAw0',
            ])
            ->assertRedirect(route('planner.playlist'));

        $this->assertDatabaseHas('playlist_songs', [
            'wedding_id' => $wedding->id,
            'title' => 'Lagu tambahan',
            'moment' => 'akad',
            'sort_order' => 5,
        ]);
    }

    public function test_budget_summary_counts_the_third_and_later_installments(): void
    {
        [$user, $wedding] = $this->makeWedding('budget@example.test');
        $item = BudgetItem::withoutGlobalScopes()->forceCreate([
            'wedding_id' => $wedding->id,
            'event' => 'resepsi',
            'category' => 'Catering',
            'name' => 'Catering',
            'amount_due' => 10_000,
        ]);
        foreach ([2_000, 3_000, 1_000] as $amount) {
            $item->payments()->create([
                'type' => 'termin',
                'amount' => $amount,
                'paid_at' => now()->toDateString(),
            ]);
        }

        $this->actingAs($user)
            ->withSession(['auth_absolute_expires_at' => now()->addDay()->timestamp])
            ->getJson('/api/v1/budget-items')
            ->assertOk()
            ->assertJsonPath('data.0.total_paid', 6_000)
            ->assertJsonPath('data.0.remaining', 4_000)
            ->assertJsonPath('summary.amount_due', 10_000);
    }

    public function test_absolute_session_expiry_requires_a_new_login(): void
    {
        [$user] = $this->makeWedding('expired@example.test');

        $this->actingAs($user)
            ->withSession(['auth_absolute_expires_at' => now()->subSecond()->timestamp])
            ->getJson('/api/v1/dashboard/summary')
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Sesi telah berakhir. Silakan masuk kembali.');
    }

    public function test_timeline_generator_assigns_tasks_to_the_passed_wedding(): void
    {
        [, $wedding] = $this->makeWedding('timeline@example.test');
        $wedding->update([
            'timeline_start_date' => '2026-02-01',
            'wedding_date' => '2026-03-01',
        ]);

        app(TimelineGenerator::class)->generate($wedding, ['Cari vendor', 'Konfirmasi vendor']);

        $tasks = TimelineTask::withoutGlobalScopes()
            ->where('wedding_id', $wedding->id)
            ->orderBy('sort_order')
            ->get();

        $this->assertSame(
            2,
            $tasks->count(),
        );
        $this->assertSame('2026-02-01', $tasks[0]->start_date->toDateString());
        $this->assertSame('2026-02-14', $tasks[0]->end_date->toDateString());
        $this->assertSame('2026-02-15', $tasks[1]->start_date->toDateString());
        $this->assertSame('2026-03-01', $tasks[1]->end_date->toDateString());
    }

    public function test_onboarding_uses_the_plan_creation_date_as_timeline_start(): void
    {
        $this->seed(GiftItemTemplateSeeder::class);
        $city = City::query()->create(['name' => 'Jakarta']);
        $user = User::create([
            'name' => 'Pengantin',
            'email' => 'timeline-onboarding@example.test',
            'password' => 'password-123',
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();
        $weddingDate = now()->addMonths(6)->toDateString();

        $this->actingAs($user)
            ->withSession(['auth_absolute_expires_at' => now()->addDay()->timestamp])
            ->post('/onboarding', [
                'bride_name' => 'Naura',
                'groom_name' => 'Naufal',
                'wedding_date' => $weddingDate,
                'venue_city_id' => $city->id,
                'total_budget' => 10_000_000,
                'savings_target' => 5_000_000,
            ])
            ->assertRedirect(route('dashboard'));

        $wedding = $user->fresh()->currentWedding();
        $tasks = TimelineTask::withoutGlobalScopes()
            ->where('wedding_id', $wedding->id)
            ->orderBy('sort_order')
            ->get();

        $this->assertSame(now()->toDateString(), $wedding->timeline_start_date->toDateString());
        $this->assertSame(now()->toDateString(), $tasks->first()->start_date->toDateString());
        $this->assertSame($weddingDate, $tasks->last()->end_date->toDateString());
        $this->assertCount(37, GiftItem::withoutGlobalScopes()->where('wedding_id', $wedding->id)->get());
        $this->assertNotNull($wedding->fresh()->gift_template_applied_at);
    }

    public function test_onboarding_can_create_a_wedding_from_a_selected_budget_scenario(): void
    {
        $this->seed([BudgetScenarioSeeder::class, GiftItemTemplateSeeder::class]);
        $scenario = DB::table('budget_scenarios')->where('amount', 20_000_000)->first();
        $scenarioItems = DB::table('budget_scenario_items')
            ->where('scenario_id', $scenario->id)
            ->orderBy('sort_order')
            ->get();
        $city = City::query()->create(['name' => 'Jakarta']);
        $user = User::create([
            'name' => 'Pengantin',
            'email' => 'scenario-onboarding@example.test',
            'password' => 'password-123',
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();

        $this->actingAs($user)
            ->withSession(['auth_absolute_expires_at' => now()->addDay()->timestamp])
            ->get('/onboarding')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/Onboarding')
                ->where('urls.store', route('onboarding.store'))
                ->where('cities.0.name', 'Jakarta')
                ->where('scenarios', fn ($scenarios): bool => collect($scenarios)->contains(
                    fn (array $candidate): bool => $candidate['id'] === (string) $scenario->id,
                ))
                ->where('minimumWeddingDate', now()->toDateString()));

        $this->actingAs($user)
            ->withSession(['auth_absolute_expires_at' => now()->addDay()->timestamp])
            ->post('/onboarding', [
                'bride_name' => 'Naura',
                'groom_name' => 'Naufal',
                'wedding_date' => now()->addMonths(6)->toDateString(),
                'venue_city_id' => $city->id,
                'budget_mode' => 'scenario',
                'budget_scenario_id' => $scenario->id,
                'savings_target' => 5_000_000,
            ])
            ->assertRedirect(route('dashboard'));

        $wedding = $user->fresh()->currentWedding();
        $budgetItems = BudgetItem::withoutGlobalScopes()->where('wedding_id', $wedding->id)->get();

        $this->assertSame(20_000_000, $wedding->total_budget);
        $this->assertCount($scenarioItems->count(), $budgetItems);
        $this->assertSame(20_000_000, (int) $budgetItems->sum('amount_due'));
        $this->assertCount(37, GiftItem::withoutGlobalScopes()->where('wedding_id', $wedding->id)->get());
        $this->assertNotNull($wedding->fresh()->gift_template_applied_at);
    }

    public function test_onboarding_requires_a_venue_city_from_the_master_list(): void
    {
        City::query()->create(['name' => 'Jakarta']);
        $user = User::create([
            'name' => 'Pengantin',
            'email' => 'venue-city-required@example.test',
            'password' => 'password-123',
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();

        $this->actingAs($user)
            ->withSession(['auth_absolute_expires_at' => now()->addDay()->timestamp])
            ->post('/onboarding', [
                'bride_name' => 'Naura',
                'groom_name' => 'Naufal',
                'wedding_date' => now()->addMonths(6)->toDateString(),
                'total_budget' => 10_000_000,
                'savings_target' => 5_000_000,
            ])
            ->assertSessionHasErrors('venue_city_id');

        $this->assertDatabaseCount('weddings', 0);
    }

    public function test_ai_agent_execute_get_route_redirects_without_changes(): void
    {
        [$user] = $this->makeWedding('agent-get@example.test');

        $this->actingAs($user)
            ->withSession(['auth_absolute_expires_at' => now()->addDay()->timestamp])
            ->get('/planner/agent/execute')
            ->assertRedirect();

        $this->assertDatabaseCount('agent_actions', 0);
    }

    public function test_ai_agent_previews_and_executes_timeline_and_budget_updates_once(): void
    {
        [$user, $wedding] = $this->makeWedding('agent@example.test');
        $task = TimelineTask::withoutGlobalScopes()->forceCreate([
            'wedding_id' => $wedding->id,
            'title' => 'Pembelian cincin akad',
            'status' => 'todo',
            'sort_order' => 1,
        ]);
        $budget = BudgetItem::withoutGlobalScopes()->forceCreate([
            'wedding_id' => $wedding->id,
            'event' => 'akad',
            'category' => 'Mahar',
            'name' => 'Mahar dan cincin',
            'amount_due' => 2_500_000,
        ]);

        $session = ['auth_absolute_expires_at' => now()->addDay()->timestamp];
        $preview = $this->actingAs($user)
            ->withSession($session)
            ->postJson('/api/v1/agent/preview', ['message' => 'Pembelian cincin sudah selesai'])
            ->assertOk()
            ->assertJsonPath('data.recognized', true)
            ->assertJsonPath('data.timeline.status', 'done');

        $idempotencyKey = $preview->json('idempotency_key');
        $execute = [
            'message' => 'Pembelian cincin sudah selesai',
            'idempotency_key' => $idempotencyKey,
            'timeline_task_id' => $task->id,
            'timeline_status' => 'done',
            'budget_item_id' => $budget->id,
            'payment_amount' => 2_500_000,
            'payment_type' => 'lunas',
            'paid_at' => now()->toDateString(),
        ];

        $this->actingAs($user)
            ->withSession($session)
            ->postJson('/api/v1/agent/execute', $execute)
            ->assertOk()
            ->assertJsonPath('idempotent', false);

        $this->assertDatabaseHas('timeline_tasks', ['id' => $task->id, 'status' => 'done']);
        $this->assertDatabaseHas('payments', [
            'budget_item_id' => $budget->id,
            'amount' => 2_500_000,
            'type' => 'lunas',
        ]);

        $this->actingAs($user)
            ->withSession($session)
            ->postJson('/api/v1/agent/execute', $execute)
            ->assertOk()
            ->assertJsonPath('idempotent', true);

        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseCount('agent_actions', 1);
    }

    public function test_scenario_templates_sum_exactly_to_their_budget(): void
    {
        $this->seed(BudgetScenarioSeeder::class);
        $this->seed(BudgetScenarioSeeder::class);

        $totals = DB::table('budget_scenarios')
            ->join('budget_scenario_items', 'budget_scenarios.id', '=', 'budget_scenario_items.scenario_id')
            ->groupBy('budget_scenarios.id', 'budget_scenarios.amount')
            ->selectRaw('budget_scenarios.amount, SUM(budget_scenario_items.amount) as items_total')
            ->get();

        $this->assertCount(6, $totals);
        foreach ($totals as $scenario) {
            $this->assertSame((int) $scenario->amount, (int) $scenario->items_total);
        }
    }

    private function makeWedding(string $email): array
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

        return [$user, $wedding];
    }
}
