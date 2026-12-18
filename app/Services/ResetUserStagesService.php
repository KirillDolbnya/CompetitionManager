<?php

namespace App\Services;

use App\Models\VkUser;
use App\Repositories\VkUserRepository;

class ResetUserStagesService
{
    public function __construct(
        private readonly VkUserRepository $vkUserRepository,
    )
    {
    }

    public function __invoke(): void
    {
        $now = now();

        $this->vkUserRepository->resetStateUsers($now);
    }
}
