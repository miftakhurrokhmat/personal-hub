<x-filament-panels::page>
    @php
        $summary = $this->getSummary();
        $repositories = $this->getRepositories();
        $projects = $this->getProjectOptions();
        $selectedRepo = $this->getSelectedRepository();
    @endphp

    {{-- Ringkasan KPI Monitoring --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-white/10 dark:bg-gray-900">
            <div class="text-xs font-medium text-gray-500 dark:text-gray-400">Repository Dimonitor</div>
            <div class="mt-1 flex items-baseline gap-2">
                <span class="text-2xl font-bold text-gray-950 dark:text-white">{{ $summary['monitored'] }}</span>
                <span class="text-xs text-gray-500 dark:text-gray-400">dari {{ $summary['total'] }} terdaftar</span>
            </div>
            <div class="mt-2 text-xs text-gray-500 dark:text-gray-400">
                Total Stars: <strong class="text-gray-700 dark:text-gray-200">{{ number_format($summary['total_stars']) }}</strong>
            </div>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-white/10 dark:bg-gray-900">
            <div class="text-xs font-medium text-gray-500 dark:text-gray-400">Kesehatan Sinkronisasi</div>
            <div class="mt-1 flex items-baseline gap-3">
                <span class="text-2xl font-bold text-success-600 dark:text-success-400">{{ $summary['synced'] }}</span>
                <span class="text-xs text-gray-500 dark:text-gray-400">Tersinkron</span>
            </div>
            <div class="mt-2 flex items-center gap-3 text-xs">
                <span class="{{ $summary['errors'] > 0 ? 'font-semibold text-danger-600 dark:text-danger-400' : 'text-gray-500 dark:text-gray-400' }}">
                    {{ $summary['errors'] }} Error
                </span>
                <span class="text-gray-400">·</span>
                <span class="text-gray-500 dark:text-gray-400">{{ $summary['pending'] }} Pending</span>
            </div>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-white/10 dark:bg-gray-900">
            <div class="text-xs font-medium text-gray-500 dark:text-gray-400">Open Issues & Pull Requests</div>
            <div class="mt-1 flex items-baseline gap-2">
                <span class="text-2xl font-bold text-warning-600 dark:text-warning-400">{{ $summary['open_issues'] + $summary['open_prs'] }}</span>
                <span class="text-xs text-gray-500 dark:text-gray-400">Item Terbuka</span>
            </div>
            <div class="mt-2 text-xs text-gray-500 dark:text-gray-400">
                {{ $summary['open_issues'] }} Open Issues · {{ $summary['open_prs'] }} Open PRs
            </div>
        </div>

        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-white/10 dark:bg-gray-900">
            <div class="text-xs font-medium text-gray-500 dark:text-gray-400">GitHub Actions (CI/CD)</div>
            <div class="mt-1 flex items-baseline gap-2">
                <span class="text-2xl font-bold {{ $summary['ci_failing'] > 0 ? 'text-danger-600 dark:text-danger-400' : 'text-success-600 dark:text-success-400' }}">
                    {{ $summary['ci_passing'] }}
                </span>
                <span class="text-xs text-gray-500 dark:text-gray-400">Passing</span>
            </div>
            <div class="mt-2 text-xs {{ $summary['ci_failing'] > 0 ? 'font-semibold text-danger-600 dark:text-danger-400' : 'text-gray-500 dark:text-gray-400' }}">
                {{ $summary['ci_failing'] }} Workflow Gagal
            </div>
        </div>
    </div>

    {{-- Bar Filter --}}
    <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-white/10 dark:bg-gray-900">
        <div class="grid grid-cols-1 gap-3 md:grid-cols-2 lg:grid-cols-5">
            <div>
                <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-300">Cari Repository</label>
                <input
                    type="text"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Nama, owner/repo, bahasa..."
                    class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-primary-500 focus:ring-primary-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
            </div>

            <div>
                <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-300">Status Sinkron</label>
                <select
                    wire:model.live="syncFilter"
                    class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-primary-500 focus:ring-primary-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                    <option value="all">Semua Status</option>
                    <option value="success">Tersinkron</option>
                    <option value="error">Gagal Sinkron</option>
                    <option value="pending">Belum Disinkronkan</option>
                </select>
            </div>

            <div>
                <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-300">Status CI/CD</label>
                <select
                    wire:model.live="ciFilter"
                    class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-primary-500 focus:ring-primary-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                    <option value="all">Semua CI</option>
                    <option value="success">Success</option>
                    <option value="failure">Failure / Timed Out</option>
                    <option value="none">Belum Ada Workflow</option>
                </select>
            </div>

            <div>
                <label class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-300">Filter Proyek</label>
                <select
                    wire:model.live="projectFilter"
                    class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-primary-500 focus:ring-primary-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                    <option value="">Semua Proyek</option>
                    @foreach ($projects as $projectId => $projectTitle)
                        <option value="{{ $projectId }}">{{ $projectTitle }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-end pb-1.5">
                <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-gray-700 dark:text-gray-200">
                    <input
                        type="checkbox"
                        wire:model.live="showUnmonitored"
                        class="rounded border-gray-300 text-primary-600 focus:ring-primary-500 dark:border-gray-700 dark:bg-gray-800" />
                    Tampilkan Repo Non-Aktif
                </label>
            </div>
        </div>
    </div>

    {{-- Daftar Kartu Monitoring Repository --}}
    @if ($repositories->isEmpty())
        <div class="rounded-xl border border-gray-200 bg-white p-12 text-center shadow-sm dark:border-white/10 dark:bg-gray-900">
            <x-filament::icon
                icon="heroicon-o-code-bracket-square"
                class="mx-auto text-gray-400"
                style="width: 48px; height: 48px;" />
            <h3 class="mt-3 text-base font-semibold text-gray-950 dark:text-white">
                Belum Ada Repository untuk Dipantau
            </h3>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                Tambahkan repository melalui menu <strong>Manajemen Repository</strong> atau ubah filter pencarian di atas.
            </p>
            <div class="mt-4">
                <a
                    href="{{ \App\Filament\Resources\GithubRepositoryResource::getUrl('create') }}"
                    class="inline-flex items-center gap-2 rounded-lg bg-primary-600 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-primary-500">
                    + Tambah Repository GitHub
                </a>
            </div>
        </div>
    @else
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            @foreach ($repositories as $repo)
                @php
                    $syncBadgeClass = match ($repo->sync_status) {
                        \App\Models\GithubRepository::SYNC_SUCCESS => 'bg-success-50 text-success-700 border-success-200 dark:bg-success-950/50 dark:text-success-400 dark:border-success-800',
                        \App\Models\GithubRepository::SYNC_ERROR => 'bg-danger-50 text-danger-700 border-danger-200 dark:bg-danger-950/50 dark:text-danger-400 dark:border-danger-800',
                        default => 'bg-gray-100 text-gray-700 border-gray-200 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-700',
                    };

                    $ciBadgeClass = match ($repo->ci_conclusion) {
                        'success' => 'bg-success-50 text-success-700 dark:bg-success-950/50 dark:text-success-400',
                        'failure', 'timed_out' => 'bg-danger-50 text-danger-700 dark:bg-danger-950/50 dark:text-danger-400',
                        'cancelled', 'skipped' => 'bg-warning-50 text-warning-700 dark:bg-warning-950/50 dark:text-warning-400',
                        default => 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-300',
                    };
                @endphp

                <div class="flex flex-col justify-between rounded-xl border border-gray-200 bg-white p-5 shadow-sm transition hover:border-primary-300 dark:border-white/10 dark:bg-gray-900 dark:hover:border-primary-700">
                    <div>
                        {{-- Header Card --}}
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="truncate text-base font-bold text-gray-950 dark:text-white">
                                        {{ $repo->name }}
                                    </h3>
                                    <span class="rounded-md border px-2 py-0.5 text-[11px] font-semibold {{ $syncBadgeClass }}">
                                        {{ \App\Models\GithubRepository::syncStatusOptions()[$repo->sync_status] ?? $repo->sync_status }}
                                    </span>
                                    @if ($repo->is_private || $repo->visibility === 'private')
                                        <span class="rounded-md bg-warning-50 px-2 py-0.5 text-[11px] font-semibold text-warning-700 dark:bg-warning-950/50 dark:text-warning-400">
                                            Private
                                        </span>
                                    @endif
                                    @if ($repo->is_archived)
                                        <span class="rounded-md bg-gray-200 px-2 py-0.5 text-[11px] font-semibold text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                                            Archived
                                        </span>
                                    @endif
                                </div>
                                <div class="mt-0.5 flex flex-wrap items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
                                    <a href="{{ $repo->html_url }}" target="_blank" rel="noopener noreferrer" class="font-mono hover:text-primary-600 hover:underline">
                                        {{ $repo->full_name }}
                                    </a>
                                    <span>·</span>
                                    <span>Branch: <strong class="text-gray-700 dark:text-gray-300">{{ $repo->default_branch }}</strong></span>
                                    @if ($repo->primary_language)
                                        <span>·</span>
                                        <span class="font-medium text-info-600 dark:text-info-400">{{ $repo->primary_language }}</span>
                                    @endif
                                    @if ($repo->latest_release_tag)
                                        <span>·</span>
                                        <span class="rounded bg-primary-50 px-1.5 py-0.5 font-mono text-[11px] font-semibold text-primary-700 dark:bg-primary-950/50 dark:text-primary-300">
                                            {{ $repo->latest_release_tag }}
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        {{-- Error Notice --}}
                        @if ($repo->sync_status === \App\Models\GithubRepository::SYNC_ERROR && $repo->last_sync_error)
                            <div class="mt-3 rounded-lg border border-danger-200 bg-danger-50 px-3 py-2 text-xs text-danger-700 dark:border-danger-900 dark:bg-danger-950/40 dark:text-danger-300">
                                <strong>Error Sync:</strong> {{ $repo->last_sync_error }}
                            </div>
                        @endif

                        {{-- Metrik Utama --}}
                        <div class="mt-4 grid grid-cols-4 gap-2 rounded-lg bg-gray-50 p-3 text-center dark:bg-white/5">
                            <div>
                                <div class="text-[11px] text-gray-500 dark:text-gray-400">Stars</div>
                                <div class="text-sm font-bold text-gray-900 dark:text-white">{{ number_format($repo->stars_count) }}</div>
                            </div>
                            <div>
                                <div class="text-[11px] text-gray-500 dark:text-gray-400">Forks</div>
                                <div class="text-sm font-bold text-gray-900 dark:text-white">{{ number_format($repo->forks_count) }}</div>
                            </div>
                            <div>
                                <div class="text-[11px] text-gray-500 dark:text-gray-400">Open Issues</div>
                                <div class="text-sm font-bold {{ $repo->open_issues_count > 0 ? 'text-warning-600 dark:text-warning-400' : 'text-gray-900 dark:text-white' }}">
                                    {{ number_format($repo->open_issues_count) }}
                                </div>
                            </div>
                            <div>
                                <div class="text-[11px] text-gray-500 dark:text-gray-400">Open PR</div>
                                <div class="text-sm font-bold {{ $repo->open_prs_count > 0 ? 'text-info-600 dark:text-info-400' : 'text-gray-900 dark:text-white' }}">
                                    {{ number_format($repo->open_prs_count) }}
                                </div>
                            </div>
                        </div>

                        {{-- Commit & CI Terakhir --}}
                        <div class="mt-3 space-y-2 text-xs">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0 flex-1 text-gray-600 dark:text-gray-300">
                                    <span class="font-semibold text-gray-800 dark:text-gray-200">Commit:</span>
                                    @if ($repo->last_commit_message)
                                        <span class="rounded bg-gray-100 px-1.5 py-0.5 font-mono text-[11px] dark:bg-gray-800">{{ $repo->short_sha }}</span>
                                        <span class="truncate">{{ $repo->last_commit_message }}</span>
                                    @else
                                        <span class="text-gray-400">Belum ada data commit</span>
                                    @endif
                                </div>
                                @if ($repo->last_commit_at)
                                    <span class="shrink-0 text-[11px] text-gray-400">{{ $repo->last_commit_at->diffForHumans() }}</span>
                                @endif
                            </div>

                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2 text-gray-600 dark:text-gray-300">
                                    <span class="font-semibold text-gray-800 dark:text-gray-200">CI/CD:</span>
                                    @if ($repo->ci_workflow_name)
                                        <span class="rounded px-2 py-0.5 text-[11px] font-semibold {{ $ciBadgeClass }}">
                                            {{ $repo->ci_workflow_name }}: {{ $repo->ci_conclusion ?? $repo->ci_status ?? '-' }}
                                        </span>
                                    @else
                                        <span class="text-gray-400">Tidak ada workflow run</span>
                                    @endif
                                </div>
                                @if ($repo->project)
                                    <span class="truncate text-[11px] text-gray-500 dark:text-gray-400">
                                        Proyek: <strong>{{ $repo->project->title }}</strong>
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- Footer Card Actions --}}
                    <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-gray-100 pt-3 dark:border-white/10">
                        <span class="text-[11px] text-gray-400">
                            Sync terakhir: {{ $repo->last_synced_at ? $repo->last_synced_at->diffForHumans() : 'Belum pernah' }}
                        </span>

                        <div class="flex flex-wrap items-center gap-2">
                            <button
                                type="button"
                                wire:click="syncSingle({{ $repo->id }})"
                                wire:loading.attr="disabled"
                                wire:target="syncSingle({{ $repo->id }})"
                                class="inline-flex items-center gap-1 rounded-lg border border-primary-300 bg-primary-50 px-2.5 py-1 text-xs font-semibold text-primary-700 hover:bg-primary-100 dark:border-primary-700 dark:bg-primary-950/50 dark:text-primary-300">
                                <x-heroicon-m-arrow-path class="h-3.5 w-3.5" />
                                Sync
                            </button>

                            <button
                                type="button"
                                wire:click="openDetail({{ $repo->id }})"
                                class="inline-flex items-center gap-1 rounded-lg border border-gray-300 bg-white px-2.5 py-1 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700">
                                Detail Aktivitas
                            </button>

                            <a
                                href="{{ \App\Filament\Resources\GithubRepositoryResource::getUrl('edit', ['record' => $repo]) }}"
                                class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-2.5 py-1 text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700">
                                Edit
                            </a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    {{-- Modal Detail Aktivitas Repository --}}
    <x-filament::modal id="repo-activity-modal" width="3xl">
        @if ($selectedRepo)
            <x-slot name="heading">
                Detail Monitoring: {{ $selectedRepo->full_name }}
            </x-slot>

            <x-slot name="description">
                {{ $selectedRepo->snapshot_payload['description'] ?? $selectedRepo->notes ?? 'Ringkasan aktivitas commit, pull request, dan workflow GitHub Actions.' }}
            </x-slot>

            <div class="space-y-5 text-sm">
                {{-- Bahasa & Topics --}}
                @php
                    $languages = $selectedRepo->snapshot_payload['languages'] ?? [];
                    $commits = $selectedRepo->snapshot_payload['recent_commits'] ?? [];
                    $pulls = $selectedRepo->snapshot_payload['open_pull_requests'] ?? [];
                    $runs = $selectedRepo->snapshot_payload['workflow_runs'] ?? [];
                @endphp

                @if (! empty($languages))
                    <div>
                        <h4 class="mb-2 text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">Bahasa Pemrograman</h4>
                        <div class="flex flex-wrap gap-2">
                            @foreach (array_keys($languages) as $lang)
                                <span class="rounded-md bg-info-50 px-2.5 py-1 text-xs font-semibold text-info-700 dark:bg-info-950/50 dark:text-info-300">
                                    {{ $lang }}
                                </span>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Commit Terbaru --}}
                <div>
                    <h4 class="mb-2 text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">5 Commit Terbaru</h4>
                    @if (empty($commits))
                        <p class="text-xs text-gray-400">Belum ada data commit tersimpan. Jalankan Sync terlebih dahulu.</p>
                    @else
                        <div class="divide-y divide-gray-100 rounded-lg border border-gray-200 dark:divide-white/10 dark:border-white/10">
                            @foreach ($commits as $commit)
                                <div class="flex items-center justify-between gap-3 px-3 py-2 text-xs">
                                    <div class="min-w-0 flex-1">
                                        <span class="rounded bg-gray-100 px-1.5 py-0.5 font-mono text-[11px] font-semibold dark:bg-gray-800">
                                            {{ $commit['short_sha'] ?? '' }}
                                        </span>
                                        <span class="ml-1.5 font-medium text-gray-900 dark:text-white">{{ $commit['message'] ?? '-' }}</span>
                                        <div class="mt-0.5 text-[11px] text-gray-500 dark:text-gray-400">
                                            oleh {{ $commit['author'] ?? 'Unknown' }}
                                            @if (! empty($commit['date']))
                                                · {{ \Carbon\Carbon::parse($commit['date'])->diffForHumans() }}
                                            @endif
                                        </div>
                                    </div>
                                    @if (! empty($commit['html_url']))
                                        <a href="{{ $commit['html_url'] }}" target="_blank" rel="noopener noreferrer" class="shrink-0 text-primary-600 hover:underline">
                                            Lihat
                                        </a>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                {{-- Open Pull Requests --}}
                <div>
                    <h4 class="mb-2 text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">Open Pull Requests</h4>
                    @if (empty($pulls))
                        <p class="text-xs text-gray-400">Tidak ada Pull Request terbuka.</p>
                    @else
                        <div class="divide-y divide-gray-100 rounded-lg border border-gray-200 dark:divide-white/10 dark:border-white/10">
                            @foreach ($pulls as $pr)
                                <div class="flex items-center justify-between gap-3 px-3 py-2 text-xs">
                                    <div class="min-w-0 flex-1">
                                        <span class="font-mono font-semibold text-primary-600">#{{ $pr['number'] ?? '' }}</span>
                                        <span class="ml-1.5 font-medium text-gray-900 dark:text-white">{{ $pr['title'] ?? '-' }}</span>
                                        <span class="ml-1 text-gray-500 dark:text-gray-400">oleh {{ $pr['user'] ?? '-' }}</span>
                                    </div>
                                    @if (! empty($pr['html_url']))
                                        <a href="{{ $pr['html_url'] }}" target="_blank" rel="noopener noreferrer" class="shrink-0 text-primary-600 hover:underline">
                                            Buka PR
                                        </a>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                {{-- GitHub Actions Runs --}}
                <div>
                    <h4 class="mb-2 text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">GitHub Actions Terbaru</h4>
                    @if (empty($runs))
                        <p class="text-xs text-gray-400">Tidak ada riwayat workflow run.</p>
                    @else
                        <div class="divide-y divide-gray-100 rounded-lg border border-gray-200 dark:divide-white/10 dark:border-white/10">
                            @foreach ($runs as $run)
                                <div class="flex items-center justify-between gap-3 px-3 py-2 text-xs">
                                    <div class="min-w-0 flex-1">
                                        <span class="font-semibold text-gray-900 dark:text-white">{{ $run['name'] ?? 'Workflow' }}</span>
                                        <span class="ml-1.5 text-gray-500 dark:text-gray-400">({{ $run['head_branch'] ?? '-' }})</span>
                                        <span class="ml-2 rounded bg-gray-100 px-1.5 py-0.5 text-[11px] font-semibold dark:bg-gray-800">
                                            {{ $run['conclusion'] ?? $run['status'] ?? '-' }}
                                        </span>
                                    </div>
                                    @if (! empty($run['html_url']))
                                        <a href="{{ $run['html_url'] }}" target="_blank" rel="noopener noreferrer" class="shrink-0 text-primary-600 hover:underline">
                                            Log Run
                                        </a>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        @endif
    </x-filament::modal>
</x-filament-panels::page>
