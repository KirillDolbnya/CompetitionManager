<?php

namespace App\Filament\Resources\Competitions\Pages;

use App\Filament\Resources\Competitions\CompetitionResource;
use App\Models\Competition;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ViewCompetition extends ViewRecord
{
    protected static string $resource = CompetitionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->action(function (DeleteAction $action, Competition $record) {
                    Cache::forget('currentCompetition');

                    Cache::forget("attachment_{$record->id}");

                    $filePath = $record->file_path;
                    $imagePath = $record->image_path;

                    $filePaths = array_filter([$filePath, $imagePath], fn ($file) => $file !== null);

                    if (!empty($filePaths)) {
                        if (! Storage::disk('public')->delete($filePaths)) {
                            Log::error('Failed to delete competition file.', [
                                'competition_id' => $record->id,
                                'files' => $filePaths,
                            ]);

                            Notification::make()
                                ->title('Не удалось удалить соревнования!')
                                ->body('Соревнования не были удалены, повторите попытку!')
                                ->danger()
                                ->send();

                            $action->halt();
                        }
                    }

                    $record->delete();
                })
        ];
    }
}
