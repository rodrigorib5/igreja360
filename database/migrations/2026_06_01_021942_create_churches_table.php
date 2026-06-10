<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ig001_churches', function (Blueprint $table) {
            $table->uuid('ig001_id')->primary();
            $table->string('ig001_name_s');
            $table->string('ig001_slug_s')->unique();
            $table->boolean('ig001_is_active_bol')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ig001_churches');
    }
};
