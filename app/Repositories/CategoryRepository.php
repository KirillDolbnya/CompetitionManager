<?php

namespace App\Repositories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class CategoryRepository
{
    public function create(string $name, int $number, bool $isTeam, int $competition_id, int $discipline_id): Category
    {
        return Category::create([
           'name' => $name,
           'number' => $number,
           'is_team' => $isTeam,
           'competition_id' => $competition_id,
           'discipline_id' => $discipline_id,
        ]);
    }

    public function getByName(int $competitionId, array $categoryWords): Collection
    {
        return Category::query()
            ->where('competition_id', $competitionId)
            ->where('is_team', true)
            ->where(function (Builder $query) use ($categoryWords) {
                foreach ($categoryWords as $word) {
                    $query->where('name', 'LIKE', "%{$word}%");
                }
            })
            ->get();
    }

    public function deleteAllByCompetitionId(int $competitionId): void
    {
        Category::query()->where('competition_id', $competitionId)->delete();
    }

    public function getByTeamByCompetitionId(bool $isTeam, int $competitionId): Collection
    {
        return Category::query()
            ->where('competition_id', $competitionId)
            ->where('is_team', $isTeam)
            ->get();
    }
}
