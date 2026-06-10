<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('church_features', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('ig001_church_id')
                ->references('ig001_id')
                ->on('ig001_churches')
                ->cascadeOnDelete();
            $table->string('feature');
            $table->boolean('is_enabled')->default(true);
            $table->timestamps();

            $table->unique(['ig001_church_id', 'feature']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('church_features');
    }
};
