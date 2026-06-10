<?php

namespace Database\Factories;

use App\Enums\Feature;
use App\Models\Church;
use App\Models\ChurchFeature;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ChurchFeature>
 */
class ChurchFeatureFactory extends Factory
{
    public function definition(): array
    {
        return [
            'ig001_church_id' => Church::factory(),
            'feature' => fake()->randomElement(Feature::cases())->value,
            'is_enabled' => true,
        ];
    }

    public function disabled(): static
    {
        return $this->state(['is_enabled' => false]);
    }
}
