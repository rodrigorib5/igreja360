<?php

namespace Database\Factories;

use App\Models\Church;
use App\Models\SociedadeInterna;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SociedadeInterna>
 */
class SociedadeInternaFactory extends Factory
{
    private static array $sociedades = [
        ['sigla' => 'UMP', 'nome' => 'União de Mocidade Presbiteriana'],
        ['sigla' => 'UPH', 'nome' => 'União Presbiteriana de Homens'],
        ['sigla' => 'SFB', 'nome' => 'Sociedade Feminina de Beneficência'],
        ['sigla' => 'SAF', 'nome' => 'Sociedade Auxiliadora Feminina'],
        ['sigla' => 'UFIM', 'nome' => 'União Feminina de Missões'],
        ['sigla' => 'GJA', 'nome' => 'Grupo de Jovens Adultos'],
        ['sigla' => 'GAS', 'nome' => 'Grupo de Ação Social'],
    ];

    public function definition(): array
    {
        $sociedade = fake()->unique()->randomElement(self::$sociedades);

        return [
            'ig001_church_id' => Church::factory(),
            'ig210_sigla_s' => $sociedade['sigla'],
            'ig210_nome_s' => $sociedade['nome'],
            'ig210_descricao_t' => fake()->optional(0.5)->sentence(),
            'ig210_ativo_bol' => true,
        ];
    }

    public function forChurch(Church $church): static
    {
        return $this->state(['ig001_church_id' => $church->getKey()]);
    }

    public function inativo(): static
    {
        return $this->state(['ig210_ativo_bol' => false]);
    }
}
