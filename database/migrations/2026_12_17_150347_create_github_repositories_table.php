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
        Schema::create('github_repositories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete();

            $table->string('name');
            $table->string('owner');
            $table->string('repo_name');
            $table->string('full_name')->unique();
            $table->string('html_url');
            $table->string('default_branch')->default('main');
            $table->string('visibility')->default('public');
            $table->string('category')->default('aplikasi');
            $table->text('access_token')->nullable();
            $table->boolean('is_monitored')->default(true);
            $table->text('notes')->nullable();

            $table->string('sync_status')->default('pending');
            $table->timestamp('last_synced_at')->nullable();
            $table->text('last_sync_error')->nullable();

            $table->string('primary_language')->nullable();
            $table->unsignedInteger('stars_count')->default(0);
            $table->unsignedInteger('forks_count')->default(0);
            $table->unsignedInteger('watchers_count')->default(0);
            $table->unsignedInteger('open_issues_count')->default(0);
            $table->unsignedInteger('open_prs_count')->default(0);
            $table->boolean('is_private')->default(false);
            $table->boolean('is_archived')->default(false);

            $table->string('latest_release_tag')->nullable();
            $table->timestamp('latest_release_published_at')->nullable();

            $table->string('last_commit_sha')->nullable();
            $table->string('last_commit_message')->nullable();
            $table->string('last_commit_author')->nullable();
            $table->timestamp('last_commit_at')->nullable();
            $table->timestamp('repo_pushed_at')->nullable();

            $table->string('ci_workflow_name')->nullable();
            $table->string('ci_status')->nullable();
            $table->string('ci_conclusion')->nullable();
            $table->string('ci_run_url')->nullable();
            $table->timestamp('ci_run_at')->nullable();

            $table->json('snapshot_payload')->nullable();
            $table->timestamps();

            $table->index(['is_monitored', 'sync_status']);
            $table->index(['owner', 'repo_name']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('github_repositories');
    }
};
