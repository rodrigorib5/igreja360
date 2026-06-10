<?php

namespace Database\Factories;

use App\Models\Church;
use App\Models\Ministerio;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Ministerio>
 */
class MinisterioFactory extends Factory
{
    private static array $nomes = [
        'Louvor e Adoração', 'Evangelismo', 'Missões', 'Intercessão', 'Diaconato',
        'Educação Cristã', 'Jovens', 'Adolescentes', 'Crianças', 'Casais',
        'Terceira Idade', 'Mídia e Comunicação', 'Ação Social', 'Música',
    ];

    public function definition(): array
    {
        return [
            'ig001_church_id' => Church::factory(),
            'ig200_nome_s' => fake()->unique()->randomElement(self::$nomes),
            'ig200_descricao_t' => fake()->optional(0.5)->sentence(),
            'ig200_ativo_bol' => true,
        ];
    }

    public function forChurch(Church $church): static
    {
        return $this->state(['ig001_church_id' => $church->getKey()]);
    }

    public function inativo(): static
    {
        return $this->state(['ig200_ativo_bol' => false]);
    }
}
