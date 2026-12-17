<?php

namespace App\Models;

use Database\Factories\GithubRepositoryFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GithubRepository extends Model
{
    /** @use HasFactory<GithubRepositoryFactory> */
    use HasFactory;

    public const SYNC_PENDING = 'pending';

    public const SYNC_SUCCESS = 'success';

    public const SYNC_ERROR = 'error';

    protected $guarded = ['id'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'access_token' => 'encrypted',
            'is_monitored' => 'boolean',
            'is_private' => 'boolean',
            'is_archived' => 'boolean',
            'stars_count' => 'integer',
            'forks_count' => 'integer',
            'watchers_count' => 'integer',
            'open_issues_count' => 'integer',
            'open_prs_count' => 'integer',
            'last_synced_at' => 'datetime',
            'latest_release_published_at' => 'datetime',
            'last_commit_at' => 'datetime',
            'repo_pushed_at' => 'datetime',
            'ci_run_at' => 'datetime',
            'snapshot_payload' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (GithubRepository $repository): void {
            $repository->owner = trim((string) $repository->owner);
            $repository->repo_name = preg_replace('/\.git$/i', '', trim((string) $repository->repo_name)) ?? '';

            if ($repository->owner !== '' && $repository->repo_name !== '') {
                $repository->full_name = "{$repository->owner}/{$repository->repo_name}";

                if (blank($repository->html_url)) {
                    $repository->html_url = "https://github.com/{$repository->full_name}";
                }
            }

            if (blank($repository->name) && $repository->repo_name !== '') {
                $repository->name = $repository->repo_name;
            }

            if (blank($repository->default_branch)) {
                $repository->default_branch = 'main';
            }
        });
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * Parse GitHub repository URL or "owner/repo" slug.
     *
     * @return array{owner: string, repo_name: string, full_name: string, html_url: string}|null
     */
    public static function parseOwnerAndRepo(string $input): ?array
    {
        $trimmed = trim($input);
        if ($trimmed === '') {
            return null;
        }

        if (preg_match('~^(?:https?://)?(?:www\.)?github\.com/([^/\s]+)/([^/\s?#]+)~i', $trimmed, $matches) === 1) {
            $owner = trim($matches[1]);
            $repo = preg_replace('/\.git$/i', '', trim($matches[2])) ?? '';

            if ($owner !== '' && $repo !== '') {
                return [
                    'owner' => $owner,
                    'repo_name' => $repo,
                    'full_name' => "{$owner}/{$repo}",
                    'html_url' => "https://github.com/{$owner}/{$repo}",
                ];
            }
        }

        if (preg_match('#^([A-Za-z0-9_.-]+)/([A-Za-z0-9_.-]+)$#', $trimmed, $matches) === 1) {
            $owner = trim($matches[1]);
            $repo = preg_replace('/\.git$/i', '', trim($matches[2])) ?? '';

            if ($owner !== '' && $repo !== '') {
                return [
                    'owner' => $owner,
                    'repo_name' => $repo,
                    'full_name' => "{$owner}/{$repo}",
                    'html_url' => "https://github.com/{$owner}/{$repo}",
                ];
            }
        }

        return null;
    }

    /**
     * @return array<string, string>
     */
    public static function visibilityOptions(): array
    {
        return [
            'public' => 'Public',
            'private' => 'Private',
            'internal' => 'Internal',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function categoryOptions(): array
    {
        return [
            'aplikasi' => 'Aplikasi / Produk',
            'klien' => 'Proyek Klien',
            'infra' => 'Infrastruktur / DevOps',
            'library' => 'Package / Library',
            'eksperimen' => 'Riset & Eksperimen',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function syncStatusOptions(): array
    {
        return [
            self::SYNC_PENDING => 'Belum Disinkronkan',
            self::SYNC_SUCCESS => 'Tersinkron',
            self::SYNC_ERROR => 'Gagal Sinkron',
        ];
    }

    public function getShortShaAttribute(): ?string
    {
        if (blank($this->last_commit_sha)) {
            return null;
        }

        return substr((string) $this->last_commit_sha, 0, 7);
    }
}
