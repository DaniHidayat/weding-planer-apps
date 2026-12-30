<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Wedding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class WeddingCollaborationFreshDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_shared_prop_reports_multiple_members_for_owner_and_partner(): void
    {
        [$owner, $wedding] = $this->makeWedding('owner-shared@example.test');
        $partner = $this->makeUser('partner-shared@example.test', 'Pasangan');
        $session = $this->authSession();

        $this->actingAs($owner)
            ->withSession($session)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Dashboard/Index')
                ->where('weddingHasMultipleMembers', false));

        $partner->weddings()->attach($wedding->id, ['role' => 'partner']);

        foreach ([$owner, $partner] as $member) {
            $this->actingAs($member)
                ->withSession($session)
                ->get('/dashboard')
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->component('Planner/Dashboard/Index')
                    ->where('weddingHasMultipleMembers', true));
        }

        $this->actingAs($owner)
            ->withSession($session)
            ->delete(route('partner.member.destroy'))
            ->assertRedirect(route('partner.index'));

        $this->actingAs($owner)
            ->withSession($session)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('weddingHasMultipleMembers', false));
    }

    public function test_shared_prop_is_false_for_guests_and_single_member_accounts(): void
    {
        $owner = $this->makeUser('owner-single@example.test', 'Owner');
        Wedding::create([
            'owner_id' => $owner->id,
            'groom_name' => 'Naufal',
            'bride_name' => 'Naura',
            'wedding_date' => now()->addMonths(6)->toDateString(),
            'total_budget' => 75_000_000,
            'savings_target' => 50_000_000,
            'gift_template_applied_at' => now(),
        ]);

        $this->get('/login')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/Login')
                ->where('weddingHasMultipleMembers', false));

        $unrelated = $this->makeUser('unrelated-shared@example.test', 'Lainnya');
        $this->actingAs($unrelated)
            ->withSession($this->authSession())
            ->get('/onboarding')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('weddingHasMultipleMembers', false));
    }

    /**
     * @return array{0: User, 1: Wedding}
     */
    private function makeWedding(string $ownerEmail): array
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

        return [$owner, $wedding];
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
