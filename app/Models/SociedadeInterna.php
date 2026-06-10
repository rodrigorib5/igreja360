<?php

namespace App\Models;

use App\Models\Concerns\Tenantable;
use Database\Factories\SociedadeInternaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['ig001_church_id', 'ig210_sigla_s', 'ig210_nome_s', 'ig210_descricao_t', 'ig210_ativo_bol'])]
class SociedadeInterna extends Model
{
    /** @use HasFactory<SociedadeInternaFactory> */
    use HasFactory, Tenantable;

    protected $table = 'ig210_sociedades_internas';

    protected $primaryKey = 'ig210_id';

    protected function casts(): array
    {
        return ['ig210_ativo_bol' => 'boolean'];
    }

    /** @return HasMany<Member, $this> */
    public function members(): HasMany
    {
        return $this->hasMany(Member::class, 'ig210_sociedade_interna_id');
    }
}
