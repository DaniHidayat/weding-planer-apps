<?php

namespace Tests\Feature;

use App\Models\AdminDocument;
use App\Models\BudgetItem;
use App\Models\City;
use App\Models\GiftItem;
use App\Models\GiftItemTemplate;
use App\Models\Guest;
use App\Models\PlaylistSong;
use App\Models\RundownItem;
use App\Models\SavingsEntry;
use App\Models\TimelineTask;
use App\Models\User;
use App\Models\Wedding;
use Database\Seeders\BudgetScenarioSeeder;
use Database\Seeders\GiftItemTemplateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PlannerPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_timeline_page_skips_queries_for_unrelated_modules(): void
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
        $this->actingAs($user)->withSession([
            'auth_absolute_expires_at' => now()->addDay()->timestamp,
        ]);

        $queries = [];
        DB::listen(function ($query) use (&$queries): void {
            $queries[] = strtolower($query->sql);
        });

        $this->get('/timeline')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Timeline/Index'));

        foreach ([
            'budget_items',
            'budget_scenarios',
            'budget_scenario_items',
            'savings_entries',
            'admin_documents',
            'gift_items',
            'guests',
            'cities',
            'vendors',
            'vendor_categories',
        ] as $table) {
            $this->assertFalse(
                collect($queries)->contains(fn (string $sql): bool => str_contains($sql, $table)),
                "The timeline page should not query the {$table} table.",
            );
        }
    }

    public function test_empty_gift_page_populates_templates_for_an_existing_wedding(): void
    {
        $this->seed(GiftItemTemplateSeeder::class);
        $user = User::create([
            'name' => 'Dina',
            'email' => 'dina-gifts@example.test',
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

        $this->get('/gifts')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Gifts/Index')
                ->where('itemsTotal', 37)
                ->where('stats.total', 37)
                ->has('items.data', 10));

        $this->assertSame(37, GiftItem::withoutGlobalScopes()->where('wedding_id', $wedding->id)->count());
        $this->assertNotNull($wedding->fresh()->gift_template_applied_at);
    }

    public function test_timeline_list_is_ordered_by_start_date_with_unscheduled_tasks_last(): void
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
        $this->actingAs($user)->withSession([
            'auth_absolute_expires_at' => now()->addDay()->timestamp,
        ]);

        foreach ([
            ['title' => 'Mulai belakangan', 'start_date' => '2027-05-03', 'sort_order' => 1],
            ['title' => 'Mulai lebih awal', 'start_date' => '2027-05-01', 'sort_order' => 2],
            ['title' => 'Belum ada tanggal', 'start_date' => null, 'sort_order' => 0],
        ] as $task) {
            TimelineTask::withoutGlobalScopes()->forceCreate([
                'wedding_id' => $wedding->id,
                'end_date' => null,
                'status' => 'todo',
                ...$task,
            ]);
        }

        $this->get('/timeline')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Timeline/Index')
                ->has('tasks.data', 3)
                ->where('tasks.data.0.title', 'Mulai lebih awal')
                ->where('tasks.data.1.title', 'Mulai belakangan')
                ->where('tasks.data.2.title', 'Belum ada tanggal'));
    }

    public function test_timeline_list_checkbox_updates_task_completion_without_editing_details(): void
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
        $this->actingAs($user)->withSession([
            'auth_absolute_expires_at' => now()->addDay()->timestamp,
        ]);

        $task = TimelineTask::withoutGlobalScopes()->forceCreate([
            'wedding_id' => $wedding->id,
            'title' => 'Konfirmasi lokasi',
            'status' => 'todo',
        ]);
        $updateUrl = route('planner.resources.update', [
            'resource' => 'timeline-tasks',
            'id' => $task->id,
            'view' => 'list',
            'status' => 'all',
        ]);

        $this->get('/timeline')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Timeline/Index')
                ->where('tasks.data.0.title', 'Konfirmasi lokasi')
                ->where('tasks.data.0.status', 'todo'));

        $this->patch($updateUrl, ['status' => 'done'])
            ->assertRedirect(route('planner.timeline', ['view' => 'list', 'status' => 'all']));
        $this->assertDatabaseHas('timeline_tasks', [
            'id' => $task->id,
            'status' => 'done',
        ]);

        $this->patch($updateUrl, ['status' => 'in_progress'])
            ->assertRedirect(route('planner.timeline', ['view' => 'list', 'status' => 'all']));
        $this->assertDatabaseHas('timeline_tasks', [
            'id' => $task->id,
            'status' => 'in_progress',
        ]);
    }

    public function test_documents_checklist_toggle_updates_status_without_editing_details(): void
    {
        $user = User::create([
            'name' => 'Dina',
            'email' => 'documents-toggle@example.test',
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

        $document = AdminDocument::withoutGlobalScopes()->forceCreate([
            'wedding_id' => $wedding->id,
            'name' => 'KTP',
            'status' => 'todo',
            'amount' => 50_000,
            'note' => 'Fotokopi 3 lembar.',
        ]);
        $updateUrl = route('planner.resources.update', [
            'resource' => 'admin-documents',
            'id' => $document->id,
        ]);

        $this->get('/documents')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Documents/Index')
                ->where('items.data.0.name', 'KTP')
                ->where('items.data.0.status', 'todo')
                ->where('stats.done', 0));

        $this->patch($updateUrl, ['status' => 'done'])
            ->assertRedirect(route('planner.documents'));
        $this->assertDatabaseHas('admin_documents', [
            'id' => $document->id,
            'name' => 'KTP',
            'status' => 'done',
            'amount' => 50_000,
            'note' => 'Fotokopi 3 lembar.',
        ]);

        $this->get('/documents')
            ->assertInertia(fn (Assert $page) => $page
                ->where('items.data.0.status', 'done')
                ->where('stats.done', 1));

        $this->patch($updateUrl, ['status' => 'todo'])
            ->assertRedirect(route('planner.documents'));
        $this->assertDatabaseHas('admin_documents', [
            'id' => $document->id,
            'status' => 'todo',
            'amount' => 50_000,
            'note' => 'Fotokopi 3 lembar.',
        ]);
    }

    public function test_budget_items_load_in_pages_of_ten_and_mutations_preserve_filters(): void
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
        $this->actingAs($user)->withSession([
            'auth_absolute_expires_at' => now()->addDay()->timestamp,
        ]);

        foreach (range(1, 12) as $index) {
            BudgetItem::withoutGlobalScopes()->forceCreate([
                'wedding_id' => $wedding->id,
                'event' => 'akad',
                'category' => 'Mahar',
                'name' => "Anggaran {$index}",
                'amount_due' => 100_000,
            ]);
        }

        $this->get('/budget')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Budget/Index')
                ->where('itemsTotal', 12)
                ->has('items.data', 10));

        $this->get('/budget?page=2')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Budget/Index')
                ->where('itemsTotal', 12)
                ->has('items.data', 2));

        $filters = ['event' => 'akad', 'q' => 'Anggaran'];
        $this->post('/planner/budget-items?'.http_build_query($filters), [
            'name' => 'Anggaran Baru',
            'category' => 'Mahar',
            'event' => 'akad',
            'amount_due' => 100_000,
        ])->assertRedirect(route('planner.budget', $filters));

        $newItem = BudgetItem::query()->where('name', 'Anggaran Baru')->firstOrFail();
        $this->post("/planner/budget-items/{$newItem->id}/payments?".http_build_query($filters), [
            'type' => 'dp',
            'amount' => 1_000,
            'paid_at' => now()->toDateString(),
        ])->assertRedirect(route('planner.budget', $filters));

        $this->get('/budget?'.http_build_query($filters))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Budget/Index')
                ->where('filters.event', 'akad')
                ->where('filters.q', 'Anggaran')
                ->where('itemsTotal', 13));
        $this->assertDatabaseHas('payments', [
            'budget_item_id' => $newItem->id,
            'amount' => 1_000,
            'type' => 'dp',
        ]);
    }

    public function test_guest_homepage_shows_landing_and_carries_signup_details_forward(): void
    {
        $promotionEndsAt = now()->addDays(3)->startOfMinute()->toIso8601String();
        DB::table('app_settings')->insert([
            'id' => (string) Str::uuid(),
            'key' => 'promotion_ends_at',
            'value' => $promotionEndsAt,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->get('/');

        $response
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Landing/Index')
                ->where('urls.home', route('home'))
                ->where('urls.login', route('login'))
                ->where('urls.register', route('register'))
                ->where('urls.organizerInquiry', route('wedding-organizer.inquiries.store'))
                ->where('promotionEndsAt', $promotionEndsAt)
                ->where('promotionTimezone', config('app.timezone'))
                ->where('organizerContact.ready', false)
                ->has('minWeddingDate'))
            ->assertSee('<title>Bismillah Wedding Planner | Atur Budget &amp; Timeline Nikah</title>', false)
            ->assertSee('name="description"', false)
            ->assertSee('noindex, nofollow')
            ->assertSee('application/ld+json', false)
            ->assertSee('property="og:description"', false)
            ->assertDontSee('donation-prompt', false);

        $this->get('/register?email=calon@example.test&wedding_date=2027-09-18')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/Register')
                ->where('email', 'calon@example.test'))
            ->assertSee('noindex, nofollow')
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

    public function test_migrated_planner_pages_use_inertia_while_unmigrated_modules_remain_blade(): void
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
        GiftItem::withoutGlobalScopes()->forceCreate([
            'wedding_id' => $wedding->id,
            'name' => 'Seserahan selesai',
            'category' => 'Perlengkapan',
            'price' => 100_000,
            'status' => 'done',
        ]);
        GiftItem::withoutGlobalScopes()->forceCreate([
            'wedding_id' => $wedding->id,
            'name' => 'Seserahan berikutnya',
            'category' => 'Perlengkapan',
            'price' => 200_000,
            'status' => 'todo',
        ]);
        AdminDocument::withoutGlobalScopes()->forceCreate([
            'wedding_id' => $wedding->id,
            'name' => 'Akta kelahiran',
            'status' => 'done',
            'amount' => 125_000,
            'note' => 'Siapkan salinan.',
        ]);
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
        PlaylistSong::withoutGlobalScopes()->forceCreate([
            'wedding_id' => $wedding->id,
            'title' => 'Lagu pembuka',
            'artist' => 'Penyanyi',
            'moment' => 'akad',
            'sort_order' => 0,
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
            '/dashboard', '/timeline?view=gantt', '/scenarios', '/budget', '/savings',
            '/gifts', '/documents', '/vendors', '/guests', '/rundown', '/playlist',
        ] as $path) {
            $response = $this->get($path);

            if ($path === '/dashboard') {
                $response->assertOk()
                    ->assertInertia(fn (Assert $page) => $page
                        ->component('Planner/Dashboard/Index')
                        ->has('wedding')
                        ->has('editForm')
                        ->has('cities')
                        ->has('metrics')
                        ->where('budgetItemCount', 1)
                        ->where('donationUrl', 'https://www.youtube.com/')
                        ->where('donationPromptEnabled', true)
                        ->where('canUpdateWedding', true));

                continue;
            }

            if ($path === '/timeline?view=gantt') {
                $response->assertOk()
                    ->assertInertia(fn (Assert $page) => $page
                        ->component('Planner/Timeline/Index')
                        ->where('view', 'gantt')
                        ->has('gantt.calendar', 56)
                        ->has('gantt.weeks', 8)
                        ->where('ganttTasks.0.title', 'Tes jadwal Gantt'));

                continue;
            }

            if ($path === '/budget') {
                $response->assertOk()
                    ->assertInertia(fn (Assert $page) => $page
                        ->component('Planner/Budget/Index')
                        ->where('stats.total_due', 2_850_000)
                        ->where('stats.total_paid', 2_850_000)
                        ->where('stats.paid_items', 1)
                        ->where('itemsTotal', 1)
                        ->where('items.data.0.name', 'Mahar dan cincin')
                        ->where('items.data.0.paid_percent', 100)
                        ->where('items.data.0.payments.0.type', 'lunas')
                        ->where('wedding.total_budget', 75_000_000));

                continue;
            }

            if ($path === '/savings') {
                $response->assertOk()
                    ->assertInertia(fn (Assert $page) => $page
                        ->component('Planner/Savings/Index')
                        ->where('entriesTotal', 0)
                        ->has('entries.data', 0)
                        ->where('stats.saved', 0));

                continue;
            }

            if ($path === '/scenarios') {
                $response->assertOk()
                    ->assertInertia(fn (Assert $page) => $page
                        ->component('Planner/Scenarios/Index')
                        ->where('scenarios', [])
                        ->where('selectedScenarioId', null));

                continue;
            }

            if ($path === '/gifts') {
                $response->assertOk()
                    ->assertInertia(fn (Assert $page) => $page
                        ->component('Planner/Gifts/Index')
                        ->where('itemsTotal', 2)
                        ->where('stats.total', 2)
                        ->where('stats.estimate', 300_000)
                        ->where('stats.purchased', 100_000)
                        ->where('stats.done', 1)
                        ->has('items.data', 2));

                continue;
            }

            if ($path === '/documents') {
                $response->assertOk()
                    ->assertInertia(fn (Assert $page) => $page
                        ->component('Planner/Documents/Index')
                        ->where('itemsTotal', 1)
                        ->where('stats.total', 1)
                        ->where('stats.done', 1)
                        ->where('stats.amount', 125_000)
                        ->where('items.data.0.name', 'Akta kelahiran')
                        ->where('items.data.0.status_label', 'Selesai')
                        ->has('items.data', 1));

                continue;
            }

            if ($path === '/vendors') {
                $response->assertOk()
                    ->assertInertia(fn (Assert $page) => $page
                        ->component('Planner/Vendors/Index')
                        ->where('vendorTab', 'recommendations')
                        ->where('recommendationCity', null)
                        ->where('recommendedVendorCount', 0)
                        ->has('recommendedVendors.data', 0)
                        ->has('cities', 0)
                        ->has('vendorCategories', 0));

                continue;
            }

            if ($path === '/guests') {
                $response->assertOk()
                    ->assertInertia(fn (Assert $page) => $page
                        ->component('Planner/Guests/Index')
                        ->where('guestsTotal', 0)
                        ->where('stats.total', 0)
                        ->where('stats.pax', 0)
                        ->where('filters.q', '')
                        ->has('guests.data', 0)
                        ->has('importFailures', 0));

                continue;
            }

            if ($path === '/rundown') {
                $response->assertOk()
                    ->assertInertia(fn (Assert $page) => $page
                        ->component('Planner/Rundown/Index')
                        ->where('itemsTotal', 0)
                        ->where('stats.total', 0)
                        ->where('filters.event', 'lamaran')
                        ->where('filters.mode', 'normal')
                        ->has('items.data', 0)
                        ->where('nextItem', null));

                continue;
            }

            if ($path === '/playlist') {
                $response->assertOk()
                    ->assertInertia(fn (Assert $page) => $page
                        ->component('Planner/Playlist/Index')
                        ->where('itemsTotal', 1)
                        ->where('stats.total', 1)
                        ->where('stats.akad', 1)
                        ->where('items.data.0.title', 'Lagu pembuka')
                        ->has('items.data', 1));

                continue;
            }

            $response->assertOk()
                ->assertSee('wedding-planner.css')
                ->assertDontSee('app.js')
                ->assertDontSee('Semua persiapan,')
                ->assertSee('id="page-transition-loader"', false)
                ->assertSee('<script id="planner-async-navigation">', false)
                ->assertSee('class="mobile-logout-form"', false)
                ->assertSee('>Logout</button>', false)
                ->assertSee('js/rupiah-input.js');

        }

        $this->get('/budget?event=akad&q=mahar')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Budget/Index')
                ->where('filters.event', 'akad')
                ->where('filters.q', 'mahar')
                ->where('itemsTotal', 1)
                ->where('items.data.0.name', 'Mahar dan cincin'));

        $this->get('/budget?event=lamaran&q=mahar')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Budget/Index')
                ->where('itemsTotal', 0)
                ->has('items.data', 0));

        $this->get('/timeline')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Timeline/Index')
                ->where('tasks.data.0.title', 'Tes jadwal Gantt')
                ->where('stats.total', 1));

        $this->get('/timeline?status=done&q=')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Timeline/Index')
                ->where('filters.status', 'done')
                ->where('filters.q', ''));

        $this->get('/rundown?event=akad_resepsi')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Rundown/Index')
                ->where('filters.event', 'akad_resepsi')
                ->where('itemsTotal', 0));

        $this->get('/timeline?view=gantt')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Timeline/Index')
                ->where('view', 'gantt')
                ->has('gantt.calendar', 56)
                ->has('gantt.weeks', 8)
                ->where('ganttTasks.0.title', 'Tes jadwal Gantt'));

        $this->get('/timeline')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Timeline/Index'));

        $this->get('/savings')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Savings/Index')
                ->has('entries.data', 0)
                ->where('entriesTotal', 0));

        $this->get('/vendors?tab=mine')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Vendors/Index')
                ->where('vendorTab', 'mine')
                ->where('myVendorsTotal', 0)
                ->has('myVendors.data', 0));

        $this->get('/account/devices')
            ->assertOk()
            ->assertSee('Perangkat yang login')
            ->assertSee('js/form-loading.js', false);
    }

    public function test_documents_inertia_page_paginates_and_supports_resource_mutations(): void
    {
        $user = User::create([
            'name' => 'Dina',
            'email' => 'documents-planner@example.test',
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

        foreach (range(1, 12) as $index) {
            AdminDocument::withoutGlobalScopes()->forceCreate([
                'wedding_id' => $wedding->id,
                'name' => "Dokumen {$index}",
                'status' => $index === 1 ? 'done' : 'todo',
                'amount' => $index * 10_000,
                'note' => "Catatan {$index}",
            ]);
        }

        $this->get('/documents')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Documents/Index')
                ->where('itemsTotal', 12)
                ->where('stats.total', 12)
                ->where('stats.done', 1)
                ->where('stats.amount', 780_000)
                ->has('items.data', 10));

        $this->get('/documents?page=2')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Documents/Index')
                ->where('itemsTotal', 12)
                ->has('items.data', 2));

        $this->post(route('planner.resources.store', ['resource' => 'admin-documents']), [
            'name' => 'Surat pengantar',
            'status' => 'in_progress',
            'amount' => '150000',
            'note' => 'Proses di kelurahan.',
        ])->assertRedirect(route('planner.documents'))
            ->assertSessionHas('status', 'Data berhasil ditambahkan.');

        $document = AdminDocument::query()->where('name', 'Surat pengantar')->firstOrFail();
        $this->assertDatabaseHas('admin_documents', [
            'id' => $document->id,
            'wedding_id' => $wedding->id,
            'status' => 'in_progress',
            'amount' => 150_000,
            'note' => 'Proses di kelurahan.',
        ]);

        $this->patch(route('planner.resources.update', [
            'resource' => 'admin-documents',
            'id' => $document->id,
        ]), [
            'name' => 'Surat pengantar nikah',
            'status' => 'done',
            'amount' => '175000',
            'note' => 'Sudah selesai.',
        ])->assertRedirect(route('planner.documents'));

        $this->assertDatabaseHas('admin_documents', [
            'id' => $document->id,
            'name' => 'Surat pengantar nikah',
            'status' => 'done',
            'amount' => 175_000,
            'note' => 'Sudah selesai.',
        ]);

        $this->delete(route('planner.resources.destroy', [
            'resource' => 'admin-documents',
            'id' => $document->id,
        ]))->assertRedirect(route('planner.documents'));
        $this->assertDatabaseMissing('admin_documents', ['id' => $document->id]);
    }

    public function test_savings_inertia_page_provides_summary_and_supports_resource_mutations(): void
    {
        $user = User::create([
            'name' => 'Dina',
            'email' => 'savings-target@example.test',
            'password' => 'password-123',
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();
        $wedding = Wedding::create([
            'owner_id' => $user->id,
            'groom_name' => 'Arif',
            'bride_name' => 'Dina',
            'wedding_date' => now()->addMonths(6)->toDateString(),
            'total_budget' => 75_000_000,
            'savings_target' => 0,
        ]);
        $user->weddings()->attach($wedding->id, ['role' => 'owner']);
        SavingsEntry::withoutGlobalScopes()->forceCreate([
            'wedding_id' => $wedding->id,
            'owner_side' => 'groom',
            'month' => now()->toDateString(),
            'amount' => 5_000_000,
        ]);
        $this->actingAs($user)->withSession([
            'auth_absolute_expires_at' => now()->addDay()->timestamp,
        ]);

        $this->get('/savings')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Savings/Index')
                ->where('stats.saved', 5_000_000)
                ->where('stats.groom_saved', 5_000_000)
                ->where('wedding.savings_target', 0)
                ->where('entries.data.0.owner_name', 'Arif')
                ->has('entries.data', 1));

        $wedding->update(['savings_target' => 10_000_000]);

        $this->get('/savings')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Savings/Index')
                ->where('stats.saved', 5_000_000)
                ->where('wedding.savings_target', 10_000_000));

        $this->post(route('planner.resources.store', ['resource' => 'savings-entries']), [
            'owner_side' => 'bride',
            'month' => '2026-12-01',
            'amount' => '1500000',
        ])->assertRedirect(route('planner.savings'))
            ->assertSessionHas('status', 'Data berhasil ditambahkan.');

        $entry = SavingsEntry::query()->where('owner_side', 'bride')->firstOrFail();
        $this->patch(route('planner.resources.update', ['resource' => 'savings-entries', 'id' => $entry->id]), [
            'owner_side' => 'groom',
            'month' => '2026-12-02',
            'amount' => 2_000_000,
        ])->assertRedirect(route('planner.savings'));

        $this->assertDatabaseHas('savings_entries', [
            'id' => $entry->id,
            'owner_side' => 'groom',
            'month' => '2026-12-02',
            'amount' => 2_000_000,
        ]);

        $this->delete(route('planner.resources.destroy', ['resource' => 'savings-entries', 'id' => $entry->id]))
            ->assertRedirect(route('planner.savings'));
        $this->assertDatabaseMissing('savings_entries', ['id' => $entry->id]);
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
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Timeline/Index')
                ->where('view', 'gantt')
                ->where('gantt.start_date', '2026-02-01')
                ->where('gantt.week', 2)
                ->where('gantt.weeks.0.label', 'Minggu 2')
                ->where('gantt.weeks.7.label', 'Minggu 9')
                ->has('gantt.calendar', 56)
                ->where('ganttTasks.0.duration_label', '2 Hari')
                ->where('ganttTasks.0.title', 'Konfirmasi vendor'));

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

        $this->get('/timeline?view=gantt&status=all&start_date=2026-02-01&week=2')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Timeline/Index')
                ->where('view', 'gantt')
                ->where('ganttTasks.0.title', 'Konfirmasi vendor')
                ->where('ganttTasks.0.status', 'done'));
        $this->get('/timeline?status=all')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Timeline/Index')
                ->where('tasks.data.0.title', 'Konfirmasi vendor')
                ->where('tasks.data.0.status', 'done'));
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
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Timeline/Index')
                ->where('filters.q', 'melati')
                ->has('tasks.data', 1)
                ->where('tasks.data.0.title', 'Cari vendor catering'));

        $this->get('/timeline?view=gantt&status=all&start_date=2026-02-01&week=2&q=CATERING')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Timeline/Index')
                ->where('view', 'gantt')
                ->where('filters.q', 'CATERING')
                ->has('ganttTasks', 1)
                ->where('ganttTasks.0.title', 'Cari vendor catering'));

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
        $city = City::query()->create(['name' => 'Boalemo']);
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
            'venue_city_id' => $city->id,
            'total_budget' => 75_000_000,
            'savings_target' => 50_000_000,
        ]);
        $user->weddings()->attach($wedding->id, ['role' => 'owner']);
        $this->actingAs($user)->withSession([
            'auth_absolute_expires_at' => now()->addDay()->timestamp,
        ]);

        $this->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Dashboard/Index')
                ->where('wedding.venue_city_id', $city->id)
                ->where('editForm.total_budget', '75000000')
                ->where('editForm.savings_target', '50000000')
                ->where('cities.0.name', 'Boalemo')
                ->where('canUpdateWedding', true));

        $this->patch('/planner/wedding', [
            'bride_name' => 'Nina',
            'groom_name' => 'Alex',
            'wedding_date' => '2027-06-05',
            'venue_city_id' => $city->id,
            'total_budget' => '10000000',
            'savings_target' => '8000000',
        ])->assertRedirect(route('dashboard'))
            ->assertSessionHas('status', 'Detail pernikahan berhasil diperbarui.');

        $this->assertDatabaseHas('weddings', [
            'id' => $wedding->id,
            'bride_name' => 'Nina',
            'groom_name' => 'Alex',
            'wedding_date' => '2027-06-05',
            'venue_city_id' => $city->id,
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
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Dashboard/Index')
                ->where('timelineRescheduleAvailable', true));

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
        ])->post('/logout')->assertRedirect(route('home'));

        $this->assertGuest();
    }

    public function test_unverified_user_can_log_out_from_the_email_verification_page(): void
    {
        $user = User::create([
            'name' => 'Dina',
            'email' => 'dina-unverified-logout@example.test',
            'password' => 'password-123',
        ]);

        $this->actingAs($user)->withSession([
            'auth_absolute_expires_at' => now()->addDay()->timestamp,
        ])->get(route('verification.notice'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Auth/VerifyEmail'));

        $this->post(route('logout'))
            ->assertRedirect(route('home'));

        $this->assertGuest();
    }

    public function test_vendor_inertia_page_persists_manual_entries_to_the_authenticated_wedding(): void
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
        ])->get('/vendors?tab=mine')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Vendors/Index')
                ->where('vendorTab', 'mine')
                ->where('myVendorsTotal', 0)
                ->has('myVendors.data', 0));

        $this->post('/planner/vendors?tab=mine', [
            'category' => 'Catering',
            'name' => 'Rasa Bahagia',
            'phone' => '081234567890',
            'status' => 'candidate',
        ])->assertRedirect(route('planner.vendors', ['tab' => 'mine']));

        $vendor = DB::table('vendors')->where('wedding_id', $wedding->id)->first();
        $this->assertNotNull($vendor);
        $this->assertDatabaseHas('vendors', [
            'wedding_id' => $wedding->id,
            'name' => 'Rasa Bahagia',
            'status' => 'candidate',
        ]);

        $this->get('/vendors?tab=mine')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Vendors/Index')
                ->where('myVendorsTotal', 1)
                ->where('myVendors.data.0.name', 'Rasa Bahagia')
                ->where('myVendors.data.0.status_label', 'Kandidat'));

        $this->patch("/planner/vendors/{$vendor->id}?tab=mine", [
            'category' => 'Katering',
            'name' => 'Rasa Bahagia Catering',
            'phone' => '081234567890',
            'pic' => 'Arif',
            'status' => 'fix',
            'note' => 'Sudah dikonfirmasi.',
        ])->assertRedirect(route('planner.vendors', ['tab' => 'mine']));

        $this->assertDatabaseHas('vendors', [
            'id' => $vendor->id,
            'category' => 'Katering',
            'name' => 'Rasa Bahagia Catering',
            'pic' => 'Arif',
            'status' => 'fix',
            'note' => 'Sudah dikonfirmasi.',
        ]);

        $this->delete("/planner/vendors/{$vendor->id}?tab=mine")
            ->assertRedirect(route('planner.vendors', ['tab' => 'mine']));

        $this->assertSoftDeleted('vendors', ['id' => $vendor->id]);
    }

    public function test_guest_inertia_page_paginates_searches_and_supports_crud_and_csv_import(): void
    {
        $user = User::create([
            'name' => 'Dina',
            'email' => 'guests-planner@example.test',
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

        foreach (range(1, 12) as $index) {
            Guest::withoutGlobalScopes()->forceCreate([
                'wedding_id' => $wedding->id,
                'name' => "Keluarga {$index}",
                'side' => 'groom',
                'category' => 'teman',
                'phone' => $index === 12 ? '081234567890' : null,
                'pax' => $index,
                'note' => "Catatan {$index}",
            ]);
        }

        $this->get('/guests')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Guests/Index')
                ->where('guestsTotal', 12)
                ->where('stats.total', 12)
                ->where('stats.pax', 78)
                ->where('stats.groom_pax', 78)
                ->where('stats.bride_pax', 0)
                ->where('stats.categories.teman', 78)
                ->has('guests.data', 10));

        $this->get('/guests?page=2')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Guests/Index')
                ->where('guestsTotal', 12)
                ->has('guests.data', 2));

        $this->get('/guests?q=081234567890')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Guests/Index')
                ->where('filters.q', '081234567890')
                ->where('guestsTotal', 1)
                ->where('guests.data.0.name', 'Keluarga 12'));

        $this->post('/planner/guests', [
            'name' => 'Tamu baru',
            'side' => 'bride',
            'category' => 'keluarga',
            'phone' => '081111111111',
            'pax' => '3',
            'note' => 'Bawa anak.',
        ])->assertRedirect(route('planner.guests'))
            ->assertSessionHas('status', 'Data berhasil ditambahkan.');

        $guest = Guest::query()->where('name', 'Tamu baru')->firstOrFail();
        $this->patch("/planner/guests/{$guest->id}", [
            'name' => 'Tamu baru diperbarui',
            'side' => 'groom',
            'category' => 'vip',
            'phone' => '081222222222',
            'pax' => 2,
            'note' => 'Sudah dikonfirmasi.',
        ])->assertRedirect(route('planner.guests'));

        $this->assertDatabaseHas('guests', [
            'id' => $guest->id,
            'name' => 'Tamu baru diperbarui',
            'side' => 'groom',
            'category' => 'vip',
            'pax' => 2,
        ]);

        $this->delete("/planner/guests/{$guest->id}")
            ->assertRedirect(route('planner.guests'));
        $this->assertSoftDeleted('guests', ['id' => $guest->id]);

        $csv = UploadedFile::fake()->createWithContent(
            'tamu.csv',
            "Nama,Sisi,Kategori,Nomor HP,Jumlah orang,Catatan\nTamu CSV,groom,teman,081333333333,2,Impor\nTanpa sisi,,keluarga,,1,\n",
        );
        $this->post('/planner/guests/import', ['file' => $csv])
            ->assertRedirect(route('planner.guests'))
            ->assertSessionHas('status', '1 tamu berhasil diimpor.');

        $this->assertDatabaseHas('guests', [
            'wedding_id' => $wedding->id,
            'name' => 'Tamu CSV',
            'pax' => 2,
        ]);
        $this->get('/guests')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Guests/Index')
                ->has('importFailures', 1)
                ->where('importFailures.0.line', 3));
    }

    public function test_rundown_inertia_page_filters_events_paginates_and_supports_mutations(): void
    {
        $user = User::create([
            'name' => 'Dina',
            'email' => 'rundown-planner@example.test',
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

        foreach (range(1, 12) as $index) {
            RundownItem::withoutGlobalScopes()->forceCreate([
                'wedding_id' => $wedding->id,
                'event_type' => 'lamaran',
                'sort_order' => $index,
                'start_time' => sprintf('%02d:00:00', 8 + $index),
                'end_time' => sprintf('%02d:30:00', 8 + $index),
                'title' => "Susunan {$index}",
                'pic' => $index % 2 ? 'MC' : 'Keluarga',
                'description' => "Catatan {$index}",
                'is_done' => $index <= 6,
            ]);
        }
        RundownItem::withoutGlobalScopes()->forceCreate([
            'wedding_id' => $wedding->id,
            'event_type' => 'akad_resepsi',
            'sort_order' => 1,
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'title' => 'Akad dimulai',
            'pic' => 'MC',
            'is_done' => false,
        ]);

        $this->get('/rundown')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Rundown/Index')
                ->where('filters.event', 'lamaran')
                ->where('filters.mode', 'normal')
                ->where('itemsTotal', 12)
                ->where('stats.total', 12)
                ->where('stats.done', 6)
                ->where('stats.people', 2)
                ->where('items.data.0.start_time', '09:00')
                ->has('items.data', 10)
                ->where('nextItem', null));

        $this->get('/rundown?event=lamaran&page=2')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Rundown/Index')
                ->where('itemsTotal', 12)
                ->has('items.data', 2));

        $this->get('/rundown?event=akad_resepsi')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Rundown/Index')
                ->where('itemsTotal', 1)
                ->where('stats.total', 1)
                ->where('stats.done', 0)
                ->where('items.data.0.title', 'Akad dimulai'));

        $this->get('/rundown?event=lamaran&mode=hari-h')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Rundown/Index')
                ->where('filters.mode', 'hari-h')
                ->where('nextItem.title', 'Susunan 7')
                ->where('nextItem.start_time', '15:00'));

        $this->post('/planner/rundown-items?event=lamaran&mode=hari-h', [
            'event_type' => 'lamaran',
            'start_time' => '17:00',
            'end_time' => '17:30',
            'title' => 'Doa penutup',
            'pic' => 'Keluarga',
            'description' => 'Dipimpin keluarga.',
            'is_done' => false,
        ])->assertRedirect(route('planner.rundown', ['event' => 'lamaran', 'mode' => 'hari-h']))
            ->assertSessionHas('status', 'Data berhasil ditambahkan.');

        $createdItem = RundownItem::query()->where('title', 'Doa penutup')->firstOrFail();
        $this->patch("/planner/rundown-items/{$createdItem->id}?event=lamaran&mode=hari-h", [
            'event_type' => 'lamaran',
            'start_time' => '17:15',
            'end_time' => '17:45',
            'title' => 'Doa penutup diperbarui',
            'pic' => 'MC',
            'description' => 'Dipimpin MC.',
            'is_done' => true,
        ])->assertRedirect(route('planner.rundown', ['event' => 'lamaran', 'mode' => 'hari-h']));

        $this->assertDatabaseHas('rundown_items', [
            'id' => $createdItem->id,
            'title' => 'Doa penutup diperbarui',
            'start_time' => '17:15:00',
            'is_done' => true,
        ]);

        $this->delete("/planner/rundown-items/{$createdItem->id}?event=lamaran&mode=hari-h")
            ->assertRedirect(route('planner.rundown', ['event' => 'lamaran', 'mode' => 'hari-h']));
        $this->assertDatabaseMissing('rundown_items', ['id' => $createdItem->id]);
    }

    public function test_playlist_inertia_page_paginates_supports_crud_and_reorders_songs(): void
    {
        $user = User::create([
            'name' => 'Dina',
            'email' => 'playlist-planner@example.test',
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

        $moments = ['akad', 'masuk', 'makan', 'penutup'];
        $songs = collect();
        foreach (range(1, 12) as $index) {
            $songs->push(PlaylistSong::withoutGlobalScopes()->forceCreate([
                'wedding_id' => $wedding->id,
                'title' => "Lagu {$index}",
                'artist' => "Penyanyi {$index}",
                'moment' => $moments[($index - 1) % count($moments)],
                'sort_order' => (int) floor(($index - 1) / count($moments)),
                'url' => $index === 1 ? 'https://www.youtube.com/watch?v=dQw4w9WgXcQ' : null,
            ]));
        }

        $this->get('/playlist')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Playlist/Index')
                ->where('itemsTotal', 12)
                ->where('stats.total', 12)
                ->where('stats.moments', 4)
                ->where('stats.akad', 3)
                ->where('stats.makan', 3)
                ->where('items.data.0.thumbnail', 'https://img.youtube.com/vi/dQw4w9WgXcQ/mqdefault.jpg')
                ->has('items.data', 10));

        $this->get('/playlist?page=2')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Playlist/Index')
                ->where('itemsTotal', 12)
                ->has('items.data', 2));

        $this->post('/planner/playlist-songs', [
            'title' => 'Lagu tambahan',
            'artist' => 'Penyanyi baru',
            'moment' => 'penutup',
            'url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
        ])->assertRedirect(route('planner.playlist'))
            ->assertSessionHas('status', 'Data berhasil ditambahkan.');

        $createdSong = PlaylistSong::query()->where('title', 'Lagu tambahan')->firstOrFail();
        $this->patch("/planner/playlist-songs/{$createdSong->id}", [
            'title' => 'Lagu tambahan diperbarui',
            'artist' => 'Penyanyi baru',
            'moment' => 'akad',
            'url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
        ])->assertRedirect(route('planner.playlist'));

        $this->assertDatabaseHas('playlist_songs', [
            'id' => $createdSong->id,
            'title' => 'Lagu tambahan diperbarui',
            'moment' => 'akad',
        ]);

        $this->postJson('/api/v1/playlist-songs/reorder', [
            'items' => [
                ['id' => $songs[0]->id, 'sort_order' => 0, 'moment' => 'penutup'],
                ['id' => $songs[1]->id, 'sort_order' => 1, 'moment' => 'akad'],
            ],
        ])->assertOk()
            ->assertJsonPath('message', 'Urutan berhasil diperbarui.');
        $this->assertDatabaseHas('playlist_songs', [
            'id' => $songs[0]->id,
            'sort_order' => 0,
            'moment' => 'penutup',
        ]);
        $this->assertDatabaseHas('playlist_songs', [
            'id' => $songs[1]->id,
            'sort_order' => 1,
            'moment' => 'akad',
        ]);

        $this->delete("/planner/playlist-songs/{$createdSong->id}")
            ->assertRedirect(route('planner.playlist'));
        $this->assertDatabaseMissing('playlist_songs', ['id' => $createdSong->id]);
    }

    public function test_budget_scenario_page_uses_inertia_props_and_applies_the_selected_scenario(): void
    {
        $this->seed([
            BudgetScenarioSeeder::class,
            GiftItemTemplateSeeder::class,
        ]);
        $template = GiftItemTemplate::query()->where('name', 'Mukena')->firstOrFail();
        $template->update([
            'purchase_urls' => [
                'https://s.shopee.co.id/20rSqHEgLI',
                'https://shop.example.test/mukena',
            ],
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
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Scenarios/Index')
                ->has('scenarios', 6)
                ->where('selectedScenarioId', $scenario->id)
                ->where('compareIds', [
                    $scenario->id,
                    DB::table('budget_scenarios')->orderByDesc('amount')->value('id'),
                ])
                ->where('scenarios.0.amount', 10_000_000)
                ->where('scenarios.0.items.0.label', 'Administrasi & KUA')
                ->where('wedding.bride_name', 'Dina'));

        $comparedScenario = DB::table('budget_scenarios')->where('id', '!=', $scenario->id)->orderBy('amount')->first();
        $this->get('/scenarios?'.http_build_query([
            'scenario' => $comparedScenario->id,
            'compare' => [$scenario->id, $comparedScenario->id],
        ]))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Scenarios/Index')
                ->where('selectedScenarioId', $comparedScenario->id)
                ->where('compareIds', [$scenario->id, $comparedScenario->id]));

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
        $mukena = GiftItem::query()->where('wedding_id', $wedding->id)->where('name', 'Mukena')->firstOrFail();
        $this->assertSame($template->purchaseLinks(), $mukena->purchaseLinks());
        $this->get('/gifts')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Gifts/Index')
                ->where('itemsTotal', 37)
                ->has('items.data', 10));
        $orderedGiftIds = GiftItem::query()->orderBy('category')->orderBy('id')->pluck('id');
        $mukenaIndex = $orderedGiftIds->search($mukena->id);
        $mukenaPage = (int) floor($mukenaIndex / 10) + 1;
        $mukenaPageIndex = $mukenaIndex % 10;
        $this->get('/gifts?page='.$mukenaPage)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Gifts/Index')
                ->where("items.data.{$mukenaPageIndex}.id", $mukena->id)
                ->where("items.data.{$mukenaPageIndex}.purchase_urls", $template->purchaseLinks())
                ->where("items.data.{$mukenaPageIndex}.purchase_links.0.host", 's.shopee.co.id')
                ->where("items.data.{$mukenaPageIndex}.purchase_links.1.host", 'shop.example.test'));
        $this->get('/budget')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Budget/Index')
                ->where('itemsTotal', 10)
                ->where('stats.total_due', 10_000_000)
                ->has('items.data', 10));
        $this->get('/guests')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Guests/Index')
                ->has('importFailures', 0));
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

        $links = [
            'https://store.example.test/perawatan',
            'https://shop.example.test/perawatan',
        ];
        $this->post(route('planner.resources.store', ['resource' => 'gift-items']), [
            'name' => 'Paket perawatan',
            'category' => 'Perawatan',
            'price' => 99000,
            'status' => 'todo',
            'purchase_urls' => $links,
        ])->assertRedirect(route('planner.gifts'));

        $customGift = GiftItem::query()->where('wedding_id', $wedding->id)->where('name', 'Paket perawatan')->firstOrFail();
        $this->assertSame($links, $customGift->purchaseLinks());
        $this->assertSame($links[0], $customGift->purchase_url);

        $updatedLinks = ['https://market.example.test/perawatan'];
        $this->patch(route('planner.resources.update', ['resource' => 'gift-items', 'id' => $customGift->id]), [
            'name' => $customGift->name,
            'category' => $customGift->category,
            'price' => $customGift->price,
            'status' => 'in_progress',
            'purchase_urls' => $updatedLinks,
        ])->assertRedirect(route('planner.gifts'));
        $this->assertSame($updatedLinks, $customGift->fresh()->purchaseLinks());

        $this->delete(route('planner.resources.destroy', ['resource' => 'gift-items', 'id' => $customGift->id]))
            ->assertRedirect(route('planner.gifts'));
        $this->assertDatabaseMissing('gift_items', ['id' => $customGift->id]);
    }
}
