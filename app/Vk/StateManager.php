<?php

namespace App\Vk;

use App\Enums\VkBotState;
use App\Vk\Context\DialogContext;
use App\Vk\States\Interface\StateInterface;
use App\Vk\States\StartState;

class StateManager
{
    private StateInterface $state;

    public function __construct(
       private readonly DialogContext $context
    )
    {
        $state = $context->getUserState() ?? VkBotState::START;

        $this->state = app($state->getClass());
    }

    /**
     * @throws \Throwable
     */
    public function handle(): void
    {
        $command = $this->context->getCommand();
        $userState = $this->context->getUserState()->value ?? null;

        if ($command !== null && $userState !== $command) {
            $state = VkBotState::find($command);

            if ($state !== null) {
                $this->changeState($state);

                return;
            }else{
                $this->changeState(VkBotState::START);

                return;
            }
        }

        $this->state->execute($this->context, $this);
    }

    /**
     * @throws \Throwable
     */
    public function changeState(VkBotState $state): void
    {
        $this->state = app($state->getClass());

        $this->state->enter($this->context, $this);
    }
}
