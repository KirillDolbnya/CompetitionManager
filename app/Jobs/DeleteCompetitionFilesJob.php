<?php

namespace App\Jobs;

use App\Exceptions\CompetitionFileDeleteException;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class DeleteCompetitionFilesJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [5, 15, 60];

    /**
     * Create a new job instance.
     */
    public function __construct(
        public readonly ?string $filePath,
        public readonly ?string $teamFilePath,
        public readonly ?string $imagePath
    )
    {
        //
    }

    /**
     * Execute the job.
     * @throws CompetitionFileDeleteException
     */
    public function handle(): void
    {
        $files = array_filter([$this->filePath, $this->teamFilePath, $this->imagePath], fn ($file) => $file !== null);

        if (!empty($files)) {
            if (!Storage::disk('public')->delete($files)) {
                Log::error('Failed to delete competition file.', [
                    'files' => $files,
                ]);

                throw new CompetitionFileDeleteException;
            }
        }
    }
}
