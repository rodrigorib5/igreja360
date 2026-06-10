<?php

namespace App\Models;

use App\Models\Concerns\Tenantable;
use Database\Factories\WorkAreaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['ig001_church_id', 'ig300_nome_s', 'ig300_descricao_t', 'ig300_ativo_bol'])]
class WorkArea extends Model
{
    /** @use HasFactory<WorkAreaFactory> */
    use HasFactory, Tenantable;

    protected $table = 'ig300_work_areas';

    protected $primaryKey = 'ig300_id';

    protected function casts(): array
    {
        return ['ig300_ativo_bol' => 'boolean'];
    }

    /** @return BelongsToMany<Member, $this> */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(Member::class, 'ig301_member_work_area', 'ig300_work_area_id', 'ig100_member_id')
            ->withTimestamps();
    }
}
