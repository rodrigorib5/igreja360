<?php

namespace Tests\Feature\Tenancy;

use App\Http\Middleware\ResolveTenant;
use App\Models\Church;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\TestCase;

class ResolveTenantTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(TenantContext::class)->clear();
    }

    private function makeRequest(string $host): Request
    {
        return Request::create("http://{$host}/", 'GET');
    }

    private function runMiddleware(Request $request): void
    {
        app(ResolveTenant::class)->handle($request, fn () => new Response('ok'));
    }

    public function test_resolves_tenant_from_subdomain(): void
    {
        $church = Church::factory()->create(['ig001_slug_s' => 'grace-chapel']);
        config(['app.url' => 'http://altaris.test']);

        $this->runMiddleware($this->makeRequest('grace-chapel.altaris.test'));

        $this->assertEquals($church->getKey(), app(TenantContext::class)->get()?->getKey());
    }

    public function test_aborts_404_for_unknown_church(): void
    {
        config(['app.url' => 'http://altaris.test']);

        $this->expectException(NotFoundHttpException::class);

        $this->runMiddleware($this->makeRequest('unknown-church.altaris.test'));
    }

    public function test_aborts_404_for_inactive_church(): void
    {
        Church::factory()->inactive()->create(['ig001_slug_s' => 'closed-church']);
        config(['app.url' => 'http://altaris.test']);

        $this->expectException(NotFoundHttpException::class);

        $this->runMiddleware($this->makeRequest('closed-church.altaris.test'));
    }

    public function test_no_tenant_resolved_without_subdomain(): void
    {
        config(['app.url' => 'http://altaris.test']);

        $this->runMiddleware($this->makeRequest('altaris.test'));

        $this->assertNull(app(TenantContext::class)->get());
    }
}
