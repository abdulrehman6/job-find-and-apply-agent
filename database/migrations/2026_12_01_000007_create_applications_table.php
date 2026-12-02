<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_listing_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('channel');
            $table->string('to_email')->nullable();
            $table->string('subject');
            $table->text('body');
            $table->string('status')->index();
            $table->timestamp('sent_at')->nullable();
            $table->text('error')->nullable();
            $table->boolean('dry_run')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('applications');
    }
};
