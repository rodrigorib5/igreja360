<?php

namespace App\Tenancy;

use App\Models\Church;

class TenantContext
{
    private ?Church $current = null;

    public function set(Church $church): void
    {
        $this->current = $church;
    }

    public function get(): ?Church
    {
        return $this->current;
    }

    public function isResolved(): bool
    {
        return $this->current !== null;
    }

    public function clear(): void
    {
        $this->current = null;
    }
}
