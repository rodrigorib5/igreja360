<?php

namespace Tests\Feature\Tenancy;

use App\Models\Church;
use App\Models\User;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantScopeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(TenantContext::class)->clear();
    }

    public function test_queries_are_filtered_by_current_tenant(): void
    {
        $churchA = Church::factory()->create();
        $churchB = Church::factory()->create();

        $userA = User::factory()->forChurch($churchA)->create();
        $userB = User::factory()->forChurch($churchB)->create();

        app(TenantContext::class)->set($churchA);

        $users = User::all();

        $this->assertTrue($users->contains($userA));
        $this->assertFalse($users->contains($userB));
    }

    public function test_creating_a_record_auto_fills_church_id(): void
    {
        $church = Church::factory()->create();
        app(TenantContext::class)->set($church);

        $user = User::factory()->create(['ig001_church_id' => null]);

        $this->assertEquals($church->getKey(), $user->fresh()->ig001_church_id);
    }

    public function test_no_scope_applied_when_tenant_is_not_resolved(): void
    {
        $churchA = Church::factory()->create();
        $churchB = Church::factory()->create();

        User::factory()->forChurch($churchA)->create();
        User::factory()->forChurch($churchB)->create();

        $this->assertEquals(2, User::count());
    }

    public function test_tenants_are_isolated_from_each_other(): void
    {
        $churchA = Church::factory()->create();
        $churchB = Church::factory()->create();

        User::factory()->count(3)->forChurch($churchA)->create();
        User::factory()->count(2)->forChurch($churchB)->create();

        app(TenantContext::class)->set($churchA);
        $this->assertCount(3, User::all());

        app(TenantContext::class)->set($churchB);
        $this->assertCount(2, User::all());
    }

    public function test_church_relationship_is_accessible(): void
    {
        $church = Church::factory()->create();
        $user = User::factory()->forChurch($church)->create();

        $this->assertEquals($church->getKey(), $user->church->getKey());
    }
}
