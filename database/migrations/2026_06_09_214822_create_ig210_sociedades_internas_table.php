<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ig210_sociedades_internas', function (Blueprint $table) {
            $table->bigIncrements('ig210_id');
            $table->uuid('ig001_church_id');
            $table->string('ig210_sigla_s', 10);
            $table->string('ig210_nome_s');
            $table->text('ig210_descricao_t')->nullable();
            $table->boolean('ig210_ativo_bol')->default(true);
            $table->timestamps();

            $table->foreign('ig001_church_id')->references('ig001_id')->on('ig001_churches')->cascadeOnDelete();
            $table->unique(['ig001_church_id', 'ig210_sigla_s']);
        });

        Schema::table('ig100_members', function (Blueprint $table) {
            $table->unsignedBigInteger('ig210_sociedade_interna_id')
                ->nullable()
                ->after('ig100_mae_id');
            $table->foreign('ig210_sociedade_interna_id')
                ->references('ig210_id')
                ->on('ig210_sociedades_internas')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('ig100_members', function (Blueprint $table) {
            $table->dropForeign(['ig210_sociedade_interna_id']);
            $table->dropColumn('ig210_sociedade_interna_id');
        });

        Schema::dropIfExists('ig210_sociedades_internas');
    }
};
