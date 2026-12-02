<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Domain postings cannot use the name "jobs": that table belongs to the database queue.
        Schema::create('job_listings', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('company');
            $table->string('location')->nullable();
            $table->string('work_type')->default('unknown');
            $table->text('description');
            $table->string('job_link', 768);
            $table->char('link_hash', 64)->unique();
            $table->string('apply_email')->nullable();
            $table->string('source')->index();
            $table->timestamp('posted_at')->nullable();
            $table->string('status')->default('new')->index();
            $table->foreignId('run_log_id')->nullable()->constrained('run_logs')->nullOnDelete();
            $table->string('skip_reason')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_listings');
    }
};
