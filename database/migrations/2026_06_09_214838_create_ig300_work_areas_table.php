<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ig300_work_areas', function (Blueprint $table) {
            $table->bigIncrements('ig300_id');
            $table->uuid('ig001_church_id');
            $table->string('ig300_nome_s');
            $table->text('ig300_descricao_t')->nullable();
            $table->boolean('ig300_ativo_bol')->default(true);
            $table->timestamps();

            $table->foreign('ig001_church_id')->references('ig001_id')->on('ig001_churches')->cascadeOnDelete();
            $table->unique(['ig001_church_id', 'ig300_nome_s']);
        });

        Schema::create('ig301_member_work_area', function (Blueprint $table) {
            $table->id();
            $table->uuid('ig100_member_id');
            $table->unsignedBigInteger('ig300_work_area_id');
            $table->timestamps();

            $table->foreign('ig100_member_id')->references('ig100_id')->on('ig100_members')->cascadeOnDelete();
            $table->foreign('ig300_work_area_id')->references('ig300_id')->on('ig300_work_areas')->cascadeOnDelete();
            $table->unique(['ig100_member_id', 'ig300_work_area_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ig301_member_work_area');
        Schema::dropIfExists('ig300_work_areas');
    }
};
