<?php

namespace Database\Factories;

use App\Models\Church;
use App\Models\WorkArea;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkArea>
 */
class WorkAreaFactory extends Factory
{
    private static array $nomes = [
        'Recepção', 'Sonoplastia', 'Projeção', 'Limpeza e Conservação',
        'Segurança', 'Estacionamento', 'Cozinha', 'Decoração',
        'Secretaria', 'Informática', 'Construção Civil', 'Jardinagem',
    ];

    public function definition(): array
    {
        return [
            'ig001_church_id' => Church::factory(),
            'ig300_nome_s' => fake()->unique()->randomElement(self::$nomes),
            'ig300_descricao_t' => fake()->optional(0.5)->sentence(),
            'ig300_ativo_bol' => true,
        ];
    }

    public function forChurch(Church $church): static
    {
        return $this->state(['ig001_church_id' => $church->getKey()]);
    }

    public function inativo(): static
    {
        return $this->state(['ig300_ativo_bol' => false]);
    }
}
