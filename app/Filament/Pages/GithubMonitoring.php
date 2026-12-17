<?php

namespace App\Filament\Pages;

use App\Filament\Resources\GithubRepositoryResource;
use App\Models\GithubRepository;
use App\Models\Project;
use App\Services\GithubMonitorService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class GithubMonitoring extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-signal';

    protected static ?string $navigationLabel = 'Monitoring GitHub';

    protected static ?string $title = 'Monitoring Repository GitHub';

    protected static ?string $navigationGroup = 'Pengembangan & GitHub';

    protected static ?int $navigationSort = 2;

    protected static string $view = 'filament.pages.github-monitoring';

    public string $search = '';

    public string $syncFilter = 'all';

    public string $ciFilter = 'all';

    public string $projectFilter = '';

    public bool $showUnmonitored = false;

    public ?int $selectedRepoId = null;

    public static function shouldRegisterNavigation(): bool
    {
        $role = session('active_role', 'all');

        return in_array($role, ['all', 'developer'], true);
    }

    public static function canAccess(): bool
    {
        return static::shouldRegisterNavigation();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('manageRepositories')
                ->label('Kelola Repository (CRUD)')
                ->icon('heroicon-o-code-bracket-square')
                ->color('gray')
                ->url(fn (): string => GithubRepositoryResource::getUrl()),

            Action::make('syncAll')
                ->label('Sync Semua Repo')
                ->icon('heroicon-o-arrow-path')
                ->color('primary')
                ->action(fn () => $this->syncAllRepositories()),
        ];
    }

    public function syncAllRepositories(): void
    {
        $summary = app(GithubMonitorService::class)->syncAllMonitored();

        if ($summary['total'] === 0) {
            Notification::make()
                ->title('Tidak ada repository aktif')
                ->body('Tambahkan atau aktifkan pemantauan repository terlebih dahulu.')
                ->warning()
                ->send();

            return;
        }

        Notification::make()
            ->title('Sinkronisasi GitHub Selesai')
            ->body("{$summary['success']} berhasil, {$summary['failed']} gagal dari {$summary['total']} repository aktif.")
            ->color($summary['failed'] > 0 ? 'warning' : 'success')
            ->send();
    }

    public function syncSingle(int $repositoryId): void
    {
        $repository = GithubRepository::find($repositoryId);
        if (! $repository) {
            return;
        }

        $synced = app(GithubMonitorService::class)->syncRepository($repository);

        if ($synced->sync_status === GithubRepository::SYNC_SUCCESS) {
            Notification::make()
                ->title("Berhasil sinkronisasi {$synced->full_name}")
                ->success()
                ->send();
        } else {
            Notification::make()
                ->title("Gagal sinkronisasi {$synced->full_name}")
                ->body((string) $synced->last_sync_error)
                ->danger()
                ->send();
        }
    }

    public function openDetail(int $repositoryId): void
    {
        $this->selectedRepoId = $repositoryId;
        $this->dispatch('open-modal', id: 'repo-activity-modal');
    }

    public function getSelectedRepository(): ?GithubRepository
    {
        if ($this->selectedRepoId === null) {
            return null;
        }

        return GithubRepository::with(['project', 'client'])->find($this->selectedRepoId);
    }

    /**
     * @return array<string, int>
     */
    public function getSummary(): array
    {
        $all = GithubRepository::query()->get();
        $monitored = $all->where('is_monitored', true);

        return [
            'total' => $all->count(),
            'monitored' => $monitored->count(),
            'synced' => $monitored->where('sync_status', GithubRepository::SYNC_SUCCESS)->count(),
            'errors' => $monitored->where('sync_status', GithubRepository::SYNC_ERROR)->count(),
            'pending' => $monitored->where('sync_status', GithubRepository::SYNC_PENDING)->count(),
            'open_issues' => (int) $monitored->sum('open_issues_count'),
            'open_prs' => (int) $monitored->sum('open_prs_count'),
            'total_stars' => (int) $monitored->sum('stars_count'),
            'ci_passing' => $monitored->where('ci_conclusion', 'success')->count(),
            'ci_failing' => $monitored->whereIn('ci_conclusion', ['failure', 'timed_out'])->count(),
        ];
    }

    /**
     * @return Collection<int, GithubRepository>
     */
    public function getRepositories(): Collection
    {
        $query = GithubRepository::query()->with(['project', 'client']);

        if (! $this->showUnmonitored) {
            $query->where('is_monitored', true);
        }

        if (trim($this->search) !== '') {
            $term = '%'.trim($this->search).'%';
            $query->where(function (Builder $q) use ($term): void {
                $q->where('name', 'like', $term)
                    ->orWhere('full_name', 'like', $term)
                    ->orWhere('primary_language', 'like', $term)
                    ->orWhere('last_commit_message', 'like', $term);
            });
        }

        if ($this->syncFilter !== 'all') {
            $query->where('sync_status', $this->syncFilter);
        }

        if ($this->ciFilter === 'success') {
            $query->where('ci_conclusion', 'success');
        } elseif ($this->ciFilter === 'failure') {
            $query->whereIn('ci_conclusion', ['failure', 'timed_out']);
        } elseif ($this->ciFilter === 'none') {
            $query->whereNull('ci_conclusion');
        }

        if ($this->projectFilter !== '') {
            $query->where('project_id', (int) $this->projectFilter);
        }

        return $query
            ->orderByDesc('repo_pushed_at')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * @return array<int, string>
     */
    public function getProjectOptions(): array
    {
        return Project::query()
            ->orderBy('title')
            ->pluck('title', 'id')
            ->all();
    }
}
