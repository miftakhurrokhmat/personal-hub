<?php

namespace App\Console\Commands;

use App\Models\GithubRepository;
use App\Services\GithubMonitorService;
use Illuminate\Console\Command;

class SyncGithubRepositoriesCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'github:sync {--repo= : ID atau full_name (owner/repo) repository tertentu}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sinkronisasi metadata dan status monitoring repository GitHub yang dikelola';

    public function handle(GithubMonitorService $monitorService): int
    {
        $repoFilter = $this->option('repo');

        if (filled($repoFilter)) {
            $repository = GithubRepository::query()
                ->where('id', $repoFilter)
                ->orWhere('full_name', (string) $repoFilter)
                ->first();

            if (! $repository) {
                $this->error("Repository [{$repoFilter}] tidak ditemukan.");

                return self::FAILURE;
            }

            $synced = $monitorService->syncRepository($repository);
            if ($synced->sync_status === GithubRepository::SYNC_SUCCESS) {
                $this->info("Berhasil sinkronisasi {$synced->full_name}.");

                return self::SUCCESS;
            }

            $this->error("Gagal sinkronisasi {$synced->full_name}: {$synced->last_sync_error}");

            return self::FAILURE;
        }

        $summary = $monitorService->syncAllMonitored();
        $this->info("Sinkronisasi selesai: {$summary['success']} berhasil, {$summary['failed']} gagal dari {$summary['total']} repository.");

        return $summary['failed'] > 0 ? self::FAILURE : self::SUCCESS;
    }
}
