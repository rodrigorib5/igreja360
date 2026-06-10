<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ig200_ministerios', function (Blueprint $table) {
            $table->bigIncrements('ig200_id');
            $table->uuid('ig001_church_id');
            $table->string('ig200_nome_s');
            $table->text('ig200_descricao_t')->nullable();
            $table->boolean('ig200_ativo_bol')->default(true);
            $table->timestamps();

            $table->foreign('ig001_church_id')->references('ig001_id')->on('ig001_churches')->cascadeOnDelete();
            $table->unique(['ig001_church_id', 'ig200_nome_s']);
        });

        Schema::create('ig201_member_ministerio', function (Blueprint $table) {
            $table->id();
            $table->uuid('ig100_member_id');
            $table->unsignedBigInteger('ig200_ministerio_id');
            $table->boolean('ig201_eh_lideranca_bol')->default(false);
            $table->timestamps();

            $table->foreign('ig100_member_id')->references('ig100_id')->on('ig100_members')->cascadeOnDelete();
            $table->foreign('ig200_ministerio_id')->references('ig200_id')->on('ig200_ministerios')->cascadeOnDelete();
            $table->unique(['ig100_member_id', 'ig200_ministerio_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ig201_member_ministerio');
        Schema::dropIfExists('ig200_ministerios');
    }
};
