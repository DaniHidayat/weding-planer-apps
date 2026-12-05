<?php

namespace Tests\Feature;

use App\Models\BudgetItem;
use App\Models\GiftItem;
use App\Models\TimelineTask;
use App\Models\User;
use App\Models\Wedding;
use Database\Seeders\BudgetScenarioSeeder;
use Database\Seeders\GiftItemTemplateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PlannerPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_homepage_shows_landing_and_carries_signup_details_forward(): void
    {
        $response = $this->get('/');

        $response
            ->assertOk()
            ->assertSee('Persiapan Nikah Harusnya Jadi Momen Bahagia, Bukan Sumber Stres.')
            ->assertSee('Mulai Rencanakan Gratis')
            ->assertSee('<title>Bismillah Wedding Planner | Atur Budget &amp; Timeline Nikah</title>', false)
            ->assertSee('name="description"', false)
            ->assertSee('noindex, nofollow')
            ->assertSee('application/ld+json', false)
            ->assertDontSee('donation-prompt', false)
            ->assertSee('Semua paket gratis untuk sekarang.')
            ->assertSee('Gratis selama special launching.')
            ->assertSee('Apakah ada biaya selama special launching?')
            ->assertSee('Aesthetic Pre-wedding Photo (Portrait)')
            ->assertSee('data-faq-trigger', false)
            ->assertDontSee('<img', false)
            ->assertDontSee('Detail biaya ditampilkan', false);

        $this->assertSame(3, preg_match_all('/<strong[^>]*>Rp0<\/strong>/', $response->getContent()));

        $this->get('/register?email=calon@example.test&wedding_date=2027-09-18')
            ->assertOk()
            ->assertSee('noindex, nofollow')
            ->assertSee('value="calon@example.test"', false)
            ->assertSessionHas('registration_wedding_date', '2027-09-18');
    }

    public function test_sitemap_and_robots_list_the_canonical_public_homepage(): void
    {
        $homeUrl = rtrim(config('app.url'), '/').'/';

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('content-type', 'application/xml; charset=UTF-8')
            ->assertSee('<loc>'.$homeUrl.'</loc>', false);

        $this->get('/robots.txt')
            ->assertOk()
            ->assertHeader('content-type', 'text/plain; charset=UTF-8')
            ->assertSee('Allow: /')
            ->assertSee('Sitemap: '.rtrim(config('app.url'), '/').'/sitemap.xml');
    }

    public function test_all_planner_modules_render_as_server_side_blade_pages(): void
    {
        $user = User::create([
            'name' => 'Dina',
            'email' => 'dina@example.test',
            'password' => 'password-123',
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();
        $wedding = Wedding::create([
            'owner_id' => $user->id,
            'groom_name' => 'Arif',
            'bride_name' => 'Dina',
            'wedding_date' => now()->addMonths(6)->toDateString(),
            'total_budget' => 75_000_000,
            'savings_target' => 50_000_000,
        ]);
        $user->weddings()->attach($wedding->id, ['role' => 'owner']);
        $budgetItem = BudgetItem::withoutGlobalScopes()->forceCreate([
            'wedding_id' => $wedding->id,
            'event' => 'akad',
            'category' => 'Mahar',
            'name' => 'Mahar dan cincin',
            'amount_due' => 2_850_000,
        ]);
        $budgetItem->payments()->create([
            'type' => 'lunas',
            'amount' => 2_850_000,
            'paid_at' => now()->toDateString(),
        ]);
        $this->actingAs($user)->withSession([
            'auth_absolute_expires_at' => now()->addDay()->timestamp,
        ]);

        TimelineTask::withoutGlobalScopes()->forceCreate([
            'wedding_id' => $wedding->id,
            'title' => 'Tes jadwal Gantt',
            'start_date' => now()->addWeeks(2)->toDateString(),
            'end_date' => now()->addWeeks(3)->toDateString(),
            'status' => 'todo',
            'sort_order' => 1,
        ]);

        foreach ([
            '/dashboard', '/timeline', '/timeline?view=gantt', '/scenarios', '/budget', '/savings',
            '/gifts', '/documents', '/vendors', '/guests', '/rundown', '/playlist',
        ] as $path) {
            $response = $this->get($path);

            $response->assertOk()
                ->assertSee('wedding-planner.css')
                ->assertDontSee('app.js')
                ->assertDontSee('Semua persiapan,')
                ->assertSee('id="page-transition-loader"', false)
                ->assertSee('<script id="planner-async-navigation">', false)
                ->assertSee('class="mobile-logout-form"', false)
                ->assertSee('>Logout</button>', false)
                ->assertSee('js/rupiah-input.js');

            if ($path === '/budget') {
                $response->assertSee('data-open-dialog="payment-history-'.$budgetItem->id.'"', false)
                    ->assertSee('class="app-dialog payment-history-dialog"', false)
                    ->assertSee('Riwayat pembayaran')
                    ->assertSee('LUNAS')
                    ->assertSee('Mahar dan cincin')
                    ->assertSee('<strong class="completed-item-title is-completed">Mahar dan cincin</strong>', false);
            }

            if ($path === '/dashboard') {
                $response->assertSee('id="dashboard-donation-prompt"', false)
                    ->assertSee('href="https://www.youtube.com/"', false)
                    ->assertSee('Nanti')
                    ->assertSee('bismillah-dashboard-donation-prompt-shown-at', false)
                    ->assertSee('data-reset-donation-prompt', false)
                    ->assertSee('class="donation-close-form" data-native-navigation', false)
                    ->assertSee('method="dialog" data-native-navigation', false);
            } else {
                $response->assertDontSee('id="dashboard-donation-prompt"', false);
            }

            if ($path === '/guests') {
                $response->assertSee('guest-list', false)
                    ->assertSee('guest-search-form', false);
            }
        }

        $this->get('/rundown?event=akad_resepsi')
            ->assertOk()
            ->assertSee('data-print-page', false)
            ->assertSee('Rundown Akad & resepsi')
            ->assertSee('class="rundown-print-heading"', false);

        $ganttResponse = $this->get('/timeline?view=gantt')
            ->assertOk()
            ->assertSee('class="card gantt-container"', false)
            ->assertSee('Start Date')
            ->assertSee('End Date')
            ->assertSee('Durasi')
            ->assertSee('Tes jadwal Gantt');
        $this->assertSame(56, substr_count($ganttResponse->getContent(), '<col class="weekly-col-day">'));
        $this->assertSame(8, substr_count($ganttResponse->getContent(), '<th colspan="7" scope="colgroup">Minggu'));

        $this->get('/timeline')
            ->assertOk()
            ->assertSee('data-cancel-details', false)
            ->assertSee('>Batal</button>', false);

        $this->get('/savings')
            ->assertOk()
            ->assertSee('Nominal (Rupiah)')
            ->assertSee('data-currency-input', false);

        $this->get('/account/devices')
            ->assertOk()
            ->assertSee('Perangkat yang login')
            ->assertDontSee('<script', false);
    }

    public function test_weekly_timeline_completion_toggle_preserves_the_selected_week(): void
    {
        $user = User::create([
            'name' => 'Dina',
            'email' => 'dina-gantt@example.test',
            'password' => 'password-123',
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();
        $wedding = Wedding::create([
            'owner_id' => $user->id,
            'groom_name' => 'Arif',
            'bride_name' => 'Dina',
            'wedding_date' => '2026-10-10',
            'total_budget' => 75_000_000,
            'savings_target' => 50_000_000,
        ]);
        $user->weddings()->attach($wedding->id, ['role' => 'owner']);
        $this->actingAs($user)->withSession([
            'auth_absolute_expires_at' => now()->addDay()->timestamp,
        ]);

        $task = TimelineTask::withoutGlobalScopes()->forceCreate([
            'wedding_id' => $wedding->id,
            'title' => 'Konfirmasi vendor',
            'start_date' => '2026-02-09',
            'end_date' => '2026-02-11',
            'status' => 'in_progress',
            'sort_order' => 1,
        ]);

        $ganttResponse = $this->get('/timeline?view=gantt&status=all&start_date=2026-02-01&week=2')
            ->assertOk()
            ->assertSee('Minggu 2')
            ->assertSee('Minggu 9')
            ->assertSee('value="2026-02-01"', false)
            ->assertSee('2 Hari')
            ->assertSee('Konfirmasi vendor');

        $this->assertSame(56, substr_count($ganttResponse->getContent(), '<col class="weekly-col-day">'));

        $this->patch(
            "/planner/timeline-tasks/{$task->id}?view=gantt&status=all&start_date=2026-02-01&week=2",
            ['status' => 'done'],
        )->assertRedirect(route('planner.timeline', [
            'view' => 'gantt',
            'status' => 'all',
            'start_date' => '2026-02-01',
            'week' => 2,
        ]));

        $this->assertDatabaseHas('timeline_tasks', [
            'id' => $task->id,
            'status' => 'done',
        ]);

        $completedTitle = '<span class="completed-item-title is-completed">Konfirmasi vendor</span>';
        $this->get('/timeline?view=gantt&status=all&start_date=2026-02-01&week=2')
            ->assertOk()
            ->assertSee($completedTitle, false);
        $this->get('/timeline?status=all')
            ->assertOk()
            ->assertSee('<strong class="completed-item-title is-completed">Konfirmasi vendor</strong>', false);
    }

    public function test_timeline_search_matches_task_titles_and_notes_and_preserves_filters(): void
    {
        $user = User::create([
            'name' => 'Dina',
            'email' => 'dina-search@example.test',
            'password' => 'password-123',
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();
        $wedding = Wedding::create([
            'owner_id' => $user->id,
            'groom_name' => 'Arif',
            'bride_name' => 'Dina',
            'wedding_date' => '2026-10-10',
            'total_budget' => 75_000_000,
            'savings_target' => 50_000_000,
        ]);
        $user->weddings()->attach($wedding->id, ['role' => 'owner']);
        $this->actingAs($user)->withSession([
            'auth_absolute_expires_at' => now()->addDay()->timestamp,
        ]);

        $task = TimelineTask::withoutGlobalScopes()->forceCreate([
            'wedding_id' => $wedding->id,
            'title' => 'Cari vendor catering',
            'notes' => 'Vendor Melati di Jakarta',
            'start_date' => '2026-02-09',
            'end_date' => '2026-02-11',
            'status' => 'in_progress',
            'sort_order' => 1,
        ]);
        TimelineTask::withoutGlobalScopes()->forceCreate([
            'wedding_id' => $wedding->id,
            'title' => 'Pilih gaun',
            'notes' => 'Bridal shop',
            'status' => 'todo',
            'sort_order' => 2,
        ]);

        $this->get('/timeline?q=melati')
            ->assertOk()
            ->assertSee('Cari vendor catering')
            ->assertDontSee('Pilih gaun')
            ->assertSee('Hapus pencarian');

        $this->get('/timeline?view=gantt&status=all&start_date=2026-02-01&week=2&q=CATERING')
            ->assertOk()
            ->assertSee('Cari vendor catering')
            ->assertDontSee('Pilih gaun')
            ->assertSee('value="CATERING"', false);

        $this->patch(
            "/planner/timeline-tasks/{$task->id}?view=gantt&status=all&start_date=2026-02-01&week=2&q=CATERING",
            ['status' => 'done'],
        )->assertRedirect(route('planner.timeline', [
            'view' => 'gantt',
            'status' => 'all',
            'start_date' => '2026-02-01',
            'week' => 2,
            'q' => 'CATERING',
        ]));

        $this->assertDatabaseHas('timeline_tasks', [
            'id' => $task->id,
            'status' => 'done',
        ]);
    }

    public function test_wedding_details_can_be_updated_from_the_dashboard_form(): void
    {
        $user = User::create([
            'name' => 'Dina',
            'email' => 'dina-wedding-update@example.test',
            'password' => 'password-123',
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();
        $wedding = Wedding::create([
            'owner_id' => $user->id,
            'groom_name' => 'Arif',
            'bride_name' => 'Dina',
            'wedding_date' => '2027-01-01',
            'total_budget' => 75_000_000,
            'savings_target' => 50_000_000,
        ]);
        $user->weddings()->attach($wedding->id, ['role' => 'owner']);
        $this->actingAs($user)->withSession([
            'auth_absolute_expires_at' => now()->addDay()->timestamp,
        ]);

        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('data-cancel-details', false)
            ->assertSee('data-currency-input', false)
            ->assertSee('value="75.000.000"', false)
            ->assertSee('value="50.000.000"', false)
            ->assertSee('>Batal</button>', false);

        $this->patch('/planner/wedding', [
            'bride_name' => 'Nina',
            'groom_name' => 'Alex',
            'wedding_date' => '2027-06-05',
            'total_budget' => '10000000',
            'savings_target' => '8000000',
        ])->assertRedirect(route('dashboard'))
            ->assertSessionHas('status', 'Detail pernikahan berhasil diperbarui.');

        $this->assertDatabaseHas('weddings', [
            'id' => $wedding->id,
            'bride_name' => 'Nina',
            'groom_name' => 'Alex',
            'wedding_date' => '2027-06-05',
            'total_budget' => 10_000_000,
            'savings_target' => 8_000_000,
        ]);
    }

    public function test_changing_wedding_date_offers_to_reschedule_only_unfinished_tasks(): void
    {
        $user = User::create([
            'name' => 'Dina',
            'email' => 'dina-reschedule@example.test',
            'password' => 'password-123',
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();
        $wedding = Wedding::create([
            'owner_id' => $user->id,
            'groom_name' => 'Arif',
            'bride_name' => 'Dina',
            'wedding_date' => now()->addDays(30)->toDateString(),
            'timeline_start_date' => now()->subDays(90)->toDateString(),
            'total_budget' => 75_000_000,
            'savings_target' => 50_000_000,
        ]);
        $user->weddings()->attach($wedding->id, ['role' => 'owner']);
        $this->actingAs($user)->withSession([
            'auth_absolute_expires_at' => now()->addDay()->timestamp,
        ]);

        $completedTask = TimelineTask::withoutGlobalScopes()->forceCreate([
            'wedding_id' => $wedding->id,
            'title' => 'Tugas selesai',
            'start_date' => now()->subDays(80)->toDateString(),
            'end_date' => now()->subDays(79)->toDateString(),
            'status' => 'done',
            'sort_order' => 1,
        ]);
        $unfinishedTask = TimelineTask::withoutGlobalScopes()->forceCreate([
            'wedding_id' => $wedding->id,
            'title' => 'Tugas belum selesai',
            'start_date' => now()->subDays(70)->toDateString(),
            'end_date' => now()->subDays(69)->toDateString(),
            'status' => 'todo',
            'sort_order' => 2,
        ]);
        $newWeddingDate = now()->addDays(60)->toDateString();

        $this->patch('/planner/wedding', [
            'bride_name' => 'Dina',
            'groom_name' => 'Arif',
            'wedding_date' => $newWeddingDate,
            'total_budget' => 75_000_000,
            'savings_target' => 50_000_000,
        ])->assertRedirect(route('dashboard'))
            ->assertSessionHas('timeline_reschedule_available', true);

        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('Tanggal pernikahan berubah')
            ->assertSee('Jadwalkan ulang');

        $this->post('/planner/timeline/reschedule')
            ->assertRedirect(route('planner.timeline'))
            ->assertSessionHas('status', '1 tugas yang belum selesai dijadwalkan ulang. Tugas yang selesai tidak diubah.');

        $this->assertDatabaseHas('timeline_tasks', [
            'id' => $completedTask->id,
            'start_date' => $completedTask->start_date->toDateString(),
            'status' => 'done',
        ]);
        $this->assertDatabaseHas('timeline_tasks', [
            'id' => $unfinishedTask->id,
            'start_date' => now()->toDateString(),
            'end_date' => $newWeddingDate,
            'status' => 'todo',
        ]);
    }

    public function test_logout_button_invalidates_the_authenticated_session(): void
    {
        $user = User::create([
            'name' => 'Dina',
            'email' => 'dina-logout@example.test',
            'password' => 'password-123',
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();

        $this->actingAs($user)->withSession([
            'auth_absolute_expires_at' => now()->addDay()->timestamp,
        ])->post('/logout')->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_blade_vendor_form_persists_to_the_authenticated_wedding(): void
    {
        $user = User::create([
            'name' => 'Dina',
            'email' => 'dina-vendor@example.test',
            'password' => 'password-123',
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();
        $wedding = Wedding::create([
            'owner_id' => $user->id,
            'groom_name' => 'Arif',
            'bride_name' => 'Dina',
            'wedding_date' => now()->addMonths(6)->toDateString(),
            'total_budget' => 75_000_000,
            'savings_target' => 50_000_000,
        ]);
        $user->weddings()->attach($wedding->id, ['role' => 'owner']);

        $this->actingAs($user)->withSession([
            'auth_absolute_expires_at' => now()->addDay()->timestamp,
        ])->post('/planner/vendors', [
            'category' => 'Catering',
            'name' => 'Rasa Bahagia',
            'phone' => '081234567890',
            'status' => 'candidate',
        ])->assertRedirect(route('planner.vendors'));

        $this->assertDatabaseHas('vendors', [
            'wedding_id' => $wedding->id,
            'name' => 'Rasa Bahagia',
            'status' => 'candidate',
        ]);
    }

    public function test_budget_scenario_page_uses_seeded_data_and_applies_from_a_blade_form(): void
    {
        $this->seed([
            BudgetScenarioSeeder::class,
            GiftItemTemplateSeeder::class,
        ]);
        $user = User::create([
            'name' => 'Dina',
            'email' => 'dina-scenario@example.test',
            'password' => 'password-123',
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();
        $wedding = Wedding::create([
            'owner_id' => $user->id,
            'groom_name' => 'Arif',
            'bride_name' => 'Dina',
            'wedding_date' => now()->addMonths(6)->toDateString(),
            'total_budget' => 75_000_000,
            'savings_target' => 50_000_000,
        ]);
        $user->weddings()->attach($wedding->id, ['role' => 'owner']);
        $this->actingAs($user)->withSession([
            'auth_absolute_expires_at' => now()->addDay()->timestamp,
        ]);

        $scenario = DB::table('budget_scenarios')->orderBy('amount')->first();
        $this->get('/scenarios')
            ->assertOk()
            ->assertSee('Pilih total anggaran')
            ->assertSee('data-scenario-option', false)
            ->assertSee('Rp10.000.000')
            ->assertSee('catatan pembayarannya');
        $this->post("/planner/budget-scenarios/{$scenario->id}")
            ->assertRedirect(route('planner.budget'))
            ->assertSessionHas('status', 'Skenario '.$scenario->name.' berhasil diterapkan. Template seserahan ditambahkan ke daftar.');

        $this->assertSame(10, DB::table('budget_items')->where('wedding_id', $wedding->id)->count());
        $this->assertDatabaseHas('weddings', ['id' => $wedding->id, 'total_budget' => 10_000_000]);
        $this->assertSame(4_578_500, (int) DB::table('gift_item_templates')->sum('price'));
        $this->assertSame(37, GiftItem::query()->count());
        $this->assertDatabaseHas('gift_items', [
            'wedding_id' => $wedding->id,
            'name' => 'Mukena',
            'purchase_url' => 'https://s.shopee.co.id/20rSqHEgLI',
            'price' => 194_000,
            'category' => 'Perangkat Alat Solat',
            'status' => 'todo',
        ]);
        $this->get('/gifts')
            ->assertOk()
            ->assertSee('data-cancel-details', false)
            ->assertSee('<th>Rekomendasi Pembelian</th>', false)
            ->assertSee('href="https://s.shopee.co.id/20rSqHEgLI"', false)
            ->assertSee('>Link pembelian ↗</a>', false)
            ->assertSee('class="inline-delete"', false)
            ->assertSee('Hapus data ini?')
            ->assertSee('data-confirm-delete', false)
            ->assertDontSee('window.confirm', false);
        $this->get('/budget')->assertOk()->assertSee('data-cancel-details', false);
        $this->get('/guests')->assertOk()->assertSee('data-cancel-details', false);
        $this->assertNotNull($wedding->fresh()->gift_template_applied_at);

        GiftItem::query()->where('name', 'Mukena')->update(['note' => 'Sudah dipilih']);
        $nextScenario = DB::table('budget_scenarios')->where('id', '!=', $scenario->id)->orderBy('amount')->first();
        $this->post("/planner/budget-scenarios/{$nextScenario->id}")
            ->assertRedirect(route('planner.budget'));
        $this->assertSame(37, GiftItem::query()->count());
        $this->assertDatabaseHas('gift_items', [
            'wedding_id' => $wedding->id,
            'name' => 'Mukena',
            'note' => 'Sudah dipilih',
        ]);
    }
}
