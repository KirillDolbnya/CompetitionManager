<?php

namespace App\Repositories;

use App\Enums\CompetitionNotificationStatus;
use App\Models\CompetitionNotification;

class CompetitionNotificationRepository
{
    public function firstOrCreate(int $competitionId, int $vkUserId): CompetitionNotification
    {
        return CompetitionNotification::query()->firstOrCreate([
            'competition_id' => $competitionId,
            'vk_user_id' => $vkUserId
        ],
        [
            'status' => CompetitionNotificationStatus::PENDING,
        ]);
    }
}
