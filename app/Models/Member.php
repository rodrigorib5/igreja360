<?php

namespace App\Models;

use App\Models\Concerns\Tenantable;
use Database\Factories\MemberFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'ig001_church_id',
    'user_id',
    'ig100_nome_completo_s',
    'ig100_nome_preferencia_s',
    'ig100_data_nascimento_dt',
    'ig100_sexo_s',
    'ig100_estado_civil_s',
    'ig100_profissao_s',
    'ig100_telefone_s',
    'ig100_celular_s',
    'ig100_email_s',
    'ig100_endereco_s',
    'ig100_cidade_s',
    'ig100_estado_s',
    'ig100_cep_s',
    'ig100_numero_membresia_s',
    'ig100_data_membresia_dt',
    'ig100_data_conversao_dt',
    'ig100_status_membro_s',
    'ig100_situacao_espiritual_s',
    'ig100_igreja_origem_s',
    'ig100_batizado_bol',
    'ig100_batismo_data_dt',
    'ig100_batismo_igreja_s',
    'ig100_profissao_fe_bol',
    'ig100_profissao_fe_data_dt',
    'ig100_profissao_fe_igreja_s',
    'ig100_formacao_profissional_s',
    'ig100_conjuge_id',
    'ig100_pai_id',
    'ig100_mae_id',
    'ig210_sociedade_interna_id',
    'ig100_foto_s',
    'ig100_observacoes_t',
    'ig100_ativo_bol',
])]
class Member extends Model
{
    /** @use HasFactory<MemberFactory> */
    use HasFactory, HasUuids, SoftDeletes, Tenantable;

    protected $table = 'ig100_members';

    protected $primaryKey = 'ig100_id';

    protected function casts(): array
    {
        return [
            'ig100_data_nascimento_dt' => 'date',
            'ig100_data_membresia_dt' => 'date',
            'ig100_data_conversao_dt' => 'date',
            'ig100_batismo_data_dt' => 'date',
            'ig100_profissao_fe_data_dt' => 'date',
            'ig100_batizado_bol' => 'boolean',
            'ig100_profissao_fe_bol' => 'boolean',
            'ig100_ativo_bol' => 'boolean',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<self, $this> */
    public function conjuge(): BelongsTo
    {
        return $this->belongsTo(self::class, 'ig100_conjuge_id');
    }

    /** @return BelongsTo<self, $this> */
    public function pai(): BelongsTo
    {
        return $this->belongsTo(self::class, 'ig100_pai_id');
    }

    /** @return BelongsTo<self, $this> */
    public function mae(): BelongsTo
    {
        return $this->belongsTo(self::class, 'ig100_mae_id');
    }

    /** @return HasMany<self, $this> */
    public function filhos(): HasMany
    {
        return $this->hasMany(self::class, 'ig100_pai_id')
            ->orWhere('ig100_mae_id', $this->getKey());
    }

    /** @return BelongsTo<SociedadeInterna, $this> */
    public function sociedadeInterna(): BelongsTo
    {
        return $this->belongsTo(SociedadeInterna::class, 'ig210_sociedade_interna_id');
    }

    /** @return BelongsToMany<Ministerio, $this> */
    public function ministerios(): BelongsToMany
    {
        return $this->belongsToMany(Ministerio::class, 'ig201_member_ministerio', 'ig100_member_id', 'ig200_ministerio_id')
            ->withPivot('ig201_eh_lideranca_bol')
            ->withTimestamps();
    }

    /** @return BelongsToMany<WorkArea, $this> */
    public function workAreas(): BelongsToMany
    {
        return $this->belongsToMany(WorkArea::class, 'ig301_member_work_area', 'ig100_member_id', 'ig300_work_area_id')
            ->withTimestamps();
    }

    /** @return BelongsToMany<Skill, $this> */
    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class, 'ig311_member_skill', 'ig100_member_id', 'ig310_skill_id')
            ->withPivot('ig311_nivel_s')
            ->withTimestamps();
    }

    public function scopeAtivos(Builder $query): void
    {
        $query->where('ig100_ativo_bol', true)->whereNull('deleted_at');
    }

    public function scopeMembros(Builder $query): void
    {
        $query->where('ig100_situacao_espiritual_s', 'membro');
    }

    public function scopeConvocaveis(Builder $query): void
    {
        $query->where('ig100_ativo_bol', true)
            ->where('ig100_status_membro_s', 'ativo')
            ->whereNull('deleted_at');
    }
}
