<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Enables PostgreSQL RLS on all ig1xx/ig2xx/ig3xx tables that carry church_id.
 * Policy mirrors the one on `users`: allows rows where church_id matches
 * app.current_church_id session variable set by ResolveTenant middleware.
 */
return new class extends Migration
{
    /** @var list<string> */
    private array $tenantTables = [
        'ig100_members',
        'ig200_ministerios',
        'ig210_sociedades_internas',
        'ig300_work_areas',
        'ig310_skills',
    ];

    public function up(): void
    {
        foreach ($this->tenantTables as $table) {
            DB::unprepared(implode("\n", [
                "ALTER TABLE {$table} ENABLE ROW LEVEL SECURITY;",
                "ALTER TABLE {$table} FORCE ROW LEVEL SECURITY;",
                "CREATE POLICY tenant_isolation ON {$table}",
                '    USING (',
                '        ig001_church_id IS NULL',
                "        OR current_setting('app.current_church_id', true) IS NULL",
                "        OR current_setting('app.current_church_id', true) = ''",
                "        OR ig001_church_id = current_setting('app.current_church_id', true)::uuid",
                '    );',
            ]));
        }
    }

    public function down(): void
    {
        foreach ($this->tenantTables as $table) {
            DB::unprepared(implode("\n", [
                "DROP POLICY IF EXISTS tenant_isolation ON {$table};",
                "ALTER TABLE {$table} DISABLE ROW LEVEL SECURITY;",
                "ALTER TABLE {$table} NO FORCE ROW LEVEL SECURITY;",
            ]));
        }
    }
};
