<?php

namespace Tests\Feature;

use App\Models\BudgetItem;
use App\Models\TimelineTask;
use App\Models\User;
use App\Models\Wedding;
use App\Models\WeddingInvitation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class WeddingCollaborationRemovalTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_remove_partner_and_wedding_data_remains(): void
    {
        [$owner, $wedding, $partner] = $this->makeWeddingWithPartner('owner-remove@example.test', 'partner-remove@example.test');
        $task = TimelineTask::withoutGlobalScopes()->forceCreate([
            'wedding_id' => $wedding->id,
            'title' => 'Data tetap milik wedding',
            'status' => 'todo',
        ]);
        $budgetItem = BudgetItem::withoutGlobalScopes()->forceCreate([
            'wedding_id' => $wedding->id,
            'event' => 'resepsi',
            'category' => 'Catering',
            'name' => 'Anggaran tetap milik wedding',
            'amount_due' => 5_000_000,
        ]);
        $session = $this->authSession();

        $this->actingAs($owner)
            ->withSession($session)
            ->delete(route('partner.member.destroy'))
            ->assertRedirect(route('partner.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('wedding_members', [
            'wedding_id' => $wedding->id,
            'user_id' => $partner->id,
        ]);
        $this->assertDatabaseHas('wedding_members', [
            'wedding_id' => $wedding->id,
            'user_id' => $owner->id,
            'role' => 'owner',
        ]);
        $this->assertDatabaseHas('weddings', [
            'id' => $wedding->id,
            'owner_id' => $owner->id,
        ]);
        $this->assertDatabaseHas('timeline_tasks', ['id' => $task->id]);
        $this->assertDatabaseHas('budget_items', ['id' => $budgetItem->id]);
        $this->assertNull($partner->fresh()->currentWedding());

        $this->actingAs($owner)
            ->withSession($session)
            ->get(route('partner.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Account/Partner')
                ->where('isOwner', true)
                ->where('partner', null)
                ->where('canCreateInvitation', true)
                ->has('invitations', 0));

        $this->actingAs($owner)
            ->withSession($session)
            ->get(route('dashboard'))
            ->assertOk();
    }

    public function test_removed_partner_loses_web_and_api_access_to_old_data(): void
    {
        [$owner, $wedding, $partner] = $this->makeWeddingWithPartner('owner-lost@example.test', 'partner-lost@example.test');
        $task = TimelineTask::withoutGlobalScopes()->forceCreate([
            'wedding_id' => $wedding->id,
            'title' => 'RAHASIA timeline',
            'status' => 'todo',
        ]);
        $budgetItem = BudgetItem::withoutGlobalScopes()->forceCreate([
            'wedding_id' => $wedding->id,
            'event' => 'resepsi',
            'category' => 'Catering',
            'name' => 'RAHASIA anggaran',
            'amount_due' => 5_000_000,
        ]);
        $session = $this->authSession();

        $this->actingAs($partner)
            ->withSession($session)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('RAHASIA timeline', false);
        $this->actingAs($partner)
            ->withSession($session)
            ->getJson('/api/v1/budget-items')
            ->assertOk()
            ->assertJsonPath('data.0.id', $budgetItem->id);

        $this->actingAs($owner)
            ->withSession($session)
            ->delete(route('partner.member.destroy'))
            ->assertRedirect(route('partner.index'));

        foreach (['/dashboard', '/budget', '/timeline', '/guests', '/account/partner'] as $path) {
            $this->actingAs($partner)
                ->withSession($session)
                ->get($path)
                ->assertRedirect(route('onboarding'));
        }

        $this->actingAs($partner)
            ->withSession($session)
            ->post('/planner/timeline-tasks', ['title' => 'Tugas baru', 'status' => 'todo'])
            ->assertRedirect(route('onboarding'));
        $this->assertDatabaseMissing('timeline_tasks', ['wedding_id' => $wedding->id, 'title' => 'Tugas baru']);

        $this->actingAs($partner)
            ->withSession($session)
            ->getJson('/api/v1/dashboard/summary')
            ->assertStatus(409)
            ->assertJsonPath('onboarding_required', true);
        $this->actingAs($partner)
            ->withSession($session)
            ->getJson('/api/v1/budget-items')
            ->assertStatus(409)
            ->assertJsonPath('onboarding_required', true)
            ->assertJsonMissing(['id' => $budgetItem->id]);
        $this->actingAs($partner)
            ->withSession($session)
            ->getJson("/api/v1/timeline-tasks/{$task->id}")
            ->assertStatus(409)
            ->assertJsonPath('onboarding_required', true);
        $this->actingAs($partner)
            ->withSession($session)
            ->patchJson('/api/v1/wedding', ['groom_name' => 'Diubah Partner'])
            ->assertStatus(409)
            ->assertJsonPath('onboarding_required', true);
        $this->actingAs($partner)
            ->withSession($session)
            ->getJson('/api/v1/wedding')
            ->assertOk()
            ->assertJsonPath('data', null);

        $this->assertDatabaseHas('weddings', [
            'id' => $wedding->id,
            'groom_name' => 'Naufal',
            'bride_name' => 'Naura',
        ]);
        $this->actingAs($owner)
            ->withSession($session)
            ->getJson('/api/v1/budget-items')
            ->assertOk()
            ->assertJsonPath('data.0.id', $budgetItem->id);
    }

    public function test_only_owner_can_remove_partner_and_owner_can_remove_after_reinviting(): void
    {
        [$owner, $wedding, $oldPartner] = $this->makeWeddingWithPartner('owner-reinvite@example.test', 'old-partner@example.test');
        $session = $this->authSession();

        $this->actingAs($oldPartner)
            ->withSession($session)
            ->delete(route('partner.member.destroy'))
            ->assertForbidden();
        $this->assertDatabaseHas('wedding_members', [
            'wedding_id' => $wedding->id,
            'user_id' => $oldPartner->id,
            'role' => 'partner',
        ]);

        $this->actingAs($owner)
            ->withSession($session)
            ->deleteJson(route('partner.member.destroy'))
            ->assertOk()
            ->assertJsonPath('message', 'Pasangan berhasil dikeluarkan dari rencana pernikahan.');
        $this->assertDatabaseMissing('wedding_members', [
            'wedding_id' => $wedding->id,
            'user_id' => $oldPartner->id,
        ]);

        $this->actingAs($owner)
            ->withSession($session)
            ->delete(route('partner.member.destroy'))
            ->assertRedirect(route('partner.index'))
            ->assertSessionHasErrors('partner');

        $this->actingAs($owner)
            ->withSession($session)
            ->post(route('partner.invitations.store'))
            ->assertRedirect(route('partner.index'))
            ->assertSessionHas('invitation_url');
        $token = basename((string) parse_url((string) session('invitation_url'), PHP_URL_PATH));

        $newPartner = $this->makeUser('new-partner@example.test', 'Pasangan Baru');
        $this->actingAs($newPartner)
            ->withSession($session)
            ->postJson(route('invite.accept', ['token' => $token]))
            ->assertOk()
            ->assertJsonPath('redirect', route('dashboard'));
        $this->assertDatabaseHas('wedding_members', [
            'wedding_id' => $wedding->id,
            'user_id' => $newPartner->id,
            'role' => 'partner',
        ]);

        $this->actingAs($owner)
            ->withSession($session)
            ->get(route('partner.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('partner.name', 'Pasangan Baru')
                ->where('canCreateInvitation', false));

        $this->actingAs($owner)
            ->withSession($session)
            ->deleteJson(route('partner.member.destroy'))
            ->assertOk();
        $this->assertDatabaseMissing('wedding_members', [
            'wedding_id' => $wedding->id,
            'user_id' => $newPartner->id,
        ]);

        $this->assertSame(
            1,
            WeddingInvitation::query()->where('wedding_id', $wedding->id)->whereNotNull('accepted_at')->count(),
        );
        $this->assertSame(0, $wedding->members()->wherePivot('role', 'partner')->count());
    }

    /**
     * @return array{0: User, 1: Wedding, 2: User}
     */
    private function makeWeddingWithPartner(string $ownerEmail, string $partnerEmail): array
    {
        $owner = $this->makeUser($ownerEmail, 'Owner');
        $wedding = Wedding::create([
            'owner_id' => $owner->id,
            'groom_name' => 'Naufal',
            'bride_name' => 'Naura',
            'wedding_date' => now()->addMonths(6)->toDateString(),
            'total_budget' => 75_000_000,
            'savings_target' => 50_000_000,
            'gift_template_applied_at' => now(),
        ]);
        $owner->weddings()->attach($wedding->id, ['role' => 'owner']);
        $partner = $this->makeUser($partnerEmail, 'Pasangan');
        $partner->weddings()->attach($wedding->id, ['role' => 'partner']);

        return [$owner, $wedding, $partner];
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

    private function authSession(): array
    {
        return ['auth_absolute_expires_at' => now()->addDay()->timestamp];
    }
}
