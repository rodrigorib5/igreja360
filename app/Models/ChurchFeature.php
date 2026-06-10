<?php

namespace App\Models;

use App\Enums\Feature;
use Database\Factories\ChurchFeatureFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['ig001_church_id', 'feature', 'is_enabled'])]
class ChurchFeature extends Model
{
    /** @use HasFactory<ChurchFeatureFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'feature' => Feature::class,
            'is_enabled' => 'boolean',
        ];
    }

    /** @return BelongsTo<Church, $this> */
    public function church(): BelongsTo
    {
        return $this->belongsTo(Church::class, 'ig001_church_id');
    }
}
