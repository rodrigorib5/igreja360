<?php

namespace Database\Factories;

use App\Models\Church;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Church>
 */
class ChurchFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->company().' Church';

        return [
            'ig001_name_s' => $name,
            'ig001_slug_s' => Str::slug($name).'-'.fake()->unique()->numerify('###'),
            'ig001_is_active_bol' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['ig001_is_active_bol' => false]);
    }
}
