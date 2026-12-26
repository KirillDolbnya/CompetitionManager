<?php

namespace App\DTO;

readonly class PlayerCreateDTO
{
    public function __construct(
        public string $fullName,
        public int $competitionId,
        public int $coachId,
    )
    {
    }
}
