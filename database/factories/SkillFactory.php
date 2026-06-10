<?php

namespace Database\Factories;

use App\Models\Church;
use App\Models\Skill;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Skill>
 */
class SkillFactory extends Factory
{
    private static array $nomes = [
        'Violão', 'Piano', 'Bateria', 'Canto', 'Pregação', 'Ensino',
        'Fotografia', 'Vídeo', 'Design Gráfico', 'Programação',
        'Primeiros Socorros', 'Libras', 'Liderança', 'Aconselhamento',
    ];

    public function definition(): array
    {
        return [
            'ig001_church_id' => Church::factory(),
            'ig310_nome_s' => fake()->unique()->randomElement(self::$nomes),
            'ig310_descricao_t' => fake()->optional(0.5)->sentence(),
            'ig310_ativo_bol' => true,
        ];
    }

    public function forChurch(Church $church): static
    {
        return $this->state(['ig001_church_id' => $church->getKey()]);
    }

    public function inativo(): static
    {
        return $this->state(['ig310_ativo_bol' => false]);
    }
}
