<?php

namespace App\Http\Middleware;

use App\Models\Church;
use App\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class ResolveTenant
{
    public function __construct(private readonly TenantContext $tenantContext) {}

    /**
     * Resolves the current church tenant from the request subdomain.
     *
     * Expected host format: {slug}.domain.com
     * Local dev: {slug}.localhost or configure APP_URL subdomain.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $slug = $this->extractSlug($request);

        if ($slug === null) {
            return $next($request);
        }

        $church = Church::where('slug', $slug)->where('is_active', true)->first();

        if ($church === null) {
            abort(404, 'Church not found.');
        }

        $this->tenantContext->set($church);

        // set_config() supports parameterized queries; SET does not.
        DB::statement("SELECT set_config('app.current_church_id', ?, false)", [$church->id]);

        return $next($request);
    }

    private function extractSlug(Request $request): ?string
    {
        $host = $request->getHost();
        $appHost = parse_url(config('app.url'), PHP_URL_HOST) ?? 'localhost';

        // Strip port from appHost if present
        $appHost = explode(':', $appHost)[0];

        if (str_ends_with($host, '.'.$appHost)) {
            return str_replace('.'.$appHost, '', $host) ?: null;
        }

        return null;
    }
}
