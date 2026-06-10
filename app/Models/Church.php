<?php

namespace App\Models;

use Database\Factories\ChurchFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['ig001_name_s', 'ig001_slug_s', 'ig001_is_active_bol'])]
class Church extends Model
{
    /** @use HasFactory<ChurchFactory> */
    use HasFactory, HasUuids;

    protected $table = 'ig001_churches';

    protected $primaryKey = 'ig001_id';

    protected function casts(): array
    {
        return [
            'ig001_is_active_bol' => 'boolean',
        ];
    }

    /** @return HasMany<User, $this> */
    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'ig001_church_id');
    }

    /** @return HasMany<ChurchFeature, $this> */
    public function features(): HasMany
    {
        return $this->hasMany(ChurchFeature::class, 'ig001_church_id');
    }
}
