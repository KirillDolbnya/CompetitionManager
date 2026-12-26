<?php

namespace App\Repositories;

use App\Models\Coach;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class CoachRepository
{
    public function create(string $fullName, int $competitionId): Coach
    {
        return Coach::create([
            'full_name' => $fullName,
            'competition_id' => $competitionId
        ]);
    }

    public function findUnique(string $fullName, int $competitionId): ?Coach
    {
        return Coach::where(['full_name' => $fullName, 'competition_id' => $competitionId])->first();
    }

    public function getLikeName(string $fullName, int $competitionId): Collection
    {
        $words = preg_split('/\s+/u', trim($fullName), -1, PREG_SPLIT_NO_EMPTY);

        return Coach::query()
            ->where('competition_id', $competitionId)
            ->where(function (Builder $query) use ($words) {
                foreach ($words as $word) {
                    $query->where('full_name', 'regexp', "\\b{$word}\\b");
                }
            })
            ->get();
    }

    public function getById(int $id, int $competitionId): Coach
    {
        return Coach::query()->where('id', $id)->where('competition_id', $competitionId)->firstOrFail();
    }

    public function getPlayersAndRelation(int $coachId, int $competitionId): Collection
    {
        $coachWithPlayers = Coach::where([
            'id' => $coachId,
            'competition_id' => $competitionId,
        ])->with([
            'players' => function ($query) use ($competitionId) {
                return $query->where('competition_id', $competitionId)->with('categories');
            }
        ])->first();

        return $coachWithPlayers ? $coachWithPlayers->players : collect();
    }

    public function deleteAllByCompetitionId(int $competitionId): void
    {
        Coach::query()->where('competition_id', $competitionId)->delete();
    }

    public function deleteDoesNotHavePLayersByCompetitionId(int $competitionId): void
    {
        Coach::query()
            ->where('competition_id', $competitionId)
            ->whereDoesntHave('players')
            ->delete();
    }
}
