<?php

namespace App\Repositories;

use App\Enums\VkBotState;
use App\Models\VkUser;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

class VkUserRepository
{
    public function firstOrCreate(int $id): VkUser
    {
        return VkUser::query()->firstOrCreate([
            'vk_id' => $id
        ]);
    }

    public function editState(VkUser $user, VkBotState $state, ?int $competitionId = null): VkUser
    {
        $user->update(array_filter([
            'state' => $state,
            'competition_id' => $competitionId
        ], fn ($value) => $value !== null));

        return $user;
    }

    public function resetStateUsers(CarbonInterface $now): int
    {
        return VkUser::query()->whereHas('competition', function (Builder $query) use ($now) {
            $query->where('end_at', '<=', $now);
        })->update([
            'state' => null,
            'competition_id' => null
        ]);
    }
}
