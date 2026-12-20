<?php

namespace App\Services;

use App\Models\Competition;
use App\Repositories\CompetitionRepository;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class CompetitionCleanupService
{
    public function __construct(
        private readonly CompetitionRepository $competitionRepository,
    )
    {
    }

    public function __invoke(): void
    {
        $now = now();

        $competitions = $this->competitionRepository->getCompetitionsForCleanup($now);

        if ($competitions->isEmpty()) {
            return;
        }

        $competitions->each(function (Competition $competition): void {


            $this->competitionRepository->delete($competition);
        });
    }
}
