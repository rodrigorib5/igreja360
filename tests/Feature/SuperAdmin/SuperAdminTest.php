<?php

namespace Tests\Feature\SuperAdmin;

use App\Models\Church;
use App\Models\User;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuperAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(TenantContext::class)->clear();
    }

    public function test_super_admin_has_no_church(): void
    {
        $admin = User::factory()->superAdmin()->create();

        $this->assertTrue($admin->isSuperAdmin());
        $this->assertNull($admin->ig001_church_id);
    }

    public function test_super_admin_sees_all_users_bypassing_tenant_scope(): void
    {
        $churchA = Church::factory()->create();
        $churchB = Church::factory()->create();

        User::factory()->forChurch($churchA)->create();
        User::factory()->forChurch($churchB)->create();

        $admin = User::factory()->superAdmin()->create();
        $this->actingAs($admin);

        app(TenantContext::class)->set($churchA);

        $this->assertCount(3, User::all());
    }

    public function test_regular_user_is_still_scoped_by_tenant(): void
    {
        $churchA = Church::factory()->create();
        $churchB = Church::factory()->create();

        $userA = User::factory()->forChurch($churchA)->create();
        User::factory()->forChurch($churchB)->create();

        $this->actingAs($userA);
        app(TenantContext::class)->set($churchA);

        $users = User::all();
        $this->assertCount(1, $users);
        $this->assertTrue($users->contains($userA));
    }

    public function test_super_admin_creating_record_does_not_auto_fill_church_id(): void
    {
        $church = Church::factory()->create();
        app(TenantContext::class)->set($church);

        $admin = User::factory()->superAdmin()->create();

        $this->assertNull($admin->fresh()->ig001_church_id);
        $this->assertTrue($admin->fresh()->isSuperAdmin());
    }

    public function test_ensure_super_admin_middleware_blocks_regular_user(): void
    {
        $church = Church::factory()->create();
        $user = User::factory()->forChurch($church)->create();

        $this->actingAs($user)
            ->get('/admin/churches')
            ->assertForbidden();
    }

    public function test_ensure_super_admin_middleware_allows_super_admin(): void
    {
        $admin = User::factory()->superAdmin()->create();

        $this->actingAs($admin)
            ->get('/admin/churches')
            ->assertOk();
    }

    public function test_admin_route_requires_authentication(): void
    {
        $this->get('/admin/churches')
            ->assertRedirect('/login');
    }

    public function test_church_policy_before_hook_grants_super_admin_all_access(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $church = Church::factory()->create();

        $this->assertTrue($admin->can('view', $church));
        $this->assertTrue($admin->can('update', $church));
        $this->assertTrue($admin->can('delete', $church));
        $this->assertTrue($admin->can('manageFeatures', $church));
        $this->assertTrue($admin->can('viewAny', Church::class));
    }

    public function test_church_policy_restricts_regular_user(): void
    {
        $church = Church::factory()->create();
        $user = User::factory()->forChurch($church)->create();
        $otherChurch = Church::factory()->create();

        $this->assertTrue($user->can('view', $church));
        $this->assertFalse($user->can('view', $otherChurch));
        $this->assertFalse($user->can('update', $church));
        $this->assertFalse($user->can('viewAny', Church::class));
    }
}
