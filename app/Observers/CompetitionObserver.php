<?php

namespace App\Observers;

use App\Exceptions\CompetitionFileDeleteException;
use App\Jobs\DeleteCompetitionFilesJob;
use App\Models\Competition;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;
use Illuminate\Support\Facades\Cache;

class CompetitionObserver implements ShouldHandleEventsAfterCommit
{
    public function deleted(Competition $competition): void
    {
        $filePath = $competition->file_path ?? null;
        $teamFilePath = $competition->team_file_path ?? null;
        $imagePath = $competition->image_path ?? null;

        DeleteCompetitionFilesJob::dispatch($filePath, $teamFilePath, $imagePath);

        Cache::forget('currentCompetition');

        Cache::forget("attachment_{$competition->id}");
    }
}
