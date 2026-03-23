<?php

namespace Tests\Feature;

use App\Models\CreditTransaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminControllerTest extends TestCase
{
    use RefreshDatabase;

    // --- Authorization ---

    public function test_unauthenticated_user_cannot_access_admin_routes(): void
    {
        $this->getJson('/api/v1/admin/users')->assertUnauthorized();
        $this->getJson('/api/v1/admin/stats')->assertUnauthorized();
    }

    public function test_non_admin_user_cannot_access_admin_routes(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'free']));

        $this->getJson('/api/v1/admin/users')->assertForbidden();
        $this->getJson('/api/v1/admin/stats')->assertForbidden();
    }

    // --- index() ---

    public function test_admin_can_list_users_with_pagination(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->count(5)->create();
        Sanctum::actingAs($admin);

        $response = $this->getJson('/api/v1/admin/users');

        $response->assertOk()
            ->assertJsonStructure([
                'users',
                'pagination' => ['current_page', 'last_page', 'per_page', 'total'],
            ]);
        // 5 users + 1 admin = 6
        $this->assertEquals(6, $response->json('pagination.total'));
    }

    public function test_users_are_ordered_by_created_at_desc(): void
    {
        $admin = User::factory()->admin()->create();
        $old = User::factory()->create(['name' => 'Old User', 'created_at' => now()->subDay()]);
        $new = User::factory()->create(['name' => 'New User', 'created_at' => now()]);
        Sanctum::actingAs($admin);

        $response = $this->getJson('/api/v1/admin/users');

        $users = $response->json('users');
        // New user should come first (descending), admin might be in between
        $names = array_column($users, 'name');
        $newIndex = array_search('New User', $names);
        $oldIndex = array_search('Old User', $names);
        $this->assertLessThan($oldIndex, $newIndex);
    }

    public function test_pagination_metadata_is_correct(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->count(25)->create();
        Sanctum::actingAs($admin);

        $response = $this->getJson('/api/v1/admin/users');

        $pagination = $response->json('pagination');
        $this->assertEquals(1, $pagination['current_page']);
        $this->assertEquals(20, $pagination['per_page']);
        $this->assertEquals(26, $pagination['total']); // 25 + admin
        $this->assertEquals(2, $pagination['last_page']);
    }

    // --- show() ---

    public function test_admin_can_view_user_details(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create(['name' => 'Detail User']);
        Sanctum::actingAs($admin);

        $response = $this->getJson("/api/v1/admin/users/{$user->id}");

        $response->assertOk()
            ->assertJsonStructure(['user', 'recent_transactions'])
            ->assertJson(['user' => ['name' => 'Detail User']]);
    }

    public function test_show_includes_recent_transactions(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();
        CreditTransaction::factory()->count(3)->create(['user_id' => $user->id]);
        Sanctum::actingAs($admin);

        $response = $this->getJson("/api/v1/admin/users/{$user->id}");

        $response->assertJsonCount(3, 'recent_transactions');
    }

    public function test_show_returns_404_for_nonexistent_user(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $response = $this->getJson('/api/v1/admin/users/99999');

        $response->assertNotFound();
    }

    // --- updateRole() ---

    public function test_admin_can_update_user_role_to_pro(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create(['role' => 'free']);
        Sanctum::actingAs($admin);

        $response = $this->putJson("/api/v1/admin/users/{$user->id}/role", ['role' => 'pro']);

        $response->assertOk()
            ->assertJson(['message' => 'User role updated to pro.']);
        $this->assertEquals('pro', $user->fresh()->role);
    }

    public function test_admin_can_update_user_role_to_admin(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create(['role' => 'free']);
        Sanctum::actingAs($admin);

        $this->putJson("/api/v1/admin/users/{$user->id}/role", ['role' => 'admin']);

        $this->assertEquals('admin', $user->fresh()->role);
    }

    public function test_upgrade_from_free_to_pro_grants_default_pro_credits(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create(['role' => 'free', 'credits' => 5]);
        Sanctum::actingAs($admin);

        $this->putJson("/api/v1/admin/users/{$user->id}/role", ['role' => 'pro']);

        $this->assertEquals(User::DEFAULT_PRO_CREDITS, $user->fresh()->credits);
    }

    public function test_upgrade_from_free_to_pro_creates_credit_transaction(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create(['role' => 'free', 'credits' => 5]);
        Sanctum::actingAs($admin);

        $this->putJson("/api/v1/admin/users/{$user->id}/role", ['role' => 'pro']);

        $this->assertDatabaseHas('credit_transactions', [
            'user_id' => $user->id,
            'amount' => 45, // 50 - 5
            'balance_after' => 50,
            'type' => 'upgrade',
            'admin_id' => $admin->id,
        ]);
    }

    public function test_downgrade_does_not_change_credits(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->pro()->create(['credits' => 50]);
        Sanctum::actingAs($admin);

        $this->putJson("/api/v1/admin/users/{$user->id}/role", ['role' => 'free']);

        $this->assertEquals(50, $user->fresh()->credits);
    }

    public function test_invalid_role_returns_422(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();
        Sanctum::actingAs($admin);

        $response = $this->putJson("/api/v1/admin/users/{$user->id}/role", ['role' => 'superadmin']);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('role');
    }

    // --- updateCredits() ---

    public function test_admin_can_update_user_credits(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create(['credits' => 5]);
        Sanctum::actingAs($admin);

        $response = $this->putJson("/api/v1/admin/users/{$user->id}/credits", [
            'credits' => 50,
        ]);

        $response->assertOk()
            ->assertJson(['message' => 'User credits updated to 50.']);
        $this->assertEquals(50, $user->fresh()->credits);
    }

    public function test_credit_update_creates_transaction_record(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create(['credits' => 10]);
        Sanctum::actingAs($admin);

        $this->putJson("/api/v1/admin/users/{$user->id}/credits", [
            'credits' => 30,
            'description' => 'Bonus credits',
        ]);

        $this->assertDatabaseHas('credit_transactions', [
            'user_id' => $user->id,
            'amount' => 20, // 30 - 10
            'balance_after' => 30,
            'type' => 'admin_grant',
            'description' => 'Bonus credits',
            'admin_id' => $admin->id,
        ]);
    }

    public function test_credit_update_without_description_uses_default(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create(['credits' => 5]);
        Sanctum::actingAs($admin);

        $this->putJson("/api/v1/admin/users/{$user->id}/credits", ['credits' => 20]);

        $this->assertDatabaseHas('credit_transactions', [
            'user_id' => $user->id,
            'description' => 'Admin credit adjustment',
        ]);
    }

    public function test_credits_must_be_non_negative(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();
        Sanctum::actingAs($admin);

        $response = $this->putJson("/api/v1/admin/users/{$user->id}/credits", ['credits' => -5]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors('credits');
    }

    // --- stats() ---

    public function test_admin_can_get_stats(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $response = $this->getJson('/api/v1/admin/stats');

        $response->assertOk()
            ->assertJsonStructure([
                'total_users',
                'users_by_role' => ['free', 'pro', 'pro_plus', 'elite', 'admin'],
                'total_credits_in_circulation',
                'users_with_oauth',
                'recent_signups',
            ]);
    }

    public function test_stats_counts_users_by_role_correctly(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->count(3)->create(['role' => 'free']);
        User::factory()->count(2)->pro()->create();
        Sanctum::actingAs($admin);

        $response = $this->getJson('/api/v1/admin/stats');

        $byRole = $response->json('users_by_role');
        $this->assertEquals(3, $byRole['free']);
        $this->assertEquals(2, $byRole['pro']);
        $this->assertEquals(1, $byRole['admin']);
        $this->assertEquals(6, $response->json('total_users'));
    }

    public function test_stats_counts_oauth_users(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->withGoogle()->create();
        User::factory()->withLinkedin()->create();
        User::factory()->create(); // email user
        Sanctum::actingAs($admin);

        $response = $this->getJson('/api/v1/admin/stats');

        $this->assertEquals(2, $response->json('users_with_oauth'));
    }

    public function test_stats_counts_recent_signups_within_7_days(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->create(['created_at' => now()->subDays(3)]);  // recent
        User::factory()->create(['created_at' => now()->subDays(10)]); // old
        Sanctum::actingAs($admin);

        $response = $this->getJson('/api/v1/admin/stats');

        // admin + 1 recent user = 2 recent signups
        $this->assertEquals(2, $response->json('recent_signups'));
    }
}
