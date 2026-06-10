<?php

namespace App\Models;

use App\Models\Concerns\Tenantable;
use Database\Factories\MinisterioFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['ig001_church_id', 'ig200_nome_s', 'ig200_descricao_t', 'ig200_ativo_bol'])]
class Ministerio extends Model
{
    /** @use HasFactory<MinisterioFactory> */
    use HasFactory, Tenantable;

    protected $table = 'ig200_ministerios';

    protected $primaryKey = 'ig200_id';

    protected function casts(): array
    {
        return ['ig200_ativo_bol' => 'boolean'];
    }

    /** @return BelongsToMany<Member, $this> */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(Member::class, 'ig201_member_ministerio', 'ig200_ministerio_id', 'ig100_member_id')
            ->withPivot('ig201_eh_lideranca_bol')
            ->withTimestamps();
    }
}
