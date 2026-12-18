<?php

namespace App\Services;

use App\Enums\CompetitionNotificationStatus;
use App\Jobs\SendCompetitionNotifications;
use App\Repositories\CompetitionRepository;

class CompetitionNotificationService
{
    public function __construct(
        private readonly CompetitionRepository $competitionRepository,
    )
    {
    }

    public function __invoke(): void
    {
        $now = now();
        $notificationStatus = CompetitionNotificationStatus::PENDING;

        $competition = $this->competitionRepository->getCompetitionByEndAt($now, $notificationStatus);

        if ($competition !== null) {
            SendCompetitionNotifications::dispatch($competition);
        }
    }
}
