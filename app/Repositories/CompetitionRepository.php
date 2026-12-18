<?php

namespace App\Repositories;

use App\Enums\CompetitionNotificationStatus;
use App\Models\Competition;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class CompetitionRepository
{
    public function getCurrentCompetition(CarbonInterface $now): ?Competition
    {
        return Competition::query()->where('start_at', '<=', $now)->where('end_at', '>', $now)->first();
    }

    public function getCompetitionsForCleanup(CarbonInterface $now): Collection
    {
        return Competition::query()->where('cleanup_at', '<=', $now)->get();
    }

    public function delete(int $id): bool
    {
        return Competition::query()->where('id', $id)->delete();
    }

    public function getCompetitionByEndAt(CarbonInterface $now, CompetitionNotificationStatus $notificationStatus): ?Competition
    {
        return Competition::query()->whereHas('competitionNotifications', function (Builder $query) use ($notificationStatus) {
            $query->where('status', $notificationStatus);
        })->where('end_at', '<=', $now)->first();
    }
}
