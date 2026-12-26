<?php

namespace App\Imports;

use App\DTO\CoachCreateDTO;
use App\DTO\PlayerCreateDTO;
use App\Enums\AgeGroupType;
use App\Enums\ImportFileType;
use App\Enums\PlayerRank;
use App\Enums\TeamDisciplineType;
use App\Exceptions\CompetitionImportException;
use App\Models\Category;
use App\Services\CategoryService;
use App\Services\CoachService;
use App\Services\PlayerService;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\ToCollection;

class CompetitionTeamImport implements ToCollection
{
    private const int INDEX_CATEGORY = 0;
    private const int INDEX_PLAYER_NUMBER = 0;
    private const int INDEX_PLAYER_NAME = 2;
    private const int INDEX_COACH_NAME = 9;
    private const int INDEX_PLAYER_QUALIFICATION = 1;
    private array $errors = [];
    private array $playerIds = [];
    private array $playerQualifications = [];
    private ?string $currenAgeGroup = null;
    private array $ageOrYearVariants = [];
    private ?string $currenDiscipline = null;
    private ?int $currentCategoryRowNumber = null;
    private bool $hasProcessedPlayers = false;

    public function __construct(
        private readonly int $competition_id,
        private readonly PlayerService $playerService,
        private readonly CoachService $coachService,
        private readonly CategoryService $categoryService,
    )
    {
    }

    /**
     * @throws CompetitionImportException
     */
    public function collection(Collection $collection): void
    {
        foreach ($collection as $rowNumber => $item) {
            if ($this->isCategory($item)) {
                if (!empty($this->playerIds)) {
                    $this->finalizeCurrentGroup();
                }

                $this->processCategory($item, $rowNumber);
            } elseif ($this->isPlayer($item)) {
                $this->processPlayer($item, $rowNumber);
            }
        }

        if (!empty($this->playerIds)) {
            $this->finalizeCurrentGroup();
        }

        if (!empty($this->errors)) {
            throw new CompetitionImportException(ImportFileType::Team, $this->errors);
        }elseif (! $this->hasProcessedPlayers) {
            $this->errors[] = 'В заявке не найдено ни одного спортсмена';

            throw new CompetitionImportException(ImportFileType::Team, $this->errors);
        }
    }

    private function isCategory(Collection $item): bool
    {
        $value = $item[self::INDEX_CATEGORY];

        $trimmed = trim((string) preg_replace('/[\p{Z}\s]+/u', ' ', $value));

        $ageGroups = array_map(
            fn (AgeGroupType $group): string => preg_quote($group->value, '/'),
            AgeGroupType::cases()
        );

        $pattern = '/^\d+\.\s*(?:' . implode('|', $ageGroups) . ')\b/iu';

        if(preg_match($pattern, $trimmed) === 1 && is_string($value) && $item->skip(1)->every(fn($cell) => $cell === null)) {
            return true;
        }

        return false;
    }

    private function isPlayer(Collection $item): bool
    {
        if (is_int($item[self::INDEX_PLAYER_NUMBER]) && ($item[self::INDEX_PLAYER_NAME] !== null || $item[self::INDEX_COACH_NAME] !== null)) {
            return true;
        }

        return false;
    }

    private function isValidFullName(mixed $fullName): bool
    {
        if (!is_string($fullName) || empty(trim($fullName))) {
            return false;
        }

        $cleanName = trim((string) preg_replace('/[\p{Z}\s]+/u', ' ', $fullName));

        $wordPattern = '[А-ЯЁа-яё]{1,}(?:-[А-ЯЁа-яё]+)*';
        $pattern = "/^{$wordPattern}(?:\s+{$wordPattern}){1,4}$/u";

        return (bool) preg_match($pattern, $cleanName);
    }

    private function processCategory(Collection $item, int $rowNumber): void
    {
        $this->resetCurrentGroup();

        $rowErrors = [];
        $rowNumber += 1;

        $disciplineName = null;
        $ageGroupType = null;

        foreach (TeamDisciplineType::cases() as $discipline) {
            if (mb_stripos($item[self::INDEX_CATEGORY], $discipline->value) !== false) {
                $disciplineName = $discipline->value;
                break;
            }
        }

        foreach (AgeGroupType::cases() as $ageGroup) {
            if (mb_stripos($item[self::INDEX_CATEGORY], $ageGroup->value) !== false) {
                $ageGroupType = $ageGroup->value;
                break;
            }
        }

        if ($disciplineName === null) {
            $rowErrors[] = "Строка {$rowNumber}: не указана дисциплина";
        }

        if ($ageGroupType === null) {
            $rowErrors[] = "Строка {$rowNumber}: не указана возрастная группа";
        }

        if (!empty($rowErrors)) {
            $this->errors = array_merge($this->errors, $rowErrors);
            return;
        }

        $now = now()->year;
        if (preg_match('/\b(19\d{2}|20\d{2})\s*[-–—]\s*(19\d{2}|20\d{2})\b/u', $item[self::INDEX_CATEGORY], $matches)) {

            $yearFrom = (int) $matches[1];
            $yearTo   = (int) $matches[2];

            $minAge = $now - $yearTo;
            $maxAge = $now - $yearFrom;

            $this->ageOrYearVariants[] = "{$yearFrom}-{$yearTo}";
            $this->ageOrYearVariants[] = "{$minAge}-{$maxAge} лет";
        } elseif (preg_match('/\b(19\d{2}|20\d{2})\s*и\s+старше\b/iu', $item[self::INDEX_CATEGORY], $matches)) {
            $year = (int) $matches[1];

            $this->ageOrYearVariants[] = "{$year} и старше";
        }

        $this->currentCategoryRowNumber = $rowNumber;
        $this->currenAgeGroup = $ageGroupType;
        $this->currenDiscipline = $disciplineName;
    }

