<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ig100_members', function (Blueprint $table) {
            $table->uuid('ig100_id')->primary();
            $table->uuid('ig001_church_id');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();

            // Dados Pessoais
            $table->string('ig100_nome_completo_s');
            $table->string('ig100_nome_preferencia_s')->nullable();
            $table->date('ig100_data_nascimento_dt')->nullable();
            $table->string('ig100_sexo_s', 1)->nullable(); // M ou F
            $table->string('ig100_estado_civil_s')->nullable(); // solteiro|casado|divorciado|viuvo|uniao_estavel
            $table->string('ig100_profissao_s')->nullable();

            // Contato
            $table->string('ig100_telefone_s')->nullable();
            $table->string('ig100_celular_s')->nullable();
            $table->string('ig100_email_s')->nullable();
            $table->string('ig100_endereco_s')->nullable();
            $table->string('ig100_cidade_s')->nullable();
            $table->string('ig100_estado_s', 2)->nullable();
            $table->string('ig100_cep_s', 9)->nullable();

            // Membresía
            $table->string('ig100_numero_membresia_s', 50)->nullable();
            $table->date('ig100_data_membresia_dt')->nullable();
            $table->date('ig100_data_conversao_dt')->nullable();
            $table->string('ig100_status_membro_s')->default('ativo'); // ativo|inativo|transferido|disciplinado|falecido
            $table->string('ig100_situacao_espiritual_s')->default('congregado'); // membro|congregado|visitante|amigo
            $table->string('ig100_igreja_origem_s')->nullable();

            // Batismo
            $table->boolean('ig100_batizado_bol')->default(false);
            $table->date('ig100_batismo_data_dt')->nullable();
            $table->string('ig100_batismo_igreja_s')->nullable();

            // Profissão de fé
            $table->boolean('ig100_profissao_fe_bol')->default(false);
            $table->date('ig100_profissao_fe_data_dt')->nullable();
            $table->string('ig100_profissao_fe_igreja_s')->nullable();

            // Formação
            $table->string('ig100_formacao_profissional_s')->nullable();

            // Família — colunas declaradas aqui, FKs adicionadas depois (auto-ref PostgreSQL)
            $table->uuid('ig100_conjuge_id')->nullable();
            $table->uuid('ig100_pai_id')->nullable();
            $table->uuid('ig100_mae_id')->nullable();

            // ig210_sociedade_interna_id adicionada em migration separada após ig210

            $table->string('ig100_foto_s')->nullable();
            $table->text('ig100_observacoes_t')->nullable();
            $table->boolean('ig100_ativo_bol')->default(true);

            $table->timestamps();
            $table->softDeletes();

            $table->foreign('ig001_church_id')->references('ig001_id')->on('ig001_churches')->cascadeOnDelete();

            $table->index(['ig001_church_id', 'ig100_status_membro_s']);
            $table->index(['ig001_church_id', 'ig100_situacao_espiritual_s']);
            $table->index(['ig001_church_id', 'ig100_data_nascimento_dt']);
            $table->index(['ig001_church_id', 'user_id']);
        });

        // FKs auto-referenciáveis adicionadas após a tabela existir (requisito do PostgreSQL)
        Schema::table('ig100_members', function (Blueprint $table) {
            $table->foreign('ig100_conjuge_id')->references('ig100_id')->on('ig100_members')->nullOnDelete();
            $table->foreign('ig100_pai_id')->references('ig100_id')->on('ig100_members')->nullOnDelete();
            $table->foreign('ig100_mae_id')->references('ig100_id')->on('ig100_members')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ig100_members');
    }
};
