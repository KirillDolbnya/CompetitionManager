<?php

namespace App\Vk\States;

use App\Enums\VkBotState;
use App\Repositories\VkUserRepository;
use App\Vk\Bot;
use App\Vk\Context\DialogContext;
use App\Vk\StateManager;
use App\Vk\States\Interface\StateInterface;

class MenuState implements StateInterface
{
    public function __construct(
        private readonly Bot $bot,
        private readonly VkUserRepository $vkUserRepository
    )
    {
    }

    /**
     * @throws \Throwable
     */
    public function enter(DialogContext $context, StateManager $stateManager): void
    {
        $user = $context->getUser();
        $this->vkUserRepository->editState($user, VkBotState::MENU);
    }

    public function execute(DialogContext $context, StateManager $stateManager): void
    {
        $this->bot->sendMessage(
            '⚠️ Выберите действие',
            $context->getUserId()
        );
    }
}
