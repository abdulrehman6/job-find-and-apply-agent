<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_listing_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('score');
            $table->boolean('fit')->default(false);
            $table->json('matched_skills');
            $table->json('missing_skills');
            $table->text('why')->nullable();
            $table->text('cover_letter')->nullable();
            $table->string('apply_method');
            $table->json('deal_breakers');
            $table->string('prompt_version');
            $table->string('provider')->nullable();
            $table->string('model')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_scores');
    }
};
