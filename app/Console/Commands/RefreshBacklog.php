<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\Backlog;
use Illuminate\Console\Command;
use Throwable;

class RefreshBacklog extends Command
{
    protected $signature = 'backlog:refresh';

    protected $description = 'Backlog の課題を読み込み直す';

    public function handle(): int
    {
        $targets = Backlog::usesOAuth()
            ? User::whereNotNull('backlog_access_token')->get()->all()
            : [null];

        foreach ($targets as $user) {
            $backlog = Backlog::for($user);

            if (! $backlog->ready()) {
                continue;
            }

            try {
                $data = $backlog->refresh();
                $this->info(($user?->email ?? '共通キー').': '.count($data['issues']).'件');

                $hours = $backlog->cachedHours();

                if ($hours !== null && now()->subHour()->gte($hours['fetchedAt'])) {
                    $backlog->refreshHours();
                }
            } catch (Throwable $e) {
                $this->error(($user?->email ?? '共通キー').': '.$e->getMessage());
            }
        }

        return self::SUCCESS;
    }
}
