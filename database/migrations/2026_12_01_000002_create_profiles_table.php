<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('full_name');
            $table->string('headline');
            $table->string('location');
            $table->unsignedTinyInteger('years_experience')->default(2);
            $table->json('skills');
            $table->json('target_titles');
            $table->json('target_locations');
            $table->json('projects');
            $table->unsignedTinyInteger('min_match_score')->default(70);
            $table->json('deal_breakers');
            $table->string('cv_path')->nullable();
            $table->string('cv_original_name')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profiles');
    }
};
