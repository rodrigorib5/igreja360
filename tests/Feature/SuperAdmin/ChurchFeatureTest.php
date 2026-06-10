<?php

namespace Tests\Feature\SuperAdmin;

use App\Enums\Feature;
use App\Models\Church;
use App\Models\ChurchFeature;
use App\Models\User;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChurchFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(TenantContext::class)->clear();
    }

    public function test_super_admin_can_enable_a_feature_for_a_church(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $church = Church::factory()->create();

        $this->actingAs($admin)
            ->put("/admin/churches/{$church->getKey()}/features", [
                'feature' => Feature::OnlineGiving->value,
                'is_enabled' => true,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('church_features', [
            'ig001_church_id' => $church->getKey(),
            'feature' => Feature::OnlineGiving->value,
            'is_enabled' => true,
        ]);
    }

    public function test_super_admin_can_disable_a_feature(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $church = Church::factory()->create();

        ChurchFeature::factory()->create([
            'ig001_church_id' => $church->getKey(),
            'feature' => Feature::OnlineGiving->value,
            'is_enabled' => true,
        ]);

        $this->actingAs($admin)
            ->put("/admin/churches/{$church->getKey()}/features", [
                'feature' => Feature::OnlineGiving->value,
                'is_enabled' => false,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('church_features', [
            'ig001_church_id' => $church->getKey(),
            'feature' => Feature::OnlineGiving->value,
            'is_enabled' => false,
        ]);
    }

    public function test_toggling_feature_is_idempotent(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $church = Church::factory()->create();

        $this->actingAs($admin)
            ->put("/admin/churches/{$church->getKey()}/features", [
                'feature' => Feature::EventManagement->value,
                'is_enabled' => true,
            ]);

        $this->actingAs($admin)
            ->put("/admin/churches/{$church->getKey()}/features", [
                'feature' => Feature::EventManagement->value,
                'is_enabled' => true,
            ]);

        $this->assertDatabaseCount('church_features', 1);
    }

    public function test_regular_user_cannot_toggle_features(): void
    {
        $church = Church::factory()->create();
        $user = User::factory()->forChurch($church)->create();

        $this->actingAs($user)
            ->put("/admin/churches/{$church->getKey()}/features", [
                'feature' => Feature::OnlineGiving->value,
                'is_enabled' => true,
            ])
            ->assertForbidden();
    }

    public function test_feature_toggle_rejects_invalid_feature(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $church = Church::factory()->create();

        $this->actingAs($admin)
            ->put("/admin/churches/{$church->getKey()}/features", [
                'feature' => 'invalid_feature',
                'is_enabled' => true,
            ])
            ->assertSessionHasErrors('feature');
    }

    public function test_churches_index_returns_all_churches_for_super_admin(): void
    {
        $admin = User::factory()->superAdmin()->create();
        Church::factory()->count(3)->create();

        $response = $this->actingAs($admin)
            ->get('/admin/churches')
            ->assertOk();

        $response->assertInertia(fn ($page) => $page
            ->component('admin/churches/index')
            ->has('churches', 3)
            ->has('available_features')
        );
    }
}
