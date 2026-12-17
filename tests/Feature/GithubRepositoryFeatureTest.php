<?php

namespace Tests\Feature;

use App\Filament\Pages\GithubMonitoring;
use App\Filament\Resources\GithubRepositoryResource;
use App\Filament\Resources\GithubRepositoryResource\Pages\CreateGithubRepository;
use App\Filament\Resources\GithubRepositoryResource\Pages\EditGithubRepository;
use App\Filament\Resources\GithubRepositoryResource\Pages\ListGithubRepositories;
use App\Models\GithubRepository;
use App\Models\User;
use App\Services\GithubMonitorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class GithubRepositoryFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_parses_github_urls_and_slugs_correctly(): void
    {
        $fromUrl = GithubRepository::parseOwnerAndRepo('https://github.com/laravel/framework.git');
        $this->assertSame([
            'owner' => 'laravel',
            'repo_name' => 'framework',
            'full_name' => 'laravel/framework',
            'html_url' => 'https://github.com/laravel/framework',
        ], $fromUrl);

        $fromSlug = GithubRepository::parseOwnerAndRepo('filamentphp/filament');
        $this->assertSame('filamentphp/filament', $fromSlug['full_name']);
        $this->assertNull(GithubRepository::parseOwnerAndRepo('invalid-slug-without-slash'));
    }

    public function test_github_monitor_service_syncs_repository_metrics_and_activity(): void
    {
        $repo = GithubRepository::factory()->create([
            'name' => 'Personal Hub',
            'owner' => 'acme',
            'repo_name' => 'personal-hub',
            'full_name' => 'acme/personal-hub',
            'html_url' => 'https://github.com/acme/personal-hub',
            'access_token' => 'ghp_secret_token_123',
        ]);

        Http::fake([
            'https://api.github.com/repos/acme/personal-hub' => Http::response([
                'name' => 'personal-hub',
                'full_name' => 'acme/personal-hub',
                'html_url' => 'https://github.com/acme/personal-hub',
                'description' => 'All-in-one workspace',
                'default_branch' => 'main',
                'visibility' => 'private',
                'private' => true,
                'archived' => false,
                'language' => 'PHP',
                'stargazers_count' => 42,
                'forks_count' => 7,
                'subscribers_count' => 5,
                'open_issues_count' => 6,
                'pushed_at' => '2026-12-17T10:00:00Z',
                'owner' => ['login' => 'acme'],
                'license' => ['spdx_id' => 'MIT'],
                'topics' => ['laravel', 'filament'],
            ], 200),
            'https://api.github.com/repos/acme/personal-hub/commits*' => Http::response([
                [
                    'sha' => 'abc1234567890def',
                    'html_url' => 'https://github.com/acme/personal-hub/commit/abc1234567890def',
                    'commit' => [
                        'message' => "feat: add github monitor\n\nDetailed description",
                        'author' => [
                            'name' => 'Dev User',
                            'date' => '2026-12-17T09:50:00Z',
                        ],
                    ],
                ],
            ], 200),
            'https://api.github.com/repos/acme/personal-hub/pulls*' => Http::response([
                [
                    'number' => 12,
                    'title' => 'Add CI workflow',
                    'user' => ['login' => 'contributor'],
                    'created_at' => '2026-12-16T08:00:00Z',
                    'html_url' => 'https://github.com/acme/personal-hub/pull/12',
                    'draft' => false,
                ],
                [
                    'number' => 13,
                    'title' => 'Update dependencies',
                    'user' => ['login' => 'dependabot'],
                    'created_at' => '2026-12-17T08:00:00Z',
                    'html_url' => 'https://github.com/acme/personal-hub/pull/13',
                    'draft' => true,
                ],
            ], 200),
            'https://api.github.com/repos/acme/personal-hub/releases/latest' => Http::response([
                'tag_name' => 'v1.4.0',
                'published_at' => '2026-12-10T12:00:00Z',
            ], 200),
            'https://api.github.com/repos/acme/personal-hub/actions/runs*' => Http::response([
                'workflow_runs' => [
                    [
                        'id' => 991,
                        'name' => 'Laravel Tests',
                        'status' => 'completed',
                        'conclusion' => 'success',
                        'head_branch' => 'main',
                        'created_at' => '2026-12-17T09:55:00Z',
                        'html_url' => 'https://github.com/acme/personal-hub/actions/runs/991',
                    ],
                ],
            ], 200),
            'https://api.github.com/repos/acme/personal-hub/languages' => Http::response([
                'PHP' => 85000,
                'Blade' => 15000,
            ], 200),
        ]);

        $synced = app(GithubMonitorService::class)->syncRepository($repo);

        $this->assertSame(GithubRepository::SYNC_SUCCESS, $synced->sync_status);
        $this->assertNull($synced->last_sync_error);
        $this->assertTrue($synced->is_private);
        $this->assertSame('PHP', $synced->primary_language);
        $this->assertSame(42, $synced->stars_count);
        $this->assertSame(7, $synced->forks_count);
        $this->assertSame(2, $synced->open_prs_count);
        $this->assertSame(4, $synced->open_issues_count);
        $this->assertSame('v1.4.0', $synced->latest_release_tag);
        $this->assertSame('abc1234', $synced->short_sha);
        $this->assertSame('feat: add github monitor', $synced->last_commit_message);
        $this->assertSame('Laravel Tests', $synced->ci_workflow_name);
        $this->assertSame('success', $synced->ci_conclusion);
        $this->assertCount(1, $synced->snapshot_payload['recent_commits'] ?? []);
        $this->assertCount(2, $synced->snapshot_payload['open_pull_requests'] ?? []);

        Http::assertSent(fn ($request): bool => $request->hasHeader('Authorization', 'Bearer ghp_secret_token_123'));
    }

    public function test_github_monitor_service_records_error_when_api_fails(): void
    {
        $repo = GithubRepository::factory()->create([
            'owner' => 'acme',
            'repo_name' => 'missing-repo',
            'full_name' => 'acme/missing-repo',
            'html_url' => 'https://github.com/acme/missing-repo',
        ]);

        Http::fake([
            'https://api.github.com/repos/acme/missing-repo' => Http::response([
                'message' => 'Not Found',
            ], 404),
        ]);

        $synced = app(GithubMonitorService::class)->syncRepository($repo);

        $this->assertSame(GithubRepository::SYNC_ERROR, $synced->sync_status);
        $this->assertSame('HTTP 404: Not Found', $synced->last_sync_error);
        $this->assertNotNull($synced->last_synced_at);
    }

    public function test_artisan_github_sync_command_syncs_monitored_repositories(): void
    {
        GithubRepository::factory()->create([
            'owner' => 'acme',
            'repo_name' => 'active-repo',
            'full_name' => 'acme/active-repo',
            'html_url' => 'https://github.com/acme/active-repo',
            'is_monitored' => true,
        ]);

        GithubRepository::factory()->create([
            'owner' => 'acme',
            'repo_name' => 'paused-repo',
            'full_name' => 'acme/paused-repo',
            'html_url' => 'https://github.com/acme/paused-repo',
            'is_monitored' => false,
        ]);

        Http::fake([
            'https://api.github.com/repos/acme/active-repo*' => Http::response([
                'name' => 'active-repo',
                'full_name' => 'acme/active-repo',
                'html_url' => 'https://github.com/acme/active-repo',
                'default_branch' => 'main',
                'private' => false,
                'language' => 'PHP',
                'owner' => ['login' => 'acme'],
            ], 200),
            '*' => Http::response([], 200),
        ]);

        $this->artisan('github:sync')
            ->expectsOutputToContain('1 berhasil, 0 gagal dari 1 repository')
            ->assertExitCode(0);

        $this->assertDatabaseHas('github_repositories', [
            'full_name' => 'acme/active-repo',
            'sync_status' => GithubRepository::SYNC_SUCCESS,
        ]);

        $this->assertDatabaseHas('github_repositories', [
            'full_name' => 'acme/paused-repo',
            'sync_status' => GithubRepository::SYNC_PENDING,
        ]);
    }

    public function test_role_visibility_is_restricted_to_master_and_developer(): void
    {
        session(['active_role' => 'all']);
        $this->assertTrue(GithubRepositoryResource::shouldRegisterNavigation());
        $this->assertTrue(GithubMonitoring::shouldRegisterNavigation());

        session(['active_role' => 'developer']);
        $this->assertTrue(GithubRepositoryResource::shouldRegisterNavigation());
        $this->assertTrue(GithubMonitoring::shouldRegisterNavigation());

        session(['active_role' => 'warga']);
        $this->assertFalse(GithubRepositoryResource::shouldRegisterNavigation());
        $this->assertFalse(GithubMonitoring::shouldRegisterNavigation());

        session(['active_role' => 'manajer']);
        $this->assertFalse(GithubRepositoryResource::shouldRegisterNavigation());
        $this->assertFalse(GithubMonitoring::shouldRegisterNavigation());
    }

    public function test_filament_crud_for_github_repositories_works(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        session(['active_role' => 'developer']);

        Livewire::test(CreateGithubRepository::class)
            ->fillForm([
                'owner' => 'laravel',
                'repo_name' => 'laravel',
                'full_name' => 'laravel/laravel',
                'name' => 'Laravel Skeleton',
                'html_url' => 'https://github.com/laravel/laravel',
                'default_branch' => '11.x',
                'visibility' => 'public',
                'category' => 'aplikasi',
                'is_monitored' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $repo = GithubRepository::where('full_name', 'laravel/laravel')->firstOrFail();
        $this->assertSame('Laravel Skeleton', $repo->name);

        Livewire::test(ListGithubRepositories::class)
            ->assertCanSeeTableRecords([$repo]);

        Livewire::test(EditGithubRepository::class, ['record' => $repo->getRouteKey()])
            ->fillForm([
                'name' => 'Laravel Framework App',
                'default_branch' => 'main',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('github_repositories', [
            'id' => $repo->id,
            'name' => 'Laravel Framework App',
            'default_branch' => 'main',
        ]);

        Livewire::test(ListGithubRepositories::class)
            ->callTableAction('delete', $repo);

        $this->assertDatabaseMissing('github_repositories', ['id' => $repo->id]);
    }

    public function test_github_monitoring_page_displays_repositories_and_triggers_sync(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        session(['active_role' => 'developer']);

        $repo = GithubRepository::factory()->create([
            'name' => 'Monitored Repo',
            'owner' => 'acme',
            'repo_name' => 'monitored-repo',
            'full_name' => 'acme/monitored-repo',
            'html_url' => 'https://github.com/acme/monitored-repo',
            'is_monitored' => true,
        ]);

        Http::fake([
            'https://api.github.com/repos/acme/monitored-repo' => Http::response([
                'name' => 'monitored-repo',
                'full_name' => 'acme/monitored-repo',
                'html_url' => 'https://github.com/acme/monitored-repo',
                'default_branch' => 'main',
                'private' => false,
                'language' => 'TypeScript',
                'stargazers_count' => 19,
                'forks_count' => 3,
                'open_issues_count' => 1,
                'owner' => ['login' => 'acme'],
            ], 200),
            '*' => Http::response([], 200),
        ]);

        Livewire::test(GithubMonitoring::class)
            ->assertSee('Monitored Repo')
            ->assertSee('acme/monitored-repo')
            ->call('syncSingle', $repo->id)
            ->assertSee('TypeScript');

        $this->assertDatabaseHas('github_repositories', [
            'id' => $repo->id,
            'sync_status' => GithubRepository::SYNC_SUCCESS,
            'primary_language' => 'TypeScript',
            'stars_count' => 19,
        ]);
    }
}