    private function processPlayer(Collection $item, int $rowNumber): void
    {
        $rowErrors = [];
        $rowNumber += 1;

        if ($this->currenAgeGroup === null) {
            $this->errors[] = "Строка {$rowNumber}: спортсмен находится вне категории";

            return;
        }

        $coachName = $item[self::INDEX_COACH_NAME] ?? '';
        $playerName = $item[self::INDEX_PLAYER_NAME] ?? '';

        if (!$this->isValidFullName($coachName)) {
            $rowErrors[] = "Строка {$rowNumber}: некорректное ФИО тренера";
        }
        if (!$this->isValidFullName($playerName)) {
            $rowErrors[] = "Строка {$rowNumber}: некорректное ФИО спортсмена";
        }

        if (!empty($rowErrors)) {
            $this->errors = array_merge($this->errors, $rowErrors);
            return;
        }

        $coachDTO = new CoachCreateDTO(Str::title(trim(preg_replace('/[\p{Z}\s]+/u', ' ', $coachName))), $this->competition_id);
        $coach = ($this->coachService)($coachDTO);

        $playerDTO = new PlayerCreateDTO(Str::title(trim(preg_replace('/[\p{Z}\s]+/u', ' ', $playerName))), $this->competition_id, $coach->id);
        $player = ($this->playerService)($playerDTO);

        if ($coach->id !== $player->coach->id) {
            $this->errors[] = "Строка {$rowNumber}: спортсмен не может быть связан с разными тренерами";

            return;
        }

        $this->playerQualifications = array_merge($this->playerQualifications, [$item[self::INDEX_PLAYER_QUALIFICATION]]);

        $this->playerIds = array_merge($this->playerIds, [$player->id]);
    }

    private function finalizeCurrentGroup(): void
    {
        $this->hasProcessedPlayers = true;

        $qualification = PlayerRank::getValue($this->playerQualifications);
        $ageOrYearVariants = $this->ageOrYearVariants;

        $categories = $this->categoryService->get($this->competition_id, [$this->currenAgeGroup, $this->currenDiscipline]);

        if (!empty($ageOrYearVariants)) {
            $escaped = array_map(
                fn (string $v): string => preg_quote($this->normalizeForComparison($v), '/'),
                $ageOrYearVariants
            );
            $pattern = '/(?<!\d)(?:' . implode('|', $escaped) . ')(?!\d)/iu';

            $categories = $categories->filter(
                fn (Category $category): bool => (bool) preg_match($pattern, $this->normalizeForComparison($category->name))
            );
        }

        if ($categories->count() > 1 && $qualification !== null) {
            $normalizedQualification = preg_quote($this->normalizeForComparison($qualification), '/');
            $pattern = "/(?<!\d){$normalizedQualification}(?!\d)/iu";

            $categories = $categories->filter(
                fn (Category $category): bool => (bool) preg_match($pattern, $this->normalizeForComparison($category->name))
            );
        }

        if ($categories->count() !== 1) {
            $this->errors[] = "Строка {$this->currentCategoryRowNumber}: категория не найдена";
        } else {
            $category = $categories->first();
            $this->playerService->attachPlayersToCategory($category->id, $this->playerIds);
        }

        $this->resetCurrentGroup();
    }

    private function normalizeForComparison(string $text): string
    {
        $text = preg_replace('/[\p{Z}\s]+/u', ' ', trim($text));

        $text = preg_replace('/\s*[-–—]\s*/u', '-', (string) $text);

        return mb_strtolower((string) $text);
    }

    private function resetCurrentGroup(): void
    {
        $this->playerQualifications = [];
        $this->playerIds = [];
        $this->ageOrYearVariants = [];
        $this->currenDiscipline = null;
        $this->currenAgeGroup = null;
    }
}
