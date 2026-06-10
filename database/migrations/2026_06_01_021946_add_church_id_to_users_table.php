<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignUuid('ig001_church_id')
                ->nullable()
                ->after('id')
                ->references('ig001_id')
                ->on('ig001_churches')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['ig001_church_id']);
            $table->dropColumn('ig001_church_id');
        });
    }
};
