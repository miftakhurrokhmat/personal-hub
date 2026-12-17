<?php

namespace Database\Factories;

use App\Models\GithubRepository;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GithubRepository>
 */
class GithubRepositoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $owner = fake()->userName();
        $repoName = fake()->slug(2);

        return [
            'name' => ucwords(str_replace('-', ' ', $repoName)),
            'owner' => $owner,
            'repo_name' => $repoName,
            'full_name' => "{$owner}/{$repoName}",
            'html_url' => "https://github.com/{$owner}/{$repoName}",
            'default_branch' => 'main',
            'visibility' => 'public',
            'category' => 'aplikasi',
            'is_monitored' => true,
            'sync_status' => GithubRepository::SYNC_PENDING,
            'stars_count' => 0,
            'forks_count' => 0,
            'watchers_count' => 0,
            'open_issues_count' => 0,
            'open_prs_count' => 0,
            'is_private' => false,
            'is_archived' => false,
        ];
    }

    public function synced(): static
    {
        return $this->state(fn (array $attributes): array => [
            'sync_status' => GithubRepository::SYNC_SUCCESS,
            'last_synced_at' => now(),
            'last_sync_error' => null,
            'primary_language' => 'PHP',
            'stars_count' => fake()->numberBetween(1, 500),
            'forks_count' => fake()->numberBetween(0, 100),
            'open_issues_count' => fake()->numberBetween(0, 20),
            'open_prs_count' => fake()->numberBetween(0, 5),
            'last_commit_sha' => fake()->sha1(),
            'last_commit_message' => 'feat: update monitoring pipeline',
            'last_commit_author' => fake()->name(),
            'last_commit_at' => now()->subHours(2),
            'repo_pushed_at' => now()->subHours(2),
            'ci_workflow_name' => 'Tests',
            'ci_status' => 'completed',
            'ci_conclusion' => 'success',
            'ci_run_at' => now()->subHours(2),
        ]);
    }
}
