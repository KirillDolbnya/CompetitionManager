<?php

namespace App\Filament\Resources\Competitions\Pages;

use App\Exceptions\CompetitionImportException;
use App\Filament\Resources\Competitions\CompetitionResource;
use App\Imports\CompetitionImport;
use App\Models\Category;
use App\Models\Coach;
use App\Models\Competition;
use App\Models\Discipline;
use App\Models\Player;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

class EditCompetition extends EditRecord
{
    protected static string $resource = CompetitionResource::class;

    public array $importErrors = [];

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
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
                }),
            Action::make('excelErrorsModal')
                ->modalHeading('Ошибки импорта Excel-файла')
                ->modalWidth('4xl')
                ->modalSubmitAction(false)
                ->modalContent(fn () => view('filament.modals.import-errors', [
                    'errors' => $this->importErrors
                ]))
                ->extraAttributes([
                    'class' => 'hidden',
                    'style' => 'display: none !important;'
                ]),
        ];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        if (! isset($data['file_path']) && ! isset($data['image_path']) && ! isset($data['start_at']) && ! isset($data['end_at'])) {
            $record->update($data);

            return $record;
        }

        try {
            $imagePath = null;
            $filePaths = [];

            $record = DB::transaction(function () use ($record, $data, &$imagePath, &$filePaths) {
                $filePath = isset($data['file_path']) ? $record->file_path : null;
                $imagePath = isset($data['image_path']) ? $record->image_path : null;
                $filePaths = array_filter([$filePath, $imagePath], fn($file) => $file !== null);

                $record->update($data);

                if ($filePath !== null) {
                    Player::query()->where('competition_id', $record->id)->delete();
                    Coach::query()->where('competition_id', $record->id)->delete();
                    Discipline::query()->where('competition_id', $record->id)->delete();
                    Category::query()->where('competition_id', $record->id)->delete();

                    $filePath = Storage::disk('public')
                        ->path($record->file_path);

                    $import = app(CompetitionImport::class, ['competition_id' => $record->id]);

                    Excel::import($import, $filePath);
                }

                return $record;
            });
        }catch (CompetitionImportException $exception) {
            if (isset($data['file_path'])){
                Storage::disk('public')->delete($data['file_path']);
            }

            $this->form->getComponent('file_path')?->state(null);

            $this->importErrors = $exception->errors();

            $this->mountAction('excelErrorsModal');

            $this->halt();
        }catch (\Throwable $exception) {
            if (isset($data['file_path'])){
                Storage::disk('public')->delete($data['file_path']);
            }

            if (isset($data['image_path'])) {
                Storage::disk('public')->delete($data['image_path']);
            }

            Log::critical('Ошибка при обновлении соревнований: ' . $exception->getMessage(), ['exception' => $exception]);

            Notification::make()
                ->title('Критическая ошибка системы')
                ->body('Произошла ошибка системы, попробуйте позже')
                ->danger()
                ->persistent()
                ->send();

            $this->halt();
        }

        if (!empty($filePaths)) {
            if (!Storage::disk('public')->delete($filePaths)) {
                Log::error('Failed to delete competition file.', [
                    'competition_id' => $record->id,
                    'files' => $filePaths,
                ]);
            }
        }

        if ($imagePath !== null) {
            Cache::forget("attachment_{$record->id}");
        }

        return $record;
    }

    public function getRelationManagers(): array
    {
        return [];
    }
}
