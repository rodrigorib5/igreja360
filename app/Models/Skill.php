<?php

namespace App\Models;

use App\Models\Concerns\Tenantable;
use Database\Factories\SkillFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['ig001_church_id', 'ig310_nome_s', 'ig310_descricao_t', 'ig310_ativo_bol'])]
class Skill extends Model
{
    /** @use HasFactory<SkillFactory> */
    use HasFactory, Tenantable;

    protected $table = 'ig310_skills';

    protected $primaryKey = 'ig310_id';

    protected function casts(): array
    {
        return ['ig310_ativo_bol' => 'boolean'];
    }

    /** @return BelongsToMany<Member, $this> */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(Member::class, 'ig311_member_skill', 'ig310_skill_id', 'ig100_member_id')
            ->withPivot('ig311_nivel_s')
            ->withTimestamps();
    }
}
