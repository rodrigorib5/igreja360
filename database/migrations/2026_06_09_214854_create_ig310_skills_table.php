<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ig310_skills', function (Blueprint $table) {
            $table->bigIncrements('ig310_id');
            $table->uuid('ig001_church_id');
            $table->string('ig310_nome_s');
            $table->text('ig310_descricao_t')->nullable();
            $table->boolean('ig310_ativo_bol')->default(true);
            $table->timestamps();

            $table->foreign('ig001_church_id')->references('ig001_id')->on('ig001_churches')->cascadeOnDelete();
            $table->unique(['ig001_church_id', 'ig310_nome_s']);
        });

        Schema::create('ig311_member_skill', function (Blueprint $table) {
            $table->id();
            $table->uuid('ig100_member_id');
            $table->unsignedBigInteger('ig310_skill_id');
            $table->string('ig311_nivel_s')->nullable(); // iniciante|intermediario|avancado|expert
            $table->timestamps();

            $table->foreign('ig100_member_id')->references('ig100_id')->on('ig100_members')->cascadeOnDelete();
            $table->foreign('ig310_skill_id')->references('ig310_id')->on('ig310_skills')->cascadeOnDelete();
            $table->unique(['ig100_member_id', 'ig310_skill_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ig311_member_skill');
        Schema::dropIfExists('ig310_skills');
    }
};
