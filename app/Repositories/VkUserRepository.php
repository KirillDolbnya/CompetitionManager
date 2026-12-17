<?php

namespace App\Repositories;

use App\Enums\VkBotState;
use App\Models\VkUser;

class VkUserRepository
{
    public function firstOrCreate(int $id): VkUser
    {
        return VkUser::firstOrCreate([
            'vk_id' => $id
        ]);
    }

    public function editState(VkUser $user, VkBotState $state): VkUser
    {
        $user->update(['state' => $state]);

        return $user;
    }

    public function clearState(VkUser $user): VkUser
    {
        $user->update(['state' => null]);

        return $user;
    }

    public function getByVkId(int $id): VkUser
    {
        return VkUser::query()->where('vk_id', $id)->firstOrFail();
    }
}
