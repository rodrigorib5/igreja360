<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Enables PostgreSQL Row Level Security on tenant-scoped tables.
 *
 * The policy reads `app.current_church_id` session variable, set by
 * ResolveTenant middleware on each request. When the variable is absent
 * (migrations, console commands), the policy allows all rows — the Eloquent
 * TenantScope provides the application-level guard in those contexts.
 *
 * To bypass RLS in a DB session: DB::statement('SET row_security = off');
 */
return new class extends Migration
{
    /** @var list<string> */
    private array $tenantTables = [
        'users',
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
