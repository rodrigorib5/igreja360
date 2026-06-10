<?php

namespace Tests\Feature;

use App\Models\Church;
use App\Models\Member;
use App\Models\Ministerio;
use App\Models\Skill;
use App\Models\SociedadeInterna;
use App\Models\User;
use App\Models\WorkArea;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MemberTenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(TenantContext::class)->clear();
    }

    public function test_members_are_filtered_by_current_tenant(): void
    {
        $churchA = Church::factory()->create();
        $churchB = Church::factory()->create();

        $memberA = Member::factory()->forChurch($churchA)->create();
        $memberB = Member::factory()->forChurch($churchB)->create();

        app(TenantContext::class)->set($churchA);

        $members = Member::all();

        $this->assertTrue($members->contains($memberA));
        $this->assertFalse($members->contains($memberB));
    }

    public function test_creating_member_auto_fills_church_id(): void
    {
        $church = Church::factory()->create();
        app(TenantContext::class)->set($church);

        $member = Member::factory()->create(['ig001_church_id' => null]);

        $this->assertEquals($church->getKey(), $member->fresh()->ig001_church_id);
    }

    public function test_no_scope_applied_when_tenant_not_resolved(): void
    {
        $churchA = Church::factory()->create();
        $churchB = Church::factory()->create();

        Member::factory()->forChurch($churchA)->create();
        Member::factory()->forChurch($churchB)->create();

        $this->assertEquals(2, Member::count());
    }

    public function test_tenants_are_fully_isolated(): void
    {
        $churchA = Church::factory()->create();
        $churchB = Church::factory()->create();

        Member::factory()->count(3)->forChurch($churchA)->create();
        Member::factory()->count(2)->forChurch($churchB)->create();

        app(TenantContext::class)->set($churchA);
        $this->assertCount(3, Member::all());

        app(TenantContext::class)->set($churchB);
        $this->assertCount(2, Member::all());
    }

    public function test_soft_deleted_member_excluded_from_queries(): void
    {
        $church = Church::factory()->create();
        $member = Member::factory()->forChurch($church)->create();

        app(TenantContext::class)->set($church);
        $member->delete();

        $this->assertCount(0, Member::all());
        $this->assertCount(1, Member::withTrashed()->get());
    }

    public function test_member_church_relationship_is_accessible(): void
    {
        $church = Church::factory()->create();
        $member = Member::factory()->forChurch($church)->create();

        $this->assertEquals($church->getKey(), $member->church->getKey());
    }

    public function test_ministerios_filtered_by_church(): void
    {
        $churchA = Church::factory()->create();
        $churchB = Church::factory()->create();

        $ministerioA = Ministerio::factory()->forChurch($churchA)->create();
        $ministerioB = Ministerio::factory()->forChurch($churchB)->create();

        app(TenantContext::class)->set($churchA);

        $ministerios = Ministerio::all();

        $this->assertTrue($ministerios->contains($ministerioA));
        $this->assertFalse($ministerios->contains($ministerioB));
    }

    public function test_work_areas_filtered_by_church(): void
    {
        $churchA = Church::factory()->create();
        $churchB = Church::factory()->create();

        $areaA = WorkArea::factory()->forChurch($churchA)->create();
        $areaB = WorkArea::factory()->forChurch($churchB)->create();

        app(TenantContext::class)->set($churchA);

        $areas = WorkArea::all();

        $this->assertTrue($areas->contains($areaA));
        $this->assertFalse($areas->contains($areaB));
    }

    public function test_skills_filtered_by_church(): void
    {
        $churchA = Church::factory()->create();
        $churchB = Church::factory()->create();

        $skillA = Skill::factory()->forChurch($churchA)->create();
        $skillB = Skill::factory()->forChurch($churchB)->create();

        app(TenantContext::class)->set($churchA);

        $skills = Skill::all();

        $this->assertTrue($skills->contains($skillA));
        $this->assertFalse($skills->contains($skillB));
    }

    public function test_member_ministerio_pivot_works(): void
    {
        $church = Church::factory()->create();
        $member = Member::factory()->forChurch($church)->create();
        $ministerio = Ministerio::factory()->forChurch($church)->create();

        $member->ministerios()->attach($ministerio->getKey(), ['ig201_eh_lideranca_bol' => true]);

        $this->assertTrue($member->ministerios->contains($ministerio));
        $this->assertTrue((bool) $member->ministerios->first()->pivot->ig201_eh_lideranca_bol);
    }

    public function test_member_skill_pivot_stores_nivel(): void
    {
        $church = Church::factory()->create();
        $member = Member::factory()->forChurch($church)->create();
        $skill = Skill::factory()->forChurch($church)->create();

        $member->skills()->attach($skill->getKey(), ['ig311_nivel_s' => 'avancado']);

        $this->assertEquals('avancado', $member->skills->first()->pivot->ig311_nivel_s);
    }

    public function test_super_admin_sees_all_members(): void
    {
        $churchA = Church::factory()->create();
        $churchB = Church::factory()->create();

        Member::factory()->count(2)->forChurch($churchA)->create();
        Member::factory()->count(3)->forChurch($churchB)->create();

        $superAdmin = User::factory()->superAdmin()->create();
        $this->actingAs($superAdmin);

        $this->assertEquals(5, Member::count());
    }

    public function test_sociedade_interna_filtered_by_church(): void
    {
        $churchA = Church::factory()->create();
        $churchB = Church::factory()->create();

        $socA = SociedadeInterna::factory()->forChurch($churchA)->create();
        $socB = SociedadeInterna::factory()->forChurch($churchB)->create();

        app(TenantContext::class)->set($churchA);

        $sociedades = SociedadeInterna::all();

        $this->assertTrue($sociedades->contains($socA));
        $this->assertFalse($sociedades->contains($socB));
    }

    public function test_member_scopes_work_correctly(): void
    {
        $church = Church::factory()->create();

        Member::factory()->forChurch($church)->membro()->count(3)->create();
        Member::factory()->forChurch($church)->congregado()->count(2)->create();
        Member::factory()->forChurch($church)->inativo()->count(1)->create();

        app(TenantContext::class)->set($church);

        $this->assertCount(3, Member::membros()->get());
        $this->assertCount(5, Member::ativos()->get());
        $this->assertCount(5, Member::convocaveis()->get());
    }
}
