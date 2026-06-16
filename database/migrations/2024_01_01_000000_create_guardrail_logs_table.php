<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guardrail_logs', function (Blueprint $table) {
            $table->id();
            $table->string('direction')->index();
            $table->string('guard')->index();
            $table->string('policy')->nullable()->index();
            $table->string('severity')->default('medium')->index();
            $table->string('strategy')->nullable();
            $table->json('violations')->nullable();
            $table->json('meta')->nullable();
            $table->timestamp('occurred_at')->nullable();
            $table->timestamps();

            $table->index(['guard', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guardrail_logs');
    }
};
