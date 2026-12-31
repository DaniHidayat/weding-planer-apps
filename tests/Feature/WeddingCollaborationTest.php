<?php

namespace Tests\Feature;

use App\Models\AdminDocument;
use App\Models\BudgetItem;
use App\Models\GiftItem;
use App\Models\Guest;
use App\Models\PlaylistSong;
use App\Models\RundownItem;
use App\Models\SavingsEntry;
use App\Models\TimelineTask;
use App\Models\User;
use App\Models\Vendor;
use App\Models\Wedding;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WeddingCollaborationTest extends TestCase
{
    use RefreshDatabase;

    private const RESOURCES = [
        'timeline-tasks' => TimelineTask::class,
        'budget-items' => BudgetItem::class,
        'savings-entries' => SavingsEntry::class,
        'gift-items' => GiftItem::class,
        'admin-documents' => AdminDocument::class,
        'vendors' => Vendor::class,
        'guests' => Guest::class,
        'rundown-items' => RundownItem::class,
        'playlist-songs' => PlaylistSong::class,
    ];

    private const PLANNER_PAGES = [
        'timeline' => 'timeline-tasks',
        'budget' => 'budget-items',
        'savings' => 'savings-entries',
        'gifts' => 'gift-items',
        'documents' => 'admin-documents',
        'vendors?tab=mine' => 'vendors',
        'guests' => 'guests',
        'rundown' => 'rundown-items',
        'playlist' => 'playlist-songs',
    ];

    public function test_owner_and_partner_see_the_same_data_in_all_planner_models(): void
    {
        $owner = $this->makeUser('owner@example.test', 'Owner');
        $wedding = $this->makeWedding($owner);
        $partner = $this->makeUser('partner@example.test', 'Partner');
        $this->addPartner($wedding, $partner);
        $items = $this->seedPlannerData($wedding);
        $session = ['auth_absolute_expires_at' => now()->addDay()->timestamp];

        foreach (array_keys(self::RESOURCES) as $resource) {
            $ownerResponse = $this->actingAs($owner)
                ->withSession($session)
                ->getJson("/api/v1/{$resource}")
                ->assertOk();
            $ownerIds = collect($ownerResponse->json('data'))->pluck('id')->sort()->values()->all();

            $partnerResponse = $this->actingAs($partner)
                ->withSession($session)
                ->getJson("/api/v1/{$resource}")
                ->assertOk();
            $partnerIds = collect($partnerResponse->json('data'))->pluck('id')->sort()->values()->all();

            $this->assertSame([$items[$resource]->id], $ownerIds, "Owner cannot read {$resource}.");
            $this->assertSame($ownerIds, $partnerIds, "Partner sees different {$resource} data.");
        }

        foreach (['owner' => $owner, 'partner' => $partner] as $role => $user) {
            foreach (self::PLANNER_PAGES as $path => $resource) {
                $response = $this->actingAs($user)
                    ->withSession($session)
                    ->get("/{$path}")
                    ->assertOk();

                $marker = $items[$resource]->getAttribute('name') ?? $items[$resource]->getAttribute('title');
                if ($marker !== null) {
                    $response->assertSee($marker, false);
                }
            }
        }
    }

    public function test_partner_can_create_update_delete_and_record_payments_through_web_and_api(): void
    {
        $owner = $this->makeUser('owner-crud@example.test', 'Owner');
        $wedding = $this->makeWedding($owner);
        $partner = $this->makeUser('partner-crud@example.test', 'Partner');
        $this->addPartner($wedding, $partner);
        $session = ['auth_absolute_expires_at' => now()->addDay()->timestamp];

        $this->actingAs($partner)->withSession($session);

        foreach (['web', 'api'] as $mode) {
            foreach (self::RESOURCES as $resource => $modelClass) {
                $create = $this->createPayload($resource, $mode);
                $update = $this->updatePayload($resource, $mode);

                if ($mode === 'web') {
                    $this->post("/planner/{$resource}", $create)->assertRedirect();
                } else {
                    $this->postJson("/api/v1/{$resource}", $create)->assertCreated();
                }

                $model = $this->findCreated($modelClass, $wedding, $create);
                $this->assertSame($wedding->id, $model->wedding_id);

                if ($mode === 'web') {
                    $this->patch("/planner/{$resource}/{$model->id}", $update)->assertRedirect();
                } else {
                    $this->patchJson("/api/v1/{$resource}/{$model->id}", $update)->assertOk();
                }

                $fresh = $modelClass::withoutGlobalScopes()->findOrFail($model->id);
                foreach ($update as $column => $value) {
                    $this->assertEquals(
                        $value,
                        $fresh->getAttribute($column),
                        "Partner failed updating {$resource}.{$column} through {$mode}.",
                    );
                }

                if ($mode === 'web') {
                    $this->delete("/planner/{$resource}/{$model->id}")->assertRedirect();
                } else {
                    $this->deleteJson("/api/v1/{$resource}/{$model->id}")->assertOk();
                }

                $this->assertModelIsDeleted($modelClass, $model->id);
            }

            $budgetItem = BudgetItem::withoutGlobalScopes()->forceCreate([
                'wedding_id' => $wedding->id,
                'event' => 'akad',
                'category' => 'Mahar',
                'name' => "Mahar {$mode}",
                'amount_due' => 5_000_000,
            ]);
            $payment = [
                'type' => 'dp',
                'amount' => 1_000_000,
                'paid_at' => now()->toDateString(),
                'note' => "DP {$mode}",
            ];

            if ($mode === 'web') {
                $this->post("/planner/budget-items/{$budgetItem->id}/payments", $payment)
                    ->assertRedirect(route('planner.budget'));
            } else {
                $this->postJson("/api/v1/budget-items/{$budgetItem->id}/payments", $payment)
                    ->assertCreated();
            }

            $this->assertDatabaseHas('payments', [
                'budget_item_id' => $budgetItem->id,
                'type' => 'dp',
                'amount' => 1_000_000,
                'note' => "DP {$mode}",
            ]);
        }

        $this->patch('/planner/wedding', ['bride_name' => 'Naura Diubah'])->assertRedirect();
        $this->assertDatabaseHas('weddings', [
            'id' => $wedding->id,
            'bride_name' => 'Naura Diubah',
        ]);

        $this->patchJson('/api/v1/wedding', ['groom_name' => 'Naufal Diubah'])->assertOk();
        $this->assertDatabaseHas('weddings', [
            'id' => $wedding->id,
            'groom_name' => 'Naufal Diubah',
        ]);
    }

    public function test_outsider_cannot_read_or_modify_planner_data_including_payments(): void
    {
        $owner = $this->makeUser('owner-private@example.test', 'Owner');
        $wedding = $this->makeWedding($owner);
        $items = $this->seedPlannerData($wedding, 'KOLAB-RAHASIA');
        $outsider = $this->makeUser('outsider@example.test', 'Outsider');
        $this->makeWedding($outsider, [
            'groom_name' => 'Orang',
            'bride_name' => 'Lain',
        ]);
        $session = ['auth_absolute_expires_at' => now()->addDay()->timestamp];

        $this->actingAs($outsider)->withSession($session);

        foreach (self::RESOURCES as $resource => $modelClass) {
            $item = $items[$resource];

            $index = $this->getJson("/api/v1/{$resource}")->assertOk();
            $this->assertNotContains(
                $item->id,
                collect($index->json('data'))->pluck('id')->all(),
                "Outsider can list {$resource}.",
            );

            $this->getJson("/api/v1/{$resource}/{$item->id}")->assertNotFound();
            $this->patchJson("/api/v1/{$resource}/{$item->id}", $this->updatePayload($resource, 'outsider'))
                ->assertNotFound();
            $this->deleteJson("/api/v1/{$resource}/{$item->id}")->assertNotFound();

            $this->patch("/planner/{$resource}/{$item->id}", $this->updatePayload($resource, 'outsider'))
                ->assertNotFound();
            $this->delete("/planner/{$resource}/{$item->id}")->assertNotFound();

            $this->assertDatabaseHas((new $modelClass)->getTable(), ['id' => $item->id]);
        }

        foreach (array_keys(self::PLANNER_PAGES) as $path) {
            $this->actingAs($outsider)
                ->withSession($session)
                ->get("/{$path}")
                ->assertOk()
                ->assertDontSee('KOLAB-RAHASIA', false);
        }

        $payment = [
            'type' => 'dp',
            'amount' => 1_000_000,
            'paid_at' => now()->toDateString(),
            'note' => 'Pembayaran penyusup',
        ];
        $ownerBudgetItem = $items['budget-items'];

        $this->actingAs($outsider)->withSession($session);
        $this->post("/planner/budget-items/{$ownerBudgetItem->id}/payments", $payment)->assertNotFound();
        $this->postJson("/api/v1/budget-items/{$ownerBudgetItem->id}/payments", $payment)->assertNotFound();

        $this->assertDatabaseMissing('payments', [
            'budget_item_id' => $ownerBudgetItem->id,
            'note' => 'Pembayaran penyusup',
        ]);

        $this->patch('/planner/wedding', ['bride_name' => 'Disusupi'])->assertRedirect();
        $this->patchJson('/api/v1/wedding', ['groom_name' => 'Disusupi'])->assertOk();

        $this->assertDatabaseHas('weddings', [
            'id' => $wedding->id,
            'groom_name' => 'Naufal',
            'bride_name' => 'Naura',
        ]);
    }

    private function makeUser(string $email, string $name = 'Pengguna'): User
    {
        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => 'password-123',
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();

        return $user;
    }

    private function makeWedding(User $owner, array $attributes = []): Wedding
    {
        $wedding = Wedding::create(array_merge([
            'owner_id' => $owner->id,
            'groom_name' => 'Naufal',
            'bride_name' => 'Naura',
            'wedding_date' => now()->addMonths(6)->toDateString(),
            'total_budget' => 75_000_000,
            'savings_target' => 50_000_000,
            'gift_template_applied_at' => now(),
        ], $attributes));
        $owner->weddings()->attach($wedding->id, ['role' => 'owner']);

        return $wedding;
    }

    private function addPartner(Wedding $wedding, User $partner): void
    {
        $partner->weddings()->attach($wedding->id, ['role' => 'partner']);
    }

    /**
     * @return array<string, Model>
     */
    private function seedPlannerData(Wedding $wedding, string $prefix = 'RAHASIA'): array
    {
        return [
            'timeline-tasks' => TimelineTask::withoutGlobalScopes()->forceCreate([
                'wedding_id' => $wedding->id,
                'title' => "{$prefix} timeline",
                'status' => 'todo',
            ]),
            'budget-items' => BudgetItem::withoutGlobalScopes()->forceCreate([
                'wedding_id' => $wedding->id,
                'event' => 'resepsi',
                'category' => 'Catering',
                'name' => "{$prefix} anggaran",
                'amount_due' => 5_000_000,
            ]),
            'savings-entries' => SavingsEntry::withoutGlobalScopes()->forceCreate([
                'wedding_id' => $wedding->id,
                'owner_side' => 'groom',
                'month' => '2026-11-01',
                'amount' => 1_500_000,
            ]),
            'gift-items' => GiftItem::withoutGlobalScopes()->forceCreate([
                'wedding_id' => $wedding->id,
                'name' => "{$prefix} seserahan",
                'category' => 'Perhiasan',
                'price' => 750_000,
                'status' => 'todo',
            ]),
            'admin-documents' => AdminDocument::withoutGlobalScopes()->forceCreate([
                'wedding_id' => $wedding->id,
                'name' => "{$prefix} dokumen",
                'status' => 'todo',
            ]),
            'vendors' => Vendor::withoutGlobalScopes()->forceCreate([
                'wedding_id' => $wedding->id,
                'category' => 'Catering',
                'name' => "{$prefix} vendor",
                'status' => 'candidate',
            ]),
            'guests' => Guest::withoutGlobalScopes()->forceCreate([
                'wedding_id' => $wedding->id,
                'name' => "{$prefix} tamu",
                'side' => 'groom',
                'category' => 'teman',
                'pax' => 2,
            ]),
            'rundown-items' => RundownItem::withoutGlobalScopes()->forceCreate([
                'wedding_id' => $wedding->id,
                'event_type' => 'lamaran',
                'title' => "{$prefix} rundown",
                'sort_order' => 0,
                'highlights' => [],
                'is_done' => false,
            ]),
            'playlist-songs' => PlaylistSong::withoutGlobalScopes()->forceCreate([
                'wedding_id' => $wedding->id,
                'title' => "{$prefix} lagu",
                'artist' => 'Artis',
                'moment' => 'akad',
                'sort_order' => 0,
            ]),
        ];
    }

    private function createPayload(string $resource, string $mode): array
    {
        return match ($resource) {
            'timeline-tasks' => ['title' => "Tugas {$mode}", 'status' => 'todo'],
            'budget-items' => [
                'name' => "Anggaran {$mode}",
                'category' => 'Catering',
                'event' => 'resepsi',
                'amount_due' => 5_000_000,
            ],
            'savings-entries' => [
                'owner_side' => 'groom',
                'month' => $mode === 'web' ? '2026-12-01' : '2026-12-02',
                'amount' => 1_000_000,
            ],
            'gift-items' => [
                'name' => "Seserahan {$mode}",
                'category' => 'Perhiasan',
                'price' => 500_000,
            ],
            'admin-documents' => ['name' => "Dokumen {$mode}", 'status' => 'todo'],
            'vendors' => ['category' => 'Catering', 'name' => "Vendor {$mode}", 'status' => 'candidate'],
            'guests' => [
                'name' => "Tamu {$mode}",
                'side' => 'groom',
                'category' => 'teman',
                'pax' => 2,
            ],
            'rundown-items' => [
                'event_type' => 'lamaran',
                'title' => "Rundown {$mode}",
                'sort_order' => 0,
            ],
            'playlist-songs' => [
                'title' => "Lagu {$mode}",
                'artist' => 'Artis',
                'moment' => 'akad',
                'sort_order' => 0,
            ],
        };
    }

    private function updatePayload(string $resource, string $mode): array
    {
        return match ($resource) {
            'timeline-tasks' => ['title' => "Tugas {$mode} diubah", 'status' => 'done'],
            'budget-items' => ['name' => "Anggaran {$mode} diubah", 'amount_due' => 6_000_000],
            'savings-entries' => ['amount' => 2_000_000],
            'gift-items' => ['name' => "Seserahan {$mode} diubah", 'status' => 'done'],
            'admin-documents' => ['name' => "Dokumen {$mode} diubah", 'status' => 'done'],
            'vendors' => ['name' => "Vendor {$mode} diubah", 'status' => 'fix'],
            'guests' => ['name' => "Tamu {$mode} diubah", 'pax' => 3],
            'rundown-items' => ['title' => "Rundown {$mode} diubah", 'is_done' => true],
            'playlist-songs' => ['title' => "Lagu {$mode} diubah", 'artist' => 'Artis Baru'],
        };
    }

    private function findCreated(string $modelClass, Wedding $wedding, array $payload): Model
    {
        $query = $modelClass::withoutGlobalScopes()->where('wedding_id', $wedding->id);
        foreach ($payload as $column => $value) {
            $query->where($column, $value);
        }

        return $query->firstOrFail();
    }

    private function assertModelIsDeleted(string $modelClass, string $id): void
    {
        $table = (new $modelClass)->getTable();

        if (in_array(SoftDeletes::class, class_uses_recursive($modelClass), true)) {
            $this->assertSoftDeleted($table, ['id' => $id]);

            return;
        }

        $this->assertDatabaseMissing($table, ['id' => $id]);
    }
}
