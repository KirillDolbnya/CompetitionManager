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
            $filePath = $competition->file_path;
            $imagePath = $competition->image_path;

            $pathsToDelete = array_filter([
                $filePath,
                $imagePath
            ], fn ($value) => $value !== null);

            if (!empty($pathsToDelete)) {
                if (! Storage::disk('public')->delete($pathsToDelete)) {
                    Log::error('Failed to delete competition file.', [
                        'competition_id' => $competition->id,
                        'files' => $pathsToDelete,
                    ]);

                    return;
                }
            }

            $this->competitionRepository->delete($competition->id);
        });
    }
}
