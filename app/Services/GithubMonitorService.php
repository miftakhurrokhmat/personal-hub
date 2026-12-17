<?php

namespace App\Services;

use App\Models\GithubRepository;
use Carbon\Carbon;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class GithubMonitorService
{
    protected function client(?string $token = null): PendingRequest
    {
        $resolvedToken = filled($token) ? $token : config('services.github.token');
        $baseUrl = rtrim((string) config('services.github.api_url', 'https://api.github.com'), '/');

        $request = Http::baseUrl($baseUrl)
            ->timeout(12)
            ->accept('application/vnd.github+json')
            ->withHeaders([
                'X-GitHub-Api-Version' => '2022-11-28',
                'User-Agent' => 'PersonalHub-GithubMonitor',
            ]);

        if (filled($resolvedToken)) {
            $request = $request->withToken((string) $resolvedToken);
        }

        return $request;
    }

    /**
     * Fetch basic repository metadata from GitHub for form autofill or validation.
     *
     * @return array{ok: bool, data: array<string, mixed>|null, error: string|null}
     */
    public function fetchRepositoryMetadata(string $owner, string $repo, ?string $token = null): array
    {
        try {
            $response = $this->client($token)->get("/repos/{$owner}/{$repo}");

            if ($response->failed()) {
                return [
                    'ok' => false,
                    'data' => null,
                    'error' => $this->formatApiError($response),
                ];
            }

            /** @var array<string, mixed> $payload */
            $payload = $response->json() ?? [];

            return [
                'ok' => true,
                'data' => [
                    'name' => (string) ($payload['name'] ?? $repo),
                    'owner' => (string) ($payload['owner']['login'] ?? $owner),
                    'repo_name' => (string) ($payload['name'] ?? $repo),
                    'full_name' => (string) ($payload['full_name'] ?? "{$owner}/{$repo}"),
                    'html_url' => (string) ($payload['html_url'] ?? "https://github.com/{$owner}/{$repo}"),
                    'description' => $payload['description'] ?? null,
                    'default_branch' => (string) ($payload['default_branch'] ?? 'main'),
                    'visibility' => (string) ($payload['visibility'] ?? (($payload['private'] ?? false) ? 'private' : 'public')),
                    'primary_language' => $payload['language'] ?? null,
                ],
                'error' => null,
            ];
        } catch (Throwable $exception) {
            return [
                'ok' => false,
                'data' => null,
                'error' => $exception->getMessage(),
            ];
        }
    }

    /**
     * Synchronize monitoring metrics and activity snapshot for a single repository.
     */
    public function syncRepository(GithubRepository $repository): GithubRepository
    {
        $owner = $repository->owner;
        $repo = $repository->repo_name;
        $token = filled($repository->access_token) ? (string) $repository->access_token : null;

        try {
            $client = $this->client($token);
            $repoResponse = $client->get("/repos/{$owner}/{$repo}");

            if ($repoResponse->failed()) {
                $repository->update([
                    'sync_status' => GithubRepository::SYNC_ERROR,
                    'last_synced_at' => now(),
                    'last_sync_error' => $this->formatApiError($repoResponse),
                ]);

                return $repository->fresh() ?? $repository;
            }

            /** @var array<string, mixed> $repoData */
            $repoData = $repoResponse->json() ?? [];
            $defaultBranch = (string) ($repoData['default_branch'] ?? $repository->default_branch ?? 'main');

            $commitsData = $this->fetchRecentCommits($client, $owner, $repo, $defaultBranch);
            $pullsData = $this->fetchOpenPullRequests($client, $owner, $repo);
            $releaseData = $this->fetchLatestRelease($client, $owner, $repo);
            $workflowData = $this->fetchWorkflowRuns($client, $owner, $repo);
            $languages = $this->fetchLanguages($client, $owner, $repo);

            $openPullsCount = $pullsData['count'];
            $rawIssuesAndPrs = (int) ($repoData['open_issues_count'] ?? 0);
            // GitHub's repository open_issues_count includes open pull requests.
            $openIssuesOnly = max(0, $rawIssuesAndPrs - $openPullsCount);

            $latestCommit = $commitsData[0] ?? null;
            $latestRun = $workflowData[0] ?? null;

            $repository->update([
                'owner' => (string) ($repoData['owner']['login'] ?? $owner),
                'repo_name' => (string) ($repoData['name'] ?? $repo),
                'full_name' => (string) ($repoData['full_name'] ?? "{$owner}/{$repo}"),
                'html_url' => (string) ($repoData['html_url'] ?? $repository->html_url),
                'default_branch' => $defaultBranch,
                'visibility' => (string) ($repoData['visibility'] ?? (($repoData['private'] ?? false) ? 'private' : 'public')),
                'is_private' => (bool) ($repoData['private'] ?? false),
                'is_archived' => (bool) ($repoData['archived'] ?? false),
                'primary_language' => $repoData['language'] ?? null,
                'stars_count' => (int) ($repoData['stargazers_count'] ?? 0),
                'forks_count' => (int) ($repoData['forks_count'] ?? 0),
                'watchers_count' => (int) ($repoData['subscribers_count'] ?? $repoData['watchers_count'] ?? 0),
                'open_issues_count' => $openIssuesOnly,
                'open_prs_count' => $openPullsCount,
                'repo_pushed_at' => $this->parseDate($repoData['pushed_at'] ?? null),
                'latest_release_tag' => $releaseData['tag_name'],
                'latest_release_published_at' => $releaseData['published_at'],
                'last_commit_sha' => $latestCommit['sha'] ?? null,
                'last_commit_message' => $latestCommit !== null ? Str::limit((string) $latestCommit['message'], 250) : null,
                'last_commit_author' => $latestCommit['author'] ?? null,
                'last_commit_at' => $this->parseDate($latestCommit['date'] ?? null),
                'ci_workflow_name' => $latestRun['name'] ?? null,
                'ci_status' => $latestRun['status'] ?? null,
                'ci_conclusion' => $latestRun['conclusion'] ?? null,
                'ci_run_url' => $latestRun['html_url'] ?? null,
                'ci_run_at' => $this->parseDate($latestRun['created_at'] ?? null),
                'snapshot_payload' => [
                    'description' => $repoData['description'] ?? null,
                    'license' => $repoData['license']['spdx_id'] ?? ($repoData['license']['name'] ?? null),
                    'topics' => array_values((array) ($repoData['topics'] ?? [])),
                    'recent_commits' => $commitsData,
                    'open_pull_requests' => $pullsData['items'],
                    'workflow_runs' => $workflowData,
                    'languages' => $languages,
                ],
                'sync_status' => GithubRepository::SYNC_SUCCESS,
                'last_synced_at' => now(),
                'last_sync_error' => null,
            ]);
        } catch (Throwable $exception) {
            $repository->update([
                'sync_status' => GithubRepository::SYNC_ERROR,
                'last_synced_at' => now(),
                'last_sync_error' => Str::limit($exception->getMessage(), 500),
            ]);
        }

        return $repository->fresh() ?? $repository;
    }

    /**
     * Synchronize all monitored repositories.
     *
     * @return array{total: int, success: int, failed: int}
     */
    public function syncAllMonitored(): array
    {
        $repositories = GithubRepository::query()
            ->where('is_monitored', true)
            ->orderBy('id')
            ->get();

        $success = 0;
        $failed = 0;

        foreach ($repositories as $repository) {
            $synced = $this->syncRepository($repository);
            if ($synced->sync_status === GithubRepository::SYNC_SUCCESS) {
                $success++;
            } else {
                $failed++;
            }
        }

        return [
            'total' => $repositories->count(),
            'success' => $success,
            'failed' => $failed,
        ];
    }

    /**
     * @return array<int, array{sha: string, short_sha: string, message: string, author: string, date: string|null, html_url: string|null}>
     */
    protected function fetchRecentCommits(PendingRequest $client, string $owner, string $repo, string $branch): array
    {
        $response = $client->get("/repos/{$owner}/{$repo}/commits", [
            'sha' => $branch,
            'per_page' => 5,
        ]);

        if ($response->failed() || ! is_array($response->json())) {
            return [];
        }

        $commits = [];
        foreach ($response->json() as $item) {
            if (! is_array($item)) {
                continue;
            }

            $sha = (string) ($item['sha'] ?? '');
            $fullMessage = (string) ($item['commit']['message'] ?? '');
            $firstLine = trim((string) strtok($fullMessage, "\n"));

            $commits[] = [
                'sha' => $sha,
                'short_sha' => substr($sha, 0, 7),
                'message' => Str::limit($firstLine, 160),
                'author' => (string) ($item['commit']['author']['name'] ?? ($item['author']['login'] ?? 'Unknown')),
                'date' => $item['commit']['author']['date'] ?? null,
                'html_url' => $item['html_url'] ?? null,
            ];
        }

        return $commits;
    }

    /**
     * @return array{count: int, items: array<int, array{number: int, title: string, user: string, created_at: string|null, html_url: string|null, draft: bool}>}
     */
    protected function fetchOpenPullRequests(PendingRequest $client, string $owner, string $repo): array
    {
        $response = $client->get("/repos/{$owner}/{$repo}/pulls", [
            'state' => 'open',
            'per_page' => 10,
        ]);

        if ($response->failed() || ! is_array($response->json())) {
            return ['count' => 0, 'items' => []];
        }

        $rawPulls = $response->json();
        $count = count($rawPulls);

        if ($count === 10) {
            $searchResponse = $client->get('/search/issues', [
                'q' => "repo:{$owner}/{$repo} is:pr is:open",
                'per_page' => 1,
            ]);

            if ($searchResponse->successful() && isset($searchResponse->json()['total_count'])) {
                $count = (int) $searchResponse->json()['total_count'];
            }
        }

        $items = [];
        foreach (array_slice($rawPulls, 0, 5) as $pr) {
            if (! is_array($pr)) {
                continue;
            }

            $items[] = [
                'number' => (int) ($pr['number'] ?? 0),
                'title' => Str::limit((string) ($pr['title'] ?? ''), 140),
                'user' => (string) ($pr['user']['login'] ?? 'unknown'),
                'created_at' => $pr['created_at'] ?? null,
                'html_url' => $pr['html_url'] ?? null,
                'draft' => (bool) ($pr['draft'] ?? false),
            ];
        }

        return [
            'count' => $count,
            'items' => $items,
        ];
    }

    /**
     * @return array{tag_name: string|null, published_at: Carbon|null}
     */
    protected function fetchLatestRelease(PendingRequest $client, string $owner, string $repo): array
    {
        $response = $client->get("/repos/{$owner}/{$repo}/releases/latest");

        if ($response->failed()) {
            return [
                'tag_name' => null,
                'published_at' => null,
            ];
        }

        /** @var array<string, mixed> $data */
        $data = $response->json() ?? [];

        return [
            'tag_name' => isset($data['tag_name']) ? (string) $data['tag_name'] : null,
            'published_at' => $this->parseDate($data['published_at'] ?? null),
        ];
    }

    /**
     * @return array<int, array{id: int, name: string, status: string|null, conclusion: string|null, head_branch: string|null, created_at: string|null, html_url: string|null}>
     */
    protected function fetchWorkflowRuns(PendingRequest $client, string $owner, string $repo): array
    {
        $response = $client->get("/repos/{$owner}/{$repo}/actions/runs", [
            'per_page' => 5,
        ]);

        if ($response->failed()) {
            return [];
        }

        $runs = $response->json()['workflow_runs'] ?? [];
        if (! is_array($runs)) {
            return [];
        }

        $result = [];
        foreach ($runs as $run) {
            if (! is_array($run)) {
                continue;
            }

            $result[] = [
                'id' => (int) ($run['id'] ?? 0),
                'name' => (string) ($run['name'] ?? 'Workflow'),
                'status' => $run['status'] ?? null,
                'conclusion' => $run['conclusion'] ?? null,
                'head_branch' => $run['head_branch'] ?? null,
                'created_at' => $run['created_at'] ?? null,
                'html_url' => $run['html_url'] ?? null,
            ];
        }

        return $result;
    }

    /**
     * @return array<string, int>
     */
    protected function fetchLanguages(PendingRequest $client, string $owner, string $repo): array
    {
        $response = $client->get("/repos/{$owner}/{$repo}/languages");

        if ($response->failed() || ! is_array($response->json())) {
            return [];
        }

        $languages = [];
        foreach (array_slice($response->json(), 0, 5, true) as $lang => $bytes) {
            $languages[(string) $lang] = (int) $bytes;
        }

        return $languages;
    }

    protected function formatApiError(Response $response): string
    {
        $status = $response->status();
        $message = $response->json()['message'] ?? $response->reason() ?? 'GitHub API error';

        return "HTTP {$status}: {$message}";
    }

    protected function parseDate(mixed $value): ?Carbon
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        return Carbon::parse($value);
    }
}
