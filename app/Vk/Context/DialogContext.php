<?php

namespace App\Vk\Context;

use App\DTO\VkEventDTO;
use App\Enums\VkBotState;
use App\Models\Competition;
use App\Models\VkUser;

class DialogContext
{
    private ?Competition $competition = null;

    public function __construct(
        private readonly VkEventDTO   $vkEventDTO,
        private readonly VkUser       $user,
    )
    {
    }

    public function getMessage(): string|null
    {
        return $this->vkEventDTO->text ?? null;
    }

    public function getCommand(): string|null
    {
        return $this->vkEventDTO->payload['command'] ?? null;
    }

    public function getPlayerId(): string|null
    {
        return $this->vkEventDTO->payload['player_id'] ?? null;
    }

    public function getCoachId(): string|null
    {
        return $this->vkEventDTO->payload['coach_id'] ?? null;
    }

    public function getCompetition(): ?Competition
    {
        return $this->competition;
    }

    public function setCompetition(Competition $competition): void
    {
        $this->competition = $competition;
    }

    public function getUser(): VkUser
    {
        return $this->user;
    }

    public function getUserId(): int
    {
        return $this->user->vk_id;
    }

    public function getUserState(): ?VkBotState
    {
        return $this->user->state;
    }
}
