<?php

namespace App\Filament\Resources\Competitions\Pages;

use App\Enums\ImportFileType;
use App\Exceptions\CompetitionImportException;
use App\Filament\Resources\Competitions\CompetitionResource;
use App\Imports\CompetitionImport;
use App\Imports\CompetitionTeamImport;
use App\Repositories\CategoryRepository;
use App\Repositories\CoachRepository;
use App\Repositories\DisciplineRepository;
use App\Repositories\PlayerRepository;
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
    public string $fileType = '';
    public array $importErrors = [];
    private readonly PlayerRepository $playerRepository;
    private readonly CoachRepository $coachRepository;
    private readonly CategoryRepository $categoryRepository;
    private readonly DisciplineRepository $disciplineRepository;

    public function boot(PlayerRepository $playerRepository, CoachRepository $coachRepository, CategoryRepository $categoryRepository, DisciplineRepository $disciplineRepository): void
    {
        $this->playerRepository = $playerRepository;
        $this->coachRepository = $coachRepository;
        $this->categoryRepository = $categoryRepository;
        $this->disciplineRepository = $disciplineRepository;
    }

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
            Action::make('excelErrorsModal')
                ->modalHeading(fn() => "Ошибки импорта Excel-файла ({$this->fileType})")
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
        if (! isset($data['file_path']) && ! array_key_exists('team_file_path', $data)  && ! isset($data['image_path']) && ! isset($data['start_at']) && ! isset($data['end_at'])) {
            $record->update($data);

            return $record;
        }

        try {
            $imagePath = null;
            $filePaths = [];

            $record = DB::transaction(function () use ($record, $data, &$imagePath, &$filePaths) {
                $filePath = isset($data['file_path']) ? $record->file_path : null;
                $teamFilePath = array_key_exists('team_file_path', $data) ? $record->team_file_path : null;
                $imagePath = isset($data['image_path']) ? $record->image_path : null;

                if (isset($data['file_path']) && !isset($data['team_file_path'])) {
                    $data['team_file_path'] = null;
                    $teamFilePath = $record->team_file_path ?? null;
                }

                $filePaths = array_filter([$filePath, $teamFilePath, $imagePath], fn($file) => $file !== null);

                $record->update($data);

                if ($filePath !== null) {
                    $this->playerRepository->deleteAllByCompetitionId($record->id);
                    $this->coachRepository->deleteAllByCompetitionId($record->id);
                    $this->categoryRepository->deleteAllByCompetitionId($record->id);
                    $this->disciplineRepository->deleteAllByCompetitionId($record->id);

                    $filePath = Storage::disk('public')
                        ->path($record->file_path);

                    $import = app(CompetitionImport::class, ['competition_id' => $record->id]);

                    Excel::import($import, $filePath);
                }

                if (array_key_exists('team_file_path', $data)) {
                    $this->playerRepository->deleteTeamOnlyByCompetition($record->id);

                    $teamCategory = $this->categoryRepository->getByTeamByCompetitionId(true, $record->id);
                    $teamCategoryIds = $teamCategory->pluck('id')->toArray();

                    $players = $this->playerRepository->getAllWithTeamCategoryByCompetitionId($record->id);

                    foreach ($players as $player) {
                        $this->playerRepository->detachPlayersFromTeamCategories($player, $teamCategoryIds);
                    }

                    $this->coachRepository->deleteDoesNotHavePLayersByCompetitionId($record->id);

                    if (isset($data['team_file_path'])){
                        $teamFilePath = Storage::disk('public')->path($record->team_file_path);
                        $teamImport = app(CompetitionTeamImport::class, ['competition_id' => $record->id]);

                        Excel::import($teamImport, $teamFilePath);
                    }
                }

                return $record;
            });
        }catch (CompetitionImportException $exception) {
            if ($exception->fileType() === ImportFileType::Main){
                Storage::disk('public')->delete($data['file_path']);

                $this->form->getComponent('file_path')?->state(null);
            }

            if ($exception->fileType() === ImportFileType::Team){
                Storage::disk('public')->delete($data['team_file_path']);

                $this->form->getComponent('team_file_path')?->state(null);
            }

            $this->fileType = $exception->fileType()->value;
            $this->importErrors = $exception->errors();

            $this->mountAction('excelErrorsModal');

            $this->halt();
        }catch (\Throwable $exception) {
            if (isset($data['file_path'])){
                Storage::disk('public')->delete($data['file_path']);
            }

            if (isset($data['team_file_path'])){
                Storage::disk('public')->delete($data['team_file_path']);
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
