<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // "sessions" est déjà pris par Laravel (connexions).
        Schema::create('learning_sessions', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
            $table->unsignedBigInteger('user_id')->nullable()->index(); // prévu pour plusieurs utilisateurs
            $table->string('name', 30)->unique();
            $table->string('status', 1)->default('I'); // I, R ou T : simple information
            $table->json('filter_languages')->nullable();
            $table->string('filter_reference', 60)->nullable();
            $table->string('filter_period_from', 8)->nullable();
            $table->string('filter_period_to', 8)->nullable();
            $table->unsignedInteger('requested_count')->nullable();
            $table->index('created_at');
        });

        Schema::create('card_learning_session', function (Blueprint $table) {
            $table->foreignId('learning_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('card_id')->constrained()->cascadeOnDelete();
            $table->primary(['learning_session_id', 'card_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('card_learning_session');
        Schema::dropIfExists('learning_sessions');
    }
};
