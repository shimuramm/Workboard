<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class Backlog
{
    private const CLOSED_STATUS_ID = 4;

    private const PAGE_SIZE = 100;

    public function __construct(private readonly ?User $user = null) {}

    public static function for(?User $user): self
    {
        return new self($user);
    }

    public static function domain(): ?string
    {
        return config('services.backlog.domain');
    }

    public static function usesOAuth(): bool
    {
        return filled(config('services.backlog.client_id')) && filled(config('services.backlog.client_secret'));
    }

    public static function usesSharedKey(): bool
    {
        return ! self::usesOAuth() && filled(config('services.backlog.api_key'));
    }

    public function ready(): bool
    {
        if (blank(self::domain())) {
            return false;
        }

        return self::usesOAuth()
            ? filled($this->user?->backlog_access_token)
            : self::usesSharedKey();
    }

    public function cached(): ?array
    {
        return Cache::get($this->cacheKey());
    }

    public function refresh(): array
    {
        set_time_limit(180);

        $projects = $this->get('/projects', 'archived=false');
        $statusIds = [];

        foreach ($projects as $project) {
            foreach ($this->get("/projects/{$project['id']}/statuses") as $status) {
                if ($status['id'] !== self::CLOSED_STATUS_ID) {
                    $statusIds[$status['id']] = true;
                }
            }
        }

        $projectNames = array_column($projects, 'name', 'id');
        $projectKeys = array_column($projects, 'projectKey', 'id');
        $statusQuery = implode('&', array_map(fn ($id) => "statusId[]={$id}", array_keys($statusIds)));
        $issues = [];

        for ($offset = 0; ; $offset += self::PAGE_SIZE) {
            $page = $this->get('/issues', "{$statusQuery}&count=".self::PAGE_SIZE."&offset={$offset}&sort=updated&order=desc");

            foreach ($page as $issue) {
                if (! self::inHouse($issue['assignee'] ?? null)) {
                    continue;
                }

                $issues[] = [
                    'key' => $issue['issueKey'],
                    'summary' => $issue['summary'],
                    'project' => $projectNames[$issue['projectId']] ?? '',
                    'projectKey' => $projectKeys[$issue['projectId']] ?? '',
                    'status' => $issue['status']['name'] ?? '',
                    'assignee' => $issue['assignee']['name'] ?? null,
                    'assigneeId' => $issue['assignee']['id'] ?? null,
                    'dueDate' => isset($issue['dueDate']) ? substr($issue['dueDate'], 0, 10) : null,
                    'updated' => $issue['updated'] ?? null,
                ];
            }

            if (count($page) < self::PAGE_SIZE) {
                break;
            }
        }

        $data = [
            'fetchedAt' => now()->toIso8601String(),
            'domain' => self::domain(),
            'me' => $this->get('/users/myself')['id'] ?? null,
            'issues' => $issues,
        ];

        Cache::forever($this->cacheKey(), $data);
        Cache::forever($this->cacheKey().'.me', $data['me']);

        return $data;
    }

    public function me(): ?int
    {
        return $this->ready() ? Cache::get($this->cacheKey().'.me') : null;
    }

    /**
     * @return array{type: string, body: string}|null
     */
    public function icon(int $userId): ?array
    {
        $key = 'backlog.icon.'.self::domain().'.'.$userId;
        $icon = Cache::get($key);

        if ($icon !== null) {
            return $icon ?: null;
        }

        $query = self::usesSharedKey() ? '?apiKey='.urlencode(config('services.backlog.api_key')) : '';

        try {
            $response = $this->request()->get('https://'.self::domain()."/api/v2/users/{$userId}/icon".$query);
        } catch (ConnectionException) {
            return null;
        }

        $type = (string) $response->header('Content-Type');
        $icon = $response->successful() && str_starts_with($type, 'image/')
            ? ['type' => $type, 'body' => base64_encode($response->body())]
            : [];

        Cache::put($key, $icon, now()->addDay());

        return $icon ?: null;
    }

    private static function inHouse(?array $assignee): bool
    {
        $domain = config('workboard.allowed_domain');

        if ($assignee === null || blank($domain)) {
            return true;
        }

        return str_ends_with(strtolower((string) ($assignee['mailAddress'] ?? '')), '@'.strtolower($domain));
    }

    public function forget(): void
    {
        Cache::forget($this->cacheKey());
        Cache::forget($this->cacheKey().'.me');
    }

    private function cacheKey(): string
    {
        return self::usesOAuth() ? "backlog.issues.user.{$this->user?->id}" : 'backlog.issues.shared';
    }

    private function get(string $path, string $query = ''): array
    {
        $request = $this->request();

        if (self::usesSharedKey()) {
            $query = ltrim($query.'&apiKey='.urlencode(config('services.backlog.api_key')), '&');
        }

        try {
            $response = $request->get('https://'.self::domain().'/api/v2'.$path.($query === '' ? '' : '?'.$query));
        } catch (ConnectionException) {
            throw new RuntimeException("Backlog に接続できませんでした（{$path}）");
        }

        if ($response->failed()) {
            throw new RuntimeException("Backlog の読み込みに失敗しました（{$path}: {$response->status()}）");
        }

        return $response->json();
    }

    private function request(): PendingRequest
    {
        $request = Http::timeout(30)->retry(2, 1000, throw: false);

        return self::usesOAuth() ? $request->withToken($this->accessToken()) : $request;
    }

    private function accessToken(): string
    {
        $user = $this->user;

        if (! $user || blank($user->backlog_access_token)) {
            throw new RuntimeException('Backlog と連携していません');
        }

        if ($user->backlog_token_expires_at && $user->backlog_token_expires_at->subMinute()->isPast()) {
            self::storeToken($user, self::token([
                'grant_type' => 'refresh_token',
                'refresh_token' => $user->backlog_refresh_token,
            ]));
        }

        return $user->backlog_access_token;
    }

    public static function authorizeUrl(string $state, string $redirectUri): string
    {
        return 'https://'.self::domain().'/OAuth2AccessRequest.action?'.http_build_query([
            'response_type' => 'code',
            'client_id' => config('services.backlog.client_id'),
            'redirect_uri' => $redirectUri,
            'state' => $state,
        ]);
    }

    public static function token(array $params): array
    {
        $response = Http::asForm()->timeout(30)->post('https://'.self::domain().'/api/v2/oauth2/token', $params + [
            'client_id' => config('services.backlog.client_id'),
            'client_secret' => config('services.backlog.client_secret'),
        ]);

        if ($response->failed()) {
            throw new RuntimeException('Backlog の認証に失敗しました');
        }

        return $response->json();
    }

    public static function storeToken(User $user, array $token): void
    {
        $user->backlog_access_token = $token['access_token'];
        $user->backlog_refresh_token = $token['refresh_token'] ?? $user->backlog_refresh_token;
        $user->backlog_token_expires_at = now()->addSeconds((int) ($token['expires_in'] ?? 3600));
        $user->backlog_connected_at ??= now();
        $user->save();
    }
}
