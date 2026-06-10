<?php

namespace Database\Factories;

use App\Models\Church;
use App\Models\Member;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Member> */
class MemberFactory extends Factory
{
    public function definition(): array
    {
        $sexo = fake()->randomElement(['M', 'F']);

        return [
            'ig001_church_id' => Church::factory(),
            'ig100_nome_completo_s' => $sexo === 'M' ? fake('pt_BR')->name('male') : fake('pt_BR')->name('female'),
            'ig100_nome_preferencia_s' => fake()->optional(0.3)->firstName(),
            'ig100_data_nascimento_dt' => fake()->dateTimeBetween('-80 years', '-10 years')->format('Y-m-d'),
            'ig100_sexo_s' => $sexo,
            'ig100_estado_civil_s' => fake()->randomElement(['solteiro', 'casado', 'divorciado', 'viuvo', 'uniao_estavel']),
            'ig100_profissao_s' => fake('pt_BR')->jobTitle(),
            'ig100_telefone_s' => fake('pt_BR')->phoneNumber(),
            'ig100_celular_s' => fake('pt_BR')->cellphoneNumber(),
            'ig100_email_s' => fake()->optional(0.7)->safeEmail(),
            'ig100_endereco_s' => fake('pt_BR')->streetAddress(),
            'ig100_cidade_s' => fake('pt_BR')->city(),
            'ig100_estado_s' => fake('pt_BR')->stateAbbr(),
            'ig100_cep_s' => fake('pt_BR')->postcode(),
            'ig100_numero_membresia_s' => fake()->optional(0.6)->numerify('MB-####'),
            'ig100_data_membresia_dt' => fake()->optional(0.7)->dateTimeBetween('-20 years', 'now')?->format('Y-m-d'),
            'ig100_data_conversao_dt' => fake()->optional(0.5)->dateTimeBetween('-25 years', 'now')?->format('Y-m-d'),
            'ig100_status_membro_s' => 'ativo',
            'ig100_situacao_espiritual_s' => fake()->randomElement(['membro', 'congregado', 'visitante', 'amigo']),
            'ig100_igreja_origem_s' => fake()->optional(0.2)->company(),
            'ig100_batizado_bol' => fake()->boolean(60),
            'ig100_batismo_data_dt' => null,
            'ig100_batismo_igreja_s' => null,
            'ig100_profissao_fe_bol' => fake()->boolean(50),
            'ig100_foto_s' => null,
            'ig100_observacoes_t' => fake()->optional(0.2)->sentence(),
            'ig100_ativo_bol' => true,
        ];
    }

    public function forChurch(Church $church): static
    {
        return $this->state(['ig001_church_id' => $church->getKey()]);
    }

    public function ativo(): static
    {
        return $this->state(['ig100_ativo_bol' => true, 'ig100_status_membro_s' => 'ativo']);
    }

    public function inativo(): static
    {
        return $this->state(['ig100_ativo_bol' => false, 'ig100_status_membro_s' => 'inativo', 'ig100_situacao_espiritual_s' => 'congregado']);
    }

    public function membro(): static
    {
        return $this->state(['ig100_situacao_espiritual_s' => 'membro', 'ig100_status_membro_s' => 'ativo']);
    }

    public function congregado(): static
    {
        return $this->state(['ig100_situacao_espiritual_s' => 'congregado']);
    }

    public function visitante(): static
    {
        return $this->state(['ig100_situacao_espiritual_s' => 'visitante']);
    }

    public function batizado(): static
    {
        return $this->state([
            'ig100_batizado_bol' => true,
            'ig100_batismo_data_dt' => fake()->dateTimeBetween('-20 years', 'now')->format('Y-m-d'),
            'ig100_batismo_igreja_s' => fake('pt_BR')->company(),
        ]);
    }
}
